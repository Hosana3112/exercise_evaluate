<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Enums\StockOperationType;
use App\Exceptions\BusinessRuleException;
use App\Models\Article;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOperation;
use App\Models\Store;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Enregistre un approvisionnement (entrée en stock) pour un article dans un magasin.
     */
    public function supply(
        int $storeId,
        int $articleId,
        int $quantity,
        ?int $sellerId = null,
        ?string $reason = null,
        ?int $lowStockThreshold = null,
    ): StockOperation {
        $this->assertPositiveQuantity($quantity);

        return DB::transaction(function () use ($storeId, $articleId, $quantity, $sellerId, $reason, $lowStockThreshold): StockOperation {
            Store::query()->findOrFail($storeId);
            Article::query()->findOrFail($articleId);

            if ($sellerId !== null) {
                Seller::query()->findOrFail($sellerId);
            }

            $stock = $this->creditStock($storeId, $articleId, $quantity, $lowStockThreshold);

            $operation = StockOperation::query()->create([
                'type' => StockOperationType::SUPPLY,
                'seller_id' => $sellerId,
                'reason' => $reason,
            ]);

            StockMovement::query()->create([
                'operation_id' => $operation->id,
                'store_id' => $storeId,
                'article_id' => $articleId,
                'type' => StockMovementType::IN,
                'quantity' => $quantity,
                'stock_after' => $stock->quantity,
            ]);

            return $operation->load(['seller', 'movements.store', 'movements.article']);
        }, attempts: 5);
    }

    /**
     * Enregistre une vente réalisée par un vendeur actif rattaché au magasin concerné.
     */
    public function sale(
        int $storeId,
        int $articleId,
        int $sellerId,
        int $quantity,
        ?string $reason = null,
    ): StockOperation {
        $this->assertPositiveQuantity($quantity);

        return DB::transaction(function () use ($storeId, $articleId, $sellerId, $quantity, $reason): StockOperation {
            Store::query()->findOrFail($storeId);
            Article::query()->findOrFail($articleId);
            $seller = Seller::query()->findOrFail($sellerId);

            if (! $seller->is_active) {
                throw new BusinessRuleException('Le vendeur est inactif et ne peut pas enregistrer de vente.');
            }

            if ((int) $seller->store_id !== $storeId) {
                throw new BusinessRuleException('Le vendeur n\'est pas affecté au magasin concerné.');
            }

            $stock = $this->debitStock($storeId, $articleId, $quantity);

            $operation = StockOperation::query()->create([
                'type' => StockOperationType::SALE,
                'seller_id' => $seller->id,
                'reason' => $reason,
            ]);

            StockMovement::query()->create([
                'operation_id' => $operation->id,
                'store_id' => $storeId,
                'article_id' => $articleId,
                'type' => StockMovementType::OUT,
                'quantity' => $quantity,
                'stock_after' => $stock->quantity,
            ]);

            return $operation->load(['seller', 'movements.store', 'movements.article']);
        }, attempts: 5);
    }

    /**
     * Transfère une quantité d'un article d'un magasin source vers un magasin destinataire.
     */
    public function transfer(
        int $sourceStoreId,
        int $destinationStoreId,
        int $articleId,
        int $quantity,
        ?int $sellerId = null,
        ?string $reason = null,
    ): StockOperation {
        $this->assertPositiveQuantity($quantity);

        if ($sourceStoreId === $destinationStoreId) {
            throw new BusinessRuleException('Le magasin source et le magasin destinataire doivent être différents.');
        }

        return DB::transaction(function () use ($sourceStoreId, $destinationStoreId, $articleId, $quantity, $sellerId, $reason): StockOperation {
            Store::query()->findOrFail($sourceStoreId);
            Store::query()->findOrFail($destinationStoreId);
            Article::query()->findOrFail($articleId);

            if ($sellerId !== null) {
                Seller::query()->findOrFail($sellerId);
            }

            $sourceStock = $this->debitStock($sourceStoreId, $articleId, $quantity);
            $destinationStock = $this->creditStock($destinationStoreId, $articleId, $quantity);

            $operation = StockOperation::query()->create([
                'type' => StockOperationType::TRANSFER,
                'seller_id' => $sellerId,
                'reason' => $reason,
            ]);

            StockMovement::query()->create([
                'operation_id' => $operation->id,
                'store_id' => $sourceStoreId,
                'article_id' => $articleId,
                'type' => StockMovementType::OUT,
                'quantity' => $quantity,
                'stock_after' => $sourceStock->quantity,
            ]);

            StockMovement::query()->create([
                'operation_id' => $operation->id,
                'store_id' => $destinationStoreId,
                'article_id' => $articleId,
                'type' => StockMovementType::IN,
                'quantity' => $quantity,
                'stock_after' => $destinationStock->quantity,
            ]);

            return $operation->load(['seller', 'movements.store', 'movements.article']);
        }, attempts: 5);
    }

    private function assertPositiveQuantity(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new BusinessRuleException('La quantité doit être strictement positive.');
        }
    }

    /**
     * Crédite le stock de manière atomique au niveau SQL (crée la ligne si absente).
     */
    private function creditStock(
        int $storeId,
        int $articleId,
        int $quantity,
        ?int $lowStockThreshold = null,
    ): Stock {
        $stock = $this->findOrCreateStock($storeId, $articleId, $lowStockThreshold ?? 0);

        $attributes = [
            'quantity' => DB::raw('quantity + '.(int) $quantity),
        ];

        if ($lowStockThreshold !== null) {
            $attributes['low_stock_threshold'] = $lowStockThreshold;
        }

        Stock::query()->where('id', $stock->id)->update($attributes);

        return $stock->refresh();
    }

    /**
     * Débite le stock avec une condition SQL atomique empêchant tout solde négatif.
     */
    private function debitStock(int $storeId, int $articleId, int $quantity): Stock
    {
        $stock = Stock::query()
            ->where('store_id', $storeId)
            ->where('article_id', $articleId)
            ->first();

        if ($stock === null) {
            throw new BusinessRuleException('Stock insuffisant pour cet article dans ce magasin.');
        }

        // Vérification et décrémentation atomiques : aucune course critique ne peut rendre le stock négatif
        $updated = Stock::query()
            ->where('id', $stock->id)
            ->where('quantity', '>=', $quantity)
            ->decrement('quantity', $quantity);

        if ($updated === 0) {
            throw new BusinessRuleException('Stock insuffisant pour cet article dans ce magasin.');
        }

        return $stock->refresh();
    }

    private function findOrCreateStock(int $storeId, int $articleId, int $defaultThreshold): Stock
    {
        $stock = Stock::query()
            ->where('store_id', $storeId)
            ->where('article_id', $articleId)
            ->first();

        if ($stock !== null) {
            return $stock;
        }

        try {
            return Stock::query()->create([
                'store_id' => $storeId,
                'article_id' => $articleId,
                'quantity' => 0,
                'low_stock_threshold' => $defaultThreshold,
            ]);
        } catch (UniqueConstraintViolationException) {
            return Stock::query()
                ->where('store_id', $storeId)
                ->where('article_id', $articleId)
                ->firstOrFail();
        }
    }
}
