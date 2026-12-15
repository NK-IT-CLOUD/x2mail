<?php

namespace X2Mail\Engine;

/**
 * Sender logos by BIMI, the strict way: a logo counts only when it sits inside
 * a mark certificate (VMC/CMC) that chains to one of the pinned roots of the
 * issuers the BIMI Group lists. The logo file of the record (l=) is never
 * fetched, a record without a certificate gives no logo.
 *
 * This class has no IO of its own: DNS and HTTP are passed in.
 */
abstract class Bimi
{
	/** Roots of https://bimigroup.org/vmc-issuers/ */
	public const ROOTS = __DIR__ . '/bimi/roots.pem';

	public const TTL = 86400;
	/** After a lookup or download that failed for now */
	public const TTL_RETRY = 3600;

	private const EKU_OID = '1.3.6.1.5.5.7.3.31';
	private const EKU_NAME = 'Brand Indicator for Message Identification';
	private const LOGOTYPE_OID = '1.3.6.1.5.5.7.1.12';
	private const MAX_SVG_BYTES = 65536;
	private const MAX_CERTIFICATES = 6;
	private const MAX_DOMAINS = 4;

	public static function isDomain(string $domain) : bool
	{
		return 253 >= \strlen($domain)
			&& 1 === \preg_match('/^(?:[a-z0-9_](?:[a-z0-9_-]{0,61}[a-z0-9])?\\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])$/D', $domain);
	}

	/**
	 * The sender domain and its parents, the place a record may live at.
	 * @return string[]
	 */
	public static function domainsFor(string $domain) : array
	{
		$result = [];
		$labels = \explode('.', $domain);
		while (1 < \count($labels) && self::MAX_DOMAINS > \count($result)) {
			$result[] = \implode('.', $labels);
			\array_shift($labels);
		}
		return $result;
	}

	/**
	 * @return array{l: string, a: string}|null null when it is no BIMI record
	 */
	public static function parseRecord(string $txt) : ?array
	{
		$tags = [];
		foreach (\explode(';', $txt) as $i => $part) {
			$pair = \explode('=', $part, 2);
			$name = \strtolower(\trim($pair[0]));
			$value = \trim($pair[1] ?? '');
			if (0 === $i && ('v' !== $name || 'BIMI1' !== $value)) {
				return null;
			}
			if ('' !== $name && !isset($tags[$name])) {
				$tags[$name] = $value;
			}
		}
		return ['l' => $tags['l'] ?? '', 'a' => $tags['a'] ?? ''];
	}

	/**
	 * @return string[] PEM blocks
	 */
	public static function certificates(string $pem) : array
	{
		\preg_match_all('/-----BEGIN CERTIFICATE-----[A-Za-z0-9+\\/=\\s]+-----END CERTIFICATE-----/', $pem, $match);
		return $match[0];
	}

	/**
	 * @param callable(string): ?array $txtLookup TXT values of a name, null when the lookup failed
	 * @param callable(string): string $fetch body of an https URL, throws when it can not be had
	 * @return array{logo: string, ttl: int, reason: string} logo is a data: URI or empty
	 */
	public static function logo(string $domain, callable $txtLookup, callable $fetch, int $now) : array
	{
		foreach (self::domainsFor($domain) as $candidate) {
			$values = $txtLookup("default._bimi.{$candidate}");
			if (null === $values) {
				return ['logo' => '', 'ttl' => self::TTL_RETRY, 'reason' => "DNS lookup failed for {$candidate}"];
			}
			foreach ($values as $value) {
				$record = self::parseRecord($value);
				if (!$record) {
					continue;
				}
				if (!\str_starts_with($record['a'], 'https://')) {
					return ['logo' => '', 'ttl' => self::TTL, 'reason' => "record of {$candidate} names no certificate"];
				}
				try {
					$pem = $fetch($record['a']);
				} catch (\Throwable $e) {
					return ['logo' => '', 'ttl' => self::TTL_RETRY, 'reason' => "certificate of {$candidate}: {$e->getMessage()}"];
				}
				try {
					$roots = self::certificates((string) \file_get_contents(self::ROOTS));
					return ['logo' => self::logoFromCertificate($pem, $candidate, $roots, $now), 'ttl' => self::TTL, 'reason' => ''];
				} catch (\Throwable $e) {
					return ['logo' => '', 'ttl' => self::TTL, 'reason' => "certificate of {$candidate}: {$e->getMessage()}"];
				}
			}
		}
		return ['logo' => '', 'ttl' => self::TTL, 'reason' => 'no record'];
	}

	/**
	 * The logo inside a mark certificate, as data: URI.
	 *
	 * @param string $pem the certificate first, then its intermediates
	 * @param string $domain the domain the record was found at
	 * @param string[] $roots trusted roots as PEM, nothing else is trusted
	 * @throws \RuntimeException with the reason when the certificate is not accepted
	 */
	public static function logoFromCertificate(string $pem, string $domain, array $roots, int $now) : string
	{
		$chain = self::certificates($pem);
		if (!$chain || self::MAX_CERTIFICATES < \count($chain)) {
			throw new \RuntimeException('expected one to ' . self::MAX_CERTIFICATES . ' certificates');
		}
		$leaf = \array_shift($chain);
		$info = self::parse($leaf, $now);
		$extensions = $info['extensions'] ?? [];

		$usages = \array_map('trim', \explode(',', (string) ($extensions['extendedKeyUsage'] ?? '')));
		if (!\in_array(self::EKU_NAME, $usages, true) && !\in_array(self::EKU_OID, $usages, true)) {
			throw new \RuntimeException('not a mark certificate');
		}

		$matches = false;
		foreach (\explode(',', (string) ($extensions['subjectAltName'] ?? '')) as $name) {
			$name = \strtolower(\trim($name));
			if (\str_starts_with($name, 'dns:')) {
				$name = \substr($name, 4);
				// the certificate may be the one of the organisation's domain
				if (\str_contains($name, '.') && ($name === $domain || \str_ends_with($domain, ".{$name}"))) {
					$matches = true;
					break;
				}
			}
		}
		if (!$matches) {
			throw new \RuntimeException("not issued for {$domain}");
		}

		self::assertChain($leaf, $info, $chain, $roots, $now);

		$logotype = $extensions[self::LOGOTYPE_OID] ?? null;
		if (!\is_string($logotype)
		 || !\preg_match('#data:image/svg\\+xml;base64,([A-Za-z0-9+/=]+)#', $logotype, $match)) {
			throw new \RuntimeException('no SVG logo inside');
		}
		$packed = \base64_decode($match[1], true);
		// the size limit makes gzdecode() fail with a warning
		$svg = false === $packed ? false : @\gzdecode($packed, self::MAX_SVG_BYTES);
		if (!\is_string($svg) || !self::isPlainSvg($svg)) {
			throw new \RuntimeException('logo is no plain SVG');
		}
		return 'data:image/svg+xml;base64,' . \base64_encode($svg);
	}

	/**
	 * Only shapes: no script, no embedded or referenced content.
	 */
	public static function isPlainSvg(string $svg) : bool
	{
		return false !== \stripos($svg, '<svg')
			&& !\preg_match('/<\\s*(?:script|foreignObject|image|iframe|object|embed|style)\\b|<!ENTITY|\\son[a-z]+\\s*=|javascript:|url\\s*\\(\\s*["\']?\\s*(?!#)|href\\s*=\\s*["\']\\s*(?!#)/i', $svg);
	}

	/**
	 * Follows the signatures from the certificate up to a trusted root. Done by
	 * hand, because openssl_x509_checkpurpose() also trusts the CA store of the
	 * system, where any TLS certificate would pass.
	 */
	private static function assertChain(string $cert, array $info, array $intermediates, array $roots, int $now) : void
	{
		// ends for sure: every round takes one intermediate away or stops
		while (true) {
			foreach ($roots as $root) {
				if (self::isIssuedBy($cert, $info, $root, $now)) {
					return;
				}
			}
			$issuer = null;
			foreach ($intermediates as $i => $candidate) {
				if (self::isIssuedBy($cert, $info, $candidate, $now)) {
					$issuer = $candidate;
					unset($intermediates[$i]);
					break;
				}
			}
			if (null === $issuer) {
				throw new \RuntimeException('does not chain to a trusted mark root');
			}
			$cert = $issuer;
			$info = self::parse($cert, $now);
		}
	}

	private static function isIssuedBy(string $cert, array $info, string $issuer, int $now) : bool
	{
		try {
			$issuerInfo = self::parse($issuer, $now);
		} catch (\RuntimeException $e) {
			return false;
		}
		return ($info['issuer'] ?? null) === ($issuerInfo['subject'] ?? false)
			&& \str_contains((string) ($issuerInfo['extensions']['basicConstraints'] ?? ''), 'CA:TRUE')
			&& 1 === \openssl_x509_verify($cert, $issuer);
	}

	/**
	 * @throws \RuntimeException when unreadable or outside its validity
	 */
	private static function parse(string $cert, int $now) : array
	{
		$info = \openssl_x509_parse($cert);
		if (!\is_array($info) || !isset($info['validFrom_time_t'], $info['validTo_time_t'])) {
			throw new \RuntimeException('unreadable certificate');
		}
		if ($now < $info['validFrom_time_t'] || $now > $info['validTo_time_t']) {
			throw new \RuntimeException('certificate is outside its validity');
		}
		return $info;
	}
}
