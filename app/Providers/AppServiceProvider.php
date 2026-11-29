<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Pengaturan;
use Illuminate\Pagination\Paginator;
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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Gunakan pagination numbered (1, 2, 3 dst) Tailwind di seluruh aplikasi
        Paginator::useTailwind();
        Paginator::defaultView('vendor.pagination.tailwind');
        Paginator::defaultSimpleView('vendor.pagination.tailwind');

        // Share clinic profile globally with all views
        View::composer('*', function ($view): void {
            try {
                if (Schema::hasTable('pengaturan')) {
                    $view->with('pengaturanKlinik', Pengaturan::first());
                    return;
                }
            } catch (\Throwable) {
                // Table might not exist yet during migrations
            }
            $view->with('pengaturanKlinik', null);
        });
    }
}
