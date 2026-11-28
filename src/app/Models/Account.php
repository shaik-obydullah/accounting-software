<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use HasFactory;

    public const TYPE_ASSET = 'Asset';

    public const TYPE_LIABILITY = 'Liability';

    public const TYPE_EQUITY = 'Equity';

    public const TYPE_INCOME = 'Income';

    public const TYPE_EXPENSE = 'Expense';

    public const TYPES = [
        self::TYPE_ASSET,
        self::TYPE_LIABILITY,
        self::TYPE_EQUITY,
        self::TYPE_INCOME,
        self::TYPE_EXPENSE,
    ];

    public const NORMAL_DEBIT = 'Debit';

    public const NORMAL_CREDIT = 'Credit';

    public const CLASSIFICATION_BALANCE_SHEET = 'Balance Sheet';

    public const CLASSIFICATION_INCOME_STATEMENT = 'Income Statement';

    protected $fillable = [
        'code',
        'name',
        'type',
        'normal_balance',
        'parent_id',
        'financial_statement_classification',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function normalBalanceForType(string $type): string
    {
        return in_array($type, [self::TYPE_ASSET, self::TYPE_EXPENSE], true)
            ? self::NORMAL_DEBIT
            : self::NORMAL_CREDIT;
    }

    public static function classificationForType(string $type): string
    {
        return in_array($type, [self::TYPE_INCOME, self::TYPE_EXPENSE], true)
            ? self::CLASSIFICATION_INCOME_STATEMENT
            : self::CLASSIFICATION_BALANCE_SHEET;
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function hasPostedActivity(): bool
    {
        return $this->journalLines()->exists();
    }
}
