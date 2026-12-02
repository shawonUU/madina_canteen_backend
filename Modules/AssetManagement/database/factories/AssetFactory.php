<?php

namespace Modules\AssetManagement\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AssetFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = \Modules\AssetManagement\Models\Asset::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [];
    }
}

