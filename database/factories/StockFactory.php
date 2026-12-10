<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Stock;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stock>
 */
class StockFactory extends Factory
{
    protected $model = Stock::class;

    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'article_id' => Article::factory(),
            'quantity' => $this->faker->numberBetween(0, 100),
            'low_stock_threshold' => $this->faker->numberBetween(3, 15),
        ];
    }
}
