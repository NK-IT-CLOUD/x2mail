<?php

namespace X2Mail\Engine\Model;

use X2Mail\Engine\Exceptions\ClientException;
use X2Mail\Engine\Notifications;
use X2Mail\Engine\Providers\Storage\Enumerations\StorageType;
use X2Mail\Engine\SensitiveString;

class MainAccount extends Account
{
	private ?SensitiveString $sCryptKey = null;

	public function CryptKey() : string
	{
		if (!$this->sCryptKey) {
			// Keep the original .cryptkey derivation for existing PGP backups and rollbacks.
			$keyContext = 'oidc_login|' . $this->ssoUid;
			$oStorage = \X2Mail\Engine\Api::Actions()->StorageProvider();
			$sKey = $oStorage->Get($this, StorageType::ROOT->value, '.cryptkey');
			if (false === $sKey) {
				$sKey = \X2Mail\Engine\Crypt::EncryptToJSON(
					\sha1($keyContext . APP_SALT),
					$keyContext
				);
				if (!$oStorage->Put($this, StorageType::ROOT->value, '.cryptkey', $sKey)) {
					throw new ClientException(Notifications::CryptKeyError->value);
				}
			}
			try {
				$sKey = \X2Mail\Engine\Crypt::DecryptFromJSON($sKey, $keyContext);
			} catch (\JsonException $error) {
				throw new ClientException(Notifications::CryptKeyError->value, $error);
			}
			if (!\is_string($sKey) || !\preg_match('/^[0-9a-f]{40}$/iD', $sKey)) {
				throw new ClientException(Notifications::CryptKeyError->value);
			}
			$this->sCryptKey = new SensitiveString(\hex2bin($sKey));
		}
		return $this->sCryptKey;
	}
}
