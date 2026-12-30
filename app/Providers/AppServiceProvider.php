<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(8)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('forgot-password', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('tracking', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        RateLimiter::for('quote', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        RateLimiter::for('chat', fn (Request $request) => Limit::perMinute(30)->by(($request->user()?->id ?? 'guest').'|'.$request->ip()));

        RateLimiter::for('payment', fn (Request $request) => Limit::perMinute(10)->by(($request->user()?->id ?? 'guest').'|'.$request->ip()));

        RateLimiter::for('delivery-code', fn (Request $request) => Limit::perMinute(10)->by(($request->user()?->id ?? 'guest').'|'.$request->ip()));

        RateLimiter::for('verify-code', fn (Request $request) => Limit::perMinute(10)->by(($request->user()?->id ?? 'guest').'|'.$request->ip()));

        View::composer('layouts.app', function ($view) {
            $unread = 0;
            if (auth()->check()) {
                $unread = auth()->user()->alerts()
                    ->where('show_in_app', true)
                    ->whereNull('read_at')
                    ->count();
            }
            $view->with('navUnread', $unread);
        });
    }
}
