<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHousehold;
use Carbon\CarbonImmutable;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member's own appointment. Every member of the household may see it; only
 * its user may change or delete it (AppointmentPolicy).
 *
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property CarbonImmutable $starts_at in the app timezone; 00:00 for an all-day appointment
 * @property CarbonImmutable|null $ends_at
 * @property bool $all_day
 * @property string|null $location
 * @property string|null $notes
 * @property CarbonImmutable|null $reminder_sent_at when the 24-hour reminder was emailed; not fillable
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
#[Fillable(['title', 'starts_at', 'ends_at', 'all_day', 'location', 'notes'])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'all_day' => 'boolean',
            'reminder_sent_at' => 'datetime',
        ];
    }

    /**
     * Get the member whose appointment it is.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Limit the query to appointments starting within the month of $month.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function inMonth(Builder $query, CarbonImmutable $month): void
    {
        $query->whereBetween($this->qualifyColumn('starts_at'), [
            $month->startOfMonth(),
            $month->endOfMonth(),
        ]);
    }

    /**
     * Limit the query to one member's appointments; null means everyone.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function forMember(Builder $query, ?int $userId): void
    {
        $query->when($userId !== null, fn (Builder $query) => $query->where($this->qualifyColumn('user_id'), $userId));
    }

    /**
     * Limit the query to appointments starting on the day of $from or within
     * the following $days days, so today's earlier appointments stay listed.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query, CarbonImmutable $from, int $days): void
    {
        $query->whereBetween($this->qualifyColumn('starts_at'), [
            $from->startOfDay(),
            $from->addDays($days)->endOfDay(),
        ]);
    }

    /**
     * Limit the query to appointments that start within 24 hours after $now,
     * have not started yet and whose reminder has not been sent.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function dueForReminder(Builder $query, CarbonImmutable $now): void
    {
        $query->whereNull($this->qualifyColumn('reminder_sent_at'))
            ->where($this->qualifyColumn('starts_at'), '>', $now)
            ->where($this->qualifyColumn('starts_at'), '<=', $now->addDay());
    }
}
