<?php

namespace X2Mail\Engine\Providers;

use X2Mail\Engine\IDN;

/**
 * Cards store international domains as ASCII (xn--…), the client shows and
 * sends them in Unicode. Searches and saves are converted here for every host.
 */
class AddressBook extends AbstractProvider
{
	/**
	 * @var \X2Mail\Engine\Providers\AddressBook\AddressBookInterface
	 */
	private $oDriver;

	public function __construct(?AddressBook\AddressBookInterface $oDriver)
	{
		$this->oDriver = $oDriver;
	}

	public function Test() : string
	{
		\sleep(1);
		return $this->oDriver ? $this->oDriver->Test() : 'Personal address book driver is not allowed';
	}

	public function IsActive() : bool
	{
		return $this->oDriver && $this->oDriver->IsSupported();
	}

	public function Sync() : bool
	{
		return $this->IsActive() ? $this->oDriver->Sync() : false;
	}

	public function CanWrite() : bool
	{
		return $this->IsActive() && $this->oDriver->CanWrite();
	}

	public function Export(string $sType = 'vcf') : bool
	{
		return $this->IsActive() ? $this->oDriver->Export($sType) : false;
	}

	public function ContactSave(AddressBook\Classes\Contact $oContact) : bool
	{
		if (!$this->IsActive()) {
			return false;
		}
		$oContact->storeAsciiDomains();
		return $this->oDriver->ContactSave($oContact);
	}

	public function DeleteContacts(array $aContactIds) : bool
	{
		return $this->IsActive() ? $this->oDriver->DeleteContacts($aContactIds) : false;
	}

	public function DeleteAllContacts(string $sEmail) : bool
	{
		return $this->IsActive() ? $this->oDriver->DeleteAllContacts($sEmail) : false;
	}

	public function GetContacts(int $iOffset = 0, int $iLimit = 20, string $sSearch = '', int &$iResultCount = 0) : array
	{
		if (!$this->IsActive()) {
			return array();
		}
		$iOffset = \max(0, $iOffset);
		$iLimit = 0 < $iLimit ? $iLimit : 20;
		$sSearch = \trim($sSearch);
		$sAscii = IDN::emailToAscii($sSearch);
		$aResult = $this->oDriver->GetContacts($iOffset, $iLimit, $sAscii, $iResultCount);
		// Other clients may have stored the domain in Unicode.
		return $iResultCount || $sAscii === $sSearch
			? $aResult
			: $this->oDriver->GetContacts($iOffset, $iLimit, $sSearch, $iResultCount);
	}

	public function GetContactByEmail(string $sEmail) : ?AddressBook\Classes\Contact
	{
		return $this->IsActive() ? $this->oDriver->GetContactByEmail($sEmail) : null;
	}

	public function GetContactByID($mID, bool $bIsStrID = false) : ?AddressBook\Classes\Contact
	{
		return $this->IsActive() ? $this->oDriver->GetContactByID($mID, $bIsStrID) : null;
	}

	/**
	 * @throws \InvalidArgumentException
	 */
	public function GetSuggestions(string $sSearch, int $iLimit = 20) : array
	{
		if (!$this->IsActive()) {
			return array();
		}
		$sAscii = IDN::emailToAscii($sSearch);
		$aResult = $this->oDriver->GetSuggestions($sAscii, $iLimit);
		if (!$aResult && $sAscii !== $sSearch) {
			$aResult = $this->oDriver->GetSuggestions($sSearch, $iLimit);
		}
		foreach ($aResult as &$aItem) {
			$aItem[0] = IDN::emailToUtf8($aItem[0]);
		}
		return $aResult;
	}

	public function IncFrec(array $aEmails, bool $bCreateAuto = true) : bool
	{
		return $this->IsActive() ? $this->oDriver->IncFrec($aEmails, $bCreateAuto) : false;
	}
}
