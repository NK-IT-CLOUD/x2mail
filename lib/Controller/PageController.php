<?php

namespace OCA\X2Mail\Controller;

use OCA\X2Mail\Service\DomainConfigService;
use OCA\X2Mail\Util\EngineHelper;
use OCA\X2Mail\ContentSecurityPolicy;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IGroupManager;
use OCP\INavigationManager;
use OCP\IRequest;
use OCP\IURLGenerator;

class PageController extends Controller
{
    public function __construct(
        string $appName,
        IRequest $request,
        private INavigationManager $navigationManager,
        private DomainConfigService $domainService,
        private IGroupManager $groupManager,
        private EngineHelper $engineHelper,
        private IURLGenerator $urlGenerator,
        private ?string $userId,
    ) {
        parent::__construct($appName, $request);
    }

    /** @return TemplateResponse|void */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(string $target = '')
    {
        // No domain configured → show setup hint instead of useless login form
        if (empty($this->domainService->listDomains())) {
            $isAdmin = $this->userId && $this->groupManager->isAdmin($this->userId);
            return new TemplateResponse('x2mail', 'not_configured', [
                'isAdmin' => $isAdmin,
                'setupUrl' => $this->urlGenerator->linkToRoute('settings.AdminSettings.index', ['section' => 'x2mail']),
            ]);
        }

        $queryString = $this->request->server['QUERY_STRING'] ?? '';
        if ($queryString !== '') {
            $this->engineHelper->loadApp();
            $this->engineHelper->startApp(true);

            return;
        }

        $this->navigationManager->setActiveEntry('x2mail');

        \OCP\Util::addStyle('x2mail', 'embed');

        $this->engineHelper->startApp();

        // SSO-only: without a mail account for this session, or without a
        // usable OIDC token for the mail server (expired and not refreshed),
        // show a clear error instead of a mail UI that cannot log in.
        if (!$this->engineHelper->hasAuthenticatedAccount() || $this->engineHelper->getOidcAccessToken() === null) {
            return new TemplateResponse('x2mail', 'auth_error', [
                'isOidcLogin' => $this->engineHelper->isOIDCLogin(),
                'reloadUrl' => $this->urlGenerator->linkToRoute('x2mail.page.index'),
            ]);
        }

        $oConfig = \X2Mail\Engine\Api::Config();
        $oActions = \X2Mail\Engine\Api::Actions();
        $oHttp = \X2Mail\Mail\Base\Http::SingletonInstance();
        $oServiceActions = new \X2Mail\Engine\ServiceActions($oHttp, $oActions);
        $sLanguage = $oActions->GetLanguage();
        $theme = $oActions->GetTheme();

        $params = [
            'ScriptPreloads' => [
                \X2Mail\Engine\Utils::WebStaticVersionedPath('js/libs.js'),
                \X2Mail\Engine\Utils::WebStaticVersionedPath('js/app.js'),
            ],
            'NoCookie' => $oActions->StaticI18N('NO_COOKIE_DESC'),
            'BadBrowser' => $oActions->StaticI18N('BAD_BROWSER_TITLE'),
            'NoScript' => $oActions->StaticI18N('NO_SCRIPT_TITLE'),
            'LoadingDescriptionEsc' => \htmlspecialchars(
                $oConfig->Get('webmail', 'loading_description', 'X2Mail'),
                ENT_QUOTES | ENT_IGNORE,
                'UTF-8'
            ),
            'BaseTemplates' => \X2Mail\Engine\Utils::ClearHtmlOutput(
                $oServiceActions->compileTemplates()
            ),
            'BaseAppBootScript' => \file_get_contents(
                APP_VERSION_ROOT_PATH . 'static/js/boot.js'
            ),
            'BaseLanguage' => $oActions->compileLanguage($sLanguage),
            'BaseAppBootCss' => \file_get_contents(APP_VERSION_ROOT_PATH . 'static/css/boot.css'),
            'BaseAppThemeName' => $theme,
            // CSS is minified at build time. Spaces before pseudo-classes can be combinators.
            'BaseAppThemeCss' => $oActions->compileCss($theme),
        ];

        // Feeds Context Chat while the mailbox is open; stops by itself if the user has it switched off.
        \OCP\Util::addScript('x2mail', 'context-chat');

        // Embed defaults precede the engine CSS and the Nextcloud theme.
        foreach (['css/mail.css', 'css/app.css'] as $stylesheet) {
            \OCP\Util::addHeader('link', [
                'type' => 'text/css',
                'rel' => 'stylesheet',
                'href' => \X2Mail\Engine\Utils::WebStaticVersionedPath($stylesheet),
            ], '');
        }

        $response = new TemplateResponse('x2mail', 'index_embed', $params);

        $response->setContentSecurityPolicy(new ContentSecurityPolicy());

        return $response;
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function appGet(): void
    {
        $this->engineHelper->startApp(true);
    }

    // NoCSRFRequired: the engine's internal AJAX does not carry Nextcloud CSRF
    // tokens; it uses its own CSRF protection within the engine session.
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function appPost(): void
    {
        $this->engineHelper->startApp(true);
    }

    // NoCSRFRequired: the engine's internal AJAX does not carry Nextcloud CSRF
    // tokens; it uses its own CSRF protection within the engine session.
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function indexPost(): void
    {
        $this->engineHelper->startApp(true);
    }
}
