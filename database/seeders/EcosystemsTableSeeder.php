<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Api\Ecosystems\Models\Ecosystem;

class EcosystemsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $ecosystemData = [
            'name' => 'default',
            'description' => 'Default ecosystem',
            'branding' => [],
            'front_config' => [],
            'hostname' => 'default.bookler.ai',
        ];
        $ecosystem = new Ecosystem();
        $ecosystem->fill($ecosystemData);
        $ecosystem->save();
    }
}
