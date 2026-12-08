<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'phone', 'wa_optin', 'must_change_password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'wa_optin' => 'boolean', 'must_change_password' => 'boolean'];
    }

    public function garage() { return $this->hasMany(GarageVehicle::class); }
    public function bookings() { return $this->hasMany(ServiceBooking::class); }
    public function prospects() { return $this->hasMany(Prospect::class); }
}
