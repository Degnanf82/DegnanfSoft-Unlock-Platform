<?php

namespace Database\\Seeders;

use App\\Models\\Permission;
use App\\Models\\Role;
use Illuminate\\Database\\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Customer', 'slug' => 'customer'],
            ['name' => 'Support', 'slug' => 'support'],
            ['name' => 'Operator', 'slug' => 'operator'],
            ['name' => 'Manager', 'slug' => 'manager'],
            ['name' => 'Administrator', 'slug' => 'administrator'],
        ] as $role) {
            Role::query()->firstOrCreate(['slug' => $role['slug']], ['name' => $role['name']]);
        }

        foreach ([
            ['name' => 'Access administration', 'slug' => 'admin.access'],
            ['name' => 'Manage users', 'slug' => 'users.manage'],
            ['name' => 'Manage catalogue', 'slug' => 'catalogue.manage'],
            ['name' => 'Manage orders', 'slug' => 'orders.manage'],
            ['name' => 'Manage payments', 'slug' => 'payments.manage'],
            ['name' => 'Manage settings', 'slug' => 'settings.manage'],
            ['name' => 'Manage software licences', 'slug' => 'licenses.manage'],
        ] as $permission) {
            Permission::query()->firstOrCreate(['slug' => $permission['slug']], ['name' => $permission['name']]);
        }

        $administrator = Role::query()->where('slug', 'administrator')->firstOrFail();
        $administrator->permissions()->sync(Permission::query()->pluck('id')->all());

        $manager = Role::query()->where('slug', 'manager')->firstOrFail();
        $manager->permissions()->sync(
            Permission::query()->whereIn('slug', ['admin.access', 'catalogue.manage', 'orders.manage'])->pluck('id')->all()
        );

        foreach (['operator', 'support'] as $slug) {
            Role::query()->where('slug', $slug)->firstOrFail()->permissions()->sync(
                Permission::query()->where('slug', 'orders.manage')->pluck('id')->all()
            );
        }
    }
}
