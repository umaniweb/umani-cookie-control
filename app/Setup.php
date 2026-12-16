<?php

declare(strict_types=1);

namespace UMANI;

class Setup
{
    public static function missing(): array
    {
        $missing = [];

        if (!self::hasTag()) {
            $missing['tag'] = sprintf(
                'un tag, à saisir dans <a href="%s">Cookies &rsaquo; Tags et code</a>',
                esc_url(admin_url('admin.php?page=' . UMANI_CC_SLUG . '-code-insertion'))
            );
        }

        if (!self::privacyPageId()) {
            $missing['privacy'] = sprintf(
                'une page de politique de confidentialité publiée, à choisir dans <a href="%s">Réglages &rsaquo; Confidentialité</a>',
                esc_url(admin_url('options-privacy.php'))
            );
        }

        return $missing;
    }

    public static function describeMissing(): string
    {
        return implode(', et ', self::missing());
    }

    public static function hasTag(): bool
    {
        return (string) get_option(UMANI_CC_SLUG . '-tag-id', '') !== ''
            || trim((string) get_option(UMANI_CC_SLUG . '-head', '')) !== '';
    }

    public static function privacyPageId(): int
    {
        $pageId = (int) get_option('wp_page_for_privacy_policy');

        return $pageId && get_post_status($pageId) === 'publish' ? $pageId : 0;
    }
}
