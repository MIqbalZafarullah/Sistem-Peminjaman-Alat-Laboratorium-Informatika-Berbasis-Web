<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_RETURNED = 'returned';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'equipment_id',
        'quantity',
        'start_date',
        'end_date',
        'status',
        'purpose',
        'returned_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'integer',
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'returned_at' => 'datetime',
    ];

    /**
     * Computed attributes appended to array/JSON serialization.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'is_overdue',
        'overdue_days',
    ];

    /**
     * Get the borrower who owns this loan.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the equipment borrowed in this loan.
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    /**
     * Scope queries to approved loans that occupy stock.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * Scope queries to loans whose date range overlaps [startDate, endDate].
     */
    public function scopeOverlapping(Builder $query, string $startDate, string $endDate): Builder
    {
        return $query->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate);
    }

    /**
     * Scope queries to loans occupying stock during [startDate, endDate],
     * including unreturned overdue loans whose physical units are still out today.
     */
    public function scopeOccupyingWindow(Builder $query, string $startDate, string $endDate): Builder
    {
        $reqStart = Carbon::parse($startDate)->toDateString();
        $reqEnd = Carbon::parse($endDate)->toDateString();
        $today = now()->toDateString();

        return $query->whereDate('start_date', '<=', $reqEnd)
            ->where(function (Builder $subQuery) use ($reqStart, $today) {
                $subQuery->whereDate('end_date', '>=', $reqStart);

                if ($reqStart <= $today) {
                    $subQuery->orWhere(function (Builder $overdueQuery) use ($today) {
                        $overdueQuery->whereNull('returned_at')
                            ->whereDate('end_date', '<', $today);
                    });
                }
            });
    }

    /**
     * Scope queries to approved loans that have passed end_date and are not yet returned.
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED)
            ->whereNull('returned_at')
            ->whereDate('end_date', '<', now()->toDateString());
    }

    /**
     * Determine whether this loan is currently overdue.
     */
    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_APPROVED
            && $this->returned_at === null
            && $this->end_date !== null
            && $this->end_date->copy()->startOfDay()->lt(now()->startOfDay());
    }

    /**
     * Accessor for computed overdue flag without altering the primary status enum.
     */
    public function getIsOverdueAttribute(): bool
    {
        return $this->isOverdue();
    }

    /**
     * Accessor for the number of days this loan is overdue (0 if not overdue).
     */
    public function getOverdueDaysAttribute(): int
    {
        if (! $this->isOverdue()) {
            return 0;
        }

        return (int) $this->end_date->copy()->startOfDay()->diffInDays(now()->startOfDay());
    }
}
