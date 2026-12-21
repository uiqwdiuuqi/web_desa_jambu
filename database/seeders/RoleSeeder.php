<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            Role::SUPER_ADMIN => 'Super Admin',
            Role::ADMINISTRATOR => 'Administrator',
            Role::EDITOR => 'Editor',
        ] as $slug => $name) {
            Role::query()->updateOrCreate(['slug' => $slug], ['name' => $name]);
        }
    }
}
