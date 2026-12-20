<?php
$wizard = $_['wizard'];
$domains = $wizard['domains'];
$domain = array_key_first($domains);
$cfg = $domains[$domain] ?? [];
$securityOptions = static function (string $protocol) use ($cfg): void {
    $selected = strtolower($cfg[$protocol . '_ssl'] ?? 'none');
    foreach (['none' => 'None', 'ssl' => 'SSL/TLS', 'starttls' => 'STARTTLS'] as $value => $label) {
        ?>
        <option value="<?php p($value); ?>"<?php p($value === $selected ? ' selected' : ''); ?>><?php p($label); ?>
        </option>
        <?php
    }
};
?>
<div class="section" id="x2mail-wizard" data-domains="<?php p(json_encode(array_keys($domains))); ?>">
    <h2><?php echo($l->t('Setup Wizard')); ?></h2>
    <div class="wizard-servers">

    <section>
    <h3><?php echo($l->t('IMAP')); ?></h3>
    <div class="wizard-grid wizard-protocol">
        <label for="wiz-imap-host"><?php echo($l->t('IMAP Host')); ?></label>
        <input type="text" id="wiz-imap-host" value="<?php p($cfg['imap_host'] ?? ''); ?>"
            placeholder="mail.example.com">

        <label for="wiz-imap-port"><?php echo($l->t('IMAP Port')); ?></label>
        <input type="number" id="wiz-imap-port" value="<?php p($cfg['imap_port'] ?? 143); ?>" min="1" max="65535">

        <label for="wiz-imap-ssl"><?php echo($l->t('IMAP Security')); ?></label>
        <select id="wiz-imap-ssl">
            <?php $securityOptions('imap'); ?>
        </select>
    </div>

    </section>
    <section>
    <h3><?php echo($l->t('SMTP')); ?></h3>
    <div class="wizard-grid wizard-protocol">
        <label for="wiz-smtp-host"><?php echo($l->t('SMTP Host')); ?></label>
        <input type="text" id="wiz-smtp-host" value="<?php p($cfg['smtp_host'] ?? ''); ?>"
            placeholder="<?php echo($l->t('same as IMAP')); ?>">

        <label for="wiz-smtp-port"><?php echo($l->t('SMTP Port')); ?></label>
        <input type="number" id="wiz-smtp-port" value="<?php p($cfg['smtp_port'] ?? 587); ?>" min="1" max="65535">

        <label for="wiz-smtp-ssl"><?php echo($l->t('SMTP Security')); ?></label>
        <select id="wiz-smtp-ssl">
            <?php $securityOptions('smtp'); ?>
        </select>

    </div>

    </section>
    <section>
    <h3><?php echo($l->t('Sieve')); ?></h3>
    <div class="wizard-grid wizard-protocol">
        <div class="checkbox-row">
            <input type="checkbox" id="wiz-sieve" class="checkbox"<?php p(!empty($cfg['sieve']) ? ' checked' : ''); ?>>
            <label for="wiz-sieve"><?php echo($l->t('Enable Sieve filtering')); ?></label>
        </div>

        <label for="wiz-sieve-host"><?php echo($l->t('Sieve Host')); ?></label>
        <input type="text" id="wiz-sieve-host" value="<?php p($cfg['sieve_host'] ?? ''); ?>"
            placeholder="<?php echo($l->t('same as IMAP')); ?>">

        <label for="wiz-sieve-port"><?php echo($l->t('Sieve Port')); ?></label>
        <input type="number" id="wiz-sieve-port" value="<?php p($cfg['sieve_port'] ?? 4190); ?>" min="1" max="65535">

        <label for="wiz-sieve-ssl"><?php echo($l->t('Sieve Security')); ?></label>
        <select id="wiz-sieve-ssl">
            <?php $securityOptions('sieve'); ?>
        </select>
    </div>

    </section>
    </div>
    <h2><?php echo($l->t('Domain & Authentication')); ?></h2>
    <div class="wizard-grid">
        <label for="wiz-domain"><?php echo($l->t('Domain')); ?></label>
        <input type="text" id="wiz-domain" value="<?php p($domain ?? $wizard['suggested_domain']); ?>"
            placeholder="domain.com"
            title="<?php echo($l->t('Part after @ in user email addresses')); ?>">

        <label for="wiz-oidc-provider"><?php echo($l->t('OIDC Provider')); ?></label>
        <select id="wiz-oidc-provider">
            <option value="user_oidc"<?php p($wizard['oidc']['user_oidc'] ? '' : ' disabled'); ?>>user_oidc</option>
        </select>

        <label for="wiz-oidc-audience"><?php echo($l->t('Token Exchange Audience (optional)')); ?></label>
        <input type="text" id="wiz-oidc-audience" value="<?php p($cfg['oidc_audience'] ?? ''); ?>"
            placeholder="<?php echo($l->t('leave empty unless your mail server uses a different OIDC client')); ?>">

        <label for="wiz-oidc-scopes"><?php echo($l->t('Token Exchange Scopes (optional)')); ?></label>
        <input type="text" id="wiz-oidc-scopes" value="<?php p($cfg['oidc_scopes'] ?? ''); ?>"
            placeholder="<?php echo($l->t('space-separated, only if your IdP requires extra scopes')); ?>">

        <label for="wiz-authserv-id"><?php echo($l->t('Mail server ID for SPF, DKIM and DMARC (optional)')); ?></label>
        <input type="text" id="wiz-authserv-id" value="<?php p($cfg['authserv_id'] ?? ''); ?>"
            placeholder="<?php echo($l->t('authserv-id of your mail server, for example mx.example.com')); ?>"
            title="<?php
                p($l->t('Only Authentication-Results headers with this ID count. Empty: the topmost one decides.'));
            ?>">
    </div>

    <h2 style="margin-top:1.5em"><?php echo($l->t('Connectivity & SSO')); ?></h2>
    <p class="settings-hint">
        <?php p($l->t('Checks connectivity and OAuth support for the configured mail services.')); ?>
        <?php p($l->t('Also verifies OIDC apps and your SSO session (no mail login).')); ?>
    </p>
    <button id="wiz-preflight-btn" class="button"><?php echo($l->t('Check connectivity')); ?></button>
    <p class="settings-hint" style="margin-top:1em">
        <?php p($l->t('Tests OAUTHBEARER or XOAUTH2 with your current OIDC token.')); ?>
        <?php p($l->t('ManageSieve too when filtering is enabled above.')); ?>
        <?php p($l->t('The token is only sent over SSL/TLS or STARTTLS.')); ?>
    </p>
    <p class="settings-hint">
        <?php p($l->t('This test signs in as your own administrator account.')); ?>
        <?php p($l->t('Without a mailbox of your own it fails even if the config is correct for users.')); ?>
    </p>
    <button id="wiz-testauth-btn" class="button"><?php echo($l->t('Test SSO mail login')); ?></button>
    <div class="preflight-results" id="wiz-preflight-results" style="display:none"
        role="status" aria-live="polite"></div>
    <div class="preflight-results" id="wiz-testauth-results" style="display:none"
        role="status" aria-live="polite"></div>

    <dialog id="wiz-confirm" aria-labelledby="wiz-confirm-title" aria-describedby="wiz-confirm-detail">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="2" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
            <path d="M12 3 2 21h20ZM12 10v4m0 3v.1"/>
        </svg>
        <h3 id="wiz-confirm-title"></h3>
        <p id="wiz-confirm-detail"></p>
        <form method="dialog">
            <button type="submit" value="cancel" autofocus></button>
            <button type="submit" value="accept"></button>
        </form>
    </dialog>
    <div class="wizard-actions">
        <button id="wiz-save-btn" class="button primary"><?php echo($l->t('Save Configuration')); ?></button>
        <button id="wiz-delete-btn" class="button" style="display:<?php p($domain === null ? 'none' : ''); ?>">
            <?php p($l->t('Delete Domain')); ?>
        </button>
        <span class="status-msg" id="wiz-status-msg"></span>
    </div>
</div>
