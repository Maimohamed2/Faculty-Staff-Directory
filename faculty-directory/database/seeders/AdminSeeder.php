<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /* Demo account. Set ADMIN_USERNAME / ADMIN_PASSWORD in .env before any real use. */
    public function run(): void
    {
        Admin::updateOrCreate(
            ['username' => env('ADMIN_USERNAME', 'admin')],
            ['password_hash' => Hash::make(env('ADMIN_PASSWORD', 'admin123'))]   // hashed, never plain (NFR6)
        );
    }
}
