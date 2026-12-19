<?php

declare(strict_types=1);

namespace X2Mail\Standalone\Tests\Engine;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use X2Mail\Standalone\Config\Config;
use X2Mail\Standalone\Engine\Provisioner;

/**
 * Runs the provisioned engine integration through the engine's own app-data
 * filter. Separate process: the engine defines global constants.
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class StandaloneIntegrationTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $root = \dirname(__DIR__, 3);
        $dir = $this->dir = \sys_get_temp_dir() . '/x2w-plug-' . \bin2hex(\random_bytes(4));
        \mkdir($dir . '/data', 0700, true);
        \file_put_contents($dir . '/secret', 's');

        $config = Config::fromArray([
            'webmail' => ['base_url' => 'https://webmail.example.org', 'data_dir' => $dir . '/data'],
            'oidc' => ['issuer' => 'https://id.example.org/realms/central', 'client_id' => 'webmail', 'client_secret_file' => $dir . '/secret'],
            'mail' => ['host' => 'mail.example.org'],
            'rules' => ['mail_user' => ['claim' => 'groups', 'any_of' => ['mail']]],
            'access' => ['login_requires' => 'mail_user'],
        ]);

        (new Provisioner($config, $root . '/app/index.php'))->run();
        $identity = new \X2Mail\Standalone\Auth\Identity('test@example.org', 'test', null, 'AT', []);
        \X2Mail\Engine\Host::set(new \X2Mail\Standalone\StandaloneBridge($identity, 'test-session'));
    }

    protected function tearDown(): void
    {
        self::removeTree($this->dir);
    }

    /**
     * The engine's idle timer calls the client logout, which the integration points
     * at /oidc/logout — an RP-initiated logout that ends the SSO session for
     * every app. The integration must switch the timer off, also over a per-user
     * value (the 30 here): Actions::AppData merges the user settings before
     * it calls appData.
     */
    public function testAppDataFilterDisablesAutoLogoutOverUserValue(): void
    {
        $aAppData = ['Auth' => true, 'System' => [], 'AutoLogout' => 30];
        \X2Mail\Engine\Api::Actions()->integration()->appData($aAppData);

        self::assertSame(0, $aAppData['AutoLogout']);
        self::assertSame('/oidc/logout', $aAppData['System']['customLogoutLink']);
    }

    public function testUserBootstrapIncludesThemeAndIntegrationAssets(): void
    {
        $actions = \X2Mail\Engine\Api::Actions();
        $data = $actions->AppData();
        self::assertTrue($data['Auth']);
        self::assertContains('de', $data['System']['languages']);
        self::assertStringStartsWith('Integration/0/User/', $data['IntegrationLink']);
        self::assertSame('/oidc/logout', $data['System']['customLogoutLink']);
        self::assertStringContainsString('#x2m-app', $actions->compileCss($data['Theme']));
    }

    public function testLanguageFallbackAndUserCacheKey(): void
    {
        $actions = \X2Mail\Engine\Api::Actions();
        self::assertSame('de', $actions->ValidateLanguage('de_AT'));
        self::assertSame('', $actions->ValidateLanguage('zz', '', true));
        self::assertSame('en', $actions->ValidateLanguage('zz', 'en'));
        self::assertStringContainsString('Erweiterte Suche', $actions->compileLanguage('de'));
        self::assertSame('/LangCache/integrations/de/App/' . APP_VERSION . '/', \X2Mail\Engine\KeyPathHelper::LangCache('de', 'integrations'));
    }

    public function testOnlyBundledAssetsAreUsed(): void
    {
        $integration = \X2Mail\Engine\Api::Actions()->integration();
        self::assertStringContainsString('x2wGuardFetch', $integration->compileJs());
        self::assertSame(1, substr_count($integration->compileCss(), '.squire-wysiwyg a'));
        self::assertNull($integration->json('DoNextcloudAvatars'));
        self::assertNull($integration->json('DoPluginNextcloudSaveMsg'));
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
