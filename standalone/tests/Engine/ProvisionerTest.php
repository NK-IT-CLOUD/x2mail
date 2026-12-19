<?php

declare(strict_types=1);

namespace X2Mail\Standalone\Tests\Engine;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use X2Mail\Standalone\Config\Config;
use X2Mail\Standalone\Engine\Provisioner;

/**
 * Runs the real engine bootstrap in API mode against a temp data dir. Separate
 * process: the engine defines global constants.
 */
class ProvisionerTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testProvisionsDomainAndDefaultsWithoutExecutableCopies(): void
    {
        $root = \dirname(__DIR__, 3);
        $dir = \sys_get_temp_dir() . '/x2w-prov-' . \bin2hex(\random_bytes(4));
        \mkdir($dir . '/data', 0700, true);
        \file_put_contents($dir . '/secret', 's');

        $config = Config::fromArray([
            'webmail' => ['base_url' => 'https://webmail.example.org', 'data_dir' => $dir . '/data'],
            'oidc' => ['issuer' => 'https://id.example.org/realms/central', 'client_id' => 'webmail', 'client_secret_file' => $dir . '/secret'],
            'mail' => ['host' => 'mail.example.org'],
            'rules' => ['mail_user' => ['claim' => 'groups', 'any_of' => ['mail']]],
            'access' => ['login_requires' => 'mail_user'],
        ]);

        try {
            (new Provisioner($config, $root . '/app/index.php'))->run();

            $engineData = $dir . '/data/engine/_data_/_default_/';
            $domain = \json_decode((string) \file_get_contents($engineData . 'domains/mail.example.org.json'), true);
            self::assertSame('mail.example.org', $domain['IMAP']['host']);
            self::assertFileDoesNotExist($engineData . 'plugins/standalone/index.php');

            $oConfig = \X2Mail\Engine\Api::Config();
            self::assertSame('mail.example.org', $oConfig->Get('login', 'default_domain'));
            self::assertSame('/', $oConfig->Get('webmail', 'app_path'));
            self::assertSame('x2mail', $oConfig->Get('webmail', 'theme'));
            // The OIDC session decides when a login ends, not an idle timer in the tab.
            self::assertSame(0, (int) $oConfig->Get('defaults', 'autologout'));
            // Engine warnings (refused logins, proxy blocks, mail auth errors) go to the container log.
            self::assertTrue((bool) $oConfig->Get('logs', 'enable'));
            self::assertSame('stderr', $oConfig->Get('logs', 'filename'));
            // Written by the CLI provisioner, whose upload_max_filesize (2M) must not cap it.
            self::assertSame(25, (int) $oConfig->Get('webmail', 'attachment_size_limit'));
            // Same defaults as the Nextcloud app.
            self::assertFalse((bool) $oConfig->Get('interface', 'show_attachment_thumbnail'));
            self::assertTrue((bool) $oConfig->Get('security', 'auto_verify_signatures'));
            self::assertFalse((bool) $oConfig->Get('defaults', 'contacts_autosave'));

            // No per-domain config: every mail domain falls back to login.default_domain
            // (0.8.2; the fallback itself is covered by AccountFromNcSessionTest).
            self::assertDirectoryExists($dir . '/data/cache');
            self::assertNull(\X2Mail\Engine\Api::Actions()->DomainProvider()->Load('kunde-b.de'));
            self::assertNotNull(\X2Mail\Engine\Api::Actions()->DomainProvider()->Load('mail.example.org'));

            // Idempotent: a second run must not fail or install a plugin.
            (new Provisioner($config, $root . '/app/index.php'))->run();
            self::assertDirectoryDoesNotExist($engineData . 'plugins');
        } finally {
            self::removeTree($dir);
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testRejectsBadHostBeforeSavingConfig(): void
    {
        $root = \dirname(__DIR__, 3);
        $dir = \sys_get_temp_dir() . '/x2w-prov-' . \bin2hex(\random_bytes(4));
        \mkdir($dir . '/data', 0700, true);
        \file_put_contents($dir . '/secret', 's');

        $config = $this->buildConfig($dir, 'bad/host');

        try {
            try {
                (new Provisioner($config, $root . '/app/index.php'))->run();
                self::fail('expected a RuntimeException for the invalid mail.host');
            } catch (\RuntimeException $e) {
                self::assertStringContainsString('bad/host', $e->getMessage());
            }

            // The bad host must never reach application.ini — validation
            // happens before bootEngine()/Set()/Save(), not just in
            // writeDomain(). If the engine dir was created at all, its
            // config must not mention the bad host.
            $iniPath = $dir . '/data/engine/_data_/_default_/configs/application.ini';
            if (\is_file($iniPath)) {
                self::assertStringNotContainsString('bad/host', (string) \file_get_contents($iniPath));
            }
        } finally {
            self::removeTree($dir);
        }
    }

    private function buildConfig(string $dir, string $host): Config
    {
        return Config::fromArray([
            'webmail' => ['base_url' => 'https://webmail.example.org', 'data_dir' => $dir . '/data'],
            'oidc' => ['issuer' => 'https://id.example.org/realms/central', 'client_id' => 'webmail', 'client_secret_file' => $dir . '/secret'],
            'mail' => ['host' => $host],
            'rules' => ['mail_user' => ['claim' => 'groups', 'any_of' => ['mail']]],
            'access' => ['login_requires' => 'mail_user'],
        ]);
    }

    private static function removeTree(string $dir): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() && !$item->isLink() ? \rmdir($item->getPathname()) : \unlink($item->getPathname());
        }
        \rmdir($dir);
    }
}
