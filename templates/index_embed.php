<?php
// Nextcloud passes the nonce of its Content-Security-Policy header to every template.
$nonce = $_['cspNonce'] ?? '';
if (!\is_string($nonce) || $nonce === '') {
    throw new \RuntimeException('X2Mail: Nextcloud provided no CSP nonce for the boot script');
}
foreach ($_['ScriptPreloads'] as $src) { ?>
<link rel="preload" as="script" nonce="<?php p($nonce); ?>" href="<?php p($src); ?>">
<?php } ?>
<style id="app-boot-css"><?php
$pattern = '/(?:^|(?<=[\};]))'
    . '(?:body|html)[\w#.\-]*'
    . '(?:\s*,\s*(?:body|html)[\w#.\-]*)*'
    . '\s*\{[^}]*\}/s';
print_unescaped(
    preg_replace($pattern, '', $_['BaseAppBootCss'])
);
?></style>
<style id="app-theme-style" data-name="<?php p($_['BaseAppThemeName']); ?>"><?php
print_unescaped($_['BaseAppThemeCss']);
?></style>
<div id="x2m-app" spellcheck="false">
    <div id="x2m-loading">
        <div id="x2m-loading-desc"><?php p($_['LoadingDescriptionEsc']); ?></div>
        <i class="icon-spinner"></i>
        <noscript><?php p($_['NoScript']); ?></noscript>
    </div>
    <div id="x2m-loading-error" hidden="">An error occurred.<br>Please refresh the page and try again.</div>
    <div id="x2m-NoCookie" hidden><?php p($_['NoCookie']); ?></div>
    <div id="x2m-BadBrowser" hidden><?php p($_['BadBrowser']); ?></div>
    <div id="x2m-content" hidden="">
        <div id="x2m-left"></div>
        <div id="x2m-right"></div>
    </div>
    <div id="x2m-popups"></div>
    <?php print_unescaped($_['BaseTemplates']); ?>
</div>
<?php
$js = $_['BaseAppBootScript'] . $_['BaseLanguage'];
print_unescaped(
    '<script nonce="' . $nonce
    . '" type="text/javascript">'
    . $js . '</script>' . "\n"
);
