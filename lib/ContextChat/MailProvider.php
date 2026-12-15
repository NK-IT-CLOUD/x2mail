<?php

declare(strict_types=1);

namespace OCA\X2Mail\ContextChat;

use OCP\ContextChat\Events\ContentProviderRegisterEvent;
use OCP\ContextChat\IContentProvider;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IURLGenerator;

/**
 * Makes X2Mail known to Context Chat and resolves a search hit to the mail.
 *
 * @implements IEventListener<Event>
 */
class MailProvider implements IContentProvider, IEventListener
{
    public function __construct(
        private IndexStore $store,
        private IURLGenerator $urlGenerator,
    ) {
    }

    public function handle(Event $event): void
    {
        if ($event instanceof ContentProviderRegisterEvent) {
            $event->registerContentProvider($this->getAppId(), $this->getId(), self::class);
        }
    }

    public function getId(): string
    {
        return IndexService::PROVIDER_ID;
    }

    public function getAppId(): string
    {
        return IndexService::APP_ID;
    }

    public function getItemUrl(string $id): string
    {
        $base = $this->urlGenerator->linkToRouteAbsolute('x2mail.page.index');
        $item = IndexService::parseItemId($id);
        $folder = null === $item ? null : $this->store->folder($item['folderId']);
        if (null === $item || null === $folder) {
            return $base;
        }
        return $base . '#/mailbox/' . self::folderHash($folder->name) . '/m' . $item['uid'];
    }

    /**
     * Nothing to do: mails are indexed while their owner uses X2Mail, there is
     * no mailbox access outside of a user's session.
     */
    public function triggerInitialImport(): void
    {
    }

    /** The folder part of a mailbox URL, as the frontend builds it (FolderModel.fullNameHash). */
    public static function folderHash(string $folderName): string
    {
        return (string) \preg_replace_callback(
            '~[^a-z0-9._-]+~iu',
            static fn (array $m): string => \rtrim(\strtr(\base64_encode(
                \json_encode($m[0], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
            ), '+/', '-_'), '='),
            $folderName
        );
    }
}
