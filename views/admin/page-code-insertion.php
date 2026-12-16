<?php defined('ABSPATH') || exit; ?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <?php settings_errors(); ?>
    <?php include UMANI_CC_DIR . '/views/admin/notices/code-insertion-notice.php'; ?>
    <?php $this->renderForm('code-insertion'); ?>
</div>
