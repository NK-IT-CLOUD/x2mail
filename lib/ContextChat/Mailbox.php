<?php

declare(strict_types=1);

namespace OCA\X2Mail\ContextChat;

/** Read access to the mailbox of the signed-in user. */
interface Mailbox
{
    /** @return list<array{name: string, role: ?string}> selectable folders */
    public function folders(): array;

    public function uidValidity(string $folder): int;

    /** @return list<int> UIDs of the folder, limited to mails received since $since if given */
    public function uids(string $folder, ?\DateTimeImmutable $since): array;

    /** @return MailDocument|null null if the mail no longer exists */
    public function document(string $folder, int $uid): ?MailDocument;

    public function attachment(string $folder, int $uid, AttachmentRef $attachment): string;
}
