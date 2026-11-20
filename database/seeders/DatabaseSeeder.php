<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Everyone signs in with the password "password".
        $people = [
            'Zawadi Kimaro' => 'zawadi@gumzo.test',
            'Amani Mwakyusa' => 'amani@gumzo.test',
            'Baraka Massawe' => 'baraka@gumzo.test',
            'Rehema Said' => 'rehema@gumzo.test',
            'Juma Hamisi' => 'juma@gumzo.test',
            'Upendo Lyimo' => 'upendo@gumzo.test',
            'Daudi Mrema' => 'daudi@gumzo.test',
        ];

        foreach ($people as $name => $email) {
            User::factory()->create(['name' => $name, 'email' => $email]);
        }
    }
}
