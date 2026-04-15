<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlockchainTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_hash', 'contract_address', 'function_name',
        'parameters', 'user_id', 'batch_id', 'status',
        'gas_used', 'confirmed_at'
    ];

    protected $casts = [
        'parameters' => 'array',
        'confirmed_at' => 'datetime',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }
}