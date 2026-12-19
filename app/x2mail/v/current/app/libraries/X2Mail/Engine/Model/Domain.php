<?php
/**
 * Domain name is handled in lowercase punycode.
 * Because internationalized domain names can have uppercase or titlecase characters.
 */

namespace X2Mail\Engine\Model;

use X2Mail\Mail\Net\Enumerations\ConnectionSecurityType;

class Domain implements \JsonSerializable
{
	private string $Name;

	private \X2Mail\Mail\Imap\Settings $IMAP;

	private \X2Mail\Mail\Smtp\Settings $SMTP;

	private \X2Mail\Mail\Sieve\Settings $Sieve;

	private string $whiteList = '';

	private string $aliasName = '';

	function __construct(string $sName)
	{
		$this->Name = \strtolower(\idn_to_ascii($sName));
		$this->IMAP = new \X2Mail\Mail\Imap\Settings;
		$this->SMTP = new \X2Mail\Mail\Smtp\Settings;
		$this->Sieve = new \X2Mail\Mail\Sieve\Settings;
	}

	private function Normalize()
	{
		$this->IMAP->host = \trim($this->IMAP->host);
		$this->Sieve->host = \trim($this->Sieve->host);
		$this->SMTP->host = \trim($this->SMTP->host);
		$this->whiteList = \trim($this->whiteList);
	}

	public function Name() : string
	{
		return $this->Name;
	}

	public function SetAliasName(string $sAliasName) : void
	{
		$this->aliasName = \strtolower(\idn_to_ascii($sAliasName));
	}

	public function ImapSettings() : \X2Mail\Mail\Imap\Settings
	{
		return $this->IMAP;
	}

	public function SieveSettings() : \X2Mail\Mail\Sieve\Settings
	{
		return $this->Sieve;
	}

	public function SmtpSettings() : \X2Mail\Mail\Smtp\Settings
	{
		return $this->SMTP;
	}

	/**
	 * See jsonSerialize() for valid values
	 */
	public static function fromArray(string $sName, array $aDomain) : ?self
	{
		if (!\strlen($sName)) {
			return null;
		}
		$oDomain = new self($sName);
		if (!empty($aDomain['IMAP'])) {
			$oDomain->IMAP = \X2Mail\Mail\Imap\Settings::fromArray($aDomain['IMAP']);
			$oDomain->SMTP = \X2Mail\Mail\Smtp\Settings::fromArray($aDomain['SMTP']);
			$oDomain->Sieve = \X2Mail\Mail\Sieve\Settings::fromArray($aDomain['Sieve']);
			$oDomain->whiteList = (string) ($aDomain['whiteList'] ?? '');
		} else if (\strlen($aDomain['imapHost'] ?? '')) {
			// Old way
			$oDomain->IMAP->host = $aDomain['imapHost'];
			$oDomain->IMAP->port = (int) $aDomain['imapPort'];
			$oDomain->IMAP->type = (int) $aDomain['imapSecure'];

			$oDomain->Sieve->enabled = !empty($aDomain['useSieve']);
			$oDomain->Sieve->host = $aDomain['sieveHost'];
			$oDomain->Sieve->port = (int) $aDomain['sievePort'];
			$oDomain->Sieve->type = (int) $aDomain['sieveSecure'];

			$oDomain->SMTP->host = $aDomain['smtpHost'];
			$oDomain->SMTP->port = (int) $aDomain['smtpPort'];
			$oDomain->SMTP->type = (int) $aDomain['smtpSecure'];

			$oDomain->whiteList = (string) ($aDomain['whiteList'] ?? '');
		} else {
			return null;
		}
		$oDomain->Normalize();
		return $oDomain;
	}

	/**
	 * Read pre-JSON domain files without rewriting them.
	 */
	public static function fromIniArray(string $sName, array $aDomain) : ?self
	{
		$oDomain = null;
		if (\strlen($sName) && \strlen($aDomain['imap_host'] ?? '')) {
			$oDomain = new self($sName);

			$oDomain->IMAP->host = $aDomain['imap_host'];
			$oDomain->IMAP->port = (int) $aDomain['imap_port'];
			$oDomain->IMAP->type = self::StrConnectionSecurityTypeToCons($aDomain['imap_secure'] ?? '');

			$oDomain->Sieve->enabled = !empty($aDomain['sieve_use']);
			$oDomain->Sieve->host = $aDomain['sieve_host'] ?? '';
			$oDomain->Sieve->port = (int) ($aDomain['sieve_port'] ?? 4190);
			$oDomain->Sieve->type = self::StrConnectionSecurityTypeToCons($aDomain['sieve_secure'] ?? '');

			$oDomain->SMTP->host = $aDomain['smtp_host'];
			$oDomain->SMTP->port = (int) ($aDomain['smtp_port'] ?? 25);
			$oDomain->SMTP->type = self::StrConnectionSecurityTypeToCons($aDomain['smtp_secure'] ?? '');

			$oDomain->whiteList = $aDomain['white_list'] ?? '';

			$oDomain->Normalize();
		}
		return $oDomain;
	}

	/**
	 * Used by legacy fromIniArray()
	 */
	private static function StrConnectionSecurityTypeToCons(string $sType) : int
	{
		switch (\strtoupper($sType))
		{
			case 'SSL':
				return ConnectionSecurityType::SSL->value;
			case 'TLS':
				return ConnectionSecurityType::STARTTLS->value;
		}
		return ConnectionSecurityType::NONE->value;
	}

	#[\ReturnTypeWillChange]
	public function jsonSerialize()
	{
		$aResult = array(
			'IMAP' => $this->IMAP,
			'SMTP' => $this->SMTP,
			'Sieve' => $this->Sieve,
			'whiteList' => $this->whiteList
		);
		if ($this->aliasName) {
			$aResult['aliasName'] = $this->aliasName;
		}
		return $aResult;
	}
}
