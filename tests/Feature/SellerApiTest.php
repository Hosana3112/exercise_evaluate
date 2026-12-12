<?php

namespace Tests\Feature;

use App\Models\Seller;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_peut_creer_un_vendeur_affecte_a_un_magasin(): void
    {
        $store = Store::factory()->create();

        $response = $this->postJson('/api/sellers', [
            'store_id' => $store->id,
            'first_name' => 'Sophie',
            'last_name' => 'Martin',
            'email' => 'sophie.martin@exemple.fr',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'sophie.martin@exemple.fr')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.store_id', $store->id);

        $this->assertDatabaseHas('sellers', [
            'email' => 'sophie.martin@exemple.fr',
            'store_id' => $store->id,
            'is_active' => true,
        ]);
    }

    public function test_peut_activer_et_desactiver_un_vendeur(): void
    {
        $seller = Seller::factory()->create(['is_active' => true]);

        $this->patchJson("/api/sellers/{$seller->id}/deactivate")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('sellers', [
            'id' => $seller->id,
            'is_active' => false,
        ]);

        $this->patchJson("/api/sellers/{$seller->id}/activate")
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('sellers', [
            'id' => $seller->id,
            'is_active' => true,
        ]);
    }

    public function test_peut_filtrer_les_vendeurs_par_magasin_et_statut(): void
    {
        $storeA = Store::factory()->create();
        $storeB = Store::factory()->create();

        Seller::factory()->create(['store_id' => $storeA->id, 'is_active' => true]);
        Seller::factory()->inactive()->create(['store_id' => $storeA->id]);
        Seller::factory()->create(['store_id' => $storeB->id, 'is_active' => true]);

        $this->getJson("/api/sellers?store_id={$storeA->id}&is_active=true")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_refuse_creation_vendeur_avec_email_invalide_ou_duplique(): void
    {
        $store = Store::factory()->create();
        Seller::factory()->create(['email' => 'doublon@exemple.fr']);

        $this->postJson('/api/sellers', [
            'store_id' => $store->id,
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'doublon@exemple.fr',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->postJson('/api/sellers', [
            'store_id' => 999999,
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'invalide',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['store_id', 'email']);
    }
}
