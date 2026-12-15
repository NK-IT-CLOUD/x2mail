<?php

declare(strict_types=1);

namespace OCA\X2Mail\ContextChat;

use OCP\ContextChat\ContentItem;
use OCP\ContextChat\IContentManager;
use Psr\Log\LoggerInterface;

/**
 * Hands the mails of the signed-in user to Context Chat, one small step per
 * call. It runs inside a request of that user, because only there X2Mail holds
 * a token for the mailbox; nothing is fetched in the background.
 *
 * A step goes through the folders that are due, longest unchecked first, until
 * its time or mail budget is used up. For each folder it compares the UIDs on
 * the server with the ones recorded in the store, removes what is gone or too
 * old and submits what is new.
 */
class IndexService
{
    public const APP_ID = 'x2mail';
    public const PROVIDER_ID = 'mail';
    /** Marks a mail that is recorded but not indexed (encrypted). */
    public const SKIPPED = -1;
    /** A fully checked folder is looked at again after this many seconds. */
    public const RECHECK_SECONDS = 600;
    public const MAX_MAILS_PER_STEP = 25;
    public const MAX_TEXT_CHARS = 500000;
    public const MAX_ATTACHMENT_BYTES = 10 * 1024 * 1024;
    public const MAX_ATTACHMENTS_PER_MAIL = 20;

    /** Folders whose content is not indexed; "all", "flagged" and "important" only repeat other folders. */
    private const SKIPPED_ROLES = ['junk', 'trash', 'drafts', 'all', 'flagged', 'important'];

    public function __construct(
        private IContentManager $contentManager,
        private IndexStore $store,
        private Settings $settings,
        private AttachmentTextExtractor $extractor,
        private LoggerInterface $logger,
    ) {
    }

    public function isAvailable(): bool
    {
        return $this->contentManager->isContextChatAvailable();
    }

    /**
     * @param float $deadline microtime(true) after which no further mail is started
     * @return array{indexed: int, removed: int, more: bool}
     */
    public function step(string $userId, Mailbox $mailbox, float $deadline, ?int $now = null): array
    {
        $now ??= \time();
        $result = ['indexed' => 0, 'removed' => 0, 'more' => false];
        if (!$this->isAvailable() || !$this->settings->isActiveFor($userId)) {
            return $result;
        }

        $folders = $this->syncFolders($userId, $mailbox, $result);
        if ([] === $folders) {
            return $result;
        }
        \usort($folders, static fn (IndexedFolder $a, IndexedFolder $b): int => $a->checkedAt <=> $b->checkedAt);

        foreach ($folders as $folder) {
            if ($folder->checkedAt > $now - self::RECHECK_SECONDS) {
                break;
            }
            if ($result['indexed'] >= self::MAX_MAILS_PER_STEP || \microtime(true) >= $deadline) {
                $result['more'] = true;
                break;
            }
            try {
                $complete = $this->indexFolder($userId, $mailbox, $folder, $deadline, $now, $result);
            } catch (\Throwable $e) {
                // The folder is retried in the next round; the other folders must not wait for it.
                $this->logger->warning(
                    'X2Mail Context Chat: folder "' . $folder->name . '" of ' . $userId . ' failed: '
                    . $e->getMessage(),
                    ['exception' => $e]
                );
                $complete = true;
            }
            if (!$complete) {
                $result['more'] = true;
                break;
            }
            $this->store->touchFolder($folder->id, $now);
        }
        return $result;
    }

    /** Removes everything of the user from Context Chat and from the store. */
    public function forget(string $userId): void
    {
        if (!$this->isAvailable()) {
            // Without Context Chat nothing can be deleted there. The records stay,
            // so that forgetInactive() can finish the job once it is back.
            return;
        }
        foreach ($this->store->folders($userId) as $folder) {
            $this->deleteContent($folder->id, $this->store->items($folder->id));
        }
        $this->store->removeUser($userId);
    }

    /** Catches up on a forget() that could not reach Context Chat. */
    public function forgetInactive(string $userId): void
    {
        if ($this->isAvailable() && !$this->settings->isActiveFor($userId) && [] !== $this->store->folders($userId)) {
            $this->forget($userId);
        }
    }

    /**
     * @param array{indexed: int, removed: int, more: bool} $result
     * @return list<IndexedFolder> the folders to index, as recorded in the store
     */
    private function syncFolders(string $userId, Mailbox $mailbox, array &$result): array
    {
        $wanted = [];
        foreach ($mailbox->folders() as $folder) {
            if (!\in_array($folder['role'], self::SKIPPED_ROLES, true)) {
                $wanted[$folder['name']] = true;
            }
        }
        $known = [];
        foreach ($this->store->folders($userId) as $folder) {
            if (isset($wanted[$folder->name])) {
                $known[$folder->name] = $folder;
            } else {
                $result['removed'] += $this->dropFolder($folder);
            }
        }
        foreach (\array_keys($wanted) as $name) {
            // PHP turns an array key such as "2026" into an integer.
            $name = (string) $name;
            $known[$name] ??= $this->store->addFolder($userId, $name, $mailbox->uidValidity($name));
        }
        return \array_values($known);
    }

    /**
     * @param array{indexed: int, removed: int, more: bool} $result
     * @return bool true once the folder has nothing left to index
     */
    private function indexFolder(
        string $userId,
        Mailbox $mailbox,
        IndexedFolder &$folder,
        float $deadline,
        int $now,
        array &$result,
    ): bool {
        $uidValidity = $mailbox->uidValidity($folder->name);
        if ($uidValidity !== $folder->uidValidity) {
            // The server renumbered the folder: every recorded UID is meaningless.
            $result['removed'] += $this->dropFolder($folder);
            $folder = $this->store->addFolder($userId, $folder->name, $uidValidity);
        }

        $ageDays = $this->settings->effectiveAgeDays($userId);
        $since = 0 === $ageDays ? null : (new \DateTimeImmutable('@' . $now))->modify('-' . $ageDays . ' days');
        $onServer = \array_fill_keys($mailbox->uids($folder->name, $since), true);
        $recorded = $this->store->items($folder->id);

        $gone = \array_keys(\array_diff_key($recorded, $onServer));
        if ([] !== $gone) {
            $this->deleteContent($folder->id, \array_intersect_key($recorded, \array_fill_keys($gone, true)));
            $this->store->removeItems($folder->id, $gone);
            $result['removed'] += \count($gone);
        }

        $todo = \array_keys(\array_diff_key($onServer, $recorded));
        \rsort($todo);
        foreach ($todo as $uid) {
            if ($result['indexed'] >= self::MAX_MAILS_PER_STEP || \microtime(true) >= $deadline) {
                return false;
            }
            $document = $mailbox->document($folder->name, $uid);
            if (null === $document) {
                continue;
            }
            if ($document->encrypted) {
                $this->store->addItem($folder->id, $uid, self::SKIPPED);
                continue;
            }
            $items = $this->contentItems($userId, $mailbox, $folder, $uid, $document);
            $this->contentManager->submitContent(self::APP_ID, $items);
            if (null === $this->store->folder($folder->id)) {
                // The user switched indexing off, or was deleted, while this step ran.
                $this->deleteContent($folder->id, [$uid => \count($items) - 1]);
                return true;
            }
            $this->store->addItem($folder->id, $uid, \count($items) - 1);
            ++$result['indexed'];
        }
        return true;
    }

    /** @return non-empty-list<ContentItem> the mail itself, then one item per readable attachment */
    private function contentItems(
        string $userId,
        Mailbox $mailbox,
        IndexedFolder $folder,
        int $uid,
        MailDocument $document,
    ): array {
        $date = \DateTime::createFromImmutable($document->date);
        $subject = '' === $document->subject ? '(no subject)' : $document->subject;
        $head = 'From: ' . $document->from . "\nTo: " . $document->to
            . "\nDate: " . $document->date->format('Y-m-d H:i') . "\nSubject: " . $subject;
        $items = [new ContentItem(
            self::itemId($folder->id, $uid, 0),
            self::PROVIDER_ID,
            $subject,
            $head . "\n\n" . \mb_substr($document->body, 0, self::MAX_TEXT_CHARS),
            'E-Mail',
            $date,
            [$userId],
        )];

        foreach ($document->attachments as $attachment) {
            if (\count($items) > self::MAX_ATTACHMENTS_PER_MAIL) {
                break;
            }
            if ($attachment->size > self::MAX_ATTACHMENT_BYTES || !$this->extractor->supports($attachment->fileName)) {
                continue;
            }
            try {
                $text = $this->extractor->extract(
                    $attachment->fileName,
                    $mailbox->attachment($folder->name, $uid, $attachment)
                );
            } catch (\Throwable $e) {
                // One unreadable attachment must not keep the mail and the rest of the folder out.
                $this->logger->warning(
                    'X2Mail Context Chat: attachment "' . $attachment->fileName . '" of mail ' . $uid
                    . ' in "' . $folder->name . '" skipped: ' . $e->getMessage()
                );
                continue;
            }
            if (null === $text || '' === $text) {
                continue;
            }
            $items[] = new ContentItem(
                self::itemId($folder->id, $uid, \count($items)),
                self::PROVIDER_ID,
                $attachment->fileName . ' (' . $subject . ')',
                'Attachment "' . $attachment->fileName . "\" of the mail:\n" . $head . "\n\n"
                    . \mb_substr($text, 0, self::MAX_TEXT_CHARS),
                'E-Mail attachment',
                $date,
                [$userId],
            );
        }
        return $items;
    }

    private function dropFolder(IndexedFolder $folder): int
    {
        $recorded = $this->store->items($folder->id);
        $this->deleteContent($folder->id, $recorded);
        $this->store->removeFolder($folder->id);
        return \count($recorded);
    }

    /** @param array<int, int> $recorded UID => number of attachment items */
    private function deleteContent(int $folderId, array $recorded): void
    {
        $ids = [];
        foreach ($recorded as $uid => $parts) {
            for ($part = 0; $part <= $parts; ++$part) {
                $ids[] = self::itemId($folderId, $uid, $part);
            }
        }
        foreach (\array_chunk($ids, 500) as $chunk) {
            $this->contentManager->deleteContent(self::APP_ID, self::PROVIDER_ID, $chunk);
        }
    }

    /** $part 0 is the mail, 1..n its attachments. Context Chat limits the id to 63 characters. */
    public static function itemId(int $folderId, int $uid, int $part): string
    {
        return 'f' . $folderId . ':' . $uid . (0 === $part ? '' : ':' . $part);
    }

    /** @return array{folderId: int, uid: int}|null */
    public static function parseItemId(string $itemId): ?array
    {
        return 1 === \preg_match('~^f([1-9][0-9]*):([1-9][0-9]*)(?::[1-9][0-9]*)?$~D', $itemId, $m)
            ? ['folderId' => (int) $m[1], 'uid' => (int) $m[2]]
            : null;
    }
}
