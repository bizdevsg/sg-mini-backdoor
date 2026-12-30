<?php

namespace Database\Factories;

use App\Models\ClientAreaVideo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientAreaVideo>
 */
class ClientAreaVideoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $videoId = fake()->unique()->numerify('77#################');

        return [
            'video_id' => $videoId,
            'video_url' => "https://www.tiktok.com/@contoh/video/{$videoId}",
            'title' => fake()->sentence(4),
            'is_active' => false,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'is_active' => true,
        ]);
    }
}
