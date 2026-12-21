<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

final class User extends Authenticatable
{
    use HasApiTokens;
    use HasUuids;
    use Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_platform_staff' => false,
        'email_verified_at' => null,
        'totp_confirmed_at' => null,
    ];

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'password',
        'email_verified_at',
        'last_login_at',
        'last_login_ip',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
        'totp_secret_encrypted',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_platform_staff' => 'boolean',
            'email_verified_at' => 'datetime',
            'totp_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }
}
