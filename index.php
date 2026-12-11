<?php

/**
 * Consent banner: the configured scripts (analytics, embeds, …) load only
 * after the visitor agrees. See README.md.
 *
 * Sources of the built index.js (Panel) and assets/consent.js (site) are in
 * src/; run `npm run build` after changing them.
 */
Kirby::plugin('slothiestudio/consent', [
    'options' => [
        'active' => false,
        'scripts' => [],
    ],
    'snippets' => [
        'consent/banner' => __DIR__ . '/snippets/banner.php',
        'consent/settings' => __DIR__ . '/snippets/settings.php',
    ],
    // Panel view: loads a page as a visitor without a choice and as one who
    // agreed, and lists requests to other domains (src/panel)
    'areas' => [
        'consent-check' => fn () => [
            'label' => Kirby\Toolkit\I18n::translate('slothiestudio.consent.check'),
            'icon' => 'shield',
            'menu' => true,
            'link' => 'consent-check',
            'views' => [
                'consent-check' => [
                    'pattern' => 'consent-check',
                    'action' => function () {
                        $site = site();
                        $pages = [['value' => $site->homePage()->url(), 'text' => $site->homePage()->title()->value()]];
                        foreach ($site->children()->not($site->homePage()) as $page) {
                            $pages[] = ['value' => $page->url(), 'text' => $page->title()->value()];
                        }

                        return [
                            'component' => 'k-consent-check-view',
                            'title' => Kirby\Toolkit\I18n::translate('slothiestudio.consent.check'),
                            'props' => [
                                'pages' => $pages,
                                'ready' => $site->consentReady(),
                            ],
                        ];
                    },
                ],
            ],
        ],
    ],
    'translations' => [
        'de' => [
            'slothiestudio.consent.check' => 'Consent-Check',
            'slothiestudio.consent.check.intro' => 'Lädt eine Seite zweimal im Hintergrund: einmal wie bei einem ersten Besuch ohne Wahl, einmal nach Zustimmung. Aufgelistet werden Anfragen an andere Domains. Vor der Zustimmung sollte die Liste leer sein; nach der Zustimmung erscheint, was erst sie freischaltet.',
            'slothiestudio.consent.check.run' => 'Prüfen',
            'slothiestudio.consent.check.running' => 'Prüfe …',
            'slothiestudio.consent.check.before' => 'Vor der Zustimmung',
            'slothiestudio.consent.check.after' => 'Zusätzlich nach der Zustimmung',
            'slothiestudio.consent.check.clean' => 'Vor der Zustimmung lädt diese Seite nichts von anderen Domains.',
            'slothiestudio.consent.check.leaks' => 'Vor der Zustimmung lädt diese Seite {count} Anfrage(n) an andere Domains.',
            'slothiestudio.consent.check.none' => 'Keine Anfragen an andere Domains.',
            'slothiestudio.consent.check.notReady' => 'Der Banner ist auf dieser Domain nicht aktiv oder seine Pflichtfelder sind leer. Ohne Banner lädt die Seite keine Dienste, auch nach «Zustimmung» nicht.',
            'slothiestudio.consent.check.limits' => 'Erfasst wird, was in den ersten Sekunden lädt. Was erst beim Scrollen oder Klicken lädt, fehlt.',
            'slothiestudio.consent.check.host' => 'Domain',
            'slothiestudio.consent.check.url' => 'Adresse',
            'slothiestudio.consent.check.type' => 'Art',
        ],
        'en' => [
            'slothiestudio.consent.check' => 'Consent check',
            'slothiestudio.consent.check.intro' => 'Loads a page twice in the background: once like a first visit without a choice, once after consent. It lists requests to other domains. Before consent, the list should be empty; after consent, it shows what consent unlocks.',
            'slothiestudio.consent.check.run' => 'Check',
            'slothiestudio.consent.check.running' => 'Checking …',
            'slothiestudio.consent.check.before' => 'Before consent',
            'slothiestudio.consent.check.after' => 'Added after consent',
            'slothiestudio.consent.check.clean' => 'Before consent, this page loads nothing from other domains.',
            'slothiestudio.consent.check.leaks' => 'Before consent, this page makes {count} request(s) to other domains.',
            'slothiestudio.consent.check.none' => 'No requests to other domains.',
            'slothiestudio.consent.check.notReady' => 'The banner is not active on this domain or its required fields are empty. Without the banner the page loads no services, not even after “consent”.',
            'slothiestudio.consent.check.limits' => 'It records what loads in the first few seconds. Anything that loads only on scroll or click is missing.',
            'slothiestudio.consent.check.host' => 'Domain',
            'slothiestudio.consent.check.url' => 'Address',
            'slothiestudio.consent.check.type' => 'Type',
        ],
    ],
    'siteMethods' => [
        // Turned on for this domain, and the texts the banner can't do without are filled in
        'consentReady' => function (): bool {
            if (! option('slothiestudio.consent.active') || empty(option('slothiestudio.consent.scripts'))) {
                return false;
            }

            foreach (['text', 'deny', 'grant', 'settings'] as $key) {
                if ($this->content()->get('consent_' . $key)->isEmpty()) {
                    return false;
                }
            }

            return true;
        },
    ],
    'blueprints' => [
        'consent/tab' => function () {
            // Panel labels follow the user's interface language. Texts are
            // translatable, so each site language gets its own.
            $text = fn (array $label, array $help, bool $required = false, string $width = '1/2') => [
                'label' => $label,
                'help' => $help,
                'type' => 'text',
                'required' => $required,
                'translate' => true,
                'width' => $width,
            ];

            return [
                'label' => ['de' => 'Cookie-Banner', 'en' => 'Cookie banner'],
                'icon' => 'shield',
                'fields' => [
                    'consent_info' => [
                        'type' => 'info',
                        'label' => false,
                        'text' => [
                            'de' => 'Der Banner fragt Besucher:innen um Erlaubnis, bevor Dienste wie Statistik geladen werden. Er erscheint erst, wenn Text, beide Buttons und der Link im Footer ausgefüllt sind, und nur auf Domains, auf denen er eingeschaltet ist. Ohne Banner wird keiner dieser Dienste geladen. Die Texte werden pro Sprache erfasst: Sprache oben wechseln.',
                            'en' => 'The banner asks visitors for permission before services such as analytics are loaded. It appears once the text, both buttons and the footer link are filled in, and only on domains where it is turned on. Without the banner, none of these services are loaded. Texts are entered per language: switch the language at the top.',
                        ],
                    ],
                    'consent_position' => [
                        'label' => ['de' => 'Position', 'en' => 'Position'],
                        'type' => 'toggles',
                        'default' => 'bottom-left',
                        'help' => [
                            'de' => 'Wo der Banner auf grossen Bildschirmen erscheint. Auf dem Handy immer unten über die ganze Breite. Gilt für alle Sprachen.',
                            'en' => 'Where the banner appears on large screens. Always full width at the bottom on phones. Applies to all languages.',
                        ],
                        'translate' => false,
                        'options' => [
                            ['value' => 'bottom-left', 'text' => ['de' => 'Unten links', 'en' => 'Bottom left']],
                            ['value' => 'bottom-right', 'text' => ['de' => 'Unten rechts', 'en' => 'Bottom right']],
                            ['value' => 'bottom-center', 'text' => ['de' => 'Unten Mitte', 'en' => 'Bottom center']],
                            ['value' => 'bar', 'text' => ['de' => 'Leiste unten', 'en' => 'Bottom bar']],
                        ],
                    ],
                    'consent_title' => $text(
                        ['de' => 'Titel', 'en' => 'Title'],
                        [
                            'de' => 'Kurze Überschrift über dem Text, z. B. «Datenschutz». Optional.',
                            'en' => 'Short heading above the text, e.g. “Privacy”. Optional.',
                        ],
                        false,
                        '1/1',
                    ),
                    'consent_text' => [
                        'label' => ['de' => 'Text', 'en' => 'Text'],
                        'help' => [
                            'de' => 'Nennt die Dienste, was sie tun und welche Angaben sie aus dem Browser lesen oder speichern, und fragt nach der Zustimmung.',
                            'en' => 'Names the services, what they do and what they read from or store in the browser, and asks for consent.',
                        ],
                        'type' => 'textarea',
                        'required' => true,
                        'translate' => true,
                        'size' => 'small',
                        'buttons' => ['bold', 'italic', 'link'],
                    ],
                    'consent_more' => $text(
                        ['de' => 'Linktext zur Datenschutzerklärung', 'en' => 'Privacy policy link text'],
                        [
                            'de' => 'Steht am Ende des Texts, z. B. «Mehr erfahren». Optional.',
                            'en' => 'Shown at the end of the text, e.g. “Learn more”. Optional.',
                        ],
                    ),
                    'consent_privacy' => [
                        'label' => ['de' => 'Datenschutzerklärung', 'en' => 'Privacy policy'],
                        'type' => 'link',
                        'options' => ['page', 'url'],
                        'translate' => true,
                        'width' => '1/2',
                        'help' => [
                            'de' => 'Seite auswählen oder externe URL eingeben. Der Link erscheint, wenn Linktext und Ziel ausgefüllt sind.',
                            'en' => 'Pick a page or enter an external URL. The link appears when both text and target are filled in.',
                        ],
                    ],
                    'consent_deny' => $text(
                        ['de' => 'Button «Ablehnen»', 'en' => 'Button “Decline”'],
                        [
                            'de' => 'Lehnt die Dienste ab. Sieht gleich aus wie «Einverstanden», damit Ablehnen gleich einfach ist.',
                            'en' => 'Declines the services. Looks the same as “Agree”, so declining is just as easy.',
                        ],
                        true,
                    ),
                    'consent_grant' => $text(
                        ['de' => 'Button «Einverstanden»', 'en' => 'Button “Agree”'],
                        [
                            'de' => 'Erlaubt die Dienste. Erst dann werden sie geladen.',
                            'en' => 'Allows the services. Only then are they loaded.',
                        ],
                        true,
                    ),
                    'consent_settings' => $text(
                        ['de' => 'Link im Footer', 'en' => 'Footer link'],
                        [
                            'de' => 'Öffnet den Banner wieder, damit Besucher:innen ihre Wahl ändern oder widerrufen können, z. B. «Datenschutz-Einstellungen».',
                            'en' => 'Opens the banner again, so visitors can change or withdraw their choice, e.g. “Privacy settings”.',
                        ],
                        true,
                        '1/1',
                    ),
                ],
            ];
        },
    ],
]);
