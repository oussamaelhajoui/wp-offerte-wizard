<?php
namespace OfferteWizard;

final class Admin
{
    const GROUP = 'ow_group';
    const PAGE = 'offerte-wizard';

    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_init', [self::class, 'init']);
        add_action('admin_post_ow_create_page', [self::class, 'createPage']);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
        add_filter('plugin_action_links_' . plugin_basename(OW_FILE), [self::class, 'actionLinks']);
    }

    public static function menu(): void
    {
        add_options_page(About::NAME, About::NAME, 'manage_options', self::PAGE, [self::class, 'render']);
    }

    public static function init(): void
    {
        register_setting(self::GROUP, Settings::OPTION, [
            'type' => 'array',
            'sanitize_callback' => [self::class, 'sanitize'],
            'default' => Settings::defaults(),
        ]);
    }

    /** @param mixed $in */
    public static function sanitize($in): array
    {
        delete_transient(Updater::TRANSIENT);
        return Settings::sanitize(is_array($in) ? wp_unslash($in) : [], Settings::get());
    }

    /** @param string[] $links */
    public static function actionLinks(array $links): array
    {
        array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=' . self::PAGE)) . '">Instellingen</a>');
        return $links;
    }

    public static function assets(string $hook): void
    {
        if ($hook !== 'settings_page_' . self::PAGE) {
            return;
        }
        $ver = OW_VERSION . '.' . (is_file(OW_DIR . 'assets/admin.css') ? filemtime(OW_DIR . 'assets/admin.css') : '0');
        wp_enqueue_style('ow-admin', plugins_url('assets/admin.css', OW_FILE), [], $ver);
        wp_enqueue_script('ow-admin', plugins_url('assets/admin.js', OW_FILE), [], $ver, true);
    }

    /** Maakt een conceptpagina met de wizard (via een link met nonce, zodat er geen formulier in het formulier nodig is). */
    public static function createPage(): void
    {
        if (!current_user_can('edit_pages')) {
            wp_die('Geen toegang.');
        }
        check_admin_referer('ow_create_page');
        $id = wp_insert_post([
            'post_type' => 'page',
            'post_status' => 'draft',
            'post_title' => 'Offerte aanvragen (wizard)',
            'post_content' => '[offerte_wizard fullpage="1"]',
        ]);
        wp_safe_redirect($id && !is_wp_error($id) ? get_edit_post_link($id, 'raw') : admin_url('options-general.php?page=' . self::PAGE));
        exit;
    }

    /**
     * De instellingen, per tab in kaarten. Een veld met 'show_if' (lijst van [veld, waarde], alle moeten kloppen;
     * een waarde met ! ervoor betekent "niet gelijk aan") wordt alleen getoond als het relevant is.
     * @return array<string,array{title:string,cards:array<int,array{title:string,note?:string,fields:array<int,array>}>}>
     */
    private static function tabs(): array
    {
        $f = static function (string $key, string $label, string $type = 'text', string $help = '', array $extra = []): array {
            return array_merge(['key' => $key, 'label' => $label, 'type' => $type, 'help' => $help], $extra);
        };
        $trackingOn = ['tracking', '!uit'];
        return [
            'aanvragen' => ['title' => 'Aanvragen en mails', 'cards' => [
                ['title' => 'Aanvragen', 'fields' => [
                    $f('recipient', 'E-mailadres voor nieuwe aanvragen', 'email', 'Leeg = het beheerders-e-mailadres van de site.'),
                    $f('brand_name', 'Bedrijfsnaam', 'text', 'Staat in de mails aan de klant.'),
                ]],
                ['title' => '1. Eindscherm: wat ziet de klant?', 'note' => 'Jij krijgt de berekende prijs altijd in je eigen mail, welke keuze je ook maakt.', 'fields' => [
                    $f('show_price', 'Eindscherm', 'select', '', ['options' => [
                        '1' => 'Toon de prijsrange (met toelichting en eventueel een eigen tekst)',
                        '0' => 'Toon geen prijs, maar een bericht dat we contact opnemen',
                    ]]),
                    $f('price_disclaimer', 'Toelichting bij de prijsrange', 'textarea', 'Staat onder de prijs, en onderaan de offertemail met de berekende prijs.', ['show_if' => [['show_price', '1']]]),
                    $f('shown_price_extra', 'Eigen extra tekst bij de prijs (optioneel)', 'textarea', 'Verschijnt in een opvallende kaart onder de prijs. Leeg = niet tonen. Bijvoorbeeld een actie of een opmerking over steigerwerk.', ['show_if' => [['show_price', '1']]]),
                    $f('hidden_price_title', 'Titel van het bericht', 'text', '', ['show_if' => [['show_price', '0']]]),
                    $f('hidden_price_message', 'Tekst van het bericht', 'textarea', 'Staat in een opvallende kaart in plaats van de prijs, en onderaan de ontvangstbevestiging (als die aan staat en geen prijs bevat).', ['show_if' => [['show_price', '0']]]),
                ]],
                ['title' => '2. Mail naar de klant', 'fields' => [
                    $f('customer_mail', 'Mail naar de klant', 'select', '', ['options' => [
                        'uit' => 'Geen mail naar de klant: ik neem zelf contact op',
                        'aan' => 'Stuur de klant een ontvangstbevestiging',
                    ]]),
                    $f('mail_price', 'Prijs in die mail', 'select', 'Los van het eindscherm. Met prijs krijgt de klant meteen de offerte en staat de aanvraag als "verstuurd" bij je. Is er geen prijs berekend, dan krijgt de klant de bevestiging zonder prijs.', ['options' => [
                        '0' => 'Zonder prijsindicatie (jij beslist later per aanvraag)',
                        '1' => 'Met de berekende prijsindicatie',
                    ], 'show_if' => [['customer_mail', 'aan']]]),
                    $f('quote_intro', 'Openingstekst als de mail een prijs bevat', 'textarea', 'Staat bovenaan de mail als de klant de offerte krijgt, ook als jij later zelf een offerte stuurt.'),
                ]],
                ['title' => '3. Knoppen in de mail aan jou', 'fields' => [
                    $f('owner_link_send', 'Knop "Offerte sturen naar klant"', 'checkbox', 'Eén klik (met een bevestigingspagina) en de klant krijgt de offerte met de berekende prijsindicatie.'),
                    $f('owner_link_admin', 'Knop "Aanvraag openen"', 'checkbox', 'Opent de aanvraag in wp-admin: daar vul je een eigen prijs in en verstuur je, of markeer je hem als zelf afgehandeld.'),
                ]],
            ]],
            'meten' => ['title' => 'Meten', 'cards' => [
                ['title' => 'Wanneer en waarheen', 'note' => 'Site Kit: kies "Site Kit / gtag". Daarvoor heb je geen container-ID nodig, maar Site Kit (of gtag.js) moet de tag wel al op de pagina zetten. Tag Manager (ook GTM4WP): kies "Tag Manager". Toestemming (Cookiebot, consent mode) regelt Tag Manager of Site Kit zelf.', 'fields' => [
                    $f('tracking', 'Meten bij een gelukte aanvraag', 'select', 'Precies één keer per gelukte aanvraag.', ['options' => [
                        'uit' => 'Uit: niets doen',
                        'datalayer' => 'Tag Manager (dataLayer)',
                        'gtag' => 'Site Kit / gtag (dataLayer, en gtag als die bestaat)',
                    ]]),
                    $f('tracking_event', 'Naam van de gebeurtenis', 'text', 'Standaard "gforms_submission", dezelfde naam als bij Gravity Forms. Kies bij "GA4-lead" liever "generate_lead".', ['show_if' => [$trackingOn]]),
                    $f('tracking_event_extra', 'Extra GA4-gebeurtenis (optioneel)', 'text', 'Leeg = uit. Wordt direct na de eerste gebeurtenis verstuurd, met dezelfde parameters.', ['show_if' => [$trackingOn]]),
                    $f('tracking_datalayer_name', 'dataLayer-naam', 'text', 'Standaard "dataLayer" (ook de naam die GTM4WP gebruikt).', ['show_if' => [$trackingOn]]),
                ]],
                ['title' => 'Wat sturen we mee?', 'fields' => [
                    $f('tracking_payload', 'Parameters', 'select', '', ['options' => [
                        'gforms' => 'Gravity Forms-compatibel (customer_name, customer_mail, customer_tel, customer_id, customer_value, customer_valuta)',
                        'ga4' => 'GA4-lead (form_id, form_name, request_id, value, currency), nooit met persoonsgegevens',
                        'custom' => 'Aangepast: je bepaalt zelf de parameters',
                    ], 'show_if' => [$trackingOn]]),
                    $f('tracking_mapping', 'Eigen parameters', 'textarea', "Eén regel per parameter: naam = bron, of naam = \"vaste tekst\". Beschikbare bronnen: " . implode(', ', array_keys(TrackingPayload::SOURCES)) . '. Regels met een persoonsgegeven (name, first_name, last_name, email, phone, city, postcode) tellen alleen mee als de schakelaar hieronder aan staat. Maximaal ' . TrackingPayload::MAX_LINES . ' regels.', ['rows' => 7, 'mono' => true, 'show_if' => [$trackingOn, ['tracking_payload', 'custom']]]),
                    $f('tracking_pii', 'Stuur persoonsgegevens mee (naam, e-mail, telefoon)', 'checkbox', 'LET OP: aan = die gegevens van de klant gaan naar Tag Manager, net als bij de Gravity Forms-formulieren. Daarvoor kan toestemming nodig zijn. Uit = ze worden helemaal weggelaten.', ['show_if' => [$trackingOn, ['tracking_payload', '!ga4']]]),
                    $f('tracking_currency', 'Valuta', 'text', 'Standaard "EUR". De waarde is het midden van de berekende prijsrange; zonder berekende prijs vallen waarde en valuta weg.', ['show_if' => [$trackingOn]]),
                ]],
                ['title' => 'Tag Manager-container', 'fields' => [
                    $f('tracking_container_id', 'Container-ID (optioneel)', 'text', 'Bijvoorbeeld GTM-XXXXXXX. Laat leeg als GTM4WP of Site Kit de container al laadt.', ['show_if' => [$trackingOn]]),
                    $f('tracking_load_container', 'Laat de plugin de container zelf laden', 'checkbox', 'Standaard uit, omdat GTM4WP de container al laadt en dubbel laden dubbele metingen geeft. Staat dit aan, dan laadt de plugin de container alleen als de pagina hem nog niet bevat. Werkt alleen met een geldig container-ID.', ['show_if' => [$trackingOn]]),
                ]],
            ]],
            'bouwplan' => ['title' => 'Bouwplan', 'cards' => [
                ['title' => 'Bouwplan uitlezen', 'fields' => [
                    $f('mode', 'Standaardmodus', 'select', 'Per plaatsing te overschrijven met mode="ai|tekst|handmatig".', ['options' => [
                        'auto' => 'Automatisch: AI als er een key is, anders tekst, anders handmatig',
                        'ai' => 'Alleen AI',
                        'tekst' => 'Alleen tekstextractie (PDF met maatvoering, geen externe dienst)',
                        'handmatig' => 'Handmatig: bouwplan alleen als bijlage',
                    ]]),
                    $f('ai_provider', 'AI-provider', 'select', '', ['options' => ['claude' => 'Claude (Anthropic)', 'openai' => 'OpenAI (ChatGPT)'], 'show_if' => [['mode', '!handmatig'], ['mode', '!tekst']]]),
                    $f('ai_model', 'AI-model', 'text', 'Bijvoorbeeld claude-sonnet-5-5 of gpt-4o.', ['show_if' => [['mode', '!handmatig'], ['mode', '!tekst']]]),
                    $f('ai_key', 'API-key', 'password', 'Leeg laten = ongewijzigd. De key wordt nooit op de website getoond.', ['show_if' => [['mode', '!handmatig'], ['mode', '!tekst']]]),
                    $f('ai_key_clear', 'API-key verwijderen', 'checkbox', '', ['show_if' => [['mode', '!handmatig'], ['mode', '!tekst']]]),
                    $f('ceiling_height', 'Plafondhoogte voor wandberekening (m)', 'text', 'Wanden = omtrek × deze hoogte.'),
                    $f('max_upload_mb', 'Maximale uploadgrootte (MB)', 'number'),
                    $f('retention_days', 'Bouwplannen bewaren (dagen)', 'number', 'Daarna worden de bestanden van de server verwijderd.'),
                ]],
            ]],
            'prijzen' => ['title' => 'Prijzen', 'cards' => [
                ['title' => 'Prijsindicatie per m²', 'note' => 'Inclusief arbeid, materiaal en BTW. De klant ziet een range (van/tot).', 'fields' => [
                    $f('price_stuc_wand_min', 'Stucwerk wanden: vanaf (€)'),
                    $f('price_stuc_wand_max', 'Stucwerk wanden: tot (€)'),
                    $f('price_stuc_plafond_min', 'Stucwerk plafonds: vanaf (€)'),
                    $f('price_stuc_plafond_max', 'Stucwerk plafonds: tot (€)'),
                    $f('price_schilder_min', 'Schilderwerk: vanaf (€)'),
                    $f('price_schilder_max', 'Schilderwerk: tot (€)'),
                ]],
            ]],
            'uiterlijk' => ['title' => 'Uiterlijk', 'cards' => [
                ['title' => 'Huisstijl', 'fields' => [
                    $f('logo_url', 'Logo', 'text', 'URL of pad vanaf de domeinroot.'),
                    $f('color_accent', 'Accentkleur', 'color'),
                    $f('color_dark', 'Donkere kleur (tekst en knoppen)', 'color'),
                    $f('color_soft', 'Lichte vlakkleur', 'color'),
                ]],
                ['title' => 'Laden', 'fields' => [
                    $f('load_everywhere', 'Laad de wizard op alle pagina\'s', 'checkbox', 'Alleen nodig als je de wizard via een thema-template plaatst; in een pagina of module detecteert de plugin hem zelf.'),
                ]],
            ]],
            'info' => ['title' => 'Over en updates', 'cards' => [
                ['title' => 'Updates', 'fields' => [
                    $f('update_url', 'Update-URL', 'text', 'Link naar offerte-wizard.json van de nieuwste versie; standaard de GitHub-releases van deze plugin. Leeg = geen automatische updates (de zip handmatig uploaden kan altijd).'),
                ]],
            ]],
        ];
    }

    private static function field(array $f, array $s): void
    {
        $key = $f['key'];
        $id = 'ow_' . $key;
        $name = Settings::OPTION . '[' . $key . ']';
        $val = $s[$key] ?? '';
        $cond = !empty($f['show_if']) ? ' data-show-if="' . esc_attr((string) wp_json_encode($f['show_if'])) . '"' : '';
        echo '<div class="ow-row ow-type-' . esc_attr($f['type']) . '"' . $cond . '><div class="ow-label"><label for="' . esc_attr($id) . '">' . esc_html($f['label']) . '</label>';
        if ($f['help'] !== '') {
            echo '<p class="ow-help">' . esc_html($f['help']) . '</p>';
        }
        echo '</div><div class="ow-control">';
        switch ($f['type']) {
            case 'checkbox':
                echo '<label class="ow-switch"><input type="checkbox" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="1"' . checked(!empty($val), true, false) . '><span></span></label>';
                break;
            case 'select':
                echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">';
                foreach ($f['options'] as $v => $l) {
                    echo '<option value="' . esc_attr((string) $v) . '"' . selected((string) $val, (string) $v, false) . '>' . esc_html($l) . '</option>';
                }
                echo '</select>';
                break;
            case 'textarea':
                echo '<textarea id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" rows="' . (int) ($f['rows'] ?? 3) . '"' . (!empty($f['mono']) ? ' class="ow-mono" spellcheck="false"' : '') . '>' . esc_textarea((string) $val) . '</textarea>';
                break;
            case 'password':
                echo '<input type="password" autocomplete="new-password" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="" placeholder="' . ($val !== '' ? '•••••••• (ingesteld)' : '') . '">';
                break;
            default:
                echo '<input type="' . esc_attr($f['type']) . '" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr((string) $val) . '">';
        }
        echo '</div></div>';
    }

    private static function startPanel(): void
    {
        $snippets = [
            ['[offerte_wizard]', 'In een column of sectie (Tekst-module).'],
            ['[offerte_wizard fullpage="1"]', 'Schermvullend, over de pagina heen.'],
            ['[offerte_wizard mode="handmatig" bouwplan="uit"]', 'Opties per plaatsing: mode = auto, ai, tekst of handmatig; bouwplan="uit" verbergt de bouwplan-optie.'],
            ['<offerte-wizard data-offerte-wizard style="display:block"></offerte-wizard>', 'Zonder shortcode, voor een Code-module.'],
        ];
        echo '<div class="ow-card"><h2>Plaatsen</h2><p class="ow-lead">Zet een van deze regels op een pagina of in een module. De wizard is volledig afgeschermd van je thema.</p>';
        foreach ($snippets as [$code, $text]) {
            echo '<div class="ow-snippet"><code>' . esc_html($code) . '</code><button type="button" class="button ow-copy" data-copy="' . esc_attr($code) . '">Kopieer</button><span>' . esc_html($text) . '</span></div>';
        }
        $url = wp_nonce_url(admin_url('admin-post.php?action=ow_create_page'), 'ow_create_page');
        echo '<p><a class="button button-primary" href="' . esc_url($url) . '">Maak een conceptpagina met de wizard</a></p></div>';
        echo '<div class="ow-card"><h2>Aanvragen bekijken</h2><p class="ow-lead">Elke aanvraag staat ook onder <a href="' . esc_url(admin_url('edit.php?post_type=' . Storage::POST_TYPE)) . '">Offerte-aanvragen</a>. Daar vul je een eigen prijs in en verstuur je de offerte, of markeer je hem als zelf afgehandeld.</p></div>';
    }

    private static function infoPanel(array $s): void
    {
        echo '<div class="ow-card"><h2>' . esc_html(About::NAME) . ' <span class="ow-pill">' . esc_html(OW_VERSION) . '</span></h2>';
        echo '<p class="ow-lead">Stap-voor-stap offerteaanvraag met prijsindicatie en bouwplan-uitlezing.</p><ul class="ow-links">';
        echo '<li>Gemaakt door <a href="' . esc_url(About::AUTHOR_URL) . '" target="_blank" rel="noopener">' . esc_html(About::AUTHOR) . '</a></li>';
        echo '<li><a href="' . esc_url(About::REPO_URL) . '" target="_blank" rel="noopener">Broncode en documentatie op GitHub</a></li>';
        echo '<li><a href="' . esc_url(About::ISSUES_URL) . '" target="_blank" rel="noopener">Een probleem melden of iets voorstellen</a></li>';
        echo '<li>Licentie: GPL-2.0 of nieuwer</li></ul></div>';

        echo '<div class="ow-card"><h2>Versie</h2><p class="ow-lead">Geïnstalleerde versie: <strong>' . esc_html(OW_VERSION) . '</strong>. ';
        if ($s['update_url'] === '') {
            echo 'Automatische updates staan uit: vul hieronder de Update-URL in. Je kunt ook altijd de nieuwe zip uploaden via Plugins → Nieuwe plugin → Plugin uploaden.</p>';
        } else {
            $info = Updater::remote();
            if ($info === null) {
                echo 'De update-URL is niet bereikbaar of ongeldig.</p>';
            } elseif (UpdateInfo::isNewer(OW_VERSION, $info)) {
                echo 'Nieuwste versie: <strong>' . esc_html($info['version']) . '</strong>. <a href="' . esc_url(admin_url('plugins.php')) . '">Ga naar Plugins om bij te werken</a>.</p>';
            } else {
                echo 'Je hebt de nieuwste versie.</p>';
            }
            if (isset($_GET['ow_upd'])) {
                $msg = ['nieuw' => 'Er is een nieuwe versie beschikbaar.', 'actueel' => 'Je hebt de nieuwste versie.', 'fout' => 'De update-URL is niet bereikbaar of ongeldig.'][(string) $_GET['ow_upd']] ?? '';
                if ($msg !== '') {
                    echo '<div class="notice notice-info inline"><p>' . esc_html($msg) . '</p></div>';
                }
            }
            $check = wp_nonce_url(admin_url('admin-post.php?action=ow_check_update'), 'ow_check_update');
            echo '<p><a class="button" href="' . esc_url($check) . '">Nu op updates controleren</a></p>';
        }
        echo '</div>';
    }

    public static function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $s = Settings::get();
        $tabs = ['start' => 'Start'];
        foreach (self::tabs() as $key => $t) {
            if ($key !== 'info') {
                $tabs[$key] = $t['title'];
            }
        }
        $tabs['info'] = 'Over en updates';

        echo '<div class="wrap ow-admin">';
        echo '<header class="ow-head"><img src="' . esc_url(plugins_url('assets/icon-128x128.png', OW_FILE)) . '" alt="" width="56" height="56">';
        echo '<div><h1>' . esc_html(About::NAME) . ' <span class="ow-pill">' . esc_html(OW_VERSION) . '</span></h1>';
        echo '<p>Door <a href="' . esc_url(About::AUTHOR_URL) . '" target="_blank" rel="noopener">' . esc_html(About::AUTHOR) . '</a> · <a href="' . esc_url(About::REPO_URL) . '" target="_blank" rel="noopener">GitHub</a></p></div></header>';
        echo '<nav class="ow-tabs" role="tablist" aria-label="Instellingen">';
        foreach ($tabs as $key => $title) {
            echo '<a href="#' . esc_attr($key) . '" class="ow-tab" data-tab="' . esc_attr($key) . '" role="tab">' . esc_html($title) . '</a>';
        }
        echo '</nav><hr class="wp-header-end">';

        echo '<form method="post" action="options.php">';
        settings_fields(self::GROUP);

        echo '<section class="ow-panel" data-tab="start" role="tabpanel">';
        self::startPanel();
        echo '</section>';

        foreach (self::tabs() as $key => $tab) {
            echo '<section class="ow-panel" data-tab="' . esc_attr($key) . '" role="tabpanel">';
            if ($key === 'info') {
                self::infoPanel($s);
            }
            foreach ($tab['cards'] as $card) {
                echo '<div class="ow-card"><h2>' . esc_html($card['title']) . '</h2>';
                if (!empty($card['note'])) {
                    echo '<p class="ow-note">' . esc_html($card['note']) . '</p>';
                }
                foreach ($card['fields'] as $field) {
                    self::field($field, $s);
                }
                echo '</div>';
            }
            echo '</section>';
        }

        echo '<div class="ow-savebar">';
        submit_button('Wijzigingen opslaan', 'primary', 'submit', false);
        echo '<span class="ow-savehint">Opgeslagen instellingen gelden meteen voor de wizard.</span></div>';
        echo '</form></div>';
    }
}
