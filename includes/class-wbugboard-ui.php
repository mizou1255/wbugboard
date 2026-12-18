<?php

namespace WBugBoard\Includes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Menus, widget et chargement des scripts.
 *
 * Chaque interface est montée dans un Shadow DOM : son style est inclus dans le
 * script et ne se mélange ni à celui du thème, ni à celui de l'administration.
 */
class WBugBoard_UI
{
    const MODULES = ['wbugboard-widget', 'wbugboard-dashboard', 'wbugboard-settings', 'wbugboard-time'];

    private $pages = [];

    public function __construct()
    {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_front']);
        add_action('wp_footer', [$this, 'print_front_widget']);
        add_action('template_redirect', [$this, 'check_maintenance']);
        add_filter('script_loader_tag', [$this, 'load_as_module'], 10, 2);
        add_filter('woocommerce_prevent_admin_access', [$this, 'allow_team_in_admin']);
    }

    public function add_menu()
    {
        // L'équipe accède à ses tickets sans droit d'administration.
        $capability = WBugBoard_Access::is_team() ? 'read' : 'manage_options';
        $tickets = __('Tickets', 'wbugboard');
        $settings = __('Settings', 'wbugboard');

        $this->pages['dashboard'] = add_menu_page('WBugBoard', 'WBugBoard', $capability, 'wbugboard', function () {
            echo '<div id="wbbd-dashboard"></div>';
        }, WBBD_URL . '/assets/img/icon.png', 23);
        add_submenu_page('wbugboard', $tickets, $tickets, $capability, 'wbugboard');
        $this->pages['settings'] = add_submenu_page('wbugboard', $settings, $settings, 'manage_options', 'wbugboard-app-settings', function () {
            echo '<div id="wbbd-settings"></div>';
        });
    }

    public function allow_team_in_admin($prevent)
    {
        return WBugBoard_Access::is_team() ? false : $prevent;
    }

    public function enqueue_admin($hook)
    {
        $page = array_search($hook, $this->pages, true);
        if ($page) {
            $this->enqueue($page);
            wp_add_inline_style('common', '.auto-fold #wpcontent{padding-left:0}#wpwrap{background:#f0edf8}#wpbody-content>.notice{margin-left:20px}'
                . '@media print{#wpadminbar,#adminmenumain,#wpfooter,.notice{display:none!important}html.wp-toolbar{padding:0}#wpcontent{margin:0!important}#wpwrap{background:none}}');
        }
        wp_add_inline_style('common', '#toplevel_page_wbugboard .wp-menu-image img{width:20px;height:20px;padding-top:7px;border-radius:5px;opacity:1}');
    }

    public function enqueue_front()
    {
        if ($this->front_widget_active()) {
            $this->enqueue('widget', 'front');
        }
    }

    public function print_front_widget()
    {
        if ($this->front_widget_active()) {
            echo '<div id="wbbd-widget"></div>';
        }
    }

    private function front_widget_active()
    {
        return WBugBoard_Options::general()['activatePlugin'] && WBugBoard_Access::sees_widget();
    }

    private function enqueue($name, $context = 'admin')
    {
        $general = WBugBoard_Options::general();
        $handle = "wbugboard-$name";

        wp_enqueue_script($handle, WBBD_URL . "/assets/dist/$name.min.js", [], WBBD_VERSION, true);
        wp_add_inline_script(
            $handle,
            'window.WBBD = ' . wp_json_encode($this->data($context, $general), JSON_HEX_TAG) . ';',
            'before'
        );
    }

    private function data($context, $general)
    {
        $translations = [];
        require WBBD_PATH . '/languages/translations.php';

        $team = [];
        if (WBugBoard_Access::is_member()) {
            foreach (WBugBoard_Options::team() as $id => $name) {
                $team[] = ['id' => (int) $id, 'name' => $name];
            }
        }

        return [
            'root' => esc_url_raw(rest_url(WBugBoard_Rest::NAMESPACE)),
            'nonce' => wp_create_nonce('wp_rest'),
            'locale' => str_replace('_', '-', get_user_locale()),
            'context' => $context,
            'user' => [
                'id' => get_current_user_id(),
                'manager' => WBugBoard_Access::is_manager(),
                'team' => WBugBoard_Access::is_team(),
                'guest' => !is_user_logged_in(),
            ],
            'boardUrl' => WBugBoard_Access::is_manager() || WBugBoard_Access::is_team() ? admin_url('admin.php?page=wbugboard') : null,
            'siteUrl' => home_url('/'),
            'priorities' => WBugBoard_Options::priorities(),
            'team' => $team,
            't' => $translations,
            'proUrl' => WBBD_PRO_URL,
        ];
    }

    public function check_maintenance()
    {
        if (WBugBoard_Options::general()['maintenanceMode'] && !WBugBoard_Access::can_report()) {
            wp_die(
                esc_html__('The site is currently under maintenance. Please come back later.', 'wbugboard'),
                esc_html__('Maintenance', 'wbugboard'),
                ['response' => 503]
            );
        }
    }

    /** Les thèmes sans support HTML5 ajoutent déjà un type="text/javascript", à remplacer. */
    public function load_as_module($tag, $handle)
    {
        if (!in_array($handle, self::MODULES, true)) {
            return $tag;
        }

        return preg_replace_callback('/<script\b[^>]*\ssrc=[^>]*>/', function ($match) {
            $open = preg_replace('/\stype=(["\']).*?\1/', '', $match[0]);

            return str_replace('<script', '<script type="module"', $open);
        }, $tag);
    }
}
