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
        // User::factory(10)->create();

        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
                'role' => 'donatur',
            ]
        );

        $this->call([
            DemoDataSeeder::class,
            // Karhutla: seeder kampanye pemulihan karhutla dipanggil agar beranda
            // dan halaman program menampilkan kampanye yang sama persis dengan
            // data demo. Berisi 4 program + mitra masing-masing wilayah.
            KarhutlaFundraisingSeeder::class,
        ]);
    }
}
