<?php

namespace App\Console\Commands;

use App\Models\AuditEvent;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreateFirstAdministrator extends Command
{
    protected $signature = 'platform:admin:create';

    protected $description = 'Provision the first platform administrator interactively';

    public function handle(): int
    {
        if (User::query()->whereHas('roles', fn ($query) => $query->where('slug', 'administrator'))->exists()) {
            $this->error('An administrator already exists. This one-time command is locked.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Administrator name'));
        $email = mb_strtolower(trim((string) $this->ask('Administrator email')));
        $password = (string) $this->secret('Administrator password (minimum 16 characters)');

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 16) {
            $this->error('Invalid name/email or password shorter than 16 characters.');

            return self::INVALID;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('That email address is already registered.');

            return self::INVALID;
        }

        DB::transaction(function () use ($name, $email, $password): void {
            $role = Role::query()->firstOrCreate(
                ['slug' => 'administrator'],
                ['name' => 'Administrator', 'description' => 'Full platform administration'],
            );

            $permissions = collect([
                ['name' => 'Access administration', 'slug' => 'admin.access'],
                ['name' => 'Manage users', 'slug' => 'users.manage'],
                ['name' => 'Manage catalogue', 'slug' => 'catalogue.manage'],
                ['name' => 'Manage orders', 'slug' => 'orders.manage'],
                ['name' => 'Manage payments', 'slug' => 'payments.manage'],
                ['name' => 'Manage settings', 'slug' => 'settings.manage'],
            ])->map(fn (array $permission) => Permission::query()->firstOrCreate(
                ['slug' => $permission['slug']],
                ['name' => $permission['name']],
            ));

            $role->permissions()->syncWithoutDetaching($permissions->modelKeys());

            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'email_verified_at' => now(),
            ]);
            $user->roles()->attach($role->id);

            AuditEvent::query()->create([
                'event_key' => 'security.first_administrator.provisioned',
                'actor_type' => User::class,
                'actor_id' => $user->getKey(),
                'subject_type' => User::class,
                'subject_id' => $user->getKey(),
                'metadata' => ['provisioning' => 'interactive_cli'],
                'occurred_at' => now(),
            ]);
        });

        $this->info('The first administrator has been created. Store the credentials securely.');

        return self::SUCCESS;
    }
}
