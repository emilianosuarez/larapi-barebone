<?php

namespace Database\Factories;

use Api\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Known plaintext password for every user this factory creates, so tests
     * can exercise POST /api/login without reaching into the hash.
     */
    public const DEFAULT_PASSWORD = 'password';

    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'password' => Hash::make(self::DEFAULT_PASSWORD),
            'active' => true,
            'status' => 'confirmed',
        ];
    }
}
