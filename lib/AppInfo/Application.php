<?php

namespace OCA\X2Mail\AppInfo;

use OCA\X2Mail\ContextChat\DbIndexStore;
use OCA\X2Mail\ContextChat\IndexStore;
use OCA\X2Mail\ContextChat\MailProvider;
use OCA\X2Mail\Dashboard\UnreadMailWidget;
use OCA\X2Mail\Listeners\ImpersonateListener;
use OCA\X2Mail\Listeners\LoginBridgeListener;
use OCA\X2Mail\Listeners\LogoutListener;
use OCA\X2Mail\Listeners\OidcEmailClaimListener;
use OCA\X2Mail\Listeners\TokenBridgeListener;
use OCA\X2Mail\Listeners\UserDeletedListener;
use OCA\X2Mail\Middleware\TokenRefreshMiddleware;
use OCA\X2Mail\Search\Provider;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\ContextChat\Events\ContentProviderRegisterEvent;
use OCA\X2Mail\Util\NavigationTitle;
use OCP\IAppConfig;
use OCP\IConfig;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\User\Events\BeforeUserLoggedOutEvent;
use OCP\User\Events\UserDeletedEvent;
use OCP\User\Events\UserLoggedInEvent;

class Application extends App implements IBootstrap
{
    public const APP_ID = 'x2mail';

    /** @param array<string, mixed> $urlParams */
    public function __construct(array $urlParams = [])
    {
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void
    {
        // NC 28+: Controllers use autowiring — no manual registerService needed.
        // The DI container resolves constructor dependencies automatically.

        $context->registerSearchProvider(Provider::class);

        // user_oidc TokenObtainedEvent — use string class name to avoid autoload interference
        $context->registerEventListener(
            'OCA\\UserOIDC\\Event\\TokenObtainedEvent',
            TokenBridgeListener::class
        );

        // user_oidc AttributeMappedEvent — validated email claim = engine identity.
        // Low priority: runs after other listeners that may still change the mapped value.
        $context->registerEventListener(
            'OCA\\UserOIDC\\Event\\AttributeMappedEvent',
            OidcEmailClaimListener::class,
            -100
        );

        // UserLoggedInEvent — bridge NC login to engine session
        $context->registerEventListener(
            UserLoggedInEvent::class,
            LoginBridgeListener::class
        );

        // BeforeUserLoggedOutEvent — engine logout
        $context->registerEventListener(
            BeforeUserLoggedOutEvent::class,
            LogoutListener::class
        );

        // Impersonate begin/end — engine logout
        // Use string class names to avoid hard dependency on the impersonate app
        $context->registerEventListener(
            'OCA\\Impersonate\\Events\\BeginImpersonateEvent',
            ImpersonateListener::class
        );
        $context->registerEventListener(
            'OCA\\Impersonate\\Events\\EndImpersonateEvent',
            ImpersonateListener::class
        );

        // Register middleware for token refresh
        $context->registerMiddleware(TokenRefreshMiddleware::class);

        $context->registerDashboardWidget(UnreadMailWidget::class);

        // Context Chat: mails of users who switched it on are indexed while they use X2Mail
        $context->registerServiceAlias(IndexStore::class, DbIndexStore::class);
        $context->registerEventListener(ContentProviderRegisterEvent::class, MailProvider::class);
        $context->registerEventListener(UserDeletedEvent::class, UserDeletedListener::class);
    }

    public function boot(IBootContext $context): void
    {
        $serverContainer = $context->getServerContainer();

        $config = $serverContainer->get(IConfig::class);
        $dataDir = \rtrim(\trim($config->getSystemValue('datadirectory', '')), '\\/');
        if (!\is_dir($dataDir . '/appdata_x2mail')) {
            return;
        }

        $navigationManager = $serverContainer->get(INavigationManager::class);
        $navigationManager->add(function () use ($serverContainer) {
            $appConfig = $serverContainer->get(IAppConfig::class);
            $urlGenerator = $serverContainer->get(IURLGenerator::class);

            return [
                'id' => self::APP_ID,
                'name' => NavigationTitle::resolve($appConfig),
                'href' => $urlGenerator->linkToRoute('x2mail.page.index'),
                'icon' => $urlGenerator->imagePath(self::APP_ID, 'logo-white-64x64.png'),
                'order' => 4,
            ];
        });

        // APP_PRIVATE_DATA setup happens via EngineHelper::loadApp() on demand
    }
}
