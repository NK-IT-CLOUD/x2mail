<?php

namespace X2Mail\Engine\Actions;

use X2Mail\Engine\Notifications;
use X2Mail\Engine\Model\Account;
use X2Mail\Engine\Model\MainAccount;
use X2Mail\Engine\Exceptions\ClientException;
use X2Mail\Engine\Cookies;
use X2Mail\Engine\SensitiveString;

trait UserAuth
{
	/**
	 * @var bool | null | MainAccount
	 */
	private $oMainAuthAccount = false;

	/**
	 * @throws \X2Mail\Engine\Exceptions\ClientException
	 */
	protected function resolveLoginCredentials(string $sEmail, SensitiveString $oPassword): array
	{
		$sEmail = \X2Mail\Engine\IDN::emailToAscii(\X2Mail\Mail\Base\Utils::Trim($sEmail));

		$sNewEmail = $sEmail;
		$this->Plugins()->RunHook('login.credentials.step-1', array(&$sNewEmail));
		if ($sNewEmail) {
			$sEmail = $sNewEmail;
		}

		$oDomain = null;
		$oDomainProvider = $this->DomainProvider();

		// When email address is missing the domain, try to add it
		if (!\str_contains($sEmail, '@')) {
			$this->logWrite("The email address '{$sEmail}' is incomplete", \LOG_INFO, 'LOGIN');
			if (!$oDomain) {
				$sDefDomain = \trim($this->Config()->Get('login', 'default_domain', ''));
				if (\strlen($sDefDomain)) {
					if ('HTTP_HOST' === $sDefDomain || 'SERVER_NAME' === $sDefDomain) {
						$sDefDomain = \preg_replace('/:[0-9]+$/D', '', $_SERVER[$sDefDomain]);
					} else if ('gethostname' === $sDefDomain) {
						$sDefDomain = \gethostname();
					}
					$sEmail .= '@' . $sDefDomain;
					$this->logWrite("Default domain '{$sDefDomain}' will be used.", \LOG_INFO, 'LOGIN');
				} else {
					$this->logWrite('Default domain not configured.', \LOG_INFO, 'LOGIN');
				}
			}
		}

		$sNewEmail = $sEmail;
		$sPassword = $oPassword->getValue();
		$this->Plugins()->RunHook('login.credentials.step-2', array(&$sNewEmail, &$sPassword));
		$this->logMask($sPassword);
		if ($sNewEmail) {
			$sEmail = $sNewEmail;
		}

		$sImapUser = $sEmail;
		$sSmtpUser = $sEmail;
		if (\str_contains($sEmail, '@')
		 && ($oDomain || ($oDomain = $oDomainProvider->Load(\X2Mail\Mail\Base\Utils::getEmailAddressDomain($sEmail), true)))
		) {
			$sEmail = $oDomain->ImapSettings()->fixUsername($sEmail);
			$sImapUser = $oDomain->ImapSettings()->fixUsername($sImapUser);
			$sSmtpUser = $oDomain->SmtpSettings()->fixUsername($sSmtpUser);
		}

		$sNewEmail = $sEmail;
		$sNewImapUser = $sImapUser;
		$sNewSmtpUser = $sSmtpUser;
		$this->Plugins()->RunHook('login.credentials', array(&$sNewEmail, &$sNewImapUser, &$sPassword, &$sNewSmtpUser));

		$oPassword->setValue($sPassword);

		return [
			'email' => $sNewEmail ?: $sEmail,
			'domain' => $oDomain,
			'imapUser' => $sNewImapUser ?: $sImapUser,
			'smtpUser' => $sNewSmtpUser ?: $sSmtpUser,
			'pass' => $oPassword
		];
	}

	/**
	 * @throws \X2Mail\Engine\Exceptions\ClientException
	 */
	public function LoginProcess(string $sEmail, SensitiveString $oPassword): MainAccount
	{
		// SSO-only: the sole legitimate credential is the OIDC bridge sentinel
		// (oidc_login|{uid}), which beforeLogin() swaps for the real OAUTHBEARER
		// token. X2Mail has no password authentication.
		if (!\str_starts_with($oPassword->getValue(), 'oidc_login|')) {
			throw new ClientException(Notifications::AuthError->value);
		}

		// The sentinel only says "use the SSO token"; the address and uid must be
		// the SSO session's own identity, never a value posted by the client.
		$oHost = \X2Mail\Engine\Host::get();
		$sSsoEmail = (string) $oHost->ssoEmail();
		$sSsoUid = (string) $oHost->ssoUid();
		if ('' === $sSsoEmail || '' === $sSsoUid
		 || 0 !== \strcasecmp(\trim($sEmail), $sSsoEmail)
		 || $oPassword->getValue() !== 'oidc_login|' . $sSsoUid
		) {
			$this->logWrite(
				"Login for '{$sEmail}' refused: not the SSO identity '{$sSsoEmail}'",
				\LOG_WARNING,
				'LOGIN'
			);
			throw new ClientException(Notifications::AuthError->value);
		}

		$aCredentials = $this->resolveLoginCredentials($sEmail, $oPassword);

		if (!\str_contains($aCredentials['email'], '@') || !\strlen($oPassword)) {
			throw new ClientException(Notifications::InvalidInputArgument->value);
		}

		$oDomain = $this->DomainProvider()->getByEmailAddress($aCredentials['email']);

		$oAccount = null;
		try {
			$oAccount = new MainAccount;
			$oAccount->setCredentials(
				$aCredentials['domain'],
				$aCredentials['email'],
				$aCredentials['imapUser'],
				$oPassword,
				$aCredentials['smtpUser']
//				,new SensitiveString($oPassword)
			);
			$this->Plugins()->RunHook('filter.account', array($oAccount));
			if (!$oAccount) {
				throw new ClientException(Notifications::AccountFilterError->value);
			}
		} catch (\Throwable $oException) {
			$this->LoggerAuthHelper($oAccount, $sEmail);
			throw $oException;
		}

		$this->imapConnect($oAccount, true);
		// Must be here due to bug #1241
		$this->SetMainAuthAccount($oAccount);
		$this->Plugins()->RunHook('login.success', array($oAccount));

		$this->SetAuthToken($oAccount);

		return $oAccount;
	}

	/**
	 * Reconstructs the MainAccount from the NC SSO session instead of a login POST
	 * or an auth cookie. Primary account-resolution path — called unconditionally
	 * by getMainAccountFromToken().
	 *
	 * Sources the email from HostBridge::ssoEmail() and uses the sentinel
	 * password 'oidc_login|<uid>'; beforeLogin() swaps the sentinel for the live
	 * OAUTHBEARER token on every connect (for both IMAP and SMTP), so there is no
	 * token-expiry issue and no separate SMTP password is needed — mirroring the
	 * 5-arg setCredentials() call in LoginProcess().
	 *
	 * The sentinel SensitiveString is passed by reference into
	 * resolveLoginCredentials() (which may mutate it via the login.credentials.step-2
	 * hook) and then into setCredentials() — the same contract as LoginProcess().
	 * Under the NC-only deployment no plugin registers that hook, so the sentinel
	 * reaches setCredentials() unchanged and beforeLogin() swaps it for the live
	 * token at connect.
	 *
	 * Identity comes from the host bridge (Nextcloud: the email claim user_oidc
	 * validated at login, or the admin override; standalone: the validated token
	 * claims), server settings come from the instance: when the
	 * identity's domain has no domain config of its own, the instance domain named
	 * by login.default_domain supplies the IMAP/SMTP/Sieve settings. One instance is
	 * one tenant with one server set, so every own domain works without per-domain
	 * provisioning — which matters because x2mail:setup consolidates to a single
	 * domain config and would delete any hand-placed extras on its next run.
	 */
	protected function accountFromNcSession() : ?MainAccount
	{
		$oHost = \X2Mail\Engine\Host::get();
		if (!$oHost->isSsoLogin()) {
			return null;
		}
		$sEmail = $oHost->ssoEmail();
		if (!$sEmail || !\str_contains($sEmail, '@')) {
			return null;
		}
		// Self-contained guard: never build a uid-less 'oidc_login|' sentinel that
		// would still pass LoginProcess()'s str_starts_with('oidc_login|') check.
		$sUid = $oHost->ssoUid();
		if (!$sUid) {
			return null;
		}
		// Sentinel password — beforeLogin() swaps it for the live OIDC token at connect.
		$oPassword = new SensitiveString('oidc_login|' . $sUid);
		$aCred = $this->resolveLoginCredentials($sEmail, $oPassword);
		if (!($aCred['domain'] instanceof \X2Mail\Engine\Model\Domain)) {
			// Own domain without its own config: one instance = one tenant = one server
			// set, so borrow the instance domain's IMAP/SMTP/Sieve settings while the
			// identity stays the token email. login.default_domain is written by both
			// setup paths (occ x2mail:setup and the admin setup controller), so no
			// per-domain provisioning is needed for current or future own domains.
			$sMailDomain = \X2Mail\Mail\Base\Utils::getEmailAddressDomain($sEmail);
			$sInstanceDomain = \trim($this->Config()->Get('login', 'default_domain', ''));
			$oFallback = $sInstanceDomain ? $this->DomainProvider()->Load($sInstanceDomain) : null;
			if (!$oFallback) {
				$this->logWrite(
					"No domain config for '{$sMailDomain}' and no usable instance domain"
					. ' — run occ x2mail:setup',
					\LOG_WARNING,
					'LOGIN'
				);
				return null;
			}
			// Cosmetic only (serialised as aliasName) — records the real email domain.
			$oFallback->SetAliasName($sMailDomain);
			$aCred['domain'] = $oFallback;
			// resolveLoginCredentials() skipped fixUsername() because it found no domain;
			// apply the instance domain's normalisation so own-domain logins are cased
			// exactly like instance-domain ones (fixUsername = IDN-ascii + lowerLogin).
			$aCred['email'] = $oFallback->ImapSettings()->fixUsername($aCred['email']);
			$aCred['imapUser'] = $oFallback->ImapSettings()->fixUsername($aCred['imapUser']);
			$aCred['smtpUser'] = $oFallback->SmtpSettings()->fixUsername($aCred['smtpUser']);
			$this->logWrite(
				"Domain '{$sMailDomain}' has no config; using instance domain"
				. " '{$oFallback->Name()}' server settings",
				\LOG_INFO,
				'LOGIN'
			);
		}
		$oAccount = new MainAccount;
		$oAccount->setCredentials(
			$aCred['domain'], $aCred['email'], $aCred['imapUser'], $oPassword, $aCred['smtpUser']
		);
		return $oAccount;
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
		if (false === $this->oMainAuthAccount) try {
			$this->oMainAuthAccount = $this->accountFromNcSession();
			if (!$this->oMainAuthAccount && $bThrowExceptionOnFalse) {
				throw new ClientException(Notifications::InvalidToken->value, null, 'No SSO session');
			}
		} catch (\Throwable $e) {
			if ($bThrowExceptionOnFalse) {
				throw $e;
			}
			// Normalise the sentinel: leaving it at `false` would return false against
			// this method's own ?MainAccount return type.
			$this->oMainAuthAccount = null;
		}

		return $this->oMainAuthAccount;
	}

	public function SetMainAuthAccount(MainAccount $oAccount): void
	{
		$this->oMainAuthAccount = $oAccount;
	}

	public function SetAuthToken(MainAccount $oAccount): void
	{
		$this->SetMainAuthAccount($oAccount);
	}

	/**
	 * Logout methods
	 */

	public function Logout(bool $bMain) : void
	{
//		Cookies::clear(Utils::SESSION_TOKEN);
		// cookie of the former additional accounts, cleared for sessions that still carry it
		Cookies::clear('x2madditional');
		$bMain && Cookies::clear(self::AUTH_SPEC_TOKEN_KEY);
	}

	/**
	 * @throws \X2Mail\Engine\Exceptions\ClientException
	 */
	protected function imapConnect(Account $oAccount, bool $bAuthLog = false, ?\X2Mail\Mail\Imap\ImapClient $oImapClient = null): void
	{
		try {
			if (!$oImapClient) {
				$oImapClient = $this->ImapClient();
			}
			$oAccount->ImapConnectAndLogin($this->Plugins(), $oImapClient, $this->Config());
		} catch (ClientException $oException) {
			throw $oException;
		} catch (\X2Mail\Mail\Net\Exceptions\ConnectionException
			| \X2Mail\Mail\Net\Exceptions\SocketReadException
			| \X2Mail\Mail\Net\Exceptions\SocketReadTimeoutException
			| \X2Mail\Mail\Net\Exceptions\SocketWriteException $oException) {
			throw new ClientException(Notifications::ConnectionError->value, $oException);
		} catch (\X2Mail\Mail\Imap\Exceptions\LoginBadCredentialsException $oException) {
			if ($bAuthLog) {
				$this->LoggerAuthHelper($oAccount);
			}

			if ($this->Config()->Get('imap', 'show_login_alert', true)) {
				throw new ClientException(Notifications::AuthError->value, $oException, $oException->getAlertFromStatus());
			} else {
				throw new ClientException(Notifications::AuthError->value, $oException);
			}
		} catch (\X2Mail\Mail\Imap\Exceptions\NegativeResponseException $oException) {
			// The server answered, but did not judge the login (RFC 5530 UNAVAILABLE and the like)
			throw new ClientException(Notifications::MailServerError->value, $oException);
		} catch (\Throwable $oException) {
			throw new ClientException(Notifications::AuthError->value, $oException);
		}
	}

}
