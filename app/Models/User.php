<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Login account (users table in database/sql/schema.mysql.sql). Only used for authentication and
 * Sanctum access tokens; every other table is read through the query builder in services.
 */
class User extends Authenticatable
{
    use HasApiTokens;

    public $timestamps = false;

    protected $hidden = ['password_hash'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    /** The schema has no remember-token column (stateless API). */
    public function getRememberTokenName(): string
    {
        return '';
    }
}
