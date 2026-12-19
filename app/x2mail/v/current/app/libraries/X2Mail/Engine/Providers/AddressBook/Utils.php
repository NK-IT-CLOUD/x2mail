<?php

namespace X2Mail\Engine\Providers\AddressBook;

use Sabre\VObject\Component\VCard;

class Utils
{
	private static $aMap = array(
		'title'               => 'FN',
		'name'                => 'FN',
		'fullname'            => 'FN',
		'displayname'         => 'FN',
		'last'                => 0,
		'lastname'            => 0,
		'givenname'           => 1,
		'first'               => 1,
		'firstname'           => 1,
		'middle'              => 2,
		'middlename'          => 2,
		'prefix'              => 3,
		'nameprefix'          => 3,
		'suffix'              => 4,
		'namesuffix'          => 4,
		'shortname'           => 'NICKNAME',
		'nickname'            => 'NICKNAME',
		'birthday'            => 'BDAY',

		'mobile'              => array('TEL', 'CELL'),
		'mobilephone'         => array('TEL', 'CELL'),

		'businessemail'       => array('EMAIL', 'WORK'),
		'businessemail2'      => array('EMAIL', 'WORK'),
		'businessemail3'      => array('EMAIL', 'WORK'),
		'businessphone'       => array('TEL', 'WORK'),
		'businessphone2'      => array('TEL', 'WORK'),
		'businessphone3'      => array('TEL', 'WORK'),
		'businessmobile'      => array('TEL', 'WORK,CELL'),
		'businessmobilephone' => array('TEL', 'WORK,CELL'),
		'businessweb'         => array('URL', 'WORK'),
		'businesswebpage'     => array('URL', 'WORK'),
		'businesswebsite'     => array('URL', 'WORK'),
		'companyphone'        => array('TEL', 'WORK'),
		'companymainphone'    => array('TEL', 'WORK'),

		'primaryphone'        => array('TEL', 'PREF,HOME'),
		'homephone'           => array('TEL', 'HOME'),
		'homephone2'          => array('TEL', 'HOME'),
		'homephone3'          => array('TEL', 'HOME'),
		'email'               => array('EMAIL', 'HOME'),
		'email2'              => array('EMAIL', 'HOME'),
		'email3'              => array('EMAIL', 'HOME'),
		'homeemail'           => array('EMAIL', 'HOME'),
		'homeemail2'          => array('EMAIL', 'HOME'),
		'homeemail3'          => array('EMAIL', 'HOME'),
		'primaryemail'        => array('EMAIL', 'HOME'),
		'primaryemail2'       => array('EMAIL', 'HOME'),
		'primaryemail3'       => array('EMAIL', 'HOME'),
		'emailaddress'        => array('EMAIL', 'HOME'),
		'email2address'       => array('EMAIL', 'HOME'),
		'email3address'       => array('EMAIL', 'HOME'),
		'personalemail'       => array('EMAIL', 'HOME'),
		'personalemail2'      => array('EMAIL', 'HOME'),
		'personalemail3'      => array('EMAIL', 'HOME'),
		'personalwebsite'     => array('URL', 'HOME'),

		'otheremail'          => 'EMAIL',
		'otherphone'          => 'TEL',
		'notes'               => 'NOTE',
		'company'             => 'ORG',
		'web'                 => 'URL',
		'webpage'             => 'URL',
		'website'             => 'URL'
/*
	TODO:
		'company'             => '',
		'department'          => '',
		'jobtitle'            => '',
		'officelocation'      => '',
		'homestreet'          => '',
		'homecity'            => '',
		'homestate'           => '',
		'homepostalcode'      => '',
		'homecountry'         => '',
		'businessstreet'      => '',
		'businesscity'        => '',
		'businessstate'       => '',
		'businesspostalcode'  => '',
		'businesscountry'     => '',
*/
	);

	public static function CsvStreamToContacts(/*resource*/ $rFile, string $sDelimiter) : iterable
	{
		\setlocale(LC_CTYPE, 'en_US.UTF-8');

		$aHeaders = \fgetcsv($rFile, 5000, $sDelimiter, '"', '');
		if (!$aHeaders || 3 >= \count($aHeaders)) {
			return;
		}
		foreach ($aHeaders as $iIndex => $sItemName) {
			$sItemName = \X2Mail\Mail\Base\Utils::Utf8Clear($sItemName);
			$sItemName = \strtoupper(\trim(\preg_replace('/[\s\-]+/', '', $sItemName)));
			if (!\array_key_exists($sItemName, VCard::$propertyMap)) {
				$sItemName = \strtolower($sItemName);
				$sItemName = isset(self::$aMap[$sItemName]) ? self::$aMap[$sItemName] : null;
			}
			$aHeaders[$iIndex] = $sItemName;
		}

		while (false !== ($mRow = \fgetcsv($rFile, 5000, $sDelimiter, '"', ''))) {
			\X2Mail\Mail\Base\Utils::ResetTimeLimit();
			$iCount = 0;
			$oVCard = new VCard;
			$aName = ['','','','',''];
			foreach ($mRow as $iIndex => $sItemValue) {
				$sItemName = $aHeaders[$iIndex] ?? null;
				$sItemValue = \trim($sItemValue);
				if (isset($sItemName) && !empty($sItemValue)) {
					$mType = \is_array($sItemName) ? $sItemName[0] : $sItemName;
					++$iCount;
					if (\is_int($mType)) {
						$aName[$mType] = $sItemValue;
					} else if (\is_array($sItemName)) {
						$oVCard->add($mType, $sItemValue, ['type' => $sItemName[1]]);
					} else if ('FN' === $mType || 'NICKNAME' === $mType) {
						$oVCard->$mType = $sItemValue;
					} else {
						$oVCard->add($mType, $sItemValue);
					}
				}
			}
			if ($iCount) {
				if ('' !== \implode('', $aName)) {
					$oVCard->N = $aName;
				}
				$oContact = new Classes\Contact();
				$oContact->setVCard($oVCard);
				yield $oContact;
			}
		}
	}

	/** Count repeated addresses in the file without disclosing directory contents. */
	public static function previewContacts(iterable $contacts): array
	{
		$seen = $sample = [];
		$count = $duplicates = 0;
		foreach ($contacts as $contact) {
			$card = $contact->vCard;
			if (!$card) {
				continue;
			}
			++$count;
			if ($count <= 3) {
				$sample[] = (string) ($card->FN ?? $card->EMAIL ?? '');
			}
			$repeated = false;
			foreach ($card->select('EMAIL') as $email) {
				$key = \strtolower(\trim((string) $email));
				if ($key !== '') {
					$repeated = $repeated || isset($seen[$key]);
					$seen[$key] = true;
				}
			}
			if ($repeated) {
				++$duplicates;
			}
		}
		return ['count' => $count, 'duplicates' => $duplicates, 'sample' => $sample];
	}

	/** Export only the personal book. Do not mix directory entries into downloads. */
	public static function exportCards(iterable $cards, string $format): bool
	{
		if (!\in_array($format, ['vcf', 'csv'], true)) {
			return false;
		}
		$stream = \fopen('php://temp', 'w+b');
		try {
			$count = 0;
			foreach ($cards as $raw) {
				if ($format === 'vcf') {
					\fwrite($stream, \rtrim($raw, "\r\n") . "\r\n");
				} else {
					$card = \Sabre\VObject\Reader::read($raw);
					if (!$card instanceof VCard) {
						return false;
					}
					if (!$count) {
						\fputcsv($stream, ['First Name', 'Last Name', 'Display Name', 'Email', 'Email 2', 'Email 3',
							'Mobile Phone', 'Company', 'Notes'], ',', '"', '');
					}
					$n = $card->N ? $card->N->getParts() : [];
					$emails = \array_values($card->select('EMAIL'));
					$values = [$n[1] ?? '', $n[0] ?? '', $card->FN, $emails[0] ?? '', $emails[1] ?? '',
						$emails[2] ?? '', $card->TEL, $card->ORG, $card->NOTE];
					// Spreadsheet clients must not interpret contact values as formulas.
					$values = \array_map(static function ($field) {
						$text = \is_array($field) ? \implode(' ', $field) : (string) $field;
						return \preg_match('/^\s*[=+@-]/', $text) ? "'" . $text : $text;
					}, $values);
					\fputcsv($stream, $values, ',', '"', '');
				}
				++$count;
			}
			\rewind($stream);
			return $count > 0 && \fpassthru($stream) > 0;
		} finally {
			\fclose($stream);
		}
	}

	public static function VcfStreamToContacts(/*resource*/ $rFile) : iterable
	{
		$oVCardSplitter = new \Sabre\VObject\Splitter\VCard($rFile);
		if ($oVCardSplitter) {
			while ($oVCard = $oVCardSplitter->getNext()) {
				if ($oVCard instanceof VCard) {
					\X2Mail\Mail\Base\Utils::ResetTimeLimit();
					$oContact = new Classes\Contact();
					$oContact->setVCard($oVCard);
					yield $oContact;
				}
			}
		}
	}
/*
	public static function QrCode(string $sVcfData) : string
	{
		MECARD:N:demo;ORG:X2Mail;TEL:+49012345678;URL:https\://x2mail.dev;EMAIL:info@x2mail.dev;ADR:address line;;
		VCARD
	}
*/
}
