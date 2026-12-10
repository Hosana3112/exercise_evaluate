<?php

namespace Database\Factories;

use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Store>
 */
class StoreFactory extends Factory
{
    protected $model = Store::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper($this->faker->unique()->bothify('MAG-???')),
            'name' => 'Magasin '.$this->faker->city(),
            'address' => $this->faker->streetAddress().', '.$this->faker->postcode().' '.$this->faker->city(),
        ];
    }
}
