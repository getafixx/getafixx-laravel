<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * getafixx.com has one login and no sign-up page. This creates it, or resets its email, name and password.
 * Whoever is logged in when the password is reset is logged out.
 */
class SetUser extends Command
{
    protected $signature = 'getafixx:user {email} {--name=Owner}';

    protected $description = 'Create the getafixx.com login, or reset its email, name and password';

    public function handle(): int
    {
        $email = $this->argument('email');

        if (Validator::make(['email' => $email], ['email' => 'email'])->fails()) {
            $this->error('That is not an email address.');

            return self::FAILURE;
        }

        $password = $this->secret('Password (at least 12 characters)');

        if (strlen((string) $password) < 12) {
            $this->error('The password needs at least 12 characters.');

            return self::FAILURE;
        }

        $user = User::query()->first() ?? new User;
        $user->fill([
            'name' => $this->option('name'),
            'email' => $email,
            'password' => Hash::make($password),
        ]);
        // A new password ends every login made with the old one: the "remember me" cookie stops
        // working with a new token, stored sessions are deleted, and a session kept anywhere else is
        // logged out on its next request (AuthenticateSession in the admin panel compares the password hash).
        $user->setRememberToken(Str::random(60));
        $user->save();

        $sessions = config('session.table', 'sessions');

        if (Schema::connection(config('session.connection'))->hasTable($sessions)) {
            DB::connection(config('session.connection'))->table($sessions)->where('user_id', $user->id)->delete();
        }

        $this->info($user->wasRecentlyCreated ? "Login created for {$email}." : "Login updated to {$email}.");

        return self::SUCCESS;
    }
}
