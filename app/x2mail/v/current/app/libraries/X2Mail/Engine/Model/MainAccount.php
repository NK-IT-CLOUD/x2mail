<?php

namespace X2Mail\Engine\Model;

use X2Mail\Engine\Utils;
use X2Mail\Engine\Exceptions\ClientException;
use X2Mail\Engine\Notifications;
use X2Mail\Engine\Providers\Storage\Enumerations\StorageType;
use X2Mail\Engine\SensitiveString;

class MainAccount extends Account
{
	private ?SensitiveString $sCryptKey = null;

	public static function NewInstanceFromTokenArray(
		\X2Mail\Engine\Actions $oActions,
		array $aAccountHash,
		bool $bThrowExceptionOnFalse = false
	) : ?MainAccount {
		$oAccount = parent::NewInstanceFromTokenArray($oActions, $aAccountHash, $bThrowExceptionOnFalse);

		return $oAccount instanceof MainAccount ? $oAccount : null;
	}

	public function CryptKey() : string
	{
		if (!$this->sCryptKey) {
			// X2Mail: the key is sealed with the SSO placeholder of the account
			// ('oidc_login|<uid>'); there is no password it could be re-sealed from.
			$oStorage = \X2Mail\Engine\Api::Actions()->StorageProvider();
			$sKey = $oStorage->Get($this, StorageType::ROOT->value, '.cryptkey');
			if (!$sKey) {
				$sKey = \X2Mail\Engine\Crypt::EncryptToJSON(
					\sha1($this->ImapPass() . APP_SALT),
					$this->ImapPass()
				);
				$oStorage->Put($this, StorageType::ROOT->value, '.cryptkey', $sKey);
			}
			$sKey = \X2Mail\Engine\Crypt::DecryptFromJSON($sKey, $this->ImapPass());
			if (!$sKey) {
				throw new ClientException(Notifications::CryptKeyError->value);
			}
			$this->sCryptKey = new SensitiveString(\hex2bin($sKey));
		}
		return $this->sCryptKey;
	}

/*
	// Stores settings in MainAccount
	public function settings() : \X2Mail\Engine\Settings
	{
		return \X2Mail\Engine\Api::Actions()->SettingsProvider()->Load($this);
	}
*/
}
