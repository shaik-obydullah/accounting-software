<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CashbookTransaction extends Model
{
    use HasFactory;

    public const DIRECTION_RECEIPT = 'receipt';

    public const DIRECTION_PAYMENT = 'payment';

    public const DIRECTIONS = [
        self::DIRECTION_RECEIPT,
        self::DIRECTION_PAYMENT,
    ];

    protected $fillable = [
        'date',
        'number',
        'direction',
        'cash_account_id',
        'counter_account_id',
        'amount',
        'description',
        'created_by',
        'voided_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'cash_account_id');
    }

    public function counterAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'counter_account_id');
    }

    public function journalEntries(): MorphMany
    {
        return $this->morphMany(JournalEntry::class, 'source');
    }

    public function scopeNotVoided(Builder $query): Builder
    {
        return $query->whereNull('voided_at');
    }
}
