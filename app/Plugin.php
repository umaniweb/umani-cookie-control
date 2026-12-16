<?php

declare(strict_types=1);

namespace UMANI;

use UMANI\I18n\I18nService;
use UMANI\Option\OptionRegistrar;
use UMANI\Updater\Updater;

class Plugin
{
    private string $slug;

    public function __construct()
    {
        $this->slug = UMANI_CC_SLUG;

        add_action('init', [$this, 'loadTextdomain']);
        add_action('init', [$this, 'upgrade']);
        add_action('admin_init', [$this, 'registerOptions']);
        add_action('admin_menu', [$this, 'registerAdminMenus']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminAssets']);
        add_action('upgrader_process_complete', [$this, 'purgeLitespeedCache'], 10, 2);

        if (!is_admin()) {
            new Front($this->slug);
        }

        $this->initUpdater();
    }

    public function loadTextdomain(): void
    {
        load_plugin_textdomain('umani-cookie-control', false, basename(UMANI_CC_DIR) . '/languages');
    }

    public function registerOptions(): void
    {
        $config = require UMANI_CC_DIR . '/app/Config/options.php';
        $i18n = new I18nService();
        $registrar = new OptionRegistrar($this->slug, $i18n);
        $registrar->register($config);
    }

    public function registerAdminMenus(): void
    {
        $admin = new Admin($this->slug);
        $admin->addMenus();
    }

    public function enqueueAdminAssets(string $hook): void
    {
        if (!str_contains($hook, $this->slug)) {
            return;
        }

        $cmSettings['codeEditor'] = wp_enqueue_code_editor(['type' => 'text/html']);
        wp_localize_script('jquery', 'cm_settings', $cmSettings);
        wp_enqueue_script('wp-theme-plugin-editor');
        wp_enqueue_style('wp-codemirror');
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');

        wp_enqueue_script(
            'umani-cc-admin',
            UMANI_CC_URL . 'js/admin.js',
            ['jquery', 'wp-color-picker'],
            UMANI_CC_VERSION,
            true
        );
    }

    public function upgrade(): void
    {
        $versionOption = $this->slug . '-version';
        if (get_option($versionOption) === UMANI_CC_VERSION) {
            return;
        }

        $this->removeImpliedConsentText();
        update_option($versionOption, UMANI_CC_VERSION, true);
    }

    public function purgeLitespeedCache(object $upgrader, array $options): void
    {
        if (($options['action'] ?? '') !== 'update' || ($options['type'] ?? '') !== 'plugin') {
            return;
        }

        foreach ($options['plugins'] ?? [] as $plugin) {
            if ($plugin === plugin_basename(UMANI_CC_FILE)) {
                do_action('litespeed_purge_all');
                break;
            }
        }
    }

    private function initUpdater(): void
    {
        add_action('admin_init', function () {
            $this->removeLegacyUpdaterSettings();
            new Updater(UMANI_CC_FILE, UMANI_CC_DIR);
        }, 20);
    }

    private function removeImpliedConsentText(): void
    {
        $legacyDefaults = str_replace('{site_name}', get_bloginfo('name'), [
            '{site_name} utilise des cookies pour vous offrir une expérience plus fluide, adapter les contenus à vos préférences et analyser les performances générales. En poursuivant votre navigation, vous acceptez l\'utilisation de ces technologies.',
            '{site_name} uses cookies to offer you a smoother experience, tailor content to your preferences, and analyze overall performance. By continuing to browse, you accept the use of these technologies.',
            '{site_name} utiliza cookies para ofrecerte una experiencia más fluida, adaptar los contenidos a tus preferencias y analizar el rendimiento general. Al continuar navegando, aceptas el uso de estas tecnologías.',
        ]);

        $languages = array_unique(array_merge(['fr', 'en', 'es'], array_keys((new I18nService())->getActiveLanguages())));
        $options = [$this->slug . '-banner-text'];
        foreach ($languages as $lang) {
            $options[] = $this->slug . '-banner-text-' . $lang;
        }

        foreach ($options as $option) {
            if (in_array(get_option($option), $legacyDefaults, true)) {
                delete_option($option);
            }
        }
    }

    private function removeLegacyUpdaterSettings(): void
    {
        if (get_option($this->slug . '-token') === false) {
            return;
        }

        foreach (['username', 'token', 'server'] as $field) {
            delete_option($this->slug . '-' . $field);
        }
        delete_transient('umani_cc_github_auth');
    }
}
