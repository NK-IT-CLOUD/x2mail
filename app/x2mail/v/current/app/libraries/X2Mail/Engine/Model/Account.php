<?php

namespace X2Mail\Engine\Model;

use X2Mail\Engine\Api;
use X2Mail\Engine\Notifications;
use X2Mail\Engine\Exceptions\ClientException;

abstract class Account implements \JsonSerializable
{
	private string $sName = '';

	private readonly string $sEmail;
	private readonly string $sSmtpUser;

	public function __construct(
		private readonly Domain $oDomain,
		string $email,
		protected readonly string $ssoUid
	) {
		if ('' === $ssoUid || !\str_contains($email, '@')) {
			throw new ClientException(Notifications::InvalidInputArgument->value);
		}
		$this->sEmail = $oDomain->ImapSettings()->fixUsername($email);
		$this->sSmtpUser = $oDomain->SmtpSettings()->fixUsername($email);
	}

	public function Email() : string
	{
		return $this->sEmail;
	}

	public function Name() : string
	{
		return $this->sName;
	}

	public function ImapUser() : string
	{
		return $this->sEmail;
	}

	public function SmtpUser() : string
	{
		return $this->sSmtpUser;
	}

	public function Domain() : ?Domain
	{
		return $this->oDomain;
	}

	public function Hash() : string
	{
		// Preserve the historical cache key (email and IMAP login).
		return \sha1($this->sEmail . APP_SALT . $this->ImapUser());
	}

	// Accounts are reconstructed from the host session on every request.
	public function __serialize() : array
	{
		throw new \LogicException('SSO accounts cannot be persisted');
	}

	public function __unserialize(array $data) : void
	{
		throw new \LogicException('SSO accounts cannot be restored from serialized data');
	}

	public function jsonSerialize() : array
	{
		return [
			'email' => $this->sEmail,
			'login' => $this->ImapUser(),
			'name' => $this->sName,
			'smtp' => ['user' => $this->sSmtpUser]
		];
	}

	public function ImapConnectAndLogin(\X2Mail\Mail\Imap\ImapClient $oImapClient, \X2Mail\Engine\Config\Application $oConfig) : bool
	{
		$oSettings = $this->Domain()->ImapSettings();
		$oSettings->timeout = \max($oSettings->timeout, (int) $oConfig->Get('imap', 'timeout', $oSettings->timeout));
		$oSettings->username = $this->ImapUser();

		$oSettings->expunge_all_on_delete = $oSettings->expunge_all_on_delete || !!$oConfig->Get('imap', 'use_expunge_all_on_delete', false);
		$oSettings->fast_simple_search = !(!$oSettings->fast_simple_search || !$oConfig->Get('imap', 'message_list_fast_simple_search', true));
		$oSettings->fetch_new_messages = !(!$oSettings->fetch_new_messages || !$oConfig->Get('imap', 'fetch_new_messages', true));
		$oSettings->force_select = $oSettings->force_select || !!$oConfig->Get('imap', 'use_force_selection', false);
		$oSettings->message_all_headers = $oSettings->message_all_headers || !!$oConfig->Get('imap', 'message_all_headers', false);
		$oSettings->search_filter = $oSettings->search_filter ?: \trim($oConfig->Get('imap', 'message_list_permanent_filter', ''));
//		$oSettings->body_text_limit = \min($oSettings->body_text_limit, (int) $oConfig->Get('imap', 'body_text_limit', 50));
//		$oSettings->thread_limit = \min($oSettings->thread_limit, (int) $oConfig->Get('imap', 'large_thread_limit', 50));

		$oImapClient->Settings = $oSettings;

		$oImapClient->Connect($oSettings);

		return $this->netClientLogin($oImapClient);
	}

	public function SmtpConnectAndLogin(\X2Mail\Mail\Smtp\SmtpClient $oSmtpClient) : bool
	{
		$oSettings = $this->Domain()->SmtpSettings();
		$oSettings->username = $this->SmtpUser();
		$oSettings->Ehlo = \X2Mail\Mail\Smtp\SmtpClient::EhloHelper();

		$oSmtpClient->Settings = $oSettings;

		$oSmtpClient->Connect($oSettings);
		return $this->netClientLogin($oSmtpClient);
	}

	public function SieveConnectAndLogin(\X2Mail\Mail\Sieve\SieveClient $oSieveClient)
	{
		$oSettings = $this->Domain()->SieveSettings();
		$oSettings->username = $this->ImapUser();

		$oSieveClient->Settings = $oSettings;

		$oSieveClient->Connect($oSettings);

		return $this->netClientLogin($oSieveClient);
	}

	private function netClientLogin(\X2Mail\Mail\Net\NetClient $client): bool
	{
		$settings = $client->Settings;
		$host = \X2Mail\Engine\Host::get();
		$uid = $host->ssoUid();
		if (!$this instanceof MainAccount || !$host->isSsoLogin() || $uid !== $this->ssoUid
		 || !($token = $host->mailAccessToken()) || \str_starts_with($token, 'oidc_login|')) {
			throw new ClientException(Notifications::AuthError->value, null, 'No access token for the mail server login');
		}

		Api::Actions()->logMask($token);
		$client->Login($settings, $token);
		return true;
	}
}
