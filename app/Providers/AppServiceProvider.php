<?php

namespace App\Providers;

use App\Models\EmailLog;
use App\Models\Slide;
use App\Support\MailConfig;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Database\QueryException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $helpers = base_path('app/helpers.php');
        if (file_exists($helpers)) {
            require_once $helpers;
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Page numbers use Bootstrap (the default is Tailwind, whose arrows show huge without it).
        Paginator::useBootstrapFive();

        // SMTP settings saved under Email Settings replace the .env mailer.
        $this->app->afterResolving('mail.manager', fn () => MailConfig::apply());

        // Keep a record of every email the site sends (Email → Sent log).
        Event::listen(MessageSent::class, function (MessageSent $event) {
            $email = $event->sent->getOriginalMessage();
            if (! $email instanceof \Symfony\Component\Mime\Email) {
                return;
            }
            $to = array_map(fn ($a) => $a->getAddress(), array_merge($email->getTo(), $email->getCc(), $email->getBcc()));
            $class = $event->data['__laravel_mailable'] ?? null;
            $source = $event->data['logSource'] ?? $event->data['kind'] ?? ($class ? \Illuminate\Support\Str::snake(class_basename($class)) : null);
            EmailLog::record($to, $email->getSubject(), 'sent', $source);
        });

        RateLimiter::for('admin-login', function (Request $request) {
            $email = (string) $request->input('email');
            return Limit::perMinutes(15, 3)->by($request->ip() . '|' . strtolower($email));
        });

        RateLimiter::for('membership-submit', function (Request $request) {
            // A person sends this once; a few retries after errors are fine.
            return [Limit::perMinutes(10, 6)->by('m10:' . $request->ip()), Limit::perDay(20)->by('day:' . $request->ip())];
        });

        // Public lookups (membership verification, RSVP replies): enough for a
        // person, too few to enumerate membership numbers.
        RateLimiter::for('public-lookup', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        // Share slideshow data with the hero and about layout partials
        View::composer(['layouts.hero', 'layouts.about'], function ($view) {
            try {
                if (! Schema::hasTable('slides')) {
                    $view->with(['heroSlides' => collect(), 'aboutSlides' => collect()]);
                    return;
                }
            } catch (QueryException $e) {
                $view->with(['heroSlides' => collect(), 'aboutSlides' => collect()]);
                return;
            }

            $view->with([
                'heroSlides'  => Slide::active()->where('location', 'hero')->orderBy('sort_order')->get(),
                'aboutSlides' => Slide::active()->where('location', 'about')->orderBy('sort_order')->get(),
            ]);
        });
    }
}
