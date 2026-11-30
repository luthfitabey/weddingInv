<?php

namespace Database\Factories;

use App\Models\Template;
use App\Models\TemplateCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Template> */
class TemplateFactory extends Factory
{
    protected $model = Template::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'category_id' => TemplateCategory::factory(),
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'registry_key' => null,
            'event_type' => fake()->randomElement(['Wedding', 'Lamaran', 'Ulang Tahun']),
            'description' => fake()->paragraph(),
            'short_description' => fake()->sentence(),
            'price' => fake()->randomElement([0, 149000, 199000, 249000]),
            'is_premium' => fake()->boolean(),
            'is_featured' => fake()->boolean(),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }
}
