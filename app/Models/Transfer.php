<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHousehold;
use Carbon\CarbonImmutable;
use Database\Factories\TransferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money moved from one member of a household to another, in positive cents.
 * Transfers have no category and never count as income or spending.
 *
 * @property int $id
 * @property int $from_user_id
 * @property int $to_user_id
 * @property int $amount positive cents
 * @property CarbonImmutable $date
 * @property string|null $description
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $sender
 * @property-read User $receiver
 * @property-read User|null $creator
 */
#[Fillable(['from_user_id', 'to_user_id', 'amount', 'date', 'description'])]
class Transfer extends Model
{
    /** @use HasFactory<TransferFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'integer',
        ];
    }

    /**
     * Get the member who sent the money.
     *
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /**
     * Get the member who received the money.
     *
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    /**
     * Get the user who entered the transfer.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Limit the query to transfers dated within the month of $month.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function inMonth(Builder $query, CarbonImmutable $month): void
    {
        $query->whereBetween($this->qualifyColumn('date'), [
            $month->startOfMonth()->toDateString(),
            $month->endOfMonth()->toDateString(),
        ]);
    }

    /**
     * Limit the query to transfers the member sent or received; null means
     * everyone.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function involving(Builder $query, ?int $userId): void
    {
        $query->when($userId !== null, fn (Builder $query) => $query->where(fn (Builder $query) => $query
            ->where($this->qualifyColumn('from_user_id'), $userId)
            ->orWhere($this->qualifyColumn('to_user_id'), $userId)));
    }
}
