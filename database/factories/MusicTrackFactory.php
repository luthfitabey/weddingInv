<?php

namespace Database\Factories;

use App\Models\MusicTrack;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MusicTrack>
 */
class MusicTrackFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'artist' => fake()->name(),
            'category' => fake()->word(),
            'audio_path' => 'music/library/'.fake()->uuid().'.mp3',
            'cover_path' => null,
            'duration_seconds' => 180,
            'description' => fake()->sentence(),
            'license_name' => 'Original music',
            'license_url' => null,
            'rights_confirmed' => true,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
