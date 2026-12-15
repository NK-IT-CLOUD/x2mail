<?php

declare(strict_types=1);

namespace OCA\X2Mail\ContextChat;

use X2Mail\Mail\Base\HtmlUtils;
use X2Mail\Mail\Client\MailClient;

/** The mailbox of the signed-in user, read through the engine's IMAP connection. */
class EngineMailbox implements Mailbox
{
    public function __construct(private MailClient $mailClient)
    {
    }

    public function folders(): array
    {
        $folders = [];
        foreach ($this->mailClient->Folders('', '*', false) ?? [] as $folder) {
            if ($folder->Selectable()) {
                $folders[] = ['name' => (string) $folder->FullName, 'role' => $folder->Role()];
            }
        }
        return $folders;
    }

    public function uidValidity(string $folder): int
    {
        $uidValidity = $this->mailClient->ImapClient()->FolderStatus($folder)->UIDVALIDITY;
        if (null === $uidValidity) {
            throw new \RuntimeException('IMAP server reported no UIDVALIDITY for folder "' . $folder . '"');
        }
        return $uidValidity;
    }

    public function uids(string $folder, ?\DateTimeImmutable $since): array
    {
        $imap = $this->mailClient->ImapClient();
        $imap->FolderExamine($folder);
        // RFC 3501 date: day-month-year with an English month name.
        $criteria = null === $since ? 'ALL' : 'SINCE ' . $since->setTimezone(new \DateTimeZone('UTC'))->format('j-M-Y');
        return \array_values(\array_map('intval', $imap->MessageSearch($criteria)));
    }

    public function document(string $folder, int $uid): ?MailDocument
    {
        $message = $this->mailClient->Message($folder, $uid);
        if (null === $message) {
            return null;
        }

        // The serialised form is the engine's public view of a message.
        $data = $message->jsonSerialize();
        $body = (string) ($data['plain'] ?? '');
        if ('' === $body && '' !== (string) ($data['html'] ?? '')) {
            $body = HtmlUtils::ConvertHtmlToPlain((string) $data['html']);
        }

        $attachments = [];
        foreach ($message->Attachments() ?? [] as $attachment) {
            $attachments[] = new AttachmentRef(
                (string) $attachment->FileName(true),
                (int) $attachment->EstimatedSize(),
                (string) $attachment->PartID(),
            );
        }

        return new MailDocument(
            (string) $data['subject'],
            $message->From()?->ToString() ?? '',
            $data['to']?->ToString() ?? '',
            new \DateTimeImmutable('@' . (int) $data['dateTimestamp']),
            $body,
            (bool) $data['encrypted'],
            $attachments,
        );
    }

    public function attachment(string $folder, int $uid, AttachmentRef $attachment): string
    {
        $content = null;
        $this->mailClient->MessageMimeStream(
            static function ($stream) use (&$content): void {
                if (\is_resource($stream)) {
                    // One byte over the limit is enough to tell that the file is too large.
                    $read = \stream_get_contents($stream, IndexService::MAX_ATTACHMENT_BYTES + 1);
                    $content = false === $read ? null : $read;
                }
            },
            $folder,
            $uid,
            $attachment->mimeIndex
        );
        if (null === $content) {
            throw new \RuntimeException(
                'Attachment ' . $attachment->mimeIndex . ' of mail ' . $uid . ' could not be read'
            );
        }
        return $content;
    }
}
