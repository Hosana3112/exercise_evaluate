<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleException;
use App\Models\Article;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOperation;
use App\Models\Store;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_deux_ventes_concurrentes_ne_laissent_jamais_un_stock_negatif(): void
    {
        $store = Store::factory()->create();
        $seller = Seller::factory()->create(['store_id' => $store->id, 'is_active' => true]);
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 5,
        ]);

        $service = app(StockService::class);

        // Première vente de 3 unités : réussit (reste 2)
        $first = $service->sale($store->id, $article->id, $seller->id, 3);
        $this->assertSame(2, $first->movements->first()->stock_after);

        // Deuxième vente de 3 unités : doit être refusée sans rendre le stock négatif
        $rejected = false;
        try {
            $service->sale($store->id, $article->id, $seller->id, 3);
        } catch (BusinessRuleException) {
            $rejected = true;
        }

        $this->assertTrue($rejected);
        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 2,
        ]);
        $this->assertSame(1, StockOperation::count());
        $this->assertSame(1, StockMovement::count());
    }
}
