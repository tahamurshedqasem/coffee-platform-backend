<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IrrigationRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'farm_id', 'user_id', 'water_amount', 'duration', 
        'soil_moisture', 'temperature', 'humidity', 
        'recommendation_id', 'ai_confidence', 
        'blockchain_hash', 'blockchain_recorded', 'applied_at'
    ];

    protected $casts = [
        'applied_at' => 'datetime',
        'water_amount' => 'decimal:2',
        'soil_moisture' => 'decimal:2',
        'temperature' => 'decimal:2',
        'humidity' => 'decimal:2',
    ];

    // Relationships
    public function farm()
    {
        return $this->belongsTo(Farm::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}