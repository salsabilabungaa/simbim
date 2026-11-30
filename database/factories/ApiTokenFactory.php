<?php

namespace Database\Factories;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApiToken>
 */
class ApiTokenFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $plain = 'simbim_'.bin2hex(random_bytes(28));

        return [
            'name' => fake()->words(3, true),
            'token_prefix' => substr($plain, 0, 15),
            'token_hash' => hash('sha256', $plain),
            'created_by' => User::factory()->admin(),
            'is_active' => true,
            'last_used_at' => null,
            'expires_at' => null,
            'revoked_at' => null,
        ];
    }
}
