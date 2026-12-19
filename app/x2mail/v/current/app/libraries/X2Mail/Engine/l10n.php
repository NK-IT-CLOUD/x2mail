<?php

namespace X2Mail\Engine;

abstract class L10n
{
	public static function getLanguages() : array
	{
		static $languages;
		if (null === $languages) {
			$languages = [];
			foreach (\glob(APP_VERSION_ROOT_PATH . 'app/localization/*/user.json') as $file) {
				$languages[] = \basename(\dirname($file));
			}
			\sort($languages);
		}
		return $languages;
	}

	public static function validLanguage(string $sLanguage) : ?string
	{
		$aLang = static::getLanguages();
		$sLanguage = \strtr($sLanguage, '_', '-');
		if (!\in_array($sLanguage, $aLang)) {
			if (\str_contains($sLanguage, '-')) {
				$sLanguage = \strtok($sLanguage, '-');
			}
		}
		return \in_array($sLanguage, $aLang) ? $sLanguage : null;
	}

	/**
	 * When $sLanguage is like 'sv-SE', it tries to load and merge (in order): en, sv and sv-SE
	 * $sFile is either 'static' or 'user'
	 */
	public static function load(string $sLanguage, string $sFile) : array
	{
		$sLanguage = \strtr($sLanguage, '_', '-');
		$aLangs = \array_unique(['en', \explode('-', $sLanguage)[0], $sLanguage]);
		$aLang = [];
		foreach ($aLangs as $sLanguage) {
			$file = APP_VERSION_ROOT_PATH."app/localization/{$sLanguage}/{$sFile}.json";
			if (\is_file($file)) {
				$aLang = \array_replace_recursive($aLang, \json_decode(\file_get_contents($file), true));
			}
		}
		return $aLang;
	}

}
