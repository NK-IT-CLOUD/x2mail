<?php

declare(strict_types=1);

namespace OCA\X2Mail\ContextChat;

/**
 * Turns a mail attachment into plain text for Context Chat, which accepts
 * text only. Supported: plain text formats and the zipped XML office formats
 * (OOXML, OpenDocument). Anything else yields null and is not indexed.
 */
class AttachmentTextExtractor
{
    /** Uncompressed XML an office file may hold in total; parts beyond it are not read. */
    public const MAX_XML_BYTES = 20 * 1024 * 1024;
    /** Extraction of an office file stops once this much text is collected. */
    public const MAX_TEXT_BYTES = 4 * 1024 * 1024;

    private const TEXT_EXTENSIONS = ['txt', 'md', 'markdown', 'csv', 'tsv', 'log'];

    /** extension => [entry name pattern, text element (null: every text node), paragraph elements] */
    private const OFFICE_FORMATS = [
        'docx' => ['~^word/document\.xml$~', 'w:t', ['w:p']],
        // Shared strings, plus the sheets for cells that carry their text inline (<is><t>).
        'xlsx' => ['~^xl/(sharedStrings|worksheets/sheet[0-9]+)\.xml$~', 't', ['si', 'is']],
        'pptx' => ['~^ppt/slides/slide[0-9]+\.xml$~', 'a:t', ['a:p']],
        'odt' => ['~^content\.xml$~', null, ['text:p', 'text:h']],
        'ods' => ['~^content\.xml$~', null, ['text:p', 'text:h']],
        'odp' => ['~^content\.xml$~', null, ['text:p', 'text:h']],
    ];

    public function supports(string $fileName): bool
    {
        $extension = self::extension($fileName);
        return \in_array($extension, self::TEXT_EXTENSIONS, true)
            || 'html' === $extension || 'htm' === $extension
            || isset(self::OFFICE_FORMATS[$extension]);
    }

    /** @return string|null extracted text, null if the format is unsupported or the file unreadable */
    public function extract(string $fileName, string $bytes): ?string
    {
        $extension = self::extension($fileName);
        if (\in_array($extension, self::TEXT_EXTENSIONS, true)) {
            return self::utf8OrNull($bytes);
        }
        if ('html' === $extension || 'htm' === $extension) {
            $html = self::utf8OrNull($bytes);
            return null === $html ? null : self::tidy(\html_entity_decode(
                \strip_tags(\preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', ' ', $html) ?? ''),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            ));
        }
        if (isset(self::OFFICE_FORMATS[$extension])) {
            return $this->extractOffice($bytes, ...self::OFFICE_FORMATS[$extension]);
        }
        return null;
    }

    /** @param list<string> $paragraphElements */
    private function extractOffice(
        string $bytes,
        string $entryPattern,
        ?string $textElement,
        array $paragraphElements,
    ): ?string {
        $file = \tempnam(\sys_get_temp_dir(), 'x2m-cc-');
        if (false === $file) {
            throw new \RuntimeException('X2Mail: cannot create a temporary file for attachment text extraction');
        }
        try {
            \file_put_contents($file, $bytes);
            $zip = new \ZipArchive();
            if (true !== $zip->open($file, \ZipArchive::RDONLY)) {
                return null;
            }
            $sizes = [];
            for ($i = 0; $i < $zip->numFiles; ++$i) {
                $stat = $zip->statIndex($i);
                if (false !== $stat && \preg_match($entryPattern, $stat['name'])) {
                    $sizes[$stat['name']] = (int) $stat['size'];
                }
            }
            \uksort($sizes, 'strnatcmp');
            $text = '';
            $budget = self::MAX_XML_BYTES;
            foreach ($sizes as $name => $size) {
                // The file comes from a stranger: never unpack more than the budget in total.
                if ($size > $budget || \strlen($text) >= self::MAX_TEXT_BYTES) {
                    break;
                }
                $budget -= $size;
                $xml = $zip->getFromName($name, $size);
                if (false !== $xml) {
                    $text .= self::xmlText($xml, $textElement, $paragraphElements) . "\n";
                }
            }
            $zip->close();
            return [] === $sizes ? null : self::tidy($text);
        } finally {
            \unlink($file);
        }
    }

    /**
     * Text of an office XML part: the content of $textElement (every text node
     * if null), with a line break after each of the $paragraphElements.
     *
     * @param list<string> $paragraphElements
     */
    private static function xmlText(string $xml, ?string $textElement, array $paragraphElements): string
    {
        $reader = new \XMLReader();
        // No network, no entity substitution: the file comes from a stranger.
        if (!$reader->XML($xml, null, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return '';
        }
        $text = '';
        $inText = 0;
        while (@$reader->read()) {
            if (\XMLReader::ELEMENT === $reader->nodeType) {
                if ($reader->name === $textElement && !$reader->isEmptyElement) {
                    ++$inText;
                }
            } elseif (\XMLReader::END_ELEMENT === $reader->nodeType) {
                if ($reader->name === $textElement) {
                    --$inText;
                } elseif (\in_array($reader->name, $paragraphElements, true)) {
                    $text .= "\n";
                }
            } elseif (
                (\XMLReader::TEXT === $reader->nodeType || \XMLReader::SIGNIFICANT_WHITESPACE === $reader->nodeType)
                && (null === $textElement || $inText > 0)
            ) {
                $text .= $reader->value;
            }
        }
        $reader->close();
        return $text;
    }

    private static function utf8OrNull(string $bytes): ?string
    {
        if (\str_starts_with($bytes, "\xEF\xBB\xBF")) {
            $bytes = \substr($bytes, 3);
        }
        return \mb_check_encoding($bytes, 'UTF-8') ? self::tidy($bytes) : null;
    }

    private static function tidy(string $text): string
    {
        $text = \str_replace(["\r\n", "\r"], "\n", $text);
        $text = \preg_replace('~[ \t]+~u', ' ', $text) ?? $text;
        $text = \preg_replace('~ ?\n ?~u', "\n", $text) ?? $text;
        return \trim(\preg_replace('~\n{3,}~u', "\n\n", $text) ?? $text);
    }

    private static function extension(string $fileName): string
    {
        return \strtolower(\pathinfo($fileName, PATHINFO_EXTENSION));
    }
}
