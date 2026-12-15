<?php

declare(strict_types=1);

namespace OCA\X2Mail\ContextChat;

final class IndexedFolder
{
    public function __construct(
        public readonly int $id,
        public readonly string $userId,
        public readonly string $name,
        public readonly int $uidValidity,
        public readonly int $checkedAt,
    ) {
    }
}
