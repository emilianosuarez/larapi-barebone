<?php

namespace Infrastructure\Auth;

use Database\Factories\UserFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Passport\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasRoles;
use Infrastructure\Database\Traits\HasEcosystem;

class User extends Authenticatable
{
    use HasApiTokens;
    use Notifiable;
    use SoftDeletes;
    use HasRoles;
    use HasEcosystem;
    use HasFactory;

    protected static function newFactory(): Factory
    {
        return UserFactory::new();
    }

    const ROLE_SUPER_ADMIN = 'super-admin';

    protected $fillable = [
        'name',
        'email',
        'password',
        'active',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'deleted_at',
    ];

    protected $dates = ['deleted_at'];

    protected $guard_name = 'api';

    public function isActive(): bool
    {
        return (bool) $this->active;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(self::ROLE_SUPER_ADMIN);
    }
}
