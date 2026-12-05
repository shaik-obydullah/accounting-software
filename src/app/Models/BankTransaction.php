<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BankTransaction extends Model
{
    public const DIRECTION_RECEIPT = 'receipt';

    public const DIRECTION_PAYMENT = 'payment';

    protected $fillable = [
        'bank_account_id',
        'date',
        'direction',
        'amount',
        'contra_account_id',
        'reference',
        'description',
        'journal_entry_id',
        'reconciled',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
            'reconciled' => 'boolean',
        ];
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function contraAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'contra_account_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function journalEntries(): MorphMany
    {
        return $this->morphMany(JournalEntry::class, 'source');
    }

    public function signedAmount(): string
    {
        return $this->direction === self::DIRECTION_RECEIPT
            ? (string) $this->amount
            : bcmul((string) $this->amount, '-1', 2);
    }
}
