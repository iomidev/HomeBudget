<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
    }

    /**
     * Grant the global system admin every ability, before any policy runs.
     *
     * Returning null for everyone else lets the policies decide. Deleting a
     * category is left to CategoryPolicy for admins too: a category with
     * subcategories or transactions must be archived, which the database
     * enforces anyway (transactions.category_id restricts deletion).
     */
    protected function configureAuthorization(): void
    {
        Gate::before(function (User $user, string $ability, array $arguments): ?bool {
            if ($user->role !== UserRole::Admin) {
                return null;
            }

            if ($ability === 'delete' && ($arguments[0] ?? null) instanceof Category) {
                return null;
            }

            return true;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
