<?php

declare(strict_types=1);

namespace OCA\X2Mail\Listeners;

use OCA\X2Mail\ContextChat\IndexService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\User\Events\UserDeletedEvent;

/**
 * A deleted user's mails leave Context Chat.
 *
 * @implements IEventListener<Event>
 */
class UserDeletedListener implements IEventListener
{
    public function __construct(private IndexService $indexService)
    {
    }

    public function handle(Event $event): void
    {
        if ($event instanceof UserDeletedEvent) {
            $this->indexService->forget($event->getUser()->getUID());
        }
    }
}
