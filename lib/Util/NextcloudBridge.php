<?php

declare(strict_types=1);

namespace OCA\X2Mail\Util;

use X2Mail\Engine\HostBridge;

/**
 * Serves the engine core's host needs from the Nextcloud session. Thin adapter:
 * all logic stays in EngineHelper so NC behaviour is unchanged.
 */
final class NextcloudBridge implements HostBridge
{
    public function __construct(
        private EngineHelper $helper,
    ) {
    }

    public function mailAccessToken(): ?string
    {
        return $this->isSsoLogin() ? $this->helper->getOidcAccessToken() : null;
    }

    public function integration(): \X2Mail\Engine\HostIntegration
    {
        require_once __DIR__ . '/../../app/x2mail/v/current/app/integrations/nextcloud/index.php';
        return new \NextcloudIntegration();
    }

    public function isSsoLogin(): bool
    {
        return $this->helper->isOIDCLogin();
    }

    public function ssoEmail(): ?string
    {
        return $this->helper->getSsoEmail();
    }

    public function ssoUid(): ?string
    {
        return $this->helper->getSsoUid();
    }

    public function ssoName(): ?string
    {
        return $this->helper->getSsoName();
    }

    public function sessionSeed(): ?string
    {
        return $this->helper->getNcSessionId();
    }
}
