<?php

declare(strict_types=1);

namespace X2Mail\Standalone\Config;

/** One mail host for all users; the mail server selects the mailbox from the token. */
final class MailSettings
{
    public function __construct(
        public readonly string $host,
        public readonly int $imapPort,
        public readonly int $smtpPort,
        public readonly int $sievePort,
        /** authserv-ids of the mail server, comma separated; empty: the topmost Authentication-Results header decides. */
        public readonly string $authservIds = '',
    ) {
    }
}
