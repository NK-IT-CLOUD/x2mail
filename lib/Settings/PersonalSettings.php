<?php

declare(strict_types=1);

namespace OCA\X2Mail\Settings;

use OCA\X2Mail\ContextChat\IndexService;
use OCA\X2Mail\ContextChat\Settings;
use OCA\X2Mail\Util\EngineHelper;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IURLGenerator;
use OCP\Settings\ISettings;

class PersonalSettings implements ISettings
{
    public function __construct(
        private IURLGenerator $urlGenerator,
        private EngineHelper $engineHelper,
        private IndexService $indexService,
        private Settings $contextChatSettings,
        private ?string $userId,
    ) {
    }

    public function getForm()
    {
        $this->engineHelper->loadApp();
        $brandName = \X2Mail\Engine\Api::Config()->Get('webmail', 'title', 'X2Mail');

        $settingsUrl = $this->urlGenerator->linkToRoute('x2mail.page.index') . '#/settings/';
        return new TemplateResponse('x2mail', 'personal_settings', [
            'brandName' => $brandName,
            'settingsUrl' => $settingsUrl . 'accounts',
            'generalUrl' => $settingsUrl . 'general',
        ] + $this->contextChatParameters(), '');
    }

    /** @return array<string, mixed> */
    private function contextChatParameters(): array
    {
        $offered = null !== $this->userId
            && $this->indexService->isAvailable()
            && $this->contextChatSettings->isAllowedByAdmin();
        if (!$offered) {
            return ['contextChatOffered' => false];
        }
        \OCP\Util::addScript('x2mail', 'context-chat-settings');
        return [
            'contextChatOffered' => true,
            'contextChatEnabled' => $this->contextChatSettings->isEnabledByUser((string) $this->userId),
            'contextChatAgeDays' => $this->contextChatSettings->effectiveAgeDays((string) $this->userId),
            'contextChatAgeChoices' => $this->contextChatSettings->allowedAgeChoices(),
        ];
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
