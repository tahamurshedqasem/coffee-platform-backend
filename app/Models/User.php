<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 
        'avatar', 'status', 'wallet_address'
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    // Relationships
    public function farms()
    {
        return $this->hasMany(Farm::class);
    }

    public function irrigationRecords()
    {
        return $this->hasMany(IrrigationRecord::class);
    }

    public function blockchainTransactions()
    {
        return $this->hasMany(BlockchainTransaction::class);
    }

    // Scopes
    public function scopeFarmers($query)
    {
        return $query->where('role', 'farmer');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // Accessors
    public function getIsFarmerAttribute()
    {
        return $this->role === 'farmer';
    }

    public function getIsAdminAttribute()
    {
        return $this->role === 'admin';
    }
}