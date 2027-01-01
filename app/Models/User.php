<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * getafixx.com has one login, the owner's, made with `php artisan getafixx:user`. There is no sign-up page.
 */
class User extends Authenticatable implements FilamentUser
{
    use HasFactory;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    /** Only the first (and only) user may enter the admin panel. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is(static::query()->oldest('id')->first());
    }

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
