<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

/* Used only for login (SRS Table 17). Set AUTH_MODEL=App\Models\Admin in .env. */
class Admin extends Authenticatable
{
    protected $table = 'admin';
    protected $primaryKey = 'admin_id';
    public $timestamps = false;
    protected $fillable = ['username', 'password_hash'];
    protected $hidden = ['password_hash'];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    /** Class diagram: Admin.checkPassword() */
    public function checkPassword(string $password): bool
    {
        return Hash::check($password, $this->password_hash);
    }
}
