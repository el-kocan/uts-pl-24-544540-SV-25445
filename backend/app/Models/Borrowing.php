<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Borrowing extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipment_id',
        'user_id',
        'borrower_name',
        'borrower_identifier',
        'quantity',
        'status',
        'borrowed_at',
        'returned_at',
        'notes',
    ];

    protected $casts = [
        'equipment_id' => 'integer',
        'user_id' => 'integer',
        'quantity' => 'integer',
        'borrowed_at' => 'datetime',
        'returned_at' => 'datetime',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
