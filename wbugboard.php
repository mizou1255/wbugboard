<?php
/**
 * Plugin Name: WBugBoard
 * Description: Visual bug reports on your WordPress site: click on the problem, annotate the screenshot, follow the fix on a board.
 * Plugin URI: https://wordpress.org/plugins/wbugboard/
 * Version: 2.0.0
 * Author: Moez Bettoumi
 * Author URI: https://moezbettoumi.fr
 * Text Domain: wbugboard
 * Domain Path: /languages/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.2
 * Tested up to: 7.2
 * Requires PHP: 8.0
 */

if (!defined('ABSPATH')) {
    exit;
}

final class WBugBoard
{
    public $version = '2.0.0';

    private $min_php = '8.0';

    private $container = [];

    private static $instance;

    public static function init()
    {
        if (!self::$instance) {
            self::$instance = new self();
            self::$instance->setup();
        }

        return self::$instance;
    }

    private function setup()
    {
        register_activation_hook(__FILE__, [$this, 'check_requirements']);

        // WBugBoard PRO utilise les mêmes données : il prend le relais quand il est actif.
        if (!$this->is_supported_php() || class_exists('WBugBoardPRO', false) || defined('WBBD_VERSION')) {
            add_action('admin_notices', [$this, 'pro_notice']);

            return;
        }

        $this->define_constants();
        foreach (['options', 'access', 'files', 'tickets', 'notifications', 'migrations', 'rest', 'ui'] as $name) {
            require_once WBBD_INCLUDES . "/class-wbugboard-$name.php";
        }
        $this->container['migration'] = new WBugBoard\Includes\WBugBoard_Migrations();
        $this->container['files'] = new WBugBoard\Includes\WBugBoard_Files();
        $this->container['rest'] = new WBugBoard\Includes\WBugBoard_Rest();
        $this->container['ui'] = new WBugBoard\Includes\WBugBoard_UI();

        add_action('init', [$this, 'localization_setup']);
        register_activation_hook(__FILE__, [$this->container['migration'], 'plugin_activation']);
    }

    private function define_constants()
    {
        global $wpdb;
        define('WBBD_VERSION', $this->version);
        define('WBBD_FILE', __FILE__);
        define('WBBD_PATH', __DIR__);
        define('WBBD_INCLUDES', WBBD_PATH . '/includes');
        define('WBBD_URL', plugins_url('', __FILE__));
        define('WBBD_TICKETS', $wpdb->prefix . 'wbbd_tickets');
        define('WBBD_PRIORITIES', $wpdb->prefix . 'wbbd_priorities');
        define('WBBD_COMMENTS', $wpdb->prefix . 'wbbd_ticket_comments');
        define('WBBD_EVENTS', $wpdb->prefix . 'wbbd_events');
        define('WBBD_PRO_URL', 'https://moezbettoumi.fr/wbugboard');
    }

    public function localization_setup()
    {
        load_plugin_textdomain('wbugboard', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    }

    public function is_supported_php()
    {
        return version_compare(PHP_VERSION, $this->min_php, '>=');
    }

    public function pro_notice()
    {
        global $pagenow;
        if ($pagenow !== 'plugins.php' || !current_user_can('activate_plugins')) {
            return;
        }
        $message = $this->is_supported_php()
            /* translators: The free and PRO versions cannot run together. */
            ? __('WBugBoard PRO is active and already includes everything in WBugBoard. You can deactivate WBugBoard: your tickets are kept.', 'wbugboard')
            /* translators: %s: required PHP version. */
            : sprintf(__('WBugBoard requires PHP %s or higher.', 'wbugboard'), $this->min_php);
        printf('<div class="notice notice-info"><p>%s</p></div>', esc_html($message));
    }

    public function check_requirements()
    {
        if (!$this->is_supported_php()) {
            deactivate_plugins(plugin_basename(__FILE__));
            wp_die(
                /* translators: %s: required PHP version. */
                esc_html(sprintf(__('WBugBoard requires PHP %s or higher.', 'wbugboard'), $this->min_php)),
                esc_html__('Plugin Activation Error', 'wbugboard'),
                ['response' => 200, 'back_link' => true]
            );
        }
    }
}

WBugBoard::init();
