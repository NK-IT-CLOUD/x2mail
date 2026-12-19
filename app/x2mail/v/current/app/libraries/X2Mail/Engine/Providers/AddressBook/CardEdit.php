<?php

namespace X2Mail\Engine\Providers\AddressBook;

use Sabre\VObject\Component\VCard;
use Sabre\VObject\Reader;
use X2Mail\Engine\Providers\AddressBook\Classes\Contact;

/** Apply only the fields changed in the editor to the original DAV resource. */
final class CardEdit
{
	public static function apply(string $raw, Contact $edit): string
	{
		if (!\hash_equals(\hash('sha256', $raw), $edit->revision)) {
			throw new \RuntimeException('Contact changed since it was opened');
		}
		$card = Reader::read($raw);
		if (!$card instanceof VCard || !$edit->edits || !$edit->IdContactStr || (string) $card->UID !== $edit->IdContactStr) {
			throw new \InvalidArgumentException('Contact identity mismatch');
		}

		// Preserve original content lines, including folding, binary encodings,
		// custom parameters and grouped properties. Only replace edited slots.
		$lines = \preg_split('/\r?\n(?![ \t])/', \rtrim($raw, "\r\n"));
		if (\strtoupper(\array_pop($lines)) !== 'END:VCARD') {
			throw new \InvalidArgumentException('Invalid card');
		}
		$slots = [];
		foreach ($lines as $i => $line) {
			if (\preg_match('/^(?:[\w-]+\.)?([\w-]+)[;:]/', $line, $match)) {
				$slots[\strtoupper($match[1])][] = $i;
			}
		}
		$write = static function (string $key, int $index, $value, array $params = []) use ($card, &$lines, $slots): void {
			$props = \array_values($card->select($key));
			if (\count($props) !== \count($slots[$key] ?? []) || $index < 0 || $index > \count($props)) {
				throw new \InvalidArgumentException('Ambiguous property');
			}
			$slot = $slots[$key][$index] ?? null;
			if ($value === '' && !$params) {
				if ($slot !== null) {
					unset($lines[$slot]);
				}
				return;
			}
			$prop = $props[$index] ?? $card->createProperty($key, '');
			if ($params) {
				foreach ($params as $param => $setting) {
					$prop[$param] = $setting;
				}
			} elseif (\is_array($value)) {
				$prop->setParts($value);
			} else {
				$prop->setValue($value);
			}
			$line = \rtrim($prop->serialize(), "\r\n");
			if (\preg_match('/[\r\n](?!\n|[ \t])/', $line)) {
				throw new \InvalidArgumentException('Invalid content line');
			}
			if ($slot !== null && $prop->group && \preg_match('/^([\w-]+)\./', $lines[$slot], $group)) {
				$line = $group[1] . \substr($line, \strlen($group[1]));
			}
			if ($slot === null) {
				$lines[] = $line;
			} else {
				$lines[$slot] = $line;
			}
		};

		$parts = $card->N ? $card->N->getParts() : ['', '', '', '', ''];
		$nameChanged = false;
		$crypto = [];
		foreach ($edit->edits as $field => $value) {
			if (\in_array($field, ['email', 'tel', 'url'], true)) {
				if (!\is_array($value)) {
					throw new \InvalidArgumentException('Invalid contact values');
				}
				$key = \strtoupper($field);
				$count = \count($slots[$key] ?? []);
				foreach ($value as $index => $text) {
					if (!\is_int($index) || $index < 0 || !\is_string($text)) {
						throw new \InvalidArgumentException('Invalid contact value');
					}
					$write($key, \min($index, $count), $text);
				}
				continue;
			}
			if (!\is_string($value)) {
				throw new \InvalidArgumentException('Invalid field');
			}
			switch ($field) {
				case 'givenName':
				case 'surName':
					$parts[$field === 'surName' ? 0 : 1] = $value;
					$nameChanged = true;
					break;
				case 'org':
					$org = $card->ORG ? $card->ORG->getParts() : [];
					$org[0] = $value;
					$write('ORG', 0, $org);
					break;
				case 'nickname':
				case 'note':
				case 'title':
					$write(\strtoupper($field), 0, $value);
					break;
				case 'signpref':
				case 'encryptpref':
					$crypto[$field] = $value;
					break;
				default:
					throw new \InvalidArgumentException('Unsupported contact field');
			}
		}
		if ($crypto) {
			$write('X-CRYPTO', 0, '', $crypto);
		}
		if ($nameChanged) {
			$write('N', 0, $parts);
			$fn = [];
			foreach ([3, 1, 2, 0, 4] as $i) {
				$fn[] = \implode(' ', (array) ($parts[$i] ?? ''));
			}
			$display = \trim(\implode(' ', \array_filter($fn, 'strlen')));
			if ($display !== '') {
				$write('FN', 0, $display);
			}
		}
		$write('REV', 0, \gmdate('Ymd\THis\Z'));
		return \implode("\r\n", $lines) . "\r\nEND:VCARD\r\n";
	}
}
