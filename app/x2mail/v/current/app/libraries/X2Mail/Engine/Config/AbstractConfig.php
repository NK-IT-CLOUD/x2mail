<?php

namespace X2Mail\Engine\Config;

abstract class AbstractConfig implements \ArrayAccess, \JsonSerializable
{
	private string $sFile;

	private array $aData;

	private bool $bUseApcCache;

	private string $sFileHeader;

	private bool $bReadFailed = false;

	public function __construct(string $sFileName, string $sFileHeader = '')
	{
		$this->sFile = \APP_PRIVATE_DATA.'configs/'.\trim($sFileName);

		$this->sFileHeader = $sFileHeader;
		$this->aData = $this->defaultValues();

		$this->bUseApcCache = defined('APP_USE_APCU_CACHE') && APP_USE_APCU_CACHE &&
			\X2Mail\Mail\Base\Utils::FunctionsCallable(array('apcu_fetch', 'apcu_store'));
	}

	public function offsetExists($offset) : bool
	{
		return false;
	}

	#[\ReturnTypeWillChange]
	public function offsetGet($offset)
	{
		$offset = \explode('/', $offset, 2);
		$this->Get($offset[0], $offset[1]);
	}

	public function offsetSet($offset, $value) : void
	{
		$offset = \explode('/', $offset, 2);
		$this->Set($offset[0], $offset[1], $value);
	}

	public function offsetUnset($offset) : void
	{
	}

	protected abstract function defaultValues() : array;

	public function IsInited() : bool
	{
		return \is_array($this->aData) && \count($this->aData);
	}

	#[\ReturnTypeWillChange]
	public function jsonSerialize()
	{
		return $this->aData;;
	}

	/**
	 * @param mixed $mDefault = null
	 *
	 * @return mixed
	 */
	public function Get(string $sSection, string $sName, $mDefault = null)
	{
		return isset($this->aData[$sSection][$sName][0])
			? $this->aData[$sSection][$sName][0]
			: $mDefault;
	}

	/**
	 * @param mixed $mParamValue
	 */
	public function Set(string $sSectionKey, string $sParamKey, $mParamValue) : void
	{
		if (isset($this->aData[$sSectionKey][$sParamKey][0])) {
			if (!\is_scalar($mParamValue)) {
				$mParamValue = null;
			}
			switch (\get_debug_type($this->aData[$sSectionKey][$sParamKey][0]))
			{
				case 'bool':
					$this->aData[$sSectionKey][$sParamKey][0] = (bool) $mParamValue;
					break;
				case 'float':
					$this->aData[$sSectionKey][$sParamKey][0] = (float) $mParamValue;
					break;
				case 'int':
					$this->aData[$sSectionKey][$sParamKey][0] = (int) $mParamValue;
					break;
				case 'string':
				default:
					$this->aData[$sSectionKey][$sParamKey][0] = (string) $mParamValue;
					break;
			}
		} else if ('custom' === $sSectionKey) {
			$this->aData[$sSectionKey][$sParamKey] = array((string) $mParamValue);
		}
	}

	public function getDecrypted(string $sSection, string $sName, $mDefault = null)
	{
		// $salt = \basename($this->sFile) not possible due to X2Mail\Engine\Plugins\Property
		if (!empty($this->aData[$sSection][$sName][0])) try {
			return \X2Mail\Engine\Crypt::DecryptFromJSON($this->aData[$sSection][$sName][0], \APP_SALT);
		} catch (\Throwable $e) {
		}
		return $mDefault;
	}

	public function setEncrypted(string $sSectionKey, string $sParamKey, $mParamValue) : void
	{
		// $salt = \basename($this->sFile) not possible due to X2Mail\Engine\Plugins\Property
		$mParamValue = \X2Mail\Engine\Crypt::EncryptToJSON($mParamValue, \APP_SALT);
		$this->Set($sSectionKey, $sParamKey, $mParamValue);
	}

	private function cacheKey() : string
	{
		return 'config:'.\sha1($this->sFile).':';
	}

	private function loadDataFromCache() : bool
	{
		if ($this->bUseApcCache) {
			$iMTime = \filemtime($this->sFile);
			$iMTime = \is_int($iMTime) && 0 < $iMTime ? $iMTime : 0;

			if (0 < $iMTime) {
				$sKey = $this->cacheKey();

				$sTimeHash = \apcu_fetch($sKey.'time');
				if ($sTimeHash && $sTimeHash === \md5((string) $iMTime)) {
					$aFetchData = \apcu_fetch($sKey.'data');
					if (\is_array($aFetchData)) {
						$this->aData = $aFetchData;
						return true;
					}
				}
			}
		}

		return false;
	}

	private function storeDataToCache() : bool
	{
		if ($this->bUseApcCache) {
			$iMTime = \filemtime($this->sFile);
			$iMTime = \is_int($iMTime) && 0 < $iMTime ? $iMTime : 0;

			if (0 < $iMTime) {
				$sKey = $this->cacheKey();

				\apcu_store($sKey.'time', \md5((string) $iMTime));
				\apcu_store($sKey.'data', $this->aData);

				return true;
			}
		}

		return false;
	}

	private function clearCache() : bool
	{
		if ($this->bUseApcCache) {
			$sKey = $this->cacheKey();

			\apcu_delete($sKey.'time');
			\apcu_delete($sKey.'data');

			return true;
		}

		return false;
	}

	public function Load() : bool
	{
		$sFile = $this->sFile;
		if (!\file_exists($sFile) && \str_ends_with($sFile, '.json')) {
			$sFile = \str_replace('.json', '.ini', $sFile);
		}
		if (\file_exists($sFile) && \is_readable($sFile)) {
			if ($this->loadDataFromCache()) {
				$this->bReadFailed = false;
				return true;
			}

			$aData = $this->loadFile($sFile);
			if (null !== $aData) {
				foreach ($aData as $sSectionKey => $aSectionValue) {
					if (\is_array($aSectionValue)) {
						foreach ($aSectionValue as $sParamKey => $mParamValue) {
							$this->Set($sSectionKey, $sParamKey, $mParamValue);
						}
					}
				}

				unset($aData);

				$this->storeDataToCache();

				$this->bReadFailed = false;
				return true;
			}
		}

		// The file is there but could not be read or parsed, most likely because
		// another request is writing it right now. Saving the defaults over it
		// would lose every setting, so fail and keep Save() from doing so later.
		if (\file_exists($sFile)) {
			$this->bReadFailed = true;
			\error_log("X2Mail config failed loading {$sFile}");
			return false;
		}

		return $this->Save();
	}

	/**
	 * Saving is not atomic: an empty or cut off file can be a write in progress
	 * by another request, so read again a few times before giving up.
	 */
	private function loadFile(string $sFile) : ?array
	{
		$bJson = \str_ends_with($sFile, '.json');
		for ($i = 0; $i < 5; ++$i) {
			$i && \usleep(20000);
			$sData = @\file_get_contents($sFile);
			if (false !== $sData && \strlen($sData)) {
				$aData = $bJson ? \json_decode($sData, true) : @\parse_ini_string($sData, true);
				if (\is_array($aData)) {
					return $aData;
				}
			}
		}
		return null;
	}

	public function Save() : bool
	{
		if ($this->bReadFailed || (\file_exists($this->sFile) && !\is_writable($this->sFile))) {
			return false;
		}

		if (\str_ends_with($this->sFile, '.json')) {
			$this->clearCache();
			\X2Mail\Engine\Utils::saveFile($this->sFile, \json_encode($this, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES));
			// Remove old .ini file
			$sFile = \str_replace('.json', '.ini', $this->sFile);
			\file_exists($sFile) && \unlink($sFile);
			return true;
		}

		$sNewLine = "\n";

		$aResultLines = array();

		foreach ($this->aData as $sSectionKey => $aSectionValue) {
			if (\is_array($aSectionValue)) {
				$aResultLines[] = '';
				$aResultLines[] = '['.$sSectionKey.']';
				$bFirst = true;

				foreach ($aSectionValue as $sParamKey => $mParamValue) {
					if (\is_array($mParamValue)) {
						// Add comments
						if (!empty($mParamValue[1])) {
							if (!$bFirst) {
								$aResultLines[] = '';
							}
							foreach (\explode("\n", \str_replace("\r", '', $mParamValue[1])) as $sLine) {
								$aResultLines[] = '; ' . $sLine;
							}
						}

						// Add value
						$bFirst = false;

						$sValue = '""';
						switch (\get_debug_type($mParamValue[0]))
						{
							case 'bool':
								$sValue = $mParamValue[0] ? 'On' : 'Off';
								break;
							case 'float':
							case 'int':
								$sValue = $mParamValue[0];
								break;
							case 'string':
							default:
								$sValue = '"'.\addcslashes($mParamValue[0], '\\"').'"';
								break;
						}

						$aResultLines[] = $sParamKey.' = '.$sValue;
					}
				}
			}
		}

		$this->clearCache();

		\X2Mail\Engine\Utils::saveFile($this->sFile,
			(\strlen($this->sFileHeader) ? $this->sFileHeader : '').
			$sNewLine.\implode($sNewLine, $aResultLines));

		return true;
	}
}
