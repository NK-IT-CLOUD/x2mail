<?php

namespace X2Mail\Engine;

class KeyPathHelper
{
	static public function ReadReceiptCache(string $sEmail, string $sFolderFullName, int $iUid) : string
	{
		return '/ReadReceipt/'.$sEmail.'/'.$sFolderFullName.'/'.$iUid;
	}

	static public function LangCache(string $sLanguage, string $sIntegrationHash) : string
	{
		return '/LangCache/'.$sIntegrationHash.'/'.$sLanguage.'/App/'.APP_VERSION.'/';
	}

	static public function IntegrationJsCache(string $sIntegrationHash) : string
	{
		return '/IntegrationJsCache/'.$sIntegrationHash.'/'.APP_VERSION.'/';
	}
}
