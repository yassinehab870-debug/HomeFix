<?php

declare(strict_types=1);

use App\Core\Container;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Core\Config;
use App\Events\DomainEvent;
use App\Events\EventDispatcher;
use App\Factories\AdminFactory;
use App\Factories\CustomerFactory;
use App\Factories\TechnicianFactory;
use App\Listeners\NotifyPartiesListener;
use App\Listeners\WriteAuditLogListener;
use App\Repositories\AuditLogRepository;
use App\Repositories\AuditLogRepositoryInterface;
use App\Repositories\CategoryRepository;
use App\Repositories\CategoryRepositoryInterface;
use App\Repositories\LoginAttemptRepository;
use App\Repositories\LoginAttemptRepositoryInterface;
use App\Repositories\MenuRepository;
use App\Repositories\MenuRepositoryInterface;
use App\Repositories\NotificationRepository;
use App\Repositories\NotificationRepositoryInterface;
use App\Repositories\OfferRepository;
use App\Repositories\OfferRepositoryInterface;
use App\Repositories\ReviewRepository;
use App\Repositories\ReviewRepositoryInterface;
use App\Repositories\ServiceRequestRepository;
use App\Repositories\ServiceRequestRepositoryInterface;
use App\Repositories\UserRepository;
use App\Repositories\UserRepositoryInterface;
use App\Services\AuthService;
use App\Services\DashboardComposer;
use App\Services\UploadService;
use App\Services\UserService;
use App\Sorting\OfferSorter;
use App\Support\ClockInterface;
use App\Support\SystemClock;

/*
 * Service wiring for the DI container. Concrete classes not listed here are autowired.
 * Interfaces are bound to their PDO implementations; tests bind fakes instead.
 */
return static function (Container $c): void {
    // Core
    $c->singleton(Session::class, static fn (): Session => new Session());
    $c->singleton(Csrf::class, static fn (Container $c): Csrf => new Csrf($c->get(Session::class)));
    $c->singleton(Router::class, static fn (): Router => new Router());
    $c->singleton(Database::class, static fn (): Database => Database::getInstance());
    $c->singleton(View::class, static function (Container $c): View {
        $view = new View(BASE_PATH . '/app/Views');
        // Every dashboard page gets the signed-in user, their menu and notifications.
        $view->composer('layouts/dashboard', static fn (): array => $c->get(DashboardComposer::class)->compose());
        return $view;
    });
    $c->singleton(ClockInterface::class, static fn (): ClockInterface => new SystemClock());

    // Repositories
    $c->singleton(UserRepositoryInterface::class, static fn (Container $c) => $c->get(UserRepository::class));
    $c->singleton(
        LoginAttemptRepositoryInterface::class,
        static fn (Container $c) => $c->get(LoginAttemptRepository::class)
    );
    $c->singleton(CategoryRepositoryInterface::class, static fn (Container $c) => $c->get(CategoryRepository::class));
    $c->singleton(MenuRepositoryInterface::class, static fn (Container $c) => $c->get(MenuRepository::class));
    $c->singleton(
        NotificationRepositoryInterface::class,
        static fn (Container $c) => $c->get(NotificationRepository::class)
    );
    $c->singleton(
        ServiceRequestRepositoryInterface::class,
        static fn (Container $c) => $c->get(ServiceRequestRepository::class)
    );
    $c->singleton(OfferRepositoryInterface::class, static fn (Container $c) => $c->get(OfferRepository::class));
    $c->singleton(ReviewRepositoryInterface::class, static fn (Container $c) => $c->get(ReviewRepository::class));
    $c->singleton(AuditLogRepositoryInterface::class, static fn (Container $c) => $c->get(AuditLogRepository::class));

    // Services with configuration
    $c->singleton(UploadService::class, static fn (): UploadService => new UploadService(BASE_PATH . '/uploads/requests'));
    $c->singleton(UserService::class, static fn (Container $c): UserService => new UserService(
        $c->get(UserRepositoryInterface::class),
        $c->get(CategoryRepositoryInterface::class),
        $c->get(CustomerFactory::class),
        $c->get(TechnicianFactory::class),
        $c->get(AdminFactory::class),
        $c->get(EventDispatcher::class),
        new UploadService(BASE_PATH . '/uploads/technician-ids')
    ));
    $c->singleton(OfferSorter::class, static fn (): OfferSorter => new OfferSorter());

    // Observer pattern (D22): services dispatch domain events, listeners notify and audit.
    // A failing listener is logged and never undoes the action that already happened.
    $c->singleton(EventDispatcher::class, static function (Container $c): EventDispatcher {
        $events = new EventDispatcher(static function (Throwable $e, DomainEvent $event): void {
            @file_put_contents(
                (string) Config::get('app.log_file', BASE_PATH . '/storage/logs/app.log'),
                sprintf("[%s] Listener failed on %s: %s: %s\n", date('Y-m-d H:i:s'), $event->name(), get_class($e), $e->getMessage()),
                FILE_APPEND
            );
        });
        $events->listen(DomainEvent::class, $c->get(WriteAuditLogListener::class));
        $events->listen(DomainEvent::class, $c->get(NotifyPartiesListener::class));
        return $events;
    });

    // Services that hold per-request state
    $c->singleton(AuthService::class, static fn (Container $c): AuthService => new AuthService(
        $c->get(UserRepositoryInterface::class),
        $c->get(LoginAttemptRepositoryInterface::class),
        $c->get(Session::class),
        $c->get(Csrf::class),
        $c->get(ClockInterface::class)
    ));
};
