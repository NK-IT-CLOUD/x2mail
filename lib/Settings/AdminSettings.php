<?php

namespace OCA\X2Mail\Settings;

use OCA\X2Mail\ContextChat\IndexService;
use OCA\X2Mail\ContextChat\Settings as ContextChatSettings;
use OCA\X2Mail\Util\EngineHelper;
use OCA\X2Mail\Util\NavigationTitle;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IAppConfig;
use OCP\Settings\ISettings;

class AdminSettings implements ISettings
{
    public function __construct(
        private IAppConfig $appConfig,
        private IAppManager $appManager,
        private EngineHelper $engineHelper,
        private IndexService $indexService,
        private ContextChatSettings $contextChatSettings,
    ) {
    }

    public function getForm()
    {
        $this->engineHelper->loadApp();

        $parameters = [];
        $parameters['x2mail-debug-log'] = $this->appConfig->getValueString('x2mail', 'debug_log', '0') === '1';
        $oConfig = \X2Mail\Engine\Api::Config();

        // X2Mail is OIDC-first, no legacy import

        $parameters['x2mail-debug'] = $oConfig->Get('debug', 'enable', false);

        // Check for nextcloud plugin update
        foreach (\X2Mail\Engine\Repository::getPackagesList()['List'] as $plugin) {
            if ('nextcloud' == $plugin['id'] && $plugin['canBeUpdated']) {
                \X2Mail\Engine\Repository::installPackage('plugin', 'nextcloud');
            }
        }

        $app_path = $oConfig->Get('webmail', 'app_path');
        if (!$app_path) {
            $webPath = $this->appManager->getAppWebPath('x2mail');
            $app_path = \preg_replace(
                '#(?<!:)/+#',
                '/',
                \rtrim($webPath, '/') . '/app/'
            );
            $oConfig->Set('webmail', 'app_path', $app_path);
            $oConfig->Set('webmail', 'theme', 'x2mail');
            $oConfig->Save();
        }
        $parameters['x2mail-app-path'] = $oConfig->Get('webmail', 'app_path', false);
        $parameters['x2mail-nc-lang'] = !$oConfig->Get('webmail', 'allow_languages_on_settings', true);
        $parameters['x2mail-version'] = $this->appManager->getAppVersion('x2mail');

        $parameters['menu_title'] = NavigationTitle::storedOverride($this->appConfig);
        $parameters['menu_title_default'] = NavigationTitle::DEFAULT;
        $parameters['attachment_size_limit'] = (int) $oConfig->Get('webmail', 'attachment_size_limit', 25);
        $parameters['show_attachment_thumbnail'] = (bool) $oConfig->Get('interface', 'show_attachment_thumbnail', true);
        $parameters['openpgp'] = (bool) $oConfig->Get('security', 'openpgp', true);
        $parameters['gnupg'] = (bool) $oConfig->Get('security', 'gnupg', true);
        $parameters['x2mail_version'] = $parameters['x2mail-version'];

        $parameters['context_chat_available'] = $this->indexService->isAvailable();
        $parameters['context_chat_enabled'] = $this->contextChatSettings->isAllowedByAdmin();
        $parameters['context_chat_max_age_days'] = $this->contextChatSettings->adminMaxAgeDays();
        $parameters['context_chat_age_choices'] = ContextChatSettings::AGE_CHOICES;

        \OCP\Util::addScript('x2mail', 'context-chat-settings');
        \OCP\Util::addScript('x2mail', 'setup-wizard');
        \OCP\Util::addStyle('x2mail', 'setup-wizard');
        return new TemplateResponse('x2mail', 'admin-local', $parameters);
    }

    public function getSection()
    {
        return 'x2mail';
    }

    public function getPriority()
    {
        return 50;
    }
}
