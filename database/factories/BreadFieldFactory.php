<?php

namespace Database\Factories;

use App\Enums\BreadFieldType;
use App\Models\Bread;
use App\Models\BreadField;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BreadField>
 */
class BreadFieldFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bread_id' => Bread::factory(),
            'column_name' => fake()->unique()->word(),
            'label' => fake()->words(2, true),
            'type' => BreadFieldType::Text,
            'required' => false,
            'options' => null,
            'order' => 0,
            'in_browse' => true,
            'in_read' => true,
            'in_edit' => true,
            'in_add' => true,
        ];
    }
}
