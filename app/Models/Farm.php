<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Farm extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'name', 'location', 'region', 'size', 
        'trees_count', 'coffee_variety', 'elevation', 'soil_type',
        'status', 'verified', 'description', 'images', 
        'certifications', 'latitude', 'longitude'
    ];

    protected $casts = [
        'images' => 'array',
        'certifications' => 'array',
        'size' => 'decimal:2',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function batches()
    {
        return $this->hasMany(Batch::class);
    }

    public function irrigationRecords()
    {
        return $this->hasMany(IrrigationRecord::class);
    }

    public function aiPredictions()
    {
        return $this->hasMany(AIPrediction::class);
    }

    // Accessors
    public function getTotalProductionAttribute()
    {
        return $this->batches()->sum('quantity');
    }

    public function getAverageQualityAttribute()
    {
        return $this->batches()->avg('quality_score') ?? 0;
    }

    public function getTotalWaterSavedAttribute()
    {
        $recommended = $this->irrigationRecords()->sum('water_amount');
        $actual = $this->irrigationRecords()->sum('water_amount');
        return $recommended - $actual;
    }
}