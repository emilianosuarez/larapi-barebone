<?php

namespace Database\Factories;

use Api\Roles\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    public function definition(): array
    {
        return [
            'name' => Str::slug($this->faker->unique()->word()) . '-' . $this->faker->unique()->randomNumber(5),
            'guard_name' => 'api',
        ];
    }
}
