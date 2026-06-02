<?php

namespace App\Providers;

use App\Models\Bread;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        require_once app_path('helpers.php');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole('super_admin') ? true : null;
        });

        View::composer('layouts.admin', function (\Illuminate\View\View $view): void {
            $breads = Schema::hasTable('breads')
                ? Bread::orderBy('order')->orderBy('name')->get()
                : collect();

            $view->with('breads', $breads->filter(
                fn (Bread $bread) => ! $bread->isPermissioned()
                    || auth()->user()?->can($bread->permission('browse')),
            )->values());
        });
    }
}
