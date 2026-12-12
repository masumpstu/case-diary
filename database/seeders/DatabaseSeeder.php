<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Local / testing seed: base data, a super admin and the demo chamber. */
    public function run(): void
    {
        $this->call(BaseSeeder::class);
        User::firstOrCreate(['email' => 'admin@casediary.test'], ['name' => 'Super Admin', 'password' => 'password', 'role' => 'super_admin', 'chamber_id' => null, 'is_active' => true]);
        $this->call(DemoSeeder::class);
    }
}
