<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Enums\StockOperationType;
use App\Models\Article;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOperation;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOperationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_approvisionnement_reussi_met_a_jour_stock_et_historique(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $response = $this->postJson('/api/stock-operations/supply', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 20,
            'low_stock_threshold' => 5,
            'reason' => 'Réassort fournisseur',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', StockOperationType::SUPPLY->value)
            ->assertJsonPath('data.movements.0.type', StockMovementType::IN->value)
            ->assertJsonPath('data.movements.0.quantity', 20)
            ->assertJsonPath('data.movements.0.stock_after', 20);

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 20,
            'low_stock_threshold' => 5,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'type' => StockMovementType::IN->value,
            'quantity' => 20,
            'stock_after' => 20,
        ]);
    }

    public function test_vente_reussie_par_vendeur_du_magasin(): void
    {
        $store = Store::factory()->create();
        $seller = Seller::factory()->create(['store_id' => $store->id, 'is_active' => true]);
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 15,
            'low_stock_threshold' => 5,
        ]);

        $response = $this->postJson('/api/stock-operations/sale', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'seller_id' => $seller->id,
            'quantity' => 4,
            'reason' => 'Vente comptoir',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', StockOperationType::SALE->value)
            ->assertJsonPath('data.seller_id', $seller->id)
            ->assertJsonPath('data.movements.0.type', StockMovementType::OUT->value)
            ->assertJsonPath('data.movements.0.quantity', 4)
            ->assertJsonPath('data.movements.0.stock_after', 11);

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 11,
        ]);
    }

    public function test_refuse_vente_superieure_au_stock_disponible(): void
    {
        $store = Store::factory()->create();
        $seller = Seller::factory()->create(['store_id' => $store->id, 'is_active' => true]);
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 3,
        ]);

        $this->postJson('/api/stock-operations/sale', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'seller_id' => $seller->id,
            'quantity' => 5,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 3,
        ]);
        $this->assertSame(0, StockOperation::count());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_refuse_vente_par_vendeur_dun_autre_magasin(): void
    {
        $storeA = Store::factory()->create();
        $storeB = Store::factory()->create();
        $sellerFromB = Seller::factory()->create(['store_id' => $storeB->id, 'is_active' => true]);
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $storeA->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ]);

        $this->postJson('/api/stock-operations/sale', [
            'store_id' => $storeA->id,
            'article_id' => $article->id,
            'seller_id' => $sellerFromB->id,
            'quantity' => 2,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('stocks', [
            'store_id' => $storeA->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ]);
        $this->assertSame(0, StockOperation::count());
    }

    public function test_refuse_vente_par_vendeur_inactif(): void
    {
        $store = Store::factory()->create();
        $inactiveSeller = Seller::factory()->inactive()->create(['store_id' => $store->id]);
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ]);

        $this->postJson('/api/stock-operations/sale', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'seller_id' => $inactiveSeller->id,
            'quantity' => 2,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ]);
    }

    public function test_transfert_reussi_cree_une_operation_et_deux_mouvements(): void
    {
        $sourceStore = Store::factory()->create();
        $destinationStore = Store::factory()->create();
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 12,
        ]);
        Stock::factory()->create([
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 5,
        ]);

        $response = $this->postJson('/api/stock-operations/transfer', [
            'source_store_id' => $sourceStore->id,
            'destination_store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 7,
            'reason' => 'Rééquilibrage inter-magasins',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', StockOperationType::TRANSFER->value)
            ->assertJsonCount(2, 'data.movements');

        $this->assertDatabaseHas('stocks', [
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 5,
        ]);
        $this->assertDatabaseHas('stocks', [
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 12,
        ]);

        $operationId = $response->json('data.id');
        $this->assertDatabaseHas('stock_movements', [
            'operation_id' => $operationId,
            'store_id' => $sourceStore->id,
            'type' => StockMovementType::OUT->value,
            'quantity' => 7,
            'stock_after' => 5,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'operation_id' => $operationId,
            'store_id' => $destinationStore->id,
            'type' => StockMovementType::IN->value,
            'quantity' => 7,
            'stock_after' => 12,
        ]);
    }

    public function test_transfert_impossible_ne_modifie_aucun_des_deux_stocks(): void
    {
        $sourceStore = Store::factory()->create();
        $destinationStore = Store::factory()->create();
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 4,
        ]);
        Stock::factory()->create([
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 9,
        ]);

        $this->postJson('/api/stock-operations/transfer', [
            'source_store_id' => $sourceStore->id,
            'destination_store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('stocks', [
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 4,
        ]);
        $this->assertDatabaseHas('stocks', [
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 9,
        ]);
        $this->assertSame(0, StockOperation::count());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_consultation_historique_et_alertes_stock_bas(): void
    {
        $store = Store::factory()->create();
        $seller = Seller::factory()->create(['store_id' => $store->id, 'is_active' => true]);
        $articleLow = Article::factory()->create();
        $articleOk = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $articleLow->id,
            'quantity' => 2,
            'low_stock_threshold' => 5,
        ]);
        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $articleOk->id,
            'quantity' => 15,
            'low_stock_threshold' => 5,
        ]);

        $this->postJson('/api/stock-operations/supply', [
            'store_id' => $store->id,
            'article_id' => $articleLow->id,
            'quantity' => 3,
        ])->assertCreated();

        $this->postJson('/api/stock-operations/sale', [
            'store_id' => $store->id,
            'article_id' => $articleLow->id,
            'seller_id' => $seller->id,
            'quantity' => 2,
        ])->assertCreated();

        // Stock final de articleLow = 2 + 3 - 2 = 3 (< seuil 5)
        $this->getJson('/api/stocks/low-stock')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.article_id', $articleLow->id)
            ->assertJsonPath('data.0.quantity', 3)
            ->assertJsonPath('data.0.is_low_stock', true);

        $this->getJson("/api/stores/{$store->id}/articles/{$articleLow->id}/movements")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/stock-operations?store_id={$store->id}&type=sale")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_validation_quantite_strictement_positive_et_magasins_differents(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $this->postJson('/api/stock-operations/supply', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->postJson('/api/stock-operations/transfer', [
            'source_store_id' => $store->id,
            'destination_store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['destination_store_id']);
    }
}
