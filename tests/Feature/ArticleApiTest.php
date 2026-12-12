<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Stock;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_peut_creer_et_lister_des_articles(): void
    {
        $response = $this->postJson('/api/articles', [
            'sku' => 'ART-TEST-001',
            'name' => 'Webcam 4K',
            'description' => 'Webcam professionnelle USB-C',
            'price' => 14900,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.sku', 'ART-TEST-001')
            ->assertJsonPath('data.price', 14900);

        $this->assertDatabaseHas('articles', [
            'sku' => 'ART-TEST-001',
            'price' => 14900,
        ]);

        $this->getJson('/api/articles?sku=ART-TEST-001')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_refuse_creation_article_avec_sku_duplique_ou_prix_negatif(): void
    {
        Article::factory()->create(['sku' => 'ART-DUP-001']);

        $this->postJson('/api/articles', [
            'sku' => 'ART-DUP-001',
            'name' => 'Produit test',
            'price' => -50,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['sku', 'price']);
    }

    public function test_refuse_suppression_article_avec_stock_actif(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();
        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 5,
        ]);

        $this->deleteJson("/api/articles/{$article->id}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('articles', ['id' => $article->id]);
    }
}
