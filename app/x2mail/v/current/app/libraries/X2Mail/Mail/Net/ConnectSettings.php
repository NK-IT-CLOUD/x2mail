<?php

/*
 * This file is part of MailSo.
 *
 * (c) 2022 DJMaze
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace X2Mail\Mail\Net;

/**
 * @category MailSo
 * @package Net
 */
class ConnectSettings implements \JsonSerializable
{
	public string $host;

	public int $port;

	/**
	 * stream timeout in seconds
	 */
	public int $timeout = 10;

	// none, TLS, STARTTLS
	public int $type = 9; // ConnectionSecurityType::AUTO_DETECT

	public SSLContext $ssl;

	public bool $lowerLogin = true;

	public string $username = '';

	public function __construct()
	{
		$this->ssl = new SSLContext;
	}

	public function fixUsername(string $value) : string
	{
		$value = \X2Mail\Engine\IDN::emailToAscii($value);
		// Convert to lowercase
		if ($this->lowerLogin) {
			$value = \mb_strtolower($value);
		}
		return $value;
	}

	public static function fromArray(array $aSettings) : static
	{
		/** @phpstan-ignore new.static */
		$object = new static;
		$object->host = $aSettings['host'];
		$object->port = $aSettings['port'];
		$object->type = $aSettings['type'] ?? $aSettings['secure'] ?? \X2Mail\Mail\Net\Enumerations\ConnectionSecurityType::AUTO_DETECT->value;
		if (isset($aSettings['timeout'])) {
			$object->timeout = $aSettings['timeout'];
		}
		if (isset($aSettings['lowerLogin'])) {
			$object->lowerLogin = !empty($aSettings['lowerLogin']);
		}
		$object->ssl = SSLContext::fromArray($aSettings['ssl'] ?? []);
		return $object;
	}

	#[\ReturnTypeWillChange]
	public function jsonSerialize()
	{
		return array(
			'host' => $this->host,
			'port' => $this->port,
			'type' => $this->type,
			'timeout' => $this->timeout,
			'lowerLogin' => $this->lowerLogin,
			'ssl' => $this->ssl
		);
	}

}
