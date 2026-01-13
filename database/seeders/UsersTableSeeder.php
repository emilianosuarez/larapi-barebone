<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class UsersTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $defaultName = env('DEFAULT_APP_USERNAME', 'default user');
        $defaultEmail = env('DEFAULT_APP_EMAIL', 'admin@bookler.ai');
        $defaultPassword = env('DEFAULT_APP_EMAIL', 'secret');

        DB::table('users')->insert([
            'name' => $defaultName,
            'email' => $defaultEmail,
            'password' => bcrypt($defaultPassword),
        ]);
    }
}
