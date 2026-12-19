<?php

final class StandaloneIntegration extends \X2Mail\Engine\HostIntegration
{
	protected const ROOT = __DIR__;
	protected const JS = ['js/session-guard.js', 'js/theme.js'];
	protected const CSS = ['css/nc-theming.css', '../../app/x2mail/v/current/static/css/mail.css'];

	/**
	 * @param array<string, mixed> $aResult
	 */
	public function appData(array &$aResult) : void
	{
		if (isset($aResult['System']) && \is_array($aResult['System'])) {
			$aResult['System']['customLogoutLink'] = '/oidc/logout';
			// The client logout ends the SSO session, so no idle timer may trigger it.
			$aResult['AutoLogout'] = 0;
			$sPrimaryColor = \X2Mail\Standalone\Runtime::primaryColor();
			if (null !== $sPrimaryColor) {
				$aResult['System']['x2wPrimaryColor'] = $sPrimaryColor;
			}
		}
	}

	public function addressBook(): ?object
	{
		return null === \X2Mail\Standalone\Runtime::dav()
			? null
			: \X2Mail\Standalone\Dav\AddressBookFactory::fromRuntime(new \X2Mail\Standalone\Log());
	}
}
