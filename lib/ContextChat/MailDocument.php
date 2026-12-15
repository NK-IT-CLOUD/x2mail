<?php

declare(strict_types=1);

namespace OCA\X2Mail\ContextChat;

/** One mail as the indexer needs it. */
final class MailDocument
{
    /**
     * @param list<AttachmentRef> $attachments
     */
    public function __construct(
        public readonly string $subject,
        public readonly string $from,
        public readonly string $to,
        public readonly \DateTimeImmutable $date,
        public readonly string $body,
        public readonly bool $encrypted,
        public readonly array $attachments,
    ) {
    }
}
