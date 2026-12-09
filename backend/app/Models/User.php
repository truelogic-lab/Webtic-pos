<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'passcode'];
    protected $hidden = ['password', 'remember_token', 'passcode'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Automatically hash passcode before saving
    public function setPasscodeAttribute($value)
    {
        if ($value && !str_starts_with($value, '$2y$')) {
            $this->attributes['passcode'] = Hash::make($value);
        } else {
            $this->attributes['passcode'] = $value;
        }
    }

    public function orders() { return $this->hasMany(Order::class); }
}
