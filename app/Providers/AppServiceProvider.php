<?php

namespace App\Providers;
use App\Models\User;
use App\Services\CartMergeService;
use App\Services\OrderLinkingService;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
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
        View::composer('components.auth-modals', fn ($v) => $v->with(
            'riteOptions', \App\Models\Rite::orderBy('name')->get()
        ));

        // Use KaiAdmin/Bootstrap 5 pagination exclusively for Admin views without altering customer/seller pagination
        View::composer('admin.*', function () {
            Paginator::defaultView('pagination.admin');
            Paginator::defaultSimpleView('pagination::simple-bootstrap-5');
        });
        View::composer(['catalog.*', 'seller.*'], function () {
            Paginator::defaultView('pagination::tailwind');
            Paginator::defaultSimpleView('pagination::simple-tailwind');
        });

        // Merge guest session cart & link verified guest orders on web login/registration
        Event::listen(Login::class, function (Login $event) {
            if ($event->guard === 'web' && $event->user instanceof User) {
                app(CartMergeService::class)->mergeSessionToUser($event->user);
                app(OrderLinkingService::class)->linkGuestOrdersToUser($event->user);
            }
        });

        // Clear session cart on web logout so another user/guest never sees the previous user's cart
        Event::listen(Logout::class, function (Logout $event) {
            if ($event->guard === 'web') {
                session()->forget(['cart', 'buy_now_item']);
            }
        });
    }
}
