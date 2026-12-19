<?php \OCP\Util::addStyle('x2mail', 'personal-settings'); ?>
<div class="x2m-preferences">
<div class="section">
    <h2><?php p($_['brandName'] . ' ' . $l->t('Settings')); ?></h2>
    <a class="x2m-profile-link" href="<?php p($_['settingsUrl']); ?>">
        <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 7 0 0 1 16 0"/></svg>
        <span>
            <strong><?php p($l->t('Identities & Signatures')); ?></strong>
            <small><?php p($l->t('Manage sender addresses, display names, reply-to and signatures.')); ?></small>
        </span>
        <span aria-hidden="true">›</span>
    </a>
    <a class="x2m-profile-link" href="<?php p($_['generalUrl']); ?>">
        <svg aria-hidden="true" viewBox="0 0 24 24">
            <path d="M3 6h4m4 0h10M3 12h10m4 0h4M3 18h4m4 0h10M7 4h4v4H7zM13 10h4v4h-4zM7 16h4v4H7z"/>
        </svg>
        <strong><?php p($l->t('General')); ?></strong>
        <span aria-hidden="true">›</span>
    </a>
</div>
<?php if ($_['contextChatOffered']) { ?>
<div class="section" data-x2m-context-chat="user" data-saved="<?php p($l->t('Saved')); ?>">
    <h2><?php p($l->t('Assistant search (Context Chat)')); ?></h2>
    <p>
        <?php p($l->t('The Nextcloud Assistant can find and use your mails and their text and office attachments.')); ?>
        <?php p($l->t('Mails are added while you have the mail app open.')); ?>
        <?php p($l->t('Encrypted mails, spam, trash and drafts are left out.')); ?>
        <?php p($l->t('Switching it off removes your mails from the assistant search.')); ?>
    </p>
    <p>
        <input type="checkbox" id="x2m-cc-enabled" class="checkbox x2m-cc-enabled"
               <?php if ($_['contextChatEnabled']) {
                    p('checked');
               } ?>>
        <label for="x2m-cc-enabled"><?php p($l->t('Make my mails available to the assistant')); ?></label>
    </p>
    <p>
        <label for="x2m-cc-age"><?php p($l->t('Include mails of the last')); ?></label>
        <select id="x2m-cc-age" class="x2m-cc-age">
            <?php
            $ageChoices = $_['contextChatAgeChoices'];
            $ageSelected = $_['contextChatAgeDays'];
            $ageNoLimitLabel = $l->t('All mails');
            require __DIR__ . '/context_chat_age_options.php';
            ?>
        </select>
    </p>
    <p>
        <button type="button" class="button primary x2m-cc-save"><?php p($l->t('Save')); ?></button>
        <span class="x2m-cc-status" role="status" aria-live="polite"></span>
    </p>
</div>
<?php } ?>
</div>
