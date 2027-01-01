<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_login_then_resets_it(): void
    {
        $this->artisan('getafixx:user', ['email' => 'max@example.test'])
            ->expectsQuestion('Password (at least 12 characters)', 'a-long-password-1')
            ->assertSuccessful();

        $this->artisan('getafixx:user', ['email' => 'jill@example.test'])
            ->expectsQuestion('Password (at least 12 characters)', 'a-long-password-2')
            ->assertSuccessful();

        $this->assertSame(1, User::count());
        $user = User::first();
        $this->assertSame('jill@example.test', $user->email);
        $this->assertTrue(Hash::check('a-long-password-2', $user->password));
    }

    public function test_it_refuses_a_short_password(): void
    {
        $this->artisan('getafixx:user', ['email' => 'max@example.test'])
            ->expectsQuestion('Password (at least 12 characters)', 'short')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
