<?php

declare(strict_types=1);

namespace UMANI;

use UMANI\I18n\I18nService;
use UMANI\Tag\TagId;

class Front
{
    private const PREFERENCES_HASH = '#umani-cc-preferences';

    private string $slug;
    private I18nService $i18n;
    private bool $bodyOpened = false;
    private ?array $textDefaults = null;

    public function __construct(string $slug)
    {
        $this->slug = $slug;
        $this->i18n = new I18nService();

        add_action('wp_head', [$this, 'renderHeadCode'], 1);
        add_action('wp_body_open', [$this, 'markBodyOpened']);
        add_action('wp_body_open', [$this, 'renderBodyCode']);
        add_action('wp_footer', [$this, 'renderBodyCodeFallback']);

        if ($this->getOption('banner-active')) {
            add_action('wp_body_open', [$this, 'renderBanner']);
            add_action('wp_footer', [$this, 'renderBannerFallback']);
            add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);
            add_filter('the_content', [$this, 'appendPreferencesLink'], 20);
        }
    }

    public function markBodyOpened(): void
    {
        $this->bodyOpened = true;
    }

    public function renderHeadCode(): void
    {
        if ($this->getOption('banner-active')) {
            $this->renderConsentModeDefault();
            $this->renderConsentModeUpdate();
        }

        $this->renderTagSnippet();

        $headCode = $this->getOption('head');
        if ($headCode) {
            echo $headCode;
        }
    }

    public function renderBodyCode(): void
    {
        $this->renderTagNoscript();

        $bodyCode = $this->getOption('body');
        if ($bodyCode) {
            echo $bodyCode;
        }
    }

    public function renderBodyCodeFallback(): void
    {
        if (!$this->bodyOpened) {
            $this->renderBodyCode();
        }
    }

    public function renderBanner(): void
    {
        if (!$this->isBannerShown()) {
            return;
        }

        $vars = $this->getBannerVars();
        extract($vars, EXTR_SKIP);
        include UMANI_CC_DIR . '/views/banner.php';
    }

    public function renderBannerFallback(): void
    {
        if (!$this->bodyOpened) {
            $this->renderBanner();
        }
    }

    public function enqueueAssets(): void
    {
        if (!$this->isBannerShown()) {
            return;
        }

        wp_enqueue_style(
            'umani-cc-banner',
            UMANI_CC_URL . 'css/banner.css',
            [],
            UMANI_CC_VERSION
        );

        $vars = $this->getBannerVars();
        $inlineCSS = ":root {
            --umani-cc-bg: {$vars['bannerColor']};
            --umani-cc-text: {$vars['bannerTextColor']};
            --umani-cc-link: {$vars['bannerLinkColor']};
            --umani-cc-btn-bg: {$vars['bannerButtonColor']};
            --umani-cc-btn-text: {$vars['bannerButtonTextColor']};
        }";
        wp_add_inline_style('umani-cc-banner', $inlineCSS);

        $categories = require UMANI_CC_DIR . '/app/Config/consent-categories.php';
        $lang = $this->i18n->getCurrentLanguage();

        $categoriesForJs = [];
        foreach ($categories as $key => $cat) {
            $categoriesForJs[$key] = [
                'required'  => $cat['required'],
                'gtmTypes'  => $cat['gtm_types'],
            ];
        }

        wp_enqueue_script(
            'umani-cc-consent',
            UMANI_CC_URL . 'js/consent.js',
            [],
            UMANI_CC_VERSION,
            true
        );

        wp_localize_script('umani-cc-consent', 'umaniCC', [
            'categories' => $categoriesForJs,
        ]);
    }

    public function appendPreferencesLink(mixed $content): mixed
    {
        if (!is_string($content) || !in_the_loop() || !is_main_query() || !$this->isBannerShown()) {
            return $content;
        }

        $pageId = $this->getPrivacyPageId();
        if (!$pageId || get_the_ID() !== $pageId || str_contains($content, self::PREFERENCES_HASH)) {
            return $content;
        }

        return $content . sprintf(
            '<p class="umani-cc-reopen"><a href="%s">%s</a></p>',
            esc_attr(self::PREFERENCES_HASH),
            esc_html($this->getText('banner-reopen-text'))
        );
    }

    private function renderTagSnippet(): void
    {
        $id = $this->getTagId();
        $type = TagId::type($id);

        if ($type === 'gtm') {
            ?>
            <!-- Umani Cookie Control - Google Tag Manager -->
            <script>
            (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});
            var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';
            j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;
            f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo esc_js($id); ?>');
            </script>
            <?php
            return;
        }

        if ($type === 'ga4') {
            ?>
            <!-- Umani Cookie Control - Google Analytics 4 -->
            <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr($id); ?>"></script>
            <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '<?php echo esc_js($id); ?>');
            </script>
            <?php
        }
    }

    private function renderTagNoscript(): void
    {
        $id = $this->getTagId();

        if (TagId::type($id) !== 'gtm') {
            return;
        }
        ?>
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo esc_attr($id); ?>"
        height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
        <?php
    }

    private function renderConsentModeDefault(): void
    {
        $categories = require UMANI_CC_DIR . '/app/Config/consent-categories.php';
        $consentDefaults = [];

        foreach ($categories as $cat) {
            $status = $cat['required'] ? 'granted' : 'denied';
            foreach ($cat['gtm_types'] as $type) {
                $consentDefaults[$type] = $status;
            }
        }

        $json = wp_json_encode($consentDefaults);
        ?>
        <!-- Umani Cookie Control - Consent Mode v2 Default -->
        <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){window.dataLayer.push(arguments);}

        (function(){
            var saved = null;
            try {
                var raw = document.cookie.match(/(?:^|; )umani_consent=([^;]*)/);
                if (raw) saved = JSON.parse(decodeURIComponent(raw[1]));
            } catch(e) {}

            var defaults = <?php echo $json; ?>;

            if (saved && typeof saved === 'object') {
                var categories = <?php echo wp_json_encode(
                    array_map(fn($c) => ['required' => $c['required'], 'gtmTypes' => $c['gtm_types']], $categories)
                ); ?>;

                for (var key in categories) {
                    if (categories[key].required) continue;
                    var granted = saved[key] === true;
                    categories[key].gtmTypes.forEach(function(type) {
                        defaults[type] = granted ? 'granted' : 'denied';
                    });
                }
            }

            gtag('consent', 'default', defaults);
        })();
        </script>
        <?php
    }

    private function renderConsentModeUpdate(): void
    {
        $categories = require UMANI_CC_DIR . '/app/Config/consent-categories.php';
        $categoriesJson = wp_json_encode(
            array_map(fn($c) => ['required' => $c['required'], 'gtmTypes' => $c['gtm_types']], $categories)
        );
        ?>
        <!-- Umani Cookie Control - Consent Update Function -->
        <script>
        function umaniUpdateConsent(choices) {
            var categories = <?php echo $categoriesJson; ?>;
            var update = {};

            for (var key in categories) {
                if (categories[key].required) continue;
                var granted = choices[key] === true;
                categories[key].gtmTypes.forEach(function(type) {
                    update[type] = granted ? 'granted' : 'denied';
                });
            }

            gtag('consent', 'update', update);
        }
        </script>
        <?php
    }

    private function getBannerVars(): array
    {
        $categories = require UMANI_CC_DIR . '/app/Config/consent-categories.php';
        $currentLang = $this->i18n->getCurrentLanguage();

        $categoriesLabels = [];
        foreach ($categories as $key => $cat) {
            $categoriesLabels[$key] = [
                'label'       => $this->i18n->getDefault($cat['label'], $currentLang),
                'description' => $this->i18n->getDefault($cat['description'], $currentLang),
                'required'    => $cat['required'],
            ];
        }

        $missing = Setup::describeMissing();

        return [
            'testNotice'            => $missing === '' ? '' : 'Bannière en mode test&nbsp;: il manque ' . $missing,
            'bannerText'            => $this->getText('banner-text'),
            'textAccept'            => $this->getText('banner-accept-text'),
            'textReject'            => $this->getText('banner-reject-text'),
            'textReadMore'          => $this->getText('banner-readMore-text'),
            'textSettings'          => $this->getText('banner-settings-text'),
            'textSave'              => $this->getText('banner-save-text'),
            'privacyPageUrl'        => $this->getPrivacyPageUrl(),
            'bannerColor'           => sanitize_hex_color($this->getOption('banner-color') ?: '') ?: '#FFFFFF',
            'bannerTextColor'       => sanitize_hex_color($this->getOption('banner-text-color') ?: '') ?: '#333333',
            'bannerLinkColor'       => sanitize_hex_color($this->getOption('banner-link-color') ?: '') ?: '#0066CC',
            'bannerButtonColor'     => sanitize_hex_color($this->getOption('banner-button-color') ?: '') ?: '#222222',
            'bannerButtonTextColor' => sanitize_hex_color($this->getOption('banner-button-text-color') ?: '') ?: '#FFFFFF',
            'categories'            => $categoriesLabels,
        ];
    }

    private function isBannerShown(): bool
    {
        return Setup::missing() === [] || current_user_can('manage_options');
    }

    private function getTagId(): string
    {
        return strtoupper(trim((string) ($this->getOption('tag-id') ?: '')));
    }

    private function getOption(string $name): mixed
    {
        return get_option($this->slug . '-' . $name, false);
    }

    private function getI18nOption(string $name, ?string $lang): mixed
    {
        $key = $this->slug . '-' . $name;
        if ($lang) {
            $key .= '-' . $lang;
        }

        return get_option($key, false);
    }

    private function getText(string $field): string
    {
        $lang = $this->i18n->hasWpml() ? $this->i18n->getCurrentLanguage() : null;
        $value = $this->getI18nOption($field, $lang);

        if (is_string($value) && trim($value) !== '') {
            return $value;
        }

        return str_replace(
            '{site_name}',
            get_bloginfo('name'),
            $this->i18n->getDefault($this->getTextDefaults()[$field] ?? [], $this->i18n->getCurrentLanguage())
        );
    }

    private function getTextDefaults(): array
    {
        if ($this->textDefaults === null) {
            $this->textDefaults = [];
            $config = require UMANI_CC_DIR . '/app/Config/options.php';

            foreach ($config as $section) {
                foreach ($section['fields'] as $key => $field) {
                    if (!empty($field['defaults'])) {
                        $this->textDefaults[$key] = $field['defaults'];
                    }
                }
            }
        }

        return $this->textDefaults;
    }

    private function getPrivacyPageId(): int
    {
        $pageId = Setup::privacyPageId();

        if ($pageId && $this->i18n->hasWpml()) {
            $pageId = (int) apply_filters('wpml_object_id', $pageId, 'page', true);
        }

        return $pageId;
    }

    private function getPrivacyPageUrl(): string
    {
        $pageId = $this->getPrivacyPageId();

        return $pageId ? (get_permalink($pageId) ?: '') : '';
    }
}
