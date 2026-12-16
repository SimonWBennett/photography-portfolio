<?php

namespace App\Models;

use App\Data\PermissionBitmap;
use App\Enums\AccessLevel;
use App\Enums\PermissionArea;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property PermissionBitmap $permissions
 * @property bool $suspended
 * @property int $failed_login_attempts
 * @property int $session_version
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['failed_login_attempts', 'session_version', 'permissions', 'password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected $attributes = [
        'permissions' => '00',
        'suspended' => false,
        'failed_login_attempts' => 0,
        'session_version' => 0,
    ];

    /** @return Attribute<PermissionBitmap,PermissionBitmap|string> */
    protected function permissions(): Attribute
    {
        return Attribute::make(
            get: fn (string $value): PermissionBitmap => PermissionBitmap::fromHex($value),
            set: fn (PermissionBitmap|string $value): string => ($value instanceof PermissionBitmap ? $value : PermissionBitmap::fromHex($value))->hex(),
        );
    }

    public function getPermissions(): PermissionBitmap
    {
        return $this->permissions;
    }

    public function getAccessLevel(PermissionArea $area): AccessLevel
    {
        return $this->permissions->level($area);
    }

    public function hasReadAccess(PermissionArea $area): bool
    {
        return $this->permissions->reads($area);
    }

    public function hasFullAccess(PermissionArea $area): bool
    {
        return $this->permissions->manages($area);
    }

    public function hasAnyAdminAccess(): bool
    {
        return $this->permissions->any();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'suspended' => 'boolean',
            'failed_login_attempts' => 'integer',
            'session_version' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
