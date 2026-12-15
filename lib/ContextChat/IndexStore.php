<?php

declare(strict_types=1);

namespace OCA\X2Mail\ContextChat;

/** Remembers which mails of which folder were handed to Context Chat. */
interface IndexStore
{
    /** @return list<IndexedFolder> */
    public function folders(string $userId): array;

    public function folder(int $folderId): ?IndexedFolder;

    public function addFolder(string $userId, string $name, int $uidValidity): IndexedFolder;

    /** Removes the folder and its items. */
    public function removeFolder(int $folderId): void;

    public function touchFolder(int $folderId, int $checkedAt): void;

    /** @return array<int, int> UID => number of attachment items, IndexService::SKIPPED for a mail that is not indexed */
    public function items(int $folderId): array;

    public function addItem(int $folderId, int $uid, int $parts): void;

    /** @param list<int> $uids */
    public function removeItems(int $folderId, array $uids): void;

    /** Removes every folder and item of the user. */
    public function removeUser(string $userId): void;
}
