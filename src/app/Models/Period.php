<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Period extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_SOFT_CLOSED = 'soft_closed';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_LOCKED = 'locked';

    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_SOFT_CLOSED,
        self::STATUS_CLOSED,
        self::STATUS_LOCKED,
    ];

    protected $fillable = ['start', 'end', 'status', 'closed_at', 'closed_by'];

    protected function casts(): array
    {
        return [
            'start' => 'date',
            'end' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isLocked(): bool
    {
        return in_array($this->status, [self::STATUS_CLOSED, self::STATUS_LOCKED], true);
    }

    public static function forDate(CarbonInterface|string $date): self
    {
        $date = $date instanceof CarbonInterface ? $date : \Illuminate\Support\Carbon::parse($date);
        $start = $date->copy()->startOfMonth()->toDateString();
        $end = $date->copy()->endOfMonth()->toDateString();

        $period = static::query()
            ->whereDate('start', $start)
            ->whereDate('end', $end)
            ->first();

        return $period ?? static::create([
            'start' => $start,
            'end' => $end,
            'status' => self::STATUS_OPEN,
        ]);
    }

    public function label(): string
    {
        return $this->start->format('M Y');
    }
}
