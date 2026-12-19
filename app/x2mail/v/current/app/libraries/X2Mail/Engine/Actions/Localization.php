<?php

namespace X2Mail\Engine\Actions;

trait Localization
{
	public function GetLanguage(): string
	{
		$oConfig = $this->Config();
		$sLanguage = $oConfig->Get('webmail', 'language', 'en');
		if ($oAccount = $this->getAccountFromToken(false)) {
			$sLanguage = $this->ValidateLanguage($this->detectClientLanguage(), $sLanguage);
			if ($oConfig->Get('webmail', 'allow_languages_on_settings', true)
			 && ($oSettings = $this->SettingsProvider()->Load($oAccount))) {
				$sLanguage = $oSettings->GetConf('language', $sLanguage);
			}
		}
		$sHookLanguage = $sLanguage = $this->ValidateLanguage($sLanguage) ?: 'en';
		$this->integration()->language($sHookLanguage);
		return $this->ValidateLanguage($sHookLanguage, $sLanguage);
	}

	public function ValidateLanguage(string $sLanguage, string $sDefault = '', bool $bAllowEmptyResult = false): string
	{
		$sResult = \X2Mail\Engine\L10n::validLanguage($sLanguage)
		?: \X2Mail\Engine\L10n::validLanguage($sDefault);

		if ($sResult || $bAllowEmptyResult) {
			return $sResult ?: '';
		}

		$sResult = $this->Config()->Get('webmail', 'language', 'en');
		return \X2Mail\Engine\L10n::validLanguage($sResult) ? $sResult : 'en';
	}

	public function detectClientLanguage(): string
	{
		$aLangs = $aList = array();

		$sAcceptLang = \strtolower(\X2Mail\Mail\Base\Http::GetServer('HTTP_ACCEPT_LANGUAGE', 'en'));
		if (!empty($sAcceptLang) && \preg_match_all('/([a-z]{1,8}(?:-[a-z]{1,8})?)(?:;q=([0-9.]+))?/', $sAcceptLang, $aList)) {
			$aLangs = \array_combine($aList[1], $aList[2]);
			foreach ($aLangs as $n => $v) {
				$aLangs[$n] = $v ? $v : 1;
			}

			\arsort($aLangs, SORT_NUMERIC);
		}

		foreach (\array_keys($aLangs) as $sLang) {
			$sLang = $this->ValidateLanguage($sLang, '', true);
			if (!empty($sLang)) {
				return $sLang;
			}
		}

		return '';
	}

	public function StaticI18N(string $sKey): string
	{
		static $sLang = null;
		static $aLang = null;

		if (null === $sLang) {
			$sLang = $this->GetLanguage();
		}

		if (null === $aLang) {
			$sLang = $this->ValidateLanguage($sLang, 'en');
			$aLang = \X2Mail\Engine\L10n::load($sLang, 'static');
			$this->integration()->translations($sLang, $aLang);
		}

		return $aLang[$sKey] ?? $sKey;
	}

	public function compileLanguage(string $sLanguage) : string
	{
		$sLanguage = \strtr($sLanguage, '_', '-');

		$aResultLang = \json_decode(\file_get_contents(APP_VERSION_ROOT_PATH.'app/localization/langs.json'), true);
		$langs = \array_flip(\X2Mail\Engine\L10n::getLanguages());
		$aResultLang['LANGS_NAMES'] = \array_intersect_key($aResultLang['LANGS_NAMES'], $langs);
		$aResultLang['LANGS_NAMES_EN'] = \array_intersect_key($aResultLang['LANGS_NAMES_EN'], $langs);

		$aResultLang = \array_replace_recursive(
			$aResultLang,
			\X2Mail\Engine\L10n::load($sLanguage, 'user')
		);

		$this->integration()->translations($sLanguage, $aResultLang);

		$sResult = \json_encode($aResultLang, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_NUMERIC_CHECK);

		$sTimeFormat = '';
		$options = [$sLanguage, \substr($sLanguage, 0, 2), 'en'];
		foreach ($options as $lang) {
			$sFileName = APP_VERSION_ROOT_PATH.'app/localization/'.$lang.'/relativetimeformat.js';
			if (\is_file($sFileName)) {
				$sTimeFormat = \preg_replace('/^\\s+/', '', \file_get_contents($sFileName));
				break;
			}
		}

		return "document.documentElement.lang = '{$sLanguage}';\nrl.I18N={$sResult};\nrl.relativeTime = {$sTimeFormat};";
	}
}
