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

    public const GROUP_REVENUE = 'Revenue';

    public const GROUP_COST_OF_SALES = 'Cost of Sales';

    public const GROUP_OPERATING_EXPENSES = 'Operating Expenses';

    public const GROUP_CURRENT_ASSET = 'Current Asset';

    public const GROUP_FIXED_ASSET = 'Fixed Asset';

    public const GROUP_CURRENT_LIABILITY = 'Current Liability';

    public const GROUP_LONG_TERM_LIABILITY = 'Long Term Liability';

    public const GROUP_EQUITY = 'Equity';

    protected $fillable = [
        'code',
        'name',
        'type',
        'normal_balance',
        'parent_id',
        'financial_statement_classification',
        'report_group',
        'cash_flow_classification',
        'description',
        'is_active',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    public function scopePostable(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function reportGroup(): string
    {
        if ($this->report_group) {
            return $this->report_group;
        }

        return match ($this->type) {
            self::TYPE_INCOME => self::GROUP_REVENUE,
            self::TYPE_EXPENSE => self::GROUP_OPERATING_EXPENSES,
            self::TYPE_LIABILITY => self::GROUP_CURRENT_LIABILITY,
            self::TYPE_EQUITY => self::GROUP_EQUITY,
            default => self::GROUP_CURRENT_ASSET,
        };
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
