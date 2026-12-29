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
        $lockPath = (string) config('platform.install_lock_path');

        if (app()->environment('production') && ! is_file($lockPath)) {
            $this->error('Run php artisan platform:install first. The production installation lock is missing.');

            return self::FAILURE;
        }

        if (User::query()->whereHas('roles', fn ($query) => $query->where('slug', 'administrator'))->exists()) {
            $this->error('An administrator already exists. This one-time command is locked.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Administrator name'));
        $email = mb_strtolower(trim((string) $this->ask('Administrator email')));
        $password = (string) $this->secret('Administrator password (minimum 16 characters)');
        $confirmation = (string) $this->secret('Confirm administrator password');

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 16 || ! hash_equals($password, $confirmation)) {
            $this->error('Invalid name/email, password shorter than 16 characters, or password confirmation mismatch.');

            return self::INVALID;
        }

        $created = DB::transaction(function () use ($name, $email, $password): bool {
            $role = Role::query()->firstOrCreate(
                ['slug' => 'administrator'],
                ['name' => 'Administrator', 'description' => 'Full platform administration'],
            );

            // Serialize concurrent first-admin attempts on the unique administrator role row.
            $role = Role::query()->whereKey($role->getKey())->lockForUpdate()->firstOrFail();

            if (User::query()->whereHas('roles', fn ($query) => $query->where('slug', 'administrator'))->exists()
                || User::query()->where('email', $email)->exists()) {
                return false;
            }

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

            return true;
        });

        if (! $created) {
            $this->error('An administrator or account with that email already exists. No account was created.');

            return self::FAILURE;
        }

        if (is_file($lockPath)) {
            $lock = json_decode((string) file_get_contents($lockPath), true);

            if (is_array($lock)) {
                $lock['first_admin_provisioned_at'] = now()->toIso8601String();
                $written = file_put_contents($lockPath, json_encode($lock, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
                @chmod($lockPath, 0600);

                if ($written === false) {
                    $this->warn('Administrator created, but the install lock timestamp could not be updated. Check storage/app/private permissions.');
                }
            }
        }

        $this->info('The first administrator has been created. Store the credentials securely.');

        return self::SUCCESS;
    }
}
