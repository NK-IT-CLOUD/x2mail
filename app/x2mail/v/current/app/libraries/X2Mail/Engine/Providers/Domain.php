<?php
/**
 * Domain names are handled in lowercase punycode.
 * Because internationalized domain names can have uppercase or titlecase characters.
 */

namespace X2Mail\Engine\Providers;

use X2Mail\Engine\Providers\Domain\Wildcard;
use X2Mail\Mail\Cache\CacheClient;

final class Domain
{
	private const CACHE_KEY = '/WildCardDomainsCache/';

	private string $sDomainPath;

	private ?CacheClient $oCacher;

	public function __construct(string $sDomainPath, ?CacheClient $oCacher = null)
	{
		$this->sDomainPath = \rtrim(\trim($sDomainPath), '\\/');
		$this->oCacher = $oCacher;
	}

	private static function decodeFileName(string $sName) : string
	{
		return ('default' === $sName) ? '*' : \str_replace('_wildcard_', '*', $sName);
	}

	private static function encodeFileName(string $sName) : string
	{
		return ('*' === $sName) ? 'default' : \str_replace('*', '_wildcard_', \strtolower(\idn_to_ascii($sName)));
	}

	private function getWildcardDomainsLine() : string
	{
		if ($this->oCacher) {
			$sResult = $this->oCacher->Get(static::CACHE_KEY);
			if (\is_string($sResult)) {
				return $sResult;
			}
		}

		$aNames = [];
		foreach (['json', 'ini', 'alias'] as $extension) {
			foreach (\glob($this->sDomainPath . '/*.' . $extension) ?: [] as $file) {
				$name = \basename($file, '.' . $extension);
				if ('default' === $name || \str_contains($name, '_wildcard_')) {
					$aNames[] = self::decodeFileName($name);
				}
			}
		}

		$sResult = '';
		if ($aNames) {
			\rsort($aNames, SORT_STRING);
			$sResult = \implode(' ', \array_unique($aNames));
		}

		$this->oCacher && $this->oCacher->Set(static::CACHE_KEY, $sResult);

		return $sResult;
	}

	public function Load(string $sName, bool $bFindWithWildCard = false) : ?\X2Mail\Engine\Model\Domain
	{
		return $this->read($sName, $bFindWithWildCard, false);
	}

	private function read(string $sName, bool $bFindWithWildCard, bool $aliasTarget) : ?\X2Mail\Engine\Model\Domain
	{
		$sName = \strtolower(\idn_to_ascii($sName));
		if (!$aliasTarget && \in_array($sName, $this->getDisabled())) {
			return null;
		}

		$sRealFileBase = $this->sDomainPath . '/' . self::encodeFileName($sName);

		if (\file_exists($sRealFileBase.'.json')) {
			$aDomain = \json_decode(\file_get_contents($sRealFileBase.'.json'), true) ?: array();
			return \X2Mail\Engine\Model\Domain::fromArray($sName, $aDomain);
		}

		if (\file_exists($sRealFileBase.'.ini')) {
			$aDomain = \parse_ini_file($sRealFileBase.'.ini') ?: array();
			return \X2Mail\Engine\Model\Domain::fromIniArray($sName, $aDomain);
		}

		if (!$aliasTarget && \file_exists($sRealFileBase.'.alias')) {
			$sTarget = \trim(\file_get_contents($sRealFileBase.'.alias'));
			if (!empty($sTarget)) {
				$oDomain = $this->read($sTarget, false, true);
				$oDomain && $oDomain->SetAliasName($sName);
				return $oDomain;
			}
		}

		if ($bFindWithWildCard) {
			$sNames = $this->getWildcardDomainsLine();
			$sFoundValue = '';
			if (\strlen($sNames)
			 && Wildcard::ValidateWildcardValues($sName, $sNames, $sFoundValue)
			 && \strlen($sFoundValue)
			) {
				return $this->Load($sFoundValue);
			}
		}

		return null;
	}

	private function getDisabled() : array
	{
		$sFile = '';
		if (\file_exists($this->sDomainPath.'/disabled')) {
			$sFile = \file_get_contents($this->sDomainPath.'/disabled');
		}
		$aDisabled = array();
		// Legacy format used comma, we use newline
		$sItem = \strtok($sFile, ",\n");
		while (false !== $sItem) {
			$aDisabled[] = \strtolower(\idn_to_ascii($sItem));
			$sItem = \strtok(",\n");
		}
		return $aDisabled;
	}
}
