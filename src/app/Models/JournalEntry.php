<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class JournalEntry extends Model
{
    use HasFactory;

    public const KIND_POSTING = 'posting';

    public const KIND_REVERSAL = 'reversal';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_POSTED = 'posted';

    protected $fillable = [
        'date',
        'description',
        'reference',
        'source_type',
        'source_id',
        'kind',
        'status',
        'posted_at',
        'created_by',
        'approved_by',
        'reverses_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'posted_at' => 'datetime',
        ];
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_id');
    }

    public function reversedBy(): HasMany
    {
        return $this->hasMany(self::class, 'reverses_id');
    }

    public function scopePosted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_POSTED);
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeForPeriod(Builder $query, Period|int $period): Builder
    {
        $period = $period instanceof Period ? $period : Period::findOrFail($period);

        return $query
            ->whereDate('date', '>=', $period->start->toDateString())
            ->whereDate('date', '<=', $period->end->toDateString());
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_POSTED;
    }

    public function isReversal(): bool
    {
        return $this->kind === self::KIND_REVERSAL;
    }

    public function totalDebit(): string
    {
        return number_format((float) $this->lines->sum('debit'), 2, '.', '');
    }

    public function totalCredit(): string
    {
        return number_format((float) $this->lines->sum('credit'), 2, '.', '');
    }
}
