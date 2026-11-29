<?php
/**
 * Plugin Name: Offerte Wizard
 * Plugin URI: https://github.com/oussamaelhajoui/wp-offerte-wizard
 * Description: Step-by-step quote request wizard with price estimate and floor plan reading. Place it in a Divi column or on a full page; its styling is fully isolated from your theme.
 * Version: 1.10.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Oussama Elhajoui
 * Author URI: https://oussamaelhajoui.nl
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: offerte-wizard
 * Update URI: https://github.com/oussamaelhajoui/wp-offerte-wizard
 */

defined('ABSPATH') || exit;

define('OW_VERSION', '1.10.0');
define('OW_FILE', __FILE__);
define('OW_DIR', plugin_dir_path(__FILE__));

spl_autoload_register(static function ($class) {
    $prefix = 'OfferteWizard\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }
    $file = OW_DIR . 'src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

register_activation_hook(__FILE__, ['OfferteWizard\\Plugin', 'activate']);
register_deactivation_hook(__FILE__, ['OfferteWizard\\Plugin', 'deactivate']);

OfferteWizard\Plugin::boot();
