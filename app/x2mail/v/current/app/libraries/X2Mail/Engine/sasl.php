<?php

namespace X2Mail\Engine;

/** OAuth mechanisms in preference order for IMAP, SMTP and ManageSieve. */
enum SASL
{
	case OAUTHBEARER;
	case XOAUTH2;

	/** @param callable(string): bool $advertised */
	public static function select(callable $advertised) : ?self
	{
		foreach (self::cases() as $mechanism) {
			if ($advertised($mechanism->name)) {
				return $mechanism;
			}
		}
		return null;
	}

	/** RFC 7628 §3.2.3 requires a single control-A. XOAUTH2 uses an empty reply. */
	public function errorResponse() : string
	{
		return $this === self::OAUTHBEARER ? 'AQ==' : '';
	}

	public function authenticate(string $username, #[\SensitiveParameter] string $accessToken) : string
	{
		// RFC 7628 and the XOAUTH2 initial client response.
		return \base64_encode(match ($this) {
			self::OAUTHBEARER => "n,a={$username},\x01auth=Bearer {$accessToken}\x01\x01",
			self::XOAUTH2 => "user={$username}\x01auth=Bearer {$accessToken}\x01\x01",
		});
	}
}
