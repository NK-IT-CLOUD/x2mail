<?php

// The polyfill always converts this way, the options are only accepted.
\defined('IDNA_NONTRANSITIONAL_TO_ASCII') || \define('IDNA_NONTRANSITIONAL_TO_ASCII', 16);
\defined('IDNA_NONTRANSITIONAL_TO_UNICODE') || \define('IDNA_NONTRANSITIONAL_TO_UNICODE', 32);
\defined('INTL_IDNA_VARIANT_UTS46') || \define('INTL_IDNA_VARIANT_UTS46', 1);

if (!\function_exists('idn_to_ascii')) {
	function idn_to_ascii(string $domain) {
		return \X2Mail\Engine\Intl\Idn::toAscii($domain);
	}
}

if (!\function_exists('idn_to_utf8')) {
	function idn_to_utf8(string $domain) {
		return \X2Mail\Engine\Intl\Idn::toUtf8($domain);
	}
}
