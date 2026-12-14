<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateDashboardUser extends Command
{
    protected $signature = 'dashboard:user {email : The login email} {--name= : Display name}';

    protected $description = 'Create a dashboard login, or reset the password of an existing one';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        // The password is prompted for, so it never lands in shell history.
        $password = (string) $this->secret('Password (at least 12 characters)');
        $validator = Validator::make(compact('email', 'password'), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:12'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::INVALID;
        }
        if ($password !== (string) $this->secret('Confirm password')) {
            $this->error('The passwords do not match.');

            return self::INVALID;
        }

        $user = User::firstOrNew(['email' => $email]);
        $existed = $user->exists;
        $user->name = (string) ($this->option('name') ?: ($user->name ?: strstr($email, '@', true)));
        $user->password = $password;
        $user->save();

        $this->info($existed ? "Password updated for {$email}." : "Created the dashboard login {$email}.");

        return self::SUCCESS;
    }
}
