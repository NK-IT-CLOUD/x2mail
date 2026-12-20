<?php

declare(strict_types=1);

namespace OCA\X2Mail\Service;

use OCA\X2Mail\Util\EngineHelper;
use OCP\IConfig;

/**
 * Service to programmatically read/write engine domain config files.
 *
 * Domain configs are stored as JSON in:
 *   {datadir}/appdata_x2mail/_data_/_default_/domains/{domain}.json
 */
class DomainConfigService
{
    public function __construct(
        private IConfig $config,
        private ?EngineHelper $engineHelper = null,
    ) {
    }

    /**
     * Validate domain name to prevent path traversal.
     *
     * @throws \InvalidArgumentException if domain contains invalid characters
     */
    private function validateDomain(string $domain): void
    {
        if ($domain === '' || $domain === '.' || $domain === '..' || !\preg_match('/\A[a-zA-Z0-9.\-]+\z/', $domain)) {
            throw new \InvalidArgumentException("Invalid domain name: {$domain}");
        }
    }

    private const SSL_NONE = 0;
    private const SSL_SSL = 1;
    private const SSL_TLS = 2;

    /**
     * Map string SSL type to engine numeric value.
     */
    public static function sslToInt(string $ssl): int
    {
        return match (\strtolower($ssl)) {
            'ssl' => self::SSL_SSL,
            'tls', 'starttls' => self::SSL_TLS,
            default => self::SSL_NONE,
        };
    }

    /**
     * The mail server IDs (authserv-id) whose Authentication-Results headers count:
     * host-like names, comma separated. Empty means the topmost header decides.
     *
     * @throws \InvalidArgumentException
     */
    public static function normalizeAuthservIds(string $raw): string
    {
        $raw = \strtolower(\trim($raw));
        if ($raw === '') {
            return '';
        }
        $ids = \implode(',', \array_map('trim', \explode(',', $raw)));
        if (\strlen($ids) > 255 || !\preg_match('/\A[a-z0-9._\-]+(?:,[a-z0-9._\-]+)*\z/', $ids)) {
            throw new \InvalidArgumentException('Invalid mail server ID');
        }
        return $ids;
    }

    /**
     * The value for a setup that does not name the mail server ID: the one the domain
     * profile already has. Only an explicit empty value removes it.
     *
     * @throws \InvalidArgumentException
     */
    public function resolveAuthservIds(string $domain, ?string $requested): string
    {
        if ($requested !== null) {
            return self::normalizeAuthservIds($requested);
        }
        $existing = $this->readDomainConfig($domain)['IMAP']['authserv_id'] ?? '';
        if (!\is_string($existing)) {
            throw new \InvalidArgumentException('Invalid mail server ID');
        }
        return self::normalizeAuthservIds($existing);
    }

    /**
     * Map engine numeric SSL value to human-readable string.
     */
    public static function sslToString(int $ssl): string
    {
        return match ($ssl) {
            self::SSL_SSL => 'SSL',
            self::SSL_TLS => 'STARTTLS',
            default => 'None',
        };
    }

    /**
     * Get the appdata_x2mail path.
     */
    public function getDataPath(): string
    {
        return \rtrim(\trim($this->config->getSystemValue('datadirectory', '')), '\\/') . '/appdata_x2mail';
    }

    /**
     * Get path to domains directory.
     */
    private function getDomainsPath(): string
    {
        return $this->getDataPath() . '/_data_/_default_/domains';
    }

    /**
     * Write a domain config JSON file.
     *
     * @param array<string, mixed> $config
     */
    public function writeDomainConfig(string $domain, array $config): void
    {
        $json = \json_encode($config, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException('Failed to encode domain config as JSON: ' . \json_last_error_msg());
        }
        $this->writeDomainBytes($domain, $json);
    }

    private function writeDomainBytes(string $domain, string $json): void
    {
        $this->validateDomain($domain);
        $domainsPath = $this->getDomainsPath();
        if (!\is_dir($domainsPath)) {
            \mkdir($domainsPath, 0755, true);
        }

        $file = $domainsPath . '/' . $domain . '.json';
        $tmp = \tempnam($domainsPath, 'domain-');
        if ($tmp === false) {
            throw new \RuntimeException('Cannot stage domain config');
        }
        try {
            if (\file_put_contents($tmp, $json) === \strlen($json) && \rename($tmp, $file)) {
                return;
            }
        } finally {
            if (\file_exists($tmp)) {
                \unlink($tmp);
            }
        }
        throw new \RuntimeException('Failed to write domain config to ' . $file);
    }

    /**
     * Read a domain config JSON file.
     *
     * @return array<string, mixed>|null
     */
    public function readDomainConfig(string $domain): ?array
    {
        $this->validateDomain($domain);
        $file = $this->getDomainsPath() . '/' . $domain . '.json';
        if (!\file_exists($file)) {
            return null;
        }

        $content = \file_get_contents($file);
        if ($content === false) {
            return null;
        }
        $data = \json_decode($content, true);
        return \is_array($data) ? $data : null;
    }

    /**
     * Delete a domain config file.
     */
    public function deleteDomainConfig(string $domain): void
    {
        $this->validateDomain($domain);
        $file = $this->getDomainsPath() . '/' . $domain . '.json';
        if (!\file_exists($file)) {
            throw new \RuntimeException("Domain config not found: {$domain}");
        }
        if (!\unlink($file)) {
            throw new \RuntimeException("Failed to delete domain config: {$domain}");
        }
    }

    /**
     * List configured domains.
     *
     * @return list<string>
     */
    public function listDomains(): array
    {
        $domainsPath = $this->getDomainsPath();
        if (!\is_dir($domainsPath)) {
            return [];
        }

        $domains = [];
        foreach (\glob($domainsPath . '/*.json') ?: [] as $file) {
            $name = \basename($file, '.json');
            if ($name !== 'disabled') {
                $domains[] = $name;
            }
        }
        return $domains;
    }

    /**
     * Engine SSL config object template.
     *
     * @return array<string, bool|int|string>
     */
    private function sslConfig(): array
    {
        $defaults = [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'SNI_enabled' => true,
            'disable_compression' => true,
            'security_level' => 1,
        ];

        try {
            if ($this->engineHelper !== null) {
                $this->engineHelper->loadApp();
            }

            if (\class_exists('\\X2Mail\\Mail\\Net\\SSLContext')) {
                $context = new \X2Mail\Mail\Net\SSLContext();
                return [
                    'verify_peer' => $context->verify_peer,
                    'verify_peer_name' => $context->verify_peer_name,
                    'allow_self_signed' => $context->allow_self_signed,
                    'SNI_enabled' => $context->SNI_enabled,
                    'disable_compression' => $context->disable_compression,
                    'security_level' => $context->security_level,
                ] + \array_filter([
                    'cafile' => $context->cafile,
                    'capath' => $context->capath,
                    'local_cert' => $context->local_cert,
                ], static fn (string $value): bool => $value !== '');
            }
        } catch (\Throwable $e) {
            // Use built-in defaults when the engine is not bootstrapped.
        }

        return $defaults;
    }

    /**
     * Build a complete engine domain config from setup parameters.
     * Uses the full engine format with all required keys.
     * Authentication is always OAUTHBEARER/XOAUTH2 (SSO-only).
     *
     * @return array<string, mixed>
     */
    public function buildDomainConfig(
        string $imapHost,
        int $imapPort,
        string $imapSsl,
        string $smtpHost,
        int $smtpPort,
        string $smtpSsl,
        string $sieveHost,
        int $sievePort,
        string $sieveSsl,
        bool $sieve,
        string $authservIds = '',
    ): array {
        $imapType = self::sslToInt($imapSsl);
        $smtpType = self::sslToInt($smtpSsl);
        $sieveType = self::sslToInt($sieveSsl);

        return [
            'IMAP' => [
                'host' => $imapHost,
                'port' => $imapPort,
                'type' => $imapType,
                'timeout' => 300,
                'lowerLogin' => true,
                'ssl' => $this->sslConfig(),
                'use_expunge_all_on_delete' => false,
                'fast_simple_search' => true,
                'force_select' => false,
                'message_all_headers' => false,
                'message_list_limit' => 10000,
                'search_filter' => '',
                'authserv_id' => $authservIds,
                'spam_headers' => 'rspamd,spamassassin,bogofilter',
                'virus_headers' => 'rspamd,clamav',
                'disabled_capabilities' => [],
            ],
            'SMTP' => [
                'host' => $smtpHost,
                'port' => $smtpPort,
                'type' => $smtpType,
                'timeout' => 60,
                'lowerLogin' => true,
                'ssl' => $this->sslConfig(),
            ],
            'Sieve' => [
                'host' => $sieveHost,
                'port' => $sievePort,
                'type' => $sieveType,
                'timeout' => 10,
                'lowerLogin' => true,
                'ssl' => $this->sslConfig(),
                'enabled' => $sieve,
                'authLiteral' => true,
            ],
            'whiteList' => '',
        ];
    }

    /** Preserve even malformed JSON so setup can repair it or roll back byte for byte. */
    public function snapshotDomain(string $domain): ?string
    {
        $this->validateDomain($domain);
        $file = $this->getDomainsPath() . '/' . $domain . '.json';
        if (!\file_exists($file)) {
            return null;
        }
        $bytes = \file_get_contents($file);
        if ($bytes === false) {
            throw new \RuntimeException('Cannot back up domain configuration');
        }
        return $bytes;
    }

    public function restoreDomain(string $domain, ?string $previous): void
    {
        if ($previous === null) {
            $this->deleteDomainConfig($domain);
        } else {
            $this->writeDomainBytes($domain, $previous);
        }
    }
}
