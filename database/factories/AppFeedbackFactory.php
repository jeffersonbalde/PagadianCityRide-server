<?php

namespace Database\Factories;

use App\Models\AppFeedback;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppFeedback>
 */
class AppFeedbackFactory extends Factory
{
    /**
     * Define the model's default state: feedback from a passenger on an Android phone.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'message' => fake()->sentence(),
            'platform' => 'android',
            'app_version' => '1.1.0',
        ];
    }
}
