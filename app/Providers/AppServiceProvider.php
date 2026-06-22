<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Events\Contracts\EventPresenterInterface;
use App\Domain\Events\Contracts\AttendeeNotifier;
use App\Domain\Events\Contracts\EventAttendeeRepositoryInterface;
use App\Domain\Events\Contracts\EventImageRepositoryInterface;
use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Domain\Events\Contracts\ImageStorage;
use App\Infrastructure\Events\Notifications\LaravelAttendeeNotifier;
use App\Infrastructure\Events\Notifications\Listeners\MarkAttendeeNotified;
use App\Infrastructure\Events\Repositories\EloquentEventAttendeeRepository;
use App\Infrastructure\Events\Repositories\EloquentEventImageRepository;
use App\Infrastructure\Events\Repositories\EloquentEventRepository;
use App\Infrastructure\Events\Services\PayloadEventPresenter;
use App\Infrastructure\Events\Storage\PublicDiskImageStorage;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(EventRepositoryInterface::class, EloquentEventRepository::class);
        $this->app->bind(EventAttendeeRepositoryInterface::class, EloquentEventAttendeeRepository::class);
        $this->app->bind(EventImageRepositoryInterface::class, EloquentEventImageRepository::class);
        $this->app->bind(ImageStorage::class, PublicDiskImageStorage::class);
        $this->app->bind(EventPresenterInterface::class, PayloadEventPresenter::class);
        $this->app->bind(AttendeeNotifier::class, LaravelAttendeeNotifier::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Event::listen(NotificationSent::class, MarkAttendeeNotified::class);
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
