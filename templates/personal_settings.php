<div class="section">
    <h2><?php echo \htmlspecialchars($_['brandName']) . ' ' . $l->t('Settings'); ?></h2>
    <p style="margin-bottom: 12px">
        <a href="<?php p($_['settingsUrl']); ?>"
           style="display:inline-flex;align-items:center;gap:6px;
                  padding:8px 16px;border-radius:100px;
                  background:var(--color-primary-element,#0077C7);
                  color:#fff;text-decoration:none;font-weight:500;">
            ✉ <?php echo $l->t('Identities & Signatures'); ?>
        </a>
    </p>
    <p style="color: var(--color-text-maxcontrast, #888); font-size: 13px;">
        <?php echo $l->t('Manage sender addresses, display names, reply-to and signatures.'); ?>
    </p>
</div>
<?php if ($_['contextChatOffered']) { ?>
<div class="section" data-x2m-context-chat="user" data-saved="<?php p($l->t('Saved')); ?>">
    <h2><?php p($l->t('Assistant search (Context Chat)')); ?></h2>
    <p style="color: var(--color-text-maxcontrast, #888); font-size: 13px; max-width: 700px;">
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
