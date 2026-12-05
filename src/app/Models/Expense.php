<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Expense extends Model
{
    protected $fillable = [
        'reference',
        'date',
        'vendor',
        'category_account_id',
        'payment_account_id',
        'net',
        'tax',
        'gross',
        'tax_recoverable',
        'description',
        'journal_entry_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'net' => 'decimal:2',
            'tax' => 'decimal:2',
            'gross' => 'decimal:2',
            'tax_recoverable' => 'boolean',
        ];
    }

    public function categoryAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'category_account_id');
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'payment_account_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function journalEntries(): MorphMany
    {
        return $this->morphMany(JournalEntry::class, 'source');
    }
}
