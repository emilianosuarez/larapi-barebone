<?php

namespace Database\Factories;

use Api\Ecosystems\Models\Ecosystem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ecosystem>
 */
class EcosystemFactory extends Factory
{
    protected $model = Ecosystem::class;

    public function definition(): array
    {
        return [
            'name' => Str::slug($this->faker->unique()->company()) . '-' . $this->faker->unique()->randomNumber(5),
            'description' => $this->faker->words(6, true),
            'branding' => [
                'name' => $this->faker->company(),
                'help_email' => $this->faker->safeEmail(),
            ],
            'front_config' => null,
            'hostname' => null,
        ];
    }
}
