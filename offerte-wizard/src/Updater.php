<?php
namespace OfferteWizard;

/**
 * Updates via een eigen URL: de plugin vraagt een klein JSON-bestand op en WordPress toont dan
 * "Update beschikbaar" bij Plugins, met één klik bijwerken. De download wordt gecontroleerd met een SHA-256.
 */
final class Updater
{
    const TRANSIENT = 'ow_update_info';
    const SLUG = 'offerte-wizard';

    public static function register(): void
    {
        // Bij elke WordPress-controle (max. 1x per 12 uur) ververst de plugin het update-bestand...
        add_filter('pre_set_site_transient_update_plugins', [self::class, 'injectFresh']);
        // ...en in wp-admin wordt de nieuwste release (max. 1 uur oud) ook bij het uitlezen meegenomen,
        // zodat een nieuwe versie niet tot 12 uur op zich laat wachten.
        add_filter('site_transient_update_plugins', [self::class, 'injectOnRead']);
        add_filter('plugins_api', [self::class, 'details'], 10, 3);
        add_filter('upgrader_pre_download', [self::class, 'verifiedDownload'], 10, 3);
        add_action('admin_post_ow_check_update', [self::class, 'checkNow']);
    }

    public static function basename(): string
    {
        return plugin_basename(OW_FILE);
    }

    /** @return array|null laatste bekende release volgens de update-URL */
    public static function remote(bool $force = false): ?array
    {
        $url = (string) Settings::get()['update_url'];
        if ($url === '' || !UpdateInfo::urlAllowed($url)) {
            return null;
        }
        if (!$force) {
            $c = get_transient(self::TRANSIENT);
            if (is_array($c) && ($c['url'] ?? '') === $url) {
                return $c['info'];
            }
        }
        $r = wp_remote_get($url, ['timeout' => 10, 'headers' => ['Accept' => 'application/json']]);
        $info = (!is_wp_error($r) && (int) wp_remote_retrieve_response_code($r) === 200)
            ? UpdateInfo::parse((string) wp_remote_retrieve_body($r))
            : null;
        set_transient(self::TRANSIENT, ['url' => $url, 'info' => $info], $info ? HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS);
        return $info;
    }

    /** @param mixed $transient */
    public static function injectFresh($transient)
    {
        return self::inject($transient, true);
    }

    /** @param mixed $transient */
    public static function injectOnRead($transient)
    {
        return is_admin() ? self::inject($transient) : $transient;
    }

    /** @param mixed $transient */
    public static function inject($transient, bool $force = false)
    {
        if (!is_object($transient)) {
            return $transient;
        }
        $info = self::remote($force);
        if ($info === null) {
            return $transient;
        }
        $item = (object) [
            'id' => self::basename(),
            'slug' => self::SLUG,
            'plugin' => self::basename(),
            'new_version' => $info['version'],
            'url' => About::REPO_URL,
            'package' => $info['download_url'],
            'requires_php' => '7.4',
            'icons' => self::icons(),
            'banners' => self::banners(),
        ];
        $key = self::basename();
        if (UpdateInfo::isNewer(OW_VERSION, $info)) {
            if (isset($transient->no_update) && is_array($transient->no_update)) {
                unset($transient->no_update[$key]);
            }
            $transient->response[$key] = $item;
        } else {
            if (isset($transient->response) && is_array($transient->response)) {
                unset($transient->response[$key]);
            }
            $transient->no_update[$key] = $item;
        }
        return $transient;
    }

    /** Het venster "Details bekijken" bij een beschikbare update. @param mixed $res */
    public static function details($res, $action, $args)
    {
        if ($action !== 'plugin_information' || !is_object($args) || ($args->slug ?? '') !== self::SLUG) {
            return $res;
        }
        // Altijd zelf antwoorden voor onze slug, ook zonder update-URL: anders zou WordPress bij WordPress.org
        // zoeken naar een andere plugin die toevallig dezelfde naam heeft.
        $info = self::remote();
        $readme = is_readable(OW_DIR . 'readme.txt') ? ReadmeParser::parse((string) file_get_contents(OW_DIR . 'readme.txt')) : ['header' => [], 'short' => '', 'sections' => [], 'screenshots' => []];
        $h = $readme['header'];
        $sections = [];
        // In readme.txt heet de sectie "Frequently Asked Questions"; WordPress verwacht de sleutel "faq".
        foreach (['description' => 'description', 'installation' => 'installation', 'frequently asked questions' => 'faq'] as $from => $to) {
            if (!empty($readme['sections'][$from])) {
                $sections[$to] = $readme['sections'][$from];
            }
        }
        $shots = '';
        foreach ($readme['screenshots'] as $n => $caption) {
            $shots .= '<li><a href="' . esc_url(About::RAW_URL . 'assets/screenshots/screenshot-' . $n . '.jpg') . '" target="_blank" rel="noopener"><img src="' . esc_url(About::RAW_URL . 'assets/screenshots/screenshot-' . $n . '.jpg') . '" alt=""></a><p>' . esc_html($caption) . '</p></li>';
        }
        if ($shots !== '') {
            $sections['screenshots'] = '<ol>' . $shots . '</ol>';
        }
        $changelog = $readme['sections']['changelog'] ?? '';
        if ($info !== null && UpdateInfo::isNewer(OW_VERSION, $info) && $info['changelog'] !== '') {
            $changelog = '<h4>' . esc_html($info['version']) . '</h4><p>' . nl2br(esc_html($info['changelog'])) . '</p>' . $changelog;
        }
        if ($changelog !== '') {
            $sections['changelog'] = $changelog;
        }
        // "Tested up to: 7.1" geldt ook voor 7.1.5; WordPress vergelijkt zelf strikt en zou anders onterecht waarschuwen.
        $tested = (string) ($h['Tested up to'] ?? '');
        $wpVersion = (string) get_bloginfo('version');
        if (preg_match('/^\d+\.\d+$/', $tested) && strpos($wpVersion, $tested . '.') === 0) {
            $tested = $wpVersion;
        }
        return (object) [
            'name' => About::NAME,
            'slug' => self::SLUG,
            'version' => $info !== null ? $info['version'] : OW_VERSION,
            'author' => '<a href="' . esc_url(About::AUTHOR_URL) . '">' . esc_html(About::AUTHOR) . '</a>',
            'author_profile' => About::AUTHOR_URL,
            'homepage' => About::REPO_URL,
            'requires' => $h['Requires at least'] ?? '6.0',
            'tested' => $tested,
            'requires_php' => $h['Requires PHP'] ?? '7.4',
            'short_description' => $readme['short'],
            'download_link' => $info !== null ? $info['download_url'] : '',
            'sections' => $sections,
            'banners' => self::banners(),
            'icons' => self::icons(),
        ];
    }

    /** @return array<string,string> */
    public static function icons(): array
    {
        return [
            '1x' => plugins_url('assets/icon-128x128.png', OW_FILE),
            '2x' => plugins_url('assets/icon-256x256.png', OW_FILE),
        ];
    }

    /** @return array<string,string> */
    public static function banners(): array
    {
        return [
            'low' => plugins_url('assets/banner-772x250.png', OW_FILE),
            'high' => plugins_url('assets/banner-1544x500.png', OW_FILE),
        ];
    }

    /**
     * Downloadt de update zelf en vergelijkt de SHA-256 met het update-bestand; klopt die niet,
     * dan wordt er niets geïnstalleerd.
     * @param mixed $reply
     * @return mixed
     */
    public static function verifiedDownload($reply, $package, $upgrader)
    {
        if ($reply !== false || !is_string($package)) {
            return $reply;
        }
        $info = self::remote();
        if ($info === null || $info['sha256'] === '' || $package !== $info['download_url']) {
            return $reply;
        }
        $file = download_url($package, 300);
        if (is_wp_error($file)) {
            return $file;
        }
        if (!hash_equals($info['sha256'], (string) hash_file('sha256', $file))) {
            @unlink($file);
            return new \WP_Error('ow_hash', 'De gedownloade update komt niet overeen met de verwachte checksum. De update is afgebroken.');
        }
        return $file;
    }

    public static function checkNow(): void
    {
        if (!current_user_can('update_plugins')) {
            wp_die('Geen toegang.');
        }
        check_admin_referer('ow_check_update');
        delete_transient(self::TRANSIENT);
        delete_site_transient('update_plugins');
        $info = self::remote(true);
        wp_update_plugins();
        $state = $info === null ? 'fout' : (UpdateInfo::isNewer(OW_VERSION, $info) ? 'nieuw' : 'actueel');
        wp_safe_redirect(admin_url('options-general.php?page=offerte-wizard&ow_upd=' . $state));
        exit;
    }
}
