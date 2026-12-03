<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'jobsmitra:create-admin';

    protected $description = 'Interactively create a JobsMitra Super Admin';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('This command requires an interactive terminal.');

            return self::FAILURE;
        }

        $role = Role::where('slug', 'super-admin')->first();
        if (! $role || ! $role->permissions()->where('slug', 'admin.access')->exists()) {
            $this->error('Run the master data seeder first.');

            return self::FAILURE;
        }

        $validator = Validator::make([
            'name' => trim((string) $this->ask('Full name')),
            'email' => strtolower(trim((string) $this->ask('Email address'))),
            'password' => $this->secret('Password', false),
            'password_confirmation' => $this->secret('Confirm password', false),
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(12)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($validator, $role) {
            $user = User::create($validator->safe()->only(['name', 'email', 'password']));
            $user->roles()->attach($role->id);
            DB::table('audit_logs')->insert([
                'action' => 'auth.super_admin_created',
                'entity_type' => 'user',
                'entity_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $user;
        });

        $user->sendEmailVerificationNotification();
        $this->info('Super Admin created. Verify the email before signing in.');

        return self::SUCCESS;
    }
}
