<?php

/*
 * This file is part of MailSo.
 *
 * (c) 2023 DJMaze
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace X2Mail\Mail\Log\Drivers;

/**
 * @category MailSo
 * @package Log
 * @subpackage Drivers
 */
class StderrStream extends \X2Mail\Mail\Log\Driver
{
	private ?bool $bStreamIsSink = null;

	protected function writeImplementation($mDesc) : bool
	{
		if (null === $this->bStreamIsSink) {
			if (!\defined('STDERR')) {
				\define('STDERR', \fopen('php://stderr', 'wb'));
			}
			$this->bStreamIsSink = self::isNullDevice(STDERR);
		}
		if ($this->bStreamIsSink) {
			// A php-fpm worker has /dev/null on fd 2 unless the pool sets
			// catch_workers_output. Through the SAPI the line reaches the
			// FastCGI error stream, which the web server writes to its error log.
			return \error_log($mDesc);
		}
		return 0 < \fwrite(STDERR, $mDesc . "\n");
	}

	/**
	 * @param resource $rStream
	 */
	private static function isNullDevice($rStream) : bool
	{
		$aStream = \is_resource($rStream) ? @\fstat($rStream) : false;
		$aNull = @\stat('/dev/null');
		return $aStream && $aNull
			&& $aStream['dev'] === $aNull['dev']
			&& $aStream['ino'] === $aNull['ino'];
	}

	protected function clearImplementation() : bool
	{
		return true;
	}
}
