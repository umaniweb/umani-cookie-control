<?php defined('ABSPATH') || exit; ?>

<?php $missing = \UMANI\Setup::describeMissing(); ?>
<?php if ($missing !== '') : ?>
    <div class="notice notice-warning">
        <p>
            <strong>Bannière en mode test</strong>&nbsp;: il manque <?php echo wp_kses($missing, ['a' => ['href' => []]]); ?>.
            En attendant, la bannière activée ne s'affiche qu'aux administrateurs connectés, avec une ligne qui dit ce qui manque.
        </p>
    </div>
<?php endif; ?>

<div class="notice notice-info">
    <p><strong>Traduction des textes</strong></p>
    <p>
        <a href="https://wpml.org/" target="_blank" rel="noopener">WPML</a> est nécessaire pour traduire les textes de la bannière.
        Les champs affichés correspondent à la langue courante de l'administration : utilisez le sélecteur de langue WPML pour saisir les autres traductions.
    </p>
</div>
