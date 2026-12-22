<?php

namespace X2Mail\Engine\Providers\AddressBook\Classes;

use Sabre\VObject\Component\VCard;

/**
 * @property-read ?VCard $vCard read-only via __get()
 */
class Contact implements \JsonSerializable
{
	public string $id = '';

	public string $IdContactStr = '';

//	public string $Display;

	public int $Changed;

	public bool $ReadOnly = false;

	public string $AddressBookName = '';

	/**
	 * Used for CardDAV synchronization
	 */
	public string $Etag = '';
	public string $uri = '';
	public string $revision = '';
	public ?array $edits = null;
	public bool $importing = false;

	protected ?VCard $vCard = null;

	function __construct()
	{
		$this->Changed = \time();
	}

	/** Cards keep international domains as ASCII (xn--…). */
	public function storeAsciiDomains() : void
	{
		foreach ($this->vCard?->select('EMAIL') ?? [] as $email) {
			$email->setValue(\X2Mail\Engine\IDN::emailToAscii((string) $email));
		}
		if (\is_array($this->edits['email'] ?? null)) {
			$this->edits['email'] = \array_map(
				static fn($email) => \is_string($email) ? \X2Mail\Engine\IDN::emailToAscii($email) : $email,
				$this->edits['email']
			);
		}
	}

	function __get($k)
	{
		if ('vCard' === $k) {
			return $this->vCard;
		}
	}

/*
	public function GetEmails() : array
	{
		$aResult = array();
		foreach ($this->vCard->EMAIL as $oProperty) {
			$aResult[] = $oProperty->Value;
		}
		return \array_unique($aResult);
	}
*/
	public function setVCard(VCard $oVCard) : void
	{
		if ($oVCard->PHOTO && !empty($oVCard->PHOTO->parameters['ENCODING'])) {
			$oVCard->VERSION = '3.0';
		}
		if (VCard::VCARD40 != $oVCard->getDocumentType()) {
			$oVCard = $oVCard->convert(VCard::VCARD40);
		}

		// KDE KAddressBook X-CRYPTO entry
		// https://github.com/sabre-io/vobject/issues/589
		$oVCard->select('X-CRYPTO')
		|| $oVCard->add('X-CRYPTO', '', [
			'allowed' => 'PGP/INLINE,PGP/MIME,S/MIME,S/MIMEOpaque',
			'signpref' => 'Ask',
			'encryptpref' => 'Ask'
		]);

		$aWarnings = $oVCard->validate(3);
//		\error_log(\print_r($aWarnings,1));
		$this->vCard = $oVCard;
		$sUid = (string) $oVCard->UID;
		if (empty($sUid)) {
			$sUid = \X2Mail\Engine\UUID::generate();
//			$this->vCard->UID = $sUid;
		}
/*
		$rev = new \DateTime($oVCard->REV[0]->getJsonValue());
		$this->Changed = $rev->getTimestamp();
*/
		$this->IdContactStr = $sUid;
	}

	#[\ReturnTypeWillChange]
	public function jsonSerialize()
	{
		$groups = [];
		foreach ($this->vCard?->select('CATEGORIES') ?? [] as $property) {
			foreach ($property->getParts() as $group) {
				if (\is_string($group) && $group !== '') {
					$groups[] = $group;
				}
			}
		}
		// The client shows international domains in Unicode, the card keeps them as stored.
		$vCard = $this->vCard ? clone $this->vCard : null;
		foreach ($vCard?->select('EMAIL') ?? [] as $email) {
			$email->setValue(\X2Mail\Engine\IDN::emailToUtf8((string) $email));
		}
		$data = array(
			'groups' => \array_values(\array_unique($groups)),
			'formattedName' => (string) $this->vCard?->FN,
			'@Object' => 'Object/Contact',
			'id' => $this->id,
			'readOnly' => $this->ReadOnly,
			'cardUid' => $this->IdContactStr,
			'cardUri' => $this->uri,
			'revision' => $this->revision,
			'jCard' => $vCard
		);
		if ($this->AddressBookName) {
			$data['addressBookName'] = $this->AddressBookName;
		}
		return $data;
	}
}
