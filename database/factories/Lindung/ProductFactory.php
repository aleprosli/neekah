<?php

namespace Database\Factories\Lindung;

use App\Enums\Lindung\ProductStatus;
use App\Models\Lindung\Category;
use App\Models\Lindung\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'category_id' => Category::factory(),
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'operator_name' => fake()->company(),
            'description' => fake()->paragraph(),
            'benefits' => [fake()->sentence()],
            'approval_status' => ProductStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'approval_status' => ProductStatus::Published,
            'approved_at' => now(),
            'published_at' => now(),
        ]);
    }
}
