<?php

declare(strict_types=1);

namespace OCA\X2Mail\Controller;

use OCA\X2Mail\ContextChat\EngineMailbox;
use OCA\X2Mail\ContextChat\IndexService;
use OCA\X2Mail\ContextChat\Settings;
use OCA\X2Mail\Util\EngineHelper;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

class ContextChatController extends Controller
{
    /** Seconds one indexing step may spend on fetching mails. */
    private const STEP_SECONDS = 8.0;

    public function __construct(
        string $appName,
        IRequest $request,
        private IndexService $indexService,
        private Settings $settings,
        private EngineHelper $engineHelper,
        private LoggerInterface $logger,
        private ?string $userId,
    ) {
        parent::__construct($appName, $request);
    }

    /**
     * One indexing step for the signed-in user. The open X2Mail page calls it
     * again and again; "more" tells it whether work is left right now.
     */
    #[NoAdminRequired]
    public function step(): JSONResponse
    {
        if (
            null === $this->userId
            || !$this->indexService->isAvailable()
            || !$this->settings->isActiveFor($this->userId)
        ) {
            if (null !== $this->userId) {
                $this->indexService->forgetInactive($this->userId);
            }
            return new JSONResponse(['state' => 'off']);
        }

        $this->engineHelper->startApp();
        $actions = \X2Mail\Engine\Api::Actions();
        $account = $actions->getAccountFromToken(false);
        if (!$account) {
            return new JSONResponse(['state' => 'no-account']);
        }

        try {
            $mailClient = $actions->MailClient();
            if (!$mailClient->ImapClient()->IsLoggined()) {
                $account->ImapConnectAndLogin($actions->Plugins(), $mailClient->ImapClient(), $actions->Config());
            }
            $result = $this->indexService->step(
                $this->userId,
                new EngineMailbox($mailClient),
                \microtime(true) + self::STEP_SECONDS
            );
        } catch (\Throwable $e) {
            $this->logger->warning(
                'X2Mail Context Chat: indexing step failed: ' . $e->getMessage(),
                ['exception' => $e]
            );
            return new JSONResponse(['state' => 'error'], 500);
        }

        return new JSONResponse(['state' => 'on'] + $result);
    }

    #[NoAdminRequired]
    public function saveUserSettings(bool $enabled = false, int $age_days = Settings::DEFAULT_AGE_DAYS): JSONResponse
    {
        if (null === $this->userId) {
            return new JSONResponse(['error' => 'Not signed in'], 401);
        }
        if ($enabled && !$this->settings->isAllowedByAdmin()) {
            return new JSONResponse(['error' => 'Not enabled by the administrator'], 403);
        }
        if (!$enabled) {
            // Switching off must always work, whatever age the form still carries.
            $this->settings->setEnabledByUser($this->userId, false);
            $this->indexService->forget($this->userId);
            return new JSONResponse(['status' => 'ok']);
        }
        try {
            $this->settings->setUserAgeDays($this->userId, $age_days);
        } catch (\InvalidArgumentException $e) {
            return new JSONResponse(['error' => $e->getMessage()], 400);
        }
        $this->settings->setEnabledByUser($this->userId, true);
        return new JSONResponse(['status' => 'ok']);
    }

    /** Admin only: no NoAdminRequired attribute. */
    public function saveAdminSettings(bool $enabled = false, int $max_age_days = 0): JSONResponse
    {
        try {
            $this->settings->setAdminMaxAgeDays($max_age_days);
        } catch (\InvalidArgumentException $e) {
            return new JSONResponse(['error' => $e->getMessage()], 400);
        }
        $this->settings->setAllowedByAdmin($enabled);
        return new JSONResponse(['status' => 'ok']);
    }
}
