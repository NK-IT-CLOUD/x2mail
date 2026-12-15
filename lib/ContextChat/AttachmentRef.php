<?php

declare(strict_types=1);

namespace OCA\X2Mail\ContextChat;

/** Points at one attachment of a mail; the content is fetched on demand. */
final class AttachmentRef
{
    public function __construct(
        public readonly string $fileName,
        public readonly int $size,
        public readonly string $mimeIndex,
    ) {
    }
}
