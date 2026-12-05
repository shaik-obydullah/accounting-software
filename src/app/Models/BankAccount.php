<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankAccount extends Model
{
    public const TYPE_BANK = 'bank';

    public const TYPE_CASH = 'cash';

    public const TYPE_CREDIT_CARD = 'credit_card';

    public const TYPE_LOAN = 'loan';

    public const TYPE_CLEARING = 'clearing';

    public const TYPES = [
        self::TYPE_BANK,
        self::TYPE_CASH,
        self::TYPE_CREDIT_CARD,
        self::TYPE_LOAN,
        self::TYPE_CLEARING,
    ];

    protected $fillable = ['name', 'account_id', 'type', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }

    public function statementLines(): HasMany
    {
        return $this->hasMany(BankStatementLine::class);
    }
}
