<?php

namespace Tests\Feature;

use App\Models\Seller;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_peut_creer_et_consulter_un_magasin(): void
    {
        $response = $this->postJson('/api/stores', [
            'code' => 'MAG-TLS',
            'name' => 'Magasin Toulouse Capitole',
            'address' => '1 Place du Capitole, 31000 Toulouse',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.code', 'MAG-TLS')
            ->assertJsonPath('data.name', 'Magasin Toulouse Capitole');

        $this->assertDatabaseHas('stores', [
            'code' => 'MAG-TLS',
            'name' => 'Magasin Toulouse Capitole',
        ]);

        $storeId = $response->json('data.id');

        $this->getJson("/api/stores/{$storeId}")
            ->assertOk()
            ->assertJsonPath('data.code', 'MAG-TLS');
    }

    public function test_peut_lister_et_filtrer_les_magasins_avec_pagination(): void
    {
        Store::factory()->create(['code' => 'MAG-PAR', 'name' => 'Magasin Paris']);
        Store::factory()->create(['code' => 'MAG-LYO', 'name' => 'Magasin Lyon']);

        $this->getJson('/api/stores?search=Paris&per_page=10')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'MAG-PAR')
            ->assertJsonStructure(['data', 'links', 'meta']);

        $this->getJson('/api/stores?code=MAG-LYO')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'MAG-LYO');
    }

    public function test_refuse_creation_magasin_avec_code_duplique(): void
    {
        Store::factory()->create(['code' => 'MAG-DUP']);

        $this->postJson('/api/stores', [
            'code' => 'MAG-DUP',
            'name' => 'Autre magasin',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_peut_modifier_et_supprimer_un_magasin_vide(): void
    {
        $store = Store::factory()->create(['code' => 'MAG-OLD', 'name' => 'Ancien nom']);

        $this->putJson("/api/stores/{$store->id}", [
            'name' => 'Nouveau nom',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Nouveau nom');

        $this->deleteJson("/api/stores/{$store->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('stores', ['id' => $store->id]);
    }

    public function test_refuse_suppression_magasin_avec_vendeur(): void
    {
        $store = Store::factory()->create();
        Seller::factory()->create(['store_id' => $store->id]);

        $this->deleteJson("/api/stores/{$store->id}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('stores', ['id' => $store->id]);
    }

    public function test_retourne_404_pour_magasin_inexistant(): void
    {
        $this->getJson('/api/stores/999999')->assertNotFound();
    }
}
