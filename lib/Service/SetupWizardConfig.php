<?php

declare(strict_types=1);

namespace OCA\X2Mail\Service;

use OCP\App\IAppManager;
use OCP\IAppConfig;
use OCP\IUserSession;

final class SetupWizardConfig
{
    /**
     * Only the fields shown to administrators, for both initial HTML and refresh after writes.
     *
     * @return array<string, mixed>
     */
    public static function read(
        DomainConfigService $domainService,
        IAppConfig $appConfig,
        IAppManager $appManager,
        IUserSession $userSession,
    ): array {
        $domains = $domainService->listDomains();
        $domainConfigs = [];

        foreach ($domains as $domain) {
            $raw = $domainService->readDomainConfig($domain);
            if (!$raw) {
                continue;
            }

            $domainConfigs[$domain] = [
                'imap_host' => $raw['IMAP']['host'] ?? '',
                'imap_port' => $raw['IMAP']['port'] ?? 143,
                'imap_ssl' => DomainConfigService::sslToString($raw['IMAP']['type'] ?? 0),
                'oidc_audience' => $appConfig->getValueString('x2mail', 'oidc-exchange-audience', ''),
                'oidc_scopes' => $appConfig->getValueString('x2mail', 'oidc-exchange-scopes', ''),
                'authserv_id' => $raw['IMAP']['authserv_id'] ?? '',
                'smtp_host' => $raw['SMTP']['host'] ?? '',
                'smtp_port' => $raw['SMTP']['port'] ?? 587,
                'smtp_ssl' => DomainConfigService::sslToString($raw['SMTP']['type'] ?? 0),
                'sieve' => $raw['Sieve']['enabled'] ?? false,
                'sieve_host' => $raw['Sieve']['host'] ?? '',
                'sieve_port' => $raw['Sieve']['port'] ?? 4190,
                'sieve_ssl' => DomainConfigService::sslToString($raw['Sieve']['type'] ?? 0),
            ];
        }

        // OIDC status
        $userOidcInstalled = $appManager->isEnabledForUser('user_oidc');
        $oidcProvider = $userOidcInstalled ? 'user_oidc' : 'none';

        // Suggest domain from admin's email (part after @)
        $suggestedDomain = '';
        $user = $userSession->getUser();
        if ($user) {
            $email = $user->getEMailAddress();
            if ($email && \str_contains($email, '@')) {
                $suggestedDomain = \substr($email, \strpos($email, '@') + 1);
            }
        }

        return [
            'domains' => $domainConfigs,
            'suggested_domain' => $suggestedDomain,
            'single_domain_mode' => true,
            'domain_count' => \count($domainConfigs),
            'oidc' => [
                'provider' => $oidcProvider,
                'user_oidc' => $userOidcInstalled,
            ],
        ];
    }
}
