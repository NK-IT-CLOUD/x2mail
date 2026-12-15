<?php

declare(strict_types=1);

namespace OCA\X2Mail\ContextChat;

use OCP\IAppConfig;
use OCP\IConfig;

/** Admin and user switches of the Context Chat indexing. */
class Settings
{
    public const APP_ID = 'x2mail';
    /** Age limits a user can pick, in days; 0 means every mail. */
    public const AGE_CHOICES = [90, 365, 730, 0];
    public const DEFAULT_AGE_DAYS = 365;

    private const KEY_ENABLED = 'context-chat-enabled';
    private const KEY_MAX_AGE = 'context-chat-max-age-days';
    private const KEY_AGE = 'context-chat-age-days';

    public function __construct(
        private IAppConfig $appConfig,
        private IConfig $config,
    ) {
    }

    public function isAllowedByAdmin(): bool
    {
        return $this->appConfig->getValueBool(self::APP_ID, self::KEY_ENABLED, false);
    }

    public function setAllowedByAdmin(bool $allowed): void
    {
        $this->appConfig->setValueBool(self::APP_ID, self::KEY_ENABLED, $allowed);
    }

    /** Upper limit for every user in days, 0 for none. */
    public function adminMaxAgeDays(): int
    {
        return \max(0, $this->appConfig->getValueInt(self::APP_ID, self::KEY_MAX_AGE, 0));
    }

    public function setAdminMaxAgeDays(int $days): void
    {
        if (!\in_array($days, self::AGE_CHOICES, true)) {
            throw new \InvalidArgumentException('Invalid age limit');
        }
        $this->appConfig->setValueInt(self::APP_ID, self::KEY_MAX_AGE, $days);
    }

    public function isEnabledByUser(string $userId): bool
    {
        return '1' === $this->config->getUserValue($userId, self::APP_ID, self::KEY_ENABLED, '0');
    }

    public function isActiveFor(string $userId): bool
    {
        return $this->isAllowedByAdmin() && $this->isEnabledByUser($userId);
    }

    public function setEnabledByUser(string $userId, bool $enabled): void
    {
        $this->config->setUserValue($userId, self::APP_ID, self::KEY_ENABLED, $enabled ? '1' : '0');
    }

    /** What the user picked, not yet capped by the admin limit. */
    public function userAgeDays(string $userId): int
    {
        $default = (string) self::DEFAULT_AGE_DAYS;
        $days = (int) $this->config->getUserValue($userId, self::APP_ID, self::KEY_AGE, $default);
        return \in_array($days, self::AGE_CHOICES, true) ? $days : self::DEFAULT_AGE_DAYS;
    }

    public function setUserAgeDays(string $userId, int $days): void
    {
        if (!\in_array($days, $this->allowedAgeChoices(), true)) {
            throw new \InvalidArgumentException('Invalid age limit');
        }
        $this->config->setUserValue($userId, self::APP_ID, self::KEY_AGE, (string) $days);
    }

    /** @return list<int> the choices the admin limit leaves to users */
    public function allowedAgeChoices(): array
    {
        $max = $this->adminMaxAgeDays();
        return \array_values(\array_filter(
            self::AGE_CHOICES,
            static fn (int $days): bool => 0 === $max || (0 !== $days && $days <= $max)
        ));
    }

    /** Age limit that applies to the user in days, 0 for every mail. */
    public function effectiveAgeDays(string $userId): int
    {
        $days = $this->userAgeDays($userId);
        $max = $this->adminMaxAgeDays();
        return (0 !== $max && (0 === $days || $days > $max)) ? $max : $days;
    }
}
