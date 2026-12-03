<?php

namespace Database\Factories;

use App\Models\BrochureVideo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BrochureVideo>
 */
class BrochureVideoFactory extends Factory
{
    protected $model = BrochureVideo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 999999);

        return [
            'key' => "video-{$number}",
            'title' => fake()->sentence(3),
            'summary' => fake()->sentence(),
            'file_path' => null,
            'external_url' => 'https://www.youtube.com/embed/'.\Illuminate\Support\Str::random(11),
            'sort_order' => $number,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
