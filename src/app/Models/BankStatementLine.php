<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankStatementLine extends Model
{
    protected $fillable = [
        'bank_account_id',
        'date',
        'amount',
        'reference',
        'description',
        'hash',
        'bank_ref',
        'matched_transaction_id',
        'reconciled',
        'imported_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
            'reconciled' => 'boolean',
            'imported_at' => 'datetime',
        ];
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function matchedTransaction(): BelongsTo
    {
        return $this->belongsTo(BankTransaction::class, 'matched_transaction_id');
    }

    public function direction(): string
    {
        return (float) $this->amount >= 0
            ? BankTransaction::DIRECTION_RECEIPT
            : BankTransaction::DIRECTION_PAYMENT;
    }

    public function absoluteAmount(): string
    {
        $amount = (string) $this->amount;

        return bccomp($amount, '0.00', 2) < 0
            ? bcmul($amount, '-1', 2)
            : $amount;
    }
}
