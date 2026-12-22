<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\RbacPermissions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AssignSuperAdminCommand extends Command
{
    protected $signature = 'rbac:assign-super-admin
                            {email? : Email pengguna yang akan dijadikan Super Admin atau dibuat baru}
                            {--create : Buat akun baru secara interaktif jika email belum terdaftar}';

    protected $description = 'Tetapkan role super_admin kepada akun lama atau buat akun Super Admin pertama secara aman.';

    public function handle(): int
    {
        if (! Role::where('name', RbacPermissions::ROLE_SUPER_ADMIN)->where('guard_name', 'web')->exists()) {
            $this->info('Role super_admin belum tersedia. Menjalankan RolePermissionSeeder...');
            $this->call('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);
        }

        $email = $this->argument('email') ?? $this->ask('Masukkan email Super Admin');
        $email = trim((string) $email);

        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'email'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first('email'));
            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            if (! $this->option('create') && ! $this->confirm("Akun {$email} belum ada. Buat akun Super Admin baru?", false)) {
                $this->warn('Operasi dibatalkan.');
                return self::SUCCESS;
            }

            $name = $this->ask('Nama lengkap Super Admin', 'Super Admin');
            $password = $this->secret('Password (minimal 12 karakter)');
            $passwordConfirm = $this->secret('Konfirmasi password');

            if ($password !== $passwordConfirm) {
                $this->error('Konfirmasi password tidak cocok.');
                return self::FAILURE;
            }

            $pwValidator = Validator::make(
                ['name' => $name, 'password' => $password],
                ['name' => ['required', 'string', 'max:255'], 'password' => ['required', 'string', 'min:12']]
            );

            if ($pwValidator->fails()) {
                foreach ($pwValidator->errors()->all() as $error) {
                    $this->error($error);
                }
                return self::FAILURE;
            }

            $user = DB::transaction(function () use ($name, $email, $password) {
                $created = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);

                $created->assignRole(RbacPermissions::ROLE_SUPER_ADMIN);

                return $created;
            });

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            activity('rbac')
                ->performedOn($user)
                ->event('super_admin_created')
                ->withProperties(['email' => $user->email, 'via' => 'console'])
                ->log('Akun Super Admin dibuat melalui Artisan command');

            $this->info("Super Admin baru berhasil dibuat: {$user->email}");
            return self::SUCCESS;
        }

        DB::transaction(function () use ($user) {
            if (! $user->is_active) {
                $user->is_active = true;
                $user->save();
            }

            $user->assignRole(RbacPermissions::ROLE_SUPER_ADMIN);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        activity('rbac')
            ->performedOn($user)
            ->event('super_admin_assigned')
            ->withProperties(['email' => $user->email, 'via' => 'console'])
            ->log('Role super_admin ditetapkan melalui Artisan command');

        $this->info("Role super_admin berhasil ditetapkan kepada: {$user->email}");

        return self::SUCCESS;
    }
}
