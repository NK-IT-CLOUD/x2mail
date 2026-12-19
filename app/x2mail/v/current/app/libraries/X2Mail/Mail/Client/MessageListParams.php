<?php

/*
 * This file is part of MailSo.
 *
 * (c) 2014 Usenko Timur
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace X2Mail\Mail\Client;

class MessageListParams
{
	public string
		$sFolderName,
		$sSearch = '',
		$sSort = '',
		$sThreadAlgorithm = '';

	public ?\X2Mail\Mail\Cache\CacheClient
		$oCacher = null;

	public bool
		$bUseSort = true,
		$bUseThreads = false,
		$bHideDeleted = true,
		$bSearchFuzzy = false;

	public int
		$iOffset = 0,
		$iTargetUid = 0,
		$iLimit = 0,
		$iPrevUidNext = 0, // used to check for new messages
		$iThreadUid = 0;

	/**
	 * Messages with message sequence numbers corresponding to the specified message sequence number set.
	 */
	public ?\X2Mail\Mail\Imap\SequenceSet $oSequenceSet = null;

	public function __get($k)
	{
		return \property_exists($this, $k) ? $this->$k : null;
	}

	public function __set($k, $v)
	{
		if ('i' === $k[0]) {
			$this->$k = \max(0, (int) $v);
		}
//		0 > $oParams->iOffset
//		0 > $oParams->iLimit
//		999 < $oParams->iLimit
	}

	public function hash() : string
	{
		return \md5(\implode('-', [
			$this->sFolderName,
			$this->iOffset,
			$this->iTargetUid,
			$this->iLimit,
			$this->bHideDeleted ? '1' : '0',
			$this->sSearch,
			$this->bSearchFuzzy ? '1' : '0',
			$this->bUseSort ? $this->sSort : '0',
			$this->bUseThreads ? $this->iThreadUid : '',
			$this->bUseThreads ? $this->sThreadAlgorithm : '',
//			$this->oSequenceSet ? $this->oSequenceSet : '',
			$this->iPrevUidNext
		]));
	}

	/**
	 * One or more sort criteria of RFC 5256 and RFC 5957, each optionally
	 * prefixed with REVERSE.
	 */
	public function sortValid() : bool
	{
		return '' === $this->sSort || 1 === \preg_match(
			'/^(REVERSE )?(ARRIVAL|CC|DATE|FROM|SIZE|SUBJECT|TO|DISPLAYFROM|DISPLAYTO)'
			. '( (REVERSE )?(ARRIVAL|CC|DATE|FROM|SIZE|SUBJECT|TO|DISPLAYFROM|DISPLAYTO))*$/D',
			$this->sSort
		);
	}

}
