<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Enums\StockOperationType;
use App\Models\Article;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOperation;
use App\Models\Store;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Alimente la base de données avec un jeu de démonstration cohérent.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $stores = $this->seedStores();
            $this->seedSellers($stores);
            $articles = $this->seedArticles();
            $this->seedInitialStocks($stores, $articles);
        });
    }

    /**
     * @return array<string, Store>
     */
    private function seedStores(): array
    {
        $definitions = [
            'parakou' => [
                'code' => 'MAG-PAR',
                'name' => 'Magasin Parakou',
                'address' => 'Benin, Nord',
            ],
            'lokossa' => [
                'code' => 'MAG-LOK',
                'name' => 'Magasin Lokossa',
                'address' => 'Benin, Sud-Est',
            ],
            'malanville' => [
                'code' => 'MAG-MAL',
                'name' => 'Magasin Malanville',
                'address' => 'Benin, Nord-Ouest',
            ],
        ];

        $stores = [];
        foreach ($definitions as $key => $data) {
            $stores[$key] = Store::query()->create($data);
        }

        return $stores;
    }

    /**
     * @param  array<string, Store>  $stores
     */
    private function seedSellers(array $stores): void
    {
        $sellers = [
            [
                'store_id' => $stores['parakou']->id,
                'first_name' => 'Camille',
                'last_name' => 'KOUTOUBOUROU',
                'email' => 'camille.koutoubourou@gmail.com',
                'is_active' => true,
            ],
            [
                'store_id' => $stores['parakou']->id,
                'first_name' => 'Lucas',
                'last_name' => 'DAMBOU',
                'email' => 'lucas.dambou@gmail.com',
                'is_active' => true,
            ],
            [
                'store_id' => $stores['lokossa']->id,
                'first_name' => 'Emma',
                'last_name' => 'gbaguidi',
                'email' => 'emma.gbaguidi@gmail.com',
                'is_active' => true,
            ],
            [
                'store_id' => $stores['lokossa']->id,
                'first_name' => 'Thomas',
                'last_name' => 'bonou',
                'email' => 'thomas.bonou@gmail.com',
                'is_active' => false,
            ],
            [
                'store_id' => $stores['malanville']->id,
                'first_name' => 'Chloé',
                'last_name' => 'mensah',
                'email' => 'chloe.mensah@gmail.com',
                'is_active' => true,
            ],
            [
                'store_id' => $stores['malanville']->id,
                'first_name' => 'Hugo',
                'last_name' => 'assogba',
                'email' => 'hugo.assogba@gmail.com',
                'is_active' => true,
            ],
        ];

        foreach ($sellers as $seller) {
            Seller::query()->create($seller);
        }
    }

    /**
     * @return array<string, Article>
     */
    private function seedArticles(): array
    {
        $definitions = [
            'keyboard' => [
                'sku' => 'ART-KB-001',
                'name' => 'Clavier mécanique sans fil',
                'description' => 'Clavier avec connexion Bluetooth.',
                'price' => 12900,
            ],
            'mouse' => [
                'sku' => 'ART-MS-002',
                'name' => 'Souris ergonomique',
                'description' => 'Souris sans fil pour usage bureautique.',
                'price' => 5900,
            ],
            'monitor' => [
                'sku' => 'ART-MN-003',
                'name' => 'Écran IPS 27 pouces',
                'description' => 'Moniteur QHD 27 pouces avec hub USB-C intégré.',
                'price' => 34900,
            ],
            'headset' => [
                'sku' => 'ART-HS-004',
                'name' => 'Casque audio USB-C',
                'description' => 'Casque stéréo avec microphone antibruit.',
                'price' => 8900,
            ],
            'dock' => [
                'sku' => 'ART-DK-005',
                'name' => 'Station d’accueil Thunderbolt',
                'description' => 'Dock multiport avec alimentation 90W.',
                'price' => 18900,
            ],
            'cable' => [
                'sku' => 'ART-CB-006',
                'name' => 'Câble HDMI 2.1 (2m)',
                'description' => 'Câble tressé haute vitesse compatible 4K 120Hz.',
                'price' => 1900,
            ],
        ];

        $articles = [];
        foreach ($definitions as $key => $data) {
            $articles[$key] = Article::query()->create($data);
        }

        return $articles;
    }

    /**
     * @param  array<string, Store>  $stores
     * @param  array<string, Article>  $articles
     */
    private function seedInitialStocks(array $stores, array $articles): void
    {
        // Stock initial par magasin et article : [quantité, seuil d'alerte]
        $matrix = [
            'parakou' => [
                'keyboard' => [25, 8],
                'mouse' => [40, 10],
                'monitor' => [4, 5],   // Sous le seuil pour tester les alertes
                'headset' => [18, 6],
                'dock' => [12, 4],
                'cable' => [60, 15],
            ],
            'lokossa' => [
                'keyboard' => [10, 5],
                'mouse' => [3, 8],     // Sous le seuil pour tester les alertes
                'monitor' => [15, 4],
                'headset' => [20, 5],
                'dock' => [6, 5],
                'cable' => [35, 10],
            ],
            'malanville' => [
                'keyboard' => [8, 5],
                'mouse' => [22, 6],
                'monitor' => [9, 3],
                'headset' => [2, 5],   // Sous le seuil pour tester les alertes
                'dock' => [0, 3],      // Stock vide pour tester les refus
                'cable' => [50, 12],
            ],
        ];

        $operation = StockOperation::query()->create([
            'type' => StockOperationType::SUPPLY,
            'seller_id' => null,
            'reason' => 'Stock initial de démonstration',
        ]);

        foreach ($matrix as $storeKey => $items) {
            $store = $stores[$storeKey];

            foreach ($items as $articleKey => [$quantity, $threshold]) {
                $article = $articles[$articleKey];

                Stock::query()->create([
                    'store_id' => $store->id,
                    'article_id' => $article->id,
                    'quantity' => $quantity,
                    'low_stock_threshold' => $threshold,
                ]);

                // Un mouvement doit toujours avoir une quantité strictement positive
                if ($quantity > 0) {
                    StockMovement::query()->create([
                        'operation_id' => $operation->id,
                        'store_id' => $store->id,
                        'article_id' => $article->id,
                        'type' => StockMovementType::IN,
                        'quantity' => $quantity,
                        'stock_after' => $quantity,
                    ]);
                }
            }
        }
    }
}
