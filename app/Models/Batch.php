<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    use HasFactory;

    protected $fillable = [
        'farm_id', 'name', 'quantity', 'quality_score', 
        'process_method', 'harvest_date', 'notes', 
        'tasting_notes', 'roast_level', 'blockchain_hash', 
        'qr_code', 'blockchain_verified', 'status'
    ];

    protected $casts = [
        'tasting_notes' => 'array',
        'harvest_date' => 'date',
        'quantity' => 'decimal:2',
        'quality_score' => 'decimal:2',
    ];

    // Relationships
    public function farm()
    {
        return $this->belongsTo(Farm::class);
    }

    public function blockchainTransaction()
    {
        return $this->hasOne(BlockchainTransaction::class);
    }

    // Accessors
    public function getQualityLabelAttribute()
    {
        if ($this->quality_score >= 90) return 'Premium';
        if ($this->quality_score >= 80) return 'Specialty';
        if ($this->quality_score >= 70) return 'Standard';
        return 'Commercial';
    }
}