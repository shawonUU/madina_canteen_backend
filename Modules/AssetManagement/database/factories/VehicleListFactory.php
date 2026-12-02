<?php

namespace Modules\AssetManagement\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class VehicleListFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = \Modules\AssetManagement\Models\VehicleList::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [];
    }
}

