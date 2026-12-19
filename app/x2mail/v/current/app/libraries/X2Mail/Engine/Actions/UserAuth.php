<?php

namespace X2Mail\Engine\Actions;

use X2Mail\Engine\Notifications;
use X2Mail\Engine\Model\MainAccount;
use X2Mail\Engine\Exceptions\ClientException;
use X2Mail\Engine\Cookies;

trait UserAuth
{
	private MainAccount|false|null $oMainAuthAccount = false;

	/** The host supplies the identity. Only server settings may come from the instance domain. */
	protected function accountFromNcSession() : ?MainAccount
	{
		$host = \X2Mail\Engine\Host::get();
		if (!$host->isSsoLogin()) {
			return null;
		}
		$uid = $host->ssoUid();
		$email = \X2Mail\Mail\Base\Utils::Trim((string) $host->ssoEmail());
		if (null === $uid || '' === $uid || !\str_contains($email, '@')) {
			return null;
		}
		$email = \X2Mail\Engine\IDN::emailToAscii($email);
		$mailDomain = \X2Mail\Mail\Base\Utils::getEmailAddressDomain($email);
		$provider = $this->DomainProvider();
		$domain = $provider->Load($mailDomain, true);
		if (!$domain) {
			$instance = \trim($this->Config()->Get('login', 'default_domain', ''));
			$domain = $instance ? $provider->Load($instance) : null;
			if (!$domain) {
				$this->logWrite(
					"No domain config for '{$mailDomain}' and no usable instance domain — run occ x2mail:setup",
					\LOG_WARNING,
					'LOGIN'
				);
				return null;
			}
			$domain->SetAliasName($mailDomain);
			$this->logWrite(
				"Domain '{$mailDomain}' has no config; using instance domain '{$domain->Name()}' server settings",
				\LOG_INFO,
				'LOGIN'
			);
		}
		return new MainAccount($domain, $email, $uid);
	}

	/**
	 * The account of the request: always the mailbox of the SSO session.
	 *
	 * @throws \X2Mail\Engine\Exceptions\ClientException
	 */
	public function getAccountFromToken(bool $bThrowExceptionOnFalse = true): ?MainAccount
	{
		return $this->getMainAccountFromToken($bThrowExceptionOnFalse);
	}

	/**
	 * @throws \X2Mail\Engine\Exceptions\ClientException
	 */
	public function getMainAccountFromToken(bool $bThrowExceptionOnFalse = true): ?MainAccount
	{
		if (false === $this->oMainAuthAccount) {
			try {
				$this->oMainAuthAccount = $this->accountFromNcSession();
			} catch (\Throwable $e) {
				if ($bThrowExceptionOnFalse) {
					throw $e;
				}
				$this->oMainAuthAccount = null;
			}
		}
		if (!$this->oMainAuthAccount && $bThrowExceptionOnFalse) {
			throw new ClientException(Notifications::InvalidToken->value, null, 'No SSO session');
		}
		return $this->oMainAuthAccount;
	}

	public function Logout(bool $bMain) : void
	{
//		Cookies::clear(Utils::SESSION_TOKEN);
		// cookie of the former additional accounts, cleared for sessions that still carry it
		Cookies::clear('x2madditional');
		$bMain && Cookies::clear(self::AUTH_SPEC_TOKEN_KEY);
	}
}
