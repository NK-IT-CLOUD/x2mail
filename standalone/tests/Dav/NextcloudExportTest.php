<?php

declare(strict_types=1);

namespace X2Mail\Standalone\Tests\Dav;

use PHPUnit\Framework\TestCase;
use X2Mail\Engine\Providers\AddressBook\Utils;

// The standalone test suite provides Sabre VObject without booting Nextcloud.
final class NextcloudExportTest extends TestCase
{
    public function testMetadataListingUsesPersonalBookAndDownloadsOriginalCards(): void
    {
        require_once __DIR__ . '/../../../app/x2mail/v/current/app/integrations/nextcloud/NextcloudAddressBook.php';
        $backend = new class {
            public function getCards(int $id): array
            {
                TestCase::assertSame(42, $id);
                return [['uri' => 'resource.vcf']];
            }

            public function getMultipleCards(int $id, array $uris): array
            {
                TestCase::assertSame(42, $id);
                TestCase::assertSame(['resource.vcf'], $uris);
                return [['uri' => 'resource.vcf', 'carddata' =>
                    "BEGIN:VCARD\r\nVERSION:4.0\r\nUID:u\r\nN:Stein;Mara;;;\r\nFN:Mara Stein\r\n"
                    . "EMAIL:mara@example.org\r\nEMAIL:studio@example.org\r\nCATEGORIES:Team\r\nEND:VCARD\r\n"]];
            }
        };
        $driver = new \NextcloudAddressBook();
        foreach (['cardDavBackend' => $backend, 'addressBookId' => 42] as $property => $value) {
            (new \ReflectionProperty($driver, $property))->setValue($driver, $value);
        }
        foreach (['csv', 'vcf'] as $format) {
            \ob_start();
            $ok = $driver->Export($format);
            $result = (string) \ob_get_clean();
            self::assertTrue($ok);
            self::assertStringContainsString('studio@example.org', $result);
            $stream = \fopen('php://temp', 'w+b');
            \fwrite($stream, $result);
            \rewind($stream);
            $rows = \iterator_to_array($format === 'csv'
                ? Utils::CsvStreamToContacts($stream, ',') : Utils::VcfStreamToContacts($stream));
            \fclose($stream);
            self::assertCount(1, $rows);
            self::assertCount(2, $rows[0]->vCard->select('EMAIL'));
            self::assertSame('Mara Stein', (string) $rows[0]->vCard->FN);
            self::assertSame(['count' => 2, 'duplicates' => 1, 'sample' => ['Mara Stein', 'Mara Stein']],
                Utils::previewContacts([$rows[0], $rows[0]]));
            if ($format === 'vcf') {
                self::assertSame(['Team'], $rows[0]->jsonSerialize()['groups']);
            }
        }
    }
}
