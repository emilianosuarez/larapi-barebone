<?php

namespace Database\Factories;

use Api\Permissions\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    protected $model = Permission::class;

    public function definition(): array
    {
        return [
            'name' => Str::slug($this->faker->unique()->word()) . '.' . $this->faker->unique()->randomNumber(5),
            'guard_name' => 'api',
        ];
    }
}
