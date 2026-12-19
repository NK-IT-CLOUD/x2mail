<?php

final class NextcloudIntegration extends \X2Mail\Engine\HostIntegration
{
	protected const ROOT = __DIR__;
	protected const JS = ['js/webdav.js', 'js/message.js', 'js/composer.js', 'js/messagelist.js', 'js/folderlist.js', 'js/avatars.js'];
	protected const CSS = ['style.css'];
	protected const TEMPLATES = ['PopupsNextcloudFiles', 'PopupsNextcloudCalendars'];

	public function translations(string $language, array &$strings): void
	{
		foreach (\array_unique(['en', $language]) as $locale) {
			$file = __DIR__ . '/langs/' . $locale . '.json';
			if (\is_file($file)) {
				$strings = \array_replace_recursive($strings, \json_decode(\file_get_contents($file), true, 512, JSON_THROW_ON_ERROR));
			}
		}
	}

	public function json(string $method): ?array
	{
		return match ($method) {
			'DoNextcloudSaveMsg' => $this->NextcloudSaveMsg(),
			'DoNextcloudAttachFile' => $this->NextcloudAttachFile(),
			'DoNextcloudAvatars' => $this->NextcloudAvatars(),
			default => null,
		};
	}

	private function jsonParam(string $key, mixed $default): mixed
	{
		return \X2Mail\Engine\Api::Actions()->GetActionParam($key, $default);
	}

	private function jsonResponse(string $name, array $result): array
	{
		return \X2Mail\Engine\Api::Actions()->DefaultResponse($result, [], $name);
	}

	private static function isLoggedIn(): bool
	{
		return \OCP\Server::get(\OCP\IUserSession::class)->isLoggedIn();
	}

	private static function getUserFolder(): ?\OCP\Files\Folder
	{
		$user = \OCP\Server::get(\OCP\IUserSession::class)->getUser();
		if (!$user) {
			return null;
		}
		return \OCP\Server::get(\OCP\Files\IRootFolder::class)
			->getUserFolder($user->getUID());
	}

	/**
	 * Profile pictures for mail addresses of local users. Only users the current user may see
	 * (system address book) and only pictures a user has set, so everyone else keeps initials.
	 */
	public function NextcloudAvatars() : array
	{
		$aResult = [];
		$aEmails = $this->jsonParam('emails', []);
		if (\is_array($aEmails)) {
			$oContacts = \OCP\Server::get(\OCP\Contacts\IManager::class);
			$oAvatars = \OCP\Server::get(\OCP\IAvatarManager::class);
			$oUrl = \OCP\Server::get(\OCP\IURLGenerator::class);
			foreach (\array_slice(\array_unique(\array_filter($aEmails, 'is_string')), 0, 200) as $sEmail) {
				foreach ($oContacts->search($sEmail, ['EMAIL'], ['strict_search' => true, 'limit' => 5]) as $aContact) {
					$sUid = $aContact['UID'] ?? '';
					if (empty($aContact['isLocalSystemBook']) || !\is_string($sUid) || '' === $sUid
					 || !\in_array(\strtolower($sEmail), \array_map('strtolower', (array) ($aContact['EMAIL'] ?? [])), true)) {
						continue;
					}
					if ($oAvatars->getAvatar($sUid)->isCustomAvatar()) {
						$aResult[$sEmail] = $oUrl->linkToRoute('core.avatar.getAvatar', ['userId' => $sUid, 'size' => 64]);
					}
					break;
				}
			}
		}
		return $this->jsonResponse(__FUNCTION__, $aResult);
	}

	public function NextcloudAttachFile() : array
	{
		$aResult = [
			'success' => false,
			'tempName' => ''
		];
		$sFile = $this->jsonParam('file', '');
		if (\str_contains($sFile, '..') || \str_contains($sFile, "\0")) {
			return $this->jsonResponse(__FUNCTION__, $aResult);
		}
		$userFolder = self::getUserFolder();
		if ($userFolder && $userFolder->nodeExists($sFile)) {
			$node = $userFolder->get($sFile);
			if ($node instanceof \OCP\Files\File && $fp = $node->fopen('rb')) {
				$oActions = \X2Mail\Engine\Api::Actions();
				$oAccount = $oActions->getAccountFromToken();
				if ($oAccount) {
					$sSavedName = 'nextcloud-file-' . \sha1($sFile . \microtime());
					if (!$oActions->FilesProvider()->PutFile($oAccount, $sSavedName, $fp)) {
						$aResult['error'] = 'failed';
					} else {
						$aResult['tempName'] = $sSavedName;
						$aResult['success'] = true;
					}
				}
			}
		}
		return $this->jsonResponse(__FUNCTION__, $aResult);
	}

	public function NextcloudSaveMsg() : array
	{
		$sSaveFolder = \ltrim($this->jsonParam('folder', ''), '/');
//		$aValues = \X2Mail\Engine\Api::Actions()->decodeRawKey($this->jsonParam('msgHash', ''));
		$msgHash = $this->jsonParam('msgHash', '');
		$aValues = \json_decode(\X2Mail\Mail\Base\Utils::UrlSafeBase64Decode($msgHash), true);
		$aResult = [
			'folder' => '',
			'filename' => '',
			'success' => false
		];
		if (\str_contains($sSaveFolder, '..') || \str_contains($sSaveFolder, "\0")) {
			return $this->jsonResponse(__FUNCTION__, $aResult);
		}
		if ($sSaveFolder && !empty($aValues['folder']) && !empty($aValues['uid'])) {
			$oActions = \X2Mail\Engine\Api::Actions();
			$oMailClient = $oActions->MailClient();
			if (!$oMailClient->ImapClient()->IsLoggined()) {
				$oAccount = $oActions->getAccountFromToken();
				$oAccount->ImapConnectAndLogin($oMailClient->ImapClient(), $oActions->Config());
			}

			$sSaveFolder = $sSaveFolder ?: 'Emails';
			$userFolder = self::getUserFolder();
			$saveFolder = $userFolder?->getOrCreateFolder($sSaveFolder);
			$aResult['folder'] = $sSaveFolder;
			$aResult['filename'] = \X2Mail\Mail\Base\Utils::SecureFileName(
				\mb_substr($this->jsonParam('filename', '') ?: \date('YmdHis'), 0, 100)
			) . '.' . \md5($msgHash) . '.eml';

			$oMailClient->MessageMimeStream(
				function ($rResource) use ($saveFolder, &$aResult) {
					if (\is_resource($rResource) && $saveFolder) {
						$saveFolder->newFile($aResult['filename'], $rResource);
						$aResult['success'] = true;
					}
				},
				(string) $aValues['folder'],
				(int) $aValues['uid'],
				isset($aValues['mimeIndex']) ? (string) $aValues['mimeIndex'] : ''
			);
		}

		return $this->jsonResponse(__FUNCTION__, $aResult);
	}

	public function attachments(\X2Mail\Engine\AttachmentsAction $data): void
	{
		if (static::isLoggedIn() && 'nextcloud' === $data->action) {
			$userFolder = self::getUserFolder();
			if ($userFolder) {
				$sSaveFolder = \ltrim($this->jsonParam('NcFolder', ''), '/');
				if (\str_contains($sSaveFolder, '..') || \str_contains($sSaveFolder, "\0")) {
					return;
				}
				$sSaveFolder = $sSaveFolder ?: 'Attachments';
				$saveFolder = $userFolder->getOrCreateFolder($sSaveFolder);
				$data->result = true;
				foreach ($data->items as $aItem) {
					$sSavedFileName = empty($aItem['fileName']) ? 'file.dat' : $aItem['fileName'];
					$sUniqueName = $saveFolder->getNonExistingName($sSavedFileName);
					if (!empty($aItem['data'])) {
						$saveFolder->newFile($sUniqueName, $aItem['data']);
					} else if (!empty($aItem['fileHash'])) {
						$fFile = $data->filesProvider->GetFile($data->account, $aItem['fileHash'], 'rb');
						if (\is_resource($fFile)) {
							$saveFolder->newFile($sUniqueName, $fFile);
							if (\is_resource($fFile)) {
								\fclose($fFile);
							}
						}
					}
				}
			}
		}
	}

	public function appData(array &$aResult) : void
	{
		if (!empty($aResult['Auth'])) {
			// The idle logout is off; a per-user value from before the setting was hidden stays without effect.
			$aResult['AutoLogout'] = 0;
			$ocUser = \OCP\Server::get(\OCP\IUserSession::class)->getUser();
			$sUID = $ocUser->getUID();
			$oUrlGen = \OCP\Server::get(\OCP\IURLGenerator::class);
			$sWebDAV = $oUrlGen->getAbsoluteURL($oUrlGen->linkTo('', 'remote.php') . '/dav');
			$aResult['Nextcloud'] = [
				'UID' => $sUID,
				'WebDAV' => $sWebDAV,
				'CalDAV' => $this->calendarEnabled()
//				'WebDAV_files' => $sWebDAV . '/files/' . $sUID
			];
		}
	}

	public function language(string &$sLanguage) : void
	{
		if (!\X2Mail\Engine\Api::Config()->Get('webmail', 'allow_languages_on_settings', true)) {
			$aResultLang = \X2Mail\Engine\L10n::getLanguages();
			$userId = \OCP\Server::get(\OCP\IUserSession::class)->getUser()->getUID();
			$userLang = \OCP\Server::get(\OCP\Config\IUserConfig::class)->getValueString($userId, 'core', 'lang', 'en');
			$userLang = \strtr($userLang, '_', '-');
			$sLanguage = $this->determineLocale($userLang, $aResultLang) ?: "en";
		}
	}

	/**
	 * Determine locale from user language.
	 *
	 * @param string $langCode The name of the input.
	 * @param array  $languagesArray The value of the array.
	 *
	 * @return string return locale
	 */
	private function determineLocale(string $langCode, array $languagesArray) : ?string
	{
		// Direct check for the language code
		if (\in_array($langCode, $languagesArray)) {
			return $langCode;
		}

		// Check without country code
		if (\str_contains($langCode, '-')) {
			$langCode = \explode('-', $langCode)[0];
			if (\in_array($langCode, $languagesArray)) {
				return $langCode;
			}
		}

		// Check with uppercase country code
		$langCodeWithUpperCase = $langCode . '-' . \strtoupper($langCode);
		if (\in_array($langCodeWithUpperCase, $languagesArray)) {
			return $langCodeWithUpperCase;
		}

		// If no match is found
		return null;
	}

	public function addressBook(): ?object
	{
		if (!self::isLoggedIn()) {
			return null;
		}
		require_once __DIR__ . '/NextcloudAddressBook.php';
		return new \NextcloudAddressBook();
	}

	private function calendarEnabled(): bool
	{
		// Preserve the existing calendar preference, without loading executable files.
		$base = APP_PRIVATE_DATA . 'configs/plugin-nextcloud';
		if (\is_file($base . '.json')) {
			$data = \json_decode((string) @\file_get_contents($base . '.json'), true);
		} elseif (\is_file($base . '.ini')) {
			$data = @\parse_ini_file($base . '.ini', true);
		}
		$value = $data['plugin']['calendar'] ?? null;
		if ($value === null) {
			return \OCP\Server::get(\OCP\App\IAppManager::class)->isEnabledForUser('calendar');
		}
		return \filter_var(\is_array($value) ? ($value[0] ?? false) : $value, FILTER_VALIDATE_BOOLEAN);
	}
}
