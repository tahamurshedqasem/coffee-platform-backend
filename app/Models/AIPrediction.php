<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AIPrediction extends Model
{
    use HasFactory;

    protected $table = 'ai_predictions';

    protected $fillable = [
        'farm_id',
        'prediction_type',
        'input_data',
        'output_data',
        'confidence',
        'model_version',
        'applied',
        'applied_at',
        'feedback_score'
    ];

    protected $casts = [
        'input_data' => 'array',
        'output_data' => 'array',
        'confidence' => 'decimal:2',
        'applied' => 'boolean',
        'applied_at' => 'datetime',
        'feedback_score' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function farm()
    {
        return $this->belongsTo(Farm::class);
    }

    // Scopes
    public function scopeIrrigation($query)
    {
        return $query->where('prediction_type', 'irrigation');
    }

    public function scopeQuality($query)
    {
        return $query->where('prediction_type', 'quality');
    }

    public function scopeYield($query)
    {
        return $query->where('prediction_type', 'yield');
    }

    public function scopeNotApplied($query)
    {
        return $query->where('applied', false);
    }

    public function scopeHighConfidence($query, $threshold = 80)
    {
        return $query->where('confidence', '>=', $threshold);
    }

    // Accessors
    public function getConfidenceLevelAttribute()
    {
        if ($this->confidence >= 90) return 'High';
        if ($this->confidence >= 70) return 'Medium';
        return 'Low';
    }

    public function getIsHighConfidenceAttribute()
    {
        return $this->confidence >= 80;
    }

    // Methods
    public function markAsApplied()
    {
        $this->update([
            'applied' => true,
            'applied_at' => now()
        ]);
    }

    public function addFeedback($score)
    {
        $this->update([
            'feedback_score' => $score
        ]);
    }
}