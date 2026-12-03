<?php

namespace App\Providers;

use App\Support\Audit\AuditTrail;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        // Audit history of staff sign-ins (MVP 16, R56). Passwords are never recorded.
        Event::listen(Login::class, fn (Login $e) => AuditTrail::record('login', $e->user, null, null, $e->user->getAuthIdentifier()));
        Event::listen(Logout::class, function (Logout $e) {
            if ($e->user) {
                AuditTrail::record('logout', $e->user, null, null, $e->user->getAuthIdentifier());
            }
        });
        Event::listen(Failed::class, fn (Failed $e) => AuditTrail::record(
            'login_failed',
            $e->user ?: ['User', null, null],
            null,
            ['email' => mb_substr((string) ($e->credentials['email'] ?? ''), 0, 150)],
            null,
        ));
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     *
     * @return bool
     */
    public function shouldDiscoverEvents()
    {
        return false;
    }
}
