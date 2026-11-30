<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHousehold;
use Carbon\CarbonImmutable;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single income or expense of a household, in signed cents.
 *
 * @property int $id
 * @property int $user_id
 * @property int $category_id
 * @property CarbonImmutable $date
 * @property int $amount negative = money out, positive = money in
 * @property string|null $description
 * @property CarbonImmutable|null $flagged_at set while the transaction is flagged, which prevents deleting it
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read Category $category
 * @property-read User|null $creator
 */
#[Fillable(['user_id', 'category_id', 'date', 'amount', 'description'])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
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
            'flagged_at' => 'datetime',
        ];
    }

    /**
     * Get the member whose money this is.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the category of the transaction.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the user who entered the transaction.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Limit the query to transactions dated within the month of $month.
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
     * Limit the query to the given member's transactions; null means everyone.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function forMember(Builder $query, ?int $userId): void
    {
        $query->when($userId !== null, fn (Builder $query) => $query->where($this->qualifyColumn('user_id'), $userId));
    }

    /**
     * Limit the query to a category and, for a main category, its
     * subcategories; null means every category.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function inCategory(Builder $query, ?int $categoryId): void
    {
        $query->when($categoryId !== null, fn (Builder $query) => $query->whereIn(
            $this->qualifyColumn('category_id'),
            Category::query()->select('id')->whereKey($categoryId)->orWhere('parent_id', $categoryId),
        ));
    }
}
