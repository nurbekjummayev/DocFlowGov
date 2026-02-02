<?php

namespace Database\Factories;

use App\Models\Decision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Attachment>
 */
class AttachmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fileName = fake()->word().'.docx';

        return [
            'decision_id' => Decision::factory(),
            'title' => fake()->sentence(3),
            'type' => fake()->randomElement(['nizom', 'ilova']),
            'file_path' => 'attachments/'.$fileName,
            'file_name' => $fileName,
        ];
    }
}
