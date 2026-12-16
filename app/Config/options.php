<?php

declare(strict_types=1);

return [
    'google-tag' => [
        'section_title'       => 'Tag Google',
        'section_description' => 'Identifiant du conteneur Tag Manager ou de la propriété Analytics. Le snippet correspondant est généré et inséré automatiquement, juste après l\'initialisation du Consent Mode v2.',
        'page'                => 'code-insertion',
        'fields'              => [
            'tag-id' => [
                'type'        => 'string',
                'render'      => 'input',
                'input_type'  => 'text',
                'label'       => 'Identifiant du tag',
                'description' => 'Format <code>GTM-XXXXXXX</code> pour Tag Manager, <code>G-XXXXXXXXXX</code> pour Analytics 4. Laissez vide pour coller vous-même votre snippet dans le champ &lt;head&gt; ci-dessous.',
                'sanitize'    => ['UMANI\\Tag\\TagId', 'sanitize'],
            ],
        ],
    ],
    'code-insertion' => [
        'section_title'       => 'Code personnalisé',
        'section_description' => 'Pour tout code non couvert par le champ ci-dessus : autre solution de mesure, pixel publicitaire, balise de vérification de domaine.',
        'page'                => 'code-insertion',
        'fields'              => [
            'head' => [
                'type'        => 'string',
                'render'      => 'codeEditor',
                'label'       => 'Balise &lt;head&gt;',
                'description' => 'Inséré en début de &lt;head&gt;, après le Consent Mode v2 et le tag Google.',
                'sanitize'    => null,
            ],
            'body' => [
                'type'        => 'string',
                'render'      => 'codeEditor',
                'label'       => 'Balise &lt;body&gt;',
                'description' => 'Inséré à l\'ouverture de &lt;body&gt;, ou en pied de page si le thème ne déclare pas <code>wp_body_open</code>.',
                'sanitize'    => null,
            ],
        ],
    ],
    'banner' => [
        'section_title' => '',
        'page'          => 'banner',
        'fields'        => [
            'banner-active' => [
                'type'        => 'integer',
                'render'      => 'checkbox',
                'label'       => 'Activer la bannière',
                'description' => 'Tant qu\'il manque un tag ou une page de politique de confidentialité publiée, la bannière reste en mode test : seuls les administrateurs connectés la voient, avec une ligne qui dit ce qui manque.',
                'sanitize'    => 'absint',
            ],
        ],
    ],
    'banner-text' => [
        'section_title' => '',
        'page'          => 'banner',
        'fields' => [
            'banner-text' => [
                'type'     => 'string',
                'render'   => 'textarea',
                'label'    => 'Texte de la bannière',
                'sanitize' => 'sanitize_textarea_field',
                'i18n'     => true,
                'defaults' => [
                    'fr' => '{site_name} utilise des témoins (cookies) nécessaires à son fonctionnement. Avec votre accord, le site utilise aussi des témoins de mesure d\'audience et de marketing. Vous pouvez tout accepter, tout refuser ou choisir par catégorie, et changer d\'avis à tout moment.',
                    'en' => '{site_name} uses cookies that are necessary for it to work. With your consent, it also uses analytics and marketing cookies. You can accept all, reject all or choose by category, and change your mind at any time.',
                    'es' => '{site_name} utiliza cookies necesarias para su funcionamiento. Con su consentimiento, también utiliza cookies de análisis y de marketing. Puede aceptarlas todas, rechazarlas todas o elegir por categoría, y cambiar de opinión en cualquier momento.',
                ],
            ],
        ],
    ],
    'banner-buttons' => [
        'section_title' => 'Textes des boutons',
        'page'          => 'banner',
        'fields' => [
            'banner-readMore-text' => [
                'type'     => 'string',
                'render'   => 'input',
                'input_type' => 'text',
                'label'    => 'Politique',
                'sanitize' => 'sanitize_text_field',
                'i18n'     => true,
                'defaults' => [
                    'fr' => 'Politique de confidentialité',
                    'en' => 'Privacy policy',
                    'es' => 'Política de privacidad',
                ],
            ],
            'banner-accept-text' => [
                'type'     => 'string',
                'render'   => 'input',
                'input_type' => 'text',
                'label'    => 'Accepter tout',
                'sanitize' => 'sanitize_text_field',
                'i18n'     => true,
                'defaults' => [
                    'fr' => 'Accepter tout',
                    'en' => 'Accept all',
                    'es' => 'Aceptar todo',
                ],
            ],
            'banner-reject-text' => [
                'type'     => 'string',
                'render'   => 'input',
                'input_type' => 'text',
                'label'    => 'Refuser',
                'sanitize' => 'sanitize_text_field',
                'i18n'     => true,
                'defaults' => [
                    'fr' => 'Refuser',
                    'en' => 'Reject',
                    'es' => 'Rechazar',
                ],
            ],
            'banner-settings-text' => [
                'type'     => 'string',
                'render'   => 'input',
                'input_type' => 'text',
                'label'    => 'Paramétrer',
                'sanitize' => 'sanitize_text_field',
                'i18n'     => true,
                'defaults' => [
                    'fr' => 'Paramétrer',
                    'en' => 'Customize',
                    'es' => 'Configurar',
                ],
            ],
            'banner-save-text' => [
                'type'     => 'string',
                'render'   => 'input',
                'input_type' => 'text',
                'label'    => 'Sauvegarder les préférences',
                'sanitize' => 'sanitize_text_field',
                'i18n'     => true,
                'defaults' => [
                    'fr' => 'Sauvegarder',
                    'en' => 'Save preferences',
                    'es' => 'Guardar preferencias',
                ],
            ],
            'banner-reopen-text' => [
                'type'        => 'string',
                'render'      => 'input',
                'input_type'  => 'text',
                'label'       => 'Changer ses choix',
                'description' => 'Lien ajouté au bas de la page de politique de confidentialité, qui rouvre la bannière. Tout lien vers <code>#umani-cc-preferences</code>, dans un menu ou une page, la rouvre aussi ; si le texte de la politique en contient déjà un, celui du bas n\'est pas ajouté.',
                'sanitize'    => 'sanitize_text_field',
                'i18n'        => true,
                'defaults'    => [
                    'fr' => 'Changer mes choix de témoins',
                    'en' => 'Change my cookie choices',
                    'es' => 'Cambiar mis preferencias de cookies',
                ],
            ],
        ],
    ],
    'banner-colors' => [
        'section_title' => 'Couleurs de la bannière',
        'page'          => 'banner',
        'fields' => [
            'banner-color' => [
                'type'     => 'string',
                'render'   => 'colorPicker',
                'label'    => 'Couleur de fond',
                'sanitize' => 'sanitize_hex_color',
                'default'  => '#FFFFFF',
            ],
            'banner-text-color' => [
                'type'     => 'string',
                'render'   => 'colorPicker',
                'label'    => 'Couleur du texte',
                'sanitize' => 'sanitize_hex_color',
                'default'  => '#333333',
            ],
            'banner-link-color' => [
                'type'     => 'string',
                'render'   => 'colorPicker',
                'label'    => 'Couleur du lien',
                'sanitize' => 'sanitize_hex_color',
                'default'  => '#0066CC',
            ],
            'banner-button-color' => [
                'type'     => 'string',
                'render'   => 'colorPicker',
                'label'    => 'Couleur de fond du bouton',
                'sanitize' => 'sanitize_hex_color',
                'default'  => '#222222',
            ],
            'banner-button-text-color' => [
                'type'     => 'string',
                'render'   => 'colorPicker',
                'label'    => 'Couleur du texte du bouton',
                'sanitize' => 'sanitize_hex_color',
                'default'  => '#FFFFFF',
            ],
        ],
    ],
];
