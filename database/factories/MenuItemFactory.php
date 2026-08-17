<?php

namespace Database\Factories;

use App\Enums\MenuLocation;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'menu_name' => 'main',
            'location' => MenuLocation::Header,
            'text' => fake()->words(2, true),
            'href' => '/' . fake()->slug(),
            'is_active' => true,
            'position' => fake()->numberBetween(1, 100),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function footer(): static
    {
        return $this->state(fn (array $attributes) => [
            'menu_name' => 'footer_menu',
            'location' => MenuLocation::Footer,
        ]);
    }
}
