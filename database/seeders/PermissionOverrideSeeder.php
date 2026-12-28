<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class PermissionOverrideSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Tidak ada permission khusus lagi;
        // semua mengakses fitur ini melalui permission master.manage
    }