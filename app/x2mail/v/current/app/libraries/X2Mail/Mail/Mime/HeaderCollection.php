<?php

/*
 * This file is part of MailSo.
 *
 * (c) 2014 Usenko Timur
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace X2Mail\Mail\Mime;

/**
 * @category MailSo
 * @package Mime
 */
class HeaderCollection extends \X2Mail\Mail\Base\Collection
{
	protected string $sParentCharset = '';

	function __construct(string $sRawHeaders = '', string $sParentCharset = '')
	{
		parent::__construct();
		if (\strlen($sRawHeaders)) {
			$this->Parse($sRawHeaders, $sParentCharset);
		}
	}

	public function append($oHeader, bool $bToTop = false) : void
	{
		assert($oHeader instanceof Header);
		parent::append($oHeader, $bToTop);
	}

	public function AddByName(string $sName, string $sValue, bool $bToTop = false) : self
	{
		$this->append(new Header($sName, $sValue), $bToTop);
		return $this;
	}

	public function SetByName(string $sName, string $sValue, bool $bToTop = false) : self
	{
		$this->RemoveByName($sName);
		$this->Add(new Header($sName, $sValue), $bToTop);

		return $this;
	}

	public function ValueByName(string $sHeaderName, bool $bCharsetAutoDetect = false) : string
	{
		$oHeader = $this->GetByName($sHeaderName);
		return $oHeader ? ($bCharsetAutoDetect ? $oHeader->ValueWithCharsetAutoDetect() : $oHeader->Value()) : '';
	}

	public function ValuesByName(string $sHeaderName) : array
	{
		$aResult = array();
		$sHeaderNameLower = \strtolower($sHeaderName);
		foreach ($this as $oHeader) {
			if ($sHeaderNameLower === \strtolower($oHeader->Name())) {
				$aResult[] = $oHeader->Value();
			}
		}
		return $aResult;
	}

	public function RemoveByName(string $sHeaderName) : self
	{
		$sHeaderName = \strtolower($sHeaderName);
		$this->exchangeArray(array_filter($this->getArrayCopy(), function ($oHeader) use ($sHeaderName) {
			return $oHeader && \strtolower($oHeader->Name()) !== $sHeaderName;
		}));
		return $this;
	}

	public function GetAsEmailCollection(string $sHeaderName) : ?EmailCollection
	{
		if ($oHeader = $this->GetByName($sHeaderName)) {
			return new EmailCollection($oHeader->EncodedValue());
		}
		return new EmailCollection();
	}

	public function ParameterValue(string $sHeaderName, string $sParamName) : string
	{
		$oHeader = $this->GetByName($sHeaderName);
		$oParameters = $oHeader ? $oHeader->Parameters() : null;
		return (null !== $oParameters) ? $oParameters->ParameterValueByName($sParamName) : '';
	}

	public function GetByName(string $sHeaderName) : ?Header
	{
		$sHeaderNameLower = \strtolower($sHeaderName);
		foreach ($this as $oHeader) {
			if ($sHeaderNameLower === \strtolower($oHeader->Name())) {
				return $oHeader;
			}
		}
		return null;
	}

	public function SetParentCharset(string $sParentCharset) : self
	{
		if (\strlen($sParentCharset) && $this->sParentCharset !== $sParentCharset) {
			foreach ($this as $oHeader) {
				$oHeader->SetParentCharset($sParentCharset);
			}
			$this->sParentCharset = $sParentCharset;
		}
		return $this;
	}

	public function Parse(string $sRawHeaders, string $sParentCharset = '') : self
	{
		$this->Clear();

		if (\strlen($this->sParentCharset)) {
			$this->sParentCharset = $sParentCharset;
		}

		$aHeaders = \explode("\n", \str_replace("\r", '', $sRawHeaders));

		$sName = null;
		$sValue = null;
		foreach ($aHeaders as $sHeadersValue) {
			if (!\strlen($sHeadersValue)) {
				continue;
			}

			$sFirstChar = \substr($sHeadersValue, 0, 1);
			if ($sFirstChar !== ' ' && $sFirstChar !== "\t" && false === \strpos($sHeadersValue, ':')) {
				continue;
			}
			if (null !== $sName && ($sFirstChar === ' ' || $sFirstChar === "\t")) {
				$sValue = \is_null($sValue) ? '' : $sValue;

				if ('?=' === \substr(\rtrim($sHeadersValue), -2)) {
					$sHeadersValue = \rtrim($sHeadersValue);
				}

				// RFC 5322 unfolding removes the line break and keeps the folding
				// whitespace; RFC 2047 6.2 drops it only between two encoded words.
				if ('=?' === \substr(\ltrim($sHeadersValue), 0, 2) && '?=' === \substr($sValue, -2)) {
					$sValue .= \ltrim($sHeadersValue);
				} else {
					$sValue .= ' '.\ltrim($sHeadersValue);
				}
			} else {
				if (null !== $sName) {
					$oHeader = Header::NewInstanceFromEncodedString($sName.': '.$sValue, $this->sParentCharset);
					if ($oHeader) {
						$this->append($oHeader);
					}

					$sName = null;
					$sValue = null;
				}

				$aHeaderParts = \explode(':', $sHeadersValue, 2);
				$sName = $aHeaderParts[0];
				$sValue = isset($aHeaderParts[1]) ? $aHeaderParts[1] : '';

				if ('?=' === \substr(\rtrim($sValue), -2)) {
					$sValue = \rtrim($sValue);
				}
			}
		}

		if (null !== $sName) {
			$oHeader = Header::NewInstanceFromEncodedString($sName.': '.$sValue, $this->sParentCharset);
			if ($oHeader) {
				$this->append($oHeader);
			}
		}

		return $this;
	}

	/**
	 * https://www.rfc-editor.org/rfc/rfc8601
	 * dkim=pass header.d=domain.tld header.s=s1 header.b=F2SfoZWw;
	 * spf=pass (ORIGINATING: domain of "x2mail@domain.tld" designates 0.0.0.0 as permitted sender) smtp.mailfrom="x2mail@domain.tld";
	 * dmarc=fail reason="SPF not aligned (relaxed), DKIM not aligned (relaxed)" header.from=domain.tld (policy=none)
	 */
	public function AuthStatuses(string $sAuthservIds = '') : array
	{
		$aResult = [
			'dkim' => [],
			'dmarc' => [],
			'spf' => []
		];
		// Only Authentication-Results is read. X-DKIM-Authentication-Results carries
		// no authserv-id, so nothing ties it to the receiving server.
		$aHeaders = $this->ValuesByName(Enumerations\Header::AUTHENTICATION_RESULTS->value);
		if ($aHeaders) {
			// A sender can add this header itself, so a result counts only when the
			// server that wrote it handled the message: the receiving server adds its
			// header on top, so its authserv-id is the one of the topmost header.
			// See RFC 8601 section 7.1.
			$fAuthservId = static function (string $sValue) : string {
				$sId = \preg_replace('/\\([^)]*\\)/', ' ', \explode(';', $sValue, 2)[0]);
				return \strtolower(\trim(\preg_replace('/\\s+\\d+$/', '', \trim($sId)), " \t\""));
			};
			// With the IDs of the own mail server configured, only these count: a
			// server that adds no header of its own leaves the sender's one on top.
			// A setting without any ID in it, such as ",", matches no header.
			$aLocalIds = '' === \trim($sAuthservIds)
				? [$fAuthservId($aHeaders[0])]
				: \array_filter(\array_map('trim', \explode(',', \strtolower($sAuthservIds))), 'strlen');
			$aHeaders = \array_filter($aHeaders, static fn (string $sValue) : bool => \in_array($fAuthservId($sValue), $aLocalIds, true));
			$aHeaders = \implode(';', $aHeaders);
			$aHeaders = \preg_replace('/[\\r\\n\\t\\s]+/', ' ', $aHeaders);
			$aHeaders = \str_replace('-bit key;', '-bit key,', $aHeaders);
			$aHeaders = \explode(';', $aHeaders);
			foreach ($aHeaders as $sLine) {
				$aStatus = array();
				$aHeader = array();
				// A result starts with its method (RFC 8601 section 2.2). Comments are
				// free text, a "dmarc=pass" in there is no result.
				$sBare = \trim(\preg_replace('/\\([^()]*\\)/', ' ', $sLine));
				if (\preg_match('/^(dkim|dmarc|spf)=([a-z0-9]+)/i', $sBare, $aStatus)) {
					$sType = \strtolower($aStatus[1]);
					\preg_match('/(?:header\\.(?:d|i|from)|smtp.mailfrom)="?([^\\s;"]+)/i', $sBare, $aHeader);
					// A dkim result counts for its signer, so one without an identity says
					// nothing. spf and dmarc may come without one (RFC 8601), as "spf=pass".
					if ('dkim' !== $sType || isset($aHeader[1])) {
						$aResult[$sType][] = array(\strtolower($aStatus[2]), $aHeader[1] ?? '', \trim($sLine));
					}
				}
			}
		}

		return $aResult;
	}

	public function __toString() : string
	{
		return \implode("\r\n", $this->getArrayCopy());
	}

	#[\ReturnTypeWillChange]
	public function jsonSerialize()
	{
		return array(
			'@Object' => 'Collection/MimeHeaderCollection',
			'@Collection' => $this->getArrayCopy()
		);
	}
}
