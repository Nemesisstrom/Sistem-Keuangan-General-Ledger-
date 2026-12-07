<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use Notifiable;

    public const ROLES = [
        'superadmin',
        'kepala_cabang',
        'akuntan',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'base_salary',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
            'base_salary'       => 'decimal:2',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function assignSystemRole(string $role): static
    {
        if (! in_array($role, self::ROLES, true)) {
            throw new \InvalidArgumentException("Role [{$role}] tidak valid.");
        }

        $this->forceFill(['role' => $role])->save();
        $this->syncRoles([$role]);

        return $this;
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin' || $this->hasRole('superadmin');
    }

    public function isKepalaCabang(): bool
    {
        return $this->role === 'kepala_cabang' || $this->hasRole('kepala_cabang');
    }

    public function isAkuntan(): bool
    {
        return $this->role === 'akuntan' || $this->hasRole('akuntan');
    }
}
