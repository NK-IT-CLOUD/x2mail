<?php

namespace X2Mail\Engine\Actions;

use X2Mail\Engine\Enumerations\Capa;

trait Contacts
{
	/**
	 * @var \X2Mail\Engine\Providers\AddressBook
	 */
	protected $oAddressBookProvider = null;

	public function AddressBookProvider(?\X2Mail\Engine\Model\Account $oAccount = null): \X2Mail\Engine\Providers\AddressBook
	{
		if (null === $this->oAddressBookProvider) {
			$oDriver = null;
			try {
//				if ($this->oConfig->Get('contacts', 'enable', false)) {
				if ($this->GetCapa(Capa::CONTACTS->value)) {
					$oDriver = $this->fabrica('address-book');
				}
				if ($oAccount && $oDriver) {
					$oDriver->SetEmail($this->GetMainEmail($oAccount));
				}
			} catch (\Throwable $e) {
				\X2Mail\Engine\Log::error('AddressBook', $e->getMessage()."\n".$e->getTraceAsString());
				$oDriver = null;
//				$oDriver = new \X2Mail\Engine\Providers\AddressBook\PdoAddressBook();
			}
			$this->oAddressBookProvider = new \X2Mail\Engine\Providers\AddressBook($oDriver);
			$this->oAddressBookProvider->SetLogger($this->oLogger);
		}

		return $this->oAddressBookProvider;
	}

	public function DoContacts() : array
	{
		$oAccount = $this->getAccountFromToken();

		$sSearch = \trim($this->GetActionParam('Search', ''));
		$iOffset = (int) $this->GetActionParam('Offset', 0);
		$iLimit = (int) $this->GetActionParam('Limit', 20);
		$iOffset = 0 > $iOffset ? 0 : $iOffset;
		$iLimit = 0 > $iLimit ? 20 : $iLimit;

		$iResultCount = 0;
		$mResult = array();

		$oAbp = $this->AddressBookProvider($oAccount);
		if ($oAbp->IsActive()) {
			$iResultCount = 0;
			$mResult = $oAbp->GetContacts($iOffset, $iLimit, $sSearch, $iResultCount);
		}

		return $this->DefaultResponse(array(
			'Offset' => $iOffset,
			'Limit' => $iLimit,
			'Count' => $iResultCount,
			'Search' => $sSearch,
			'Writable' => $oAbp->CanWrite(),
			'List' => $mResult
		));
	}

	public function DoContactsDelete() : array
	{
		$oAccount = $this->getAccountFromToken();
		$aUids = \explode(',', (string) $this->GetActionParam('uids', ''));

		$aFilteredUids = \array_filter(\array_map('intval', $aUids));

		$bResult = false;
		if (\count($aFilteredUids) && $this->AddressBookProvider($oAccount)->IsActive()) {
			$bResult = $this->AddressBookProvider($oAccount)->DeleteContacts($aFilteredUids);
		}

		return $this->DefaultResponse($bResult);
	}

	public function DoContactSave() : array
	{
		$oAccount = $this->getAccountFromToken();

		$bResult = false;
		$oContact = null;

		$provider = $this->AddressBookProvider($oAccount);
		if ($provider->IsActive() && $this->HasActionParam('uid')) {
			$oContact = new \X2Mail\Engine\Providers\AddressBook\Classes\Contact();
			if ($this->GetActionParam('uid')) {
				// An update must never fall back to creating or replacing a whole card.
				$oContact->IdContactStr = (string) $this->GetActionParam('cardUid', '');
				$oContact->uri = (string) $this->GetActionParam('cardUri', '');
				$oContact->revision = (string) $this->GetActionParam('revision', '');
				$edits = \json_decode((string) $this->GetActionParam('edits', ''), true);
				if ($oContact->IdContactStr !== '' && $oContact->revision !== '' && \is_array($edits) && $edits) {
					$oContact->edits = $edits;
					$bResult = $provider->ContactSave($oContact);
				}
			} elseif ($this->HasActionParam('jCard')) {
				$vCard = \Sabre\VObject\Reader::readJson($this->GetActionParam('jCard'));
				if ($vCard instanceof \Sabre\VObject\Component\VCard) {
					$vCard->remove('UID');
					$vCard->UID = \X2Mail\Engine\UUID::generate();
					$oContact->setVCard($vCard);
					$bResult = $provider->ContactSave($oContact);
				}
			}
		}

		return $this->DefaultResponse(array(
			'ResultID' => $bResult ? $oContact->id : '',
			'Result' => $bResult
		));
	}

	public function UploadContacts(?array $aFile, int $iError) : array
	{
		$oAccount = $this->getAccountFromToken();

		$mResponse = false;

		if ($oAccount && UPLOAD_ERR_OK === $iError && \is_array($aFile)) {
			$sSavedName = 'upload-post-'.\md5($aFile['name'].$aFile['tmp_name']);
			if (!$this->FilesProvider()->MoveUploadedFile($oAccount, $sSavedName, $aFile['tmp_name'])) {
				$iError = \X2Mail\Engine\Enumerations\UploadError::ON_SAVING->value;
			} else {
				$mData = $this->FilesProvider()->GetFile($oAccount, $sSavedName);
				if ($mData) {
					$sFileStart = \fread($mData, 128);
					\rewind($mData);
					if (false !== $sFileStart) {
						$sFileStart = \trim($sFileStart);
						$isVcf = \str_contains($sFileStart, 'BEGIN:VCARD');
						$delimiter = \substr_count($sFileStart, ',') >= \substr_count($sFileStart, ';') ? ',' : ';';
						if ($isVcf || \str_contains($sFileStart, $delimiter)) {
							$provider = $this->AddressBookProvider($oAccount);
							if ($provider->CanWrite()) {
								$contacts = $isVcf
									? \X2Mail\Engine\Providers\AddressBook\Utils::VcfStreamToContacts($mData)
									: \X2Mail\Engine\Providers\AddressBook\Utils::CsvStreamToContacts($mData, $delimiter);
								$mResponse = $this->processContactFile($contacts, $provider, ($_POST['preview'] ?? '') === '1');
							}
						}
					}
				}

				if (\is_resource($mData)) {
					\fclose($mData);
				}

				unset($mData);
				$this->FilesProvider()->Clear($oAccount, $sSavedName);
			}
		}

		if (UPLOAD_ERR_OK !== $iError) {
			$iClientError = 0;
			$sError = \X2Mail\Engine\Enumerations\UploadError::getUserMessage($iError, $iClientError);
			if (!empty($sError)) {
				return $this->FalseResponse($iClientError, $sError);
			}
		}

		return $this->DefaultResponse($mResponse);
	}

	public function RawContactsVcf() : bool
	{
		$oAccount = $this->getAccountFromToken();

		\header('Content-Type: text/x-vcard; charset=UTF-8');
		\header('Content-Disposition: attachment; filename="contacts.vcf"');
		\header('Accept-Ranges: none');
		\header('Content-Transfer-Encoding: binary');

		$this->Http()->ServerNoCache();

		$oAddressBookProvider = $this->AddressBookProvider($oAccount);
		return $oAddressBookProvider->IsActive() ?
			$oAddressBookProvider->Export('vcf') : false;
	}

	public function RawContactsCsv() : bool
	{
		$oAccount = $this->getAccountFromToken();

		\header('Content-Type: text/csv; charset=UTF-8');
		\header('Content-Disposition: attachment; filename="contacts.csv"');
		\header('Accept-Ranges: none');
		\header('Content-Transfer-Encoding: binary');

		$this->Http()->ServerNoCache();

		$oAddressBookProvider = $this->AddressBookProvider($oAccount);
		return $oAddressBookProvider->IsActive() ?
			$oAddressBookProvider->Export('csv') : false;
	}

	private function processContactFile(iterable $contacts, \X2Mail\Engine\Providers\AddressBook $provider, bool $preview): array|int
	{
		$count = 0;
		try {
			if ($preview) {
				return \X2Mail\Engine\Providers\AddressBook\Utils::previewContacts($contacts);
			}
			foreach ($contacts as $contact) {
				$contact->importing = true;
				if ($provider->ContactSave($contact)) {
					++$count;
				}
			}
		} catch (\Throwable $e) {
			$this->logException($e);
		}
		return $count;
	}
}
