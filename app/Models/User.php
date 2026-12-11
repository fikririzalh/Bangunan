<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_PEMILIK = 'pemilik';

    public const ROLE_KASIR = 'kasir';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */

    //
    protected $fillable = [
        'name',
        'email',
        'password',
        'photo',
        'phone',
        'address',
    ];

    /**
     * Peran bawaan untuk akun baru: hak akses paling kecil.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => self::ROLE_KASIR,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isPemilik(): bool
    {
        return $this->role === self::ROLE_PEMILIK;
    }
}
