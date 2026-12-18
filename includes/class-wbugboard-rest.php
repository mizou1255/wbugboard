<?php

namespace WBugBoard\Includes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * API REST : routes, droits et réponses.
 */
class WBugBoard_Rest
{
    const NAMESPACE = 'wbugboard/v1';

    public function __construct()
    {
        add_action('rest_api_init', [$this, 'register']);
    }

    public function register()
    {
        $manager = [WBugBoard_Access::class, 'is_manager'];
        $report = [WBugBoard_Access::class, 'can_report'];
        $view = $this->on_ticket('can_view');

        $this->route('/tickets', 'GET', 'list_tickets', $report);
        $this->route('/tickets', 'POST', 'create_ticket', $this->protect_guest($report));
        $this->route('/tickets/(?P<id>\d+)', 'GET', 'get_ticket', $view);
        $this->route('/tickets/(?P<id>\d+)', 'POST', 'update_ticket', $this->protect_guest($view));
        $this->route('/tickets/(?P<id>\d+)', 'DELETE', 'delete_ticket', $this->on_ticket('can_delete'));
        $this->route('/tickets/(?P<id>\d+)/comments', 'POST', 'add_comment', $this->protect_guest($view));
        $this->route('/pins', 'GET', 'list_pins', $report);
        $this->route('/stats', 'GET', 'get_stats', $report);

        $this->route('/settings', 'GET', 'get_settings', $manager);
        $this->route('/settings', 'POST', 'save_settings', $manager);
        $this->route('/users', 'GET', 'search_users', $manager);
    }

    private function route($path, $method, $callback, $permission)
    {
        register_rest_route(self::NAMESPACE, $path, [
            'methods' => $method,
            'callback' => [$this, $callback],
            'permission_callback' => function ($request) use ($permission) {
                return (bool) $permission($request);
            },
        ]);
    }

    /** L'identifiant vient toujours de l'URL : un `id` dans le corps ne doit pas le remplacer. */
    private function ticket(\WP_REST_Request $request)
    {
        return WBugBoard_Tickets::find(absint($request->get_url_params()['id'] ?? 0));
    }

    private function on_ticket($rule)
    {
        return function ($request) use ($rule) {
            return WBugBoard_Access::$rule($this->ticket($request));
        };
    }

    /** Un invité est identifié par cookie : l'en-tête empêche l'envoi depuis un autre site. */
    private function protect_guest($permission)
    {
        return function ($request) use ($permission) {
            return (is_user_logged_in() || $request->get_header('X-WP-Nonce')) && $permission($request);
        };
    }

    private function respond_ticket($result)
    {
        return is_wp_error($result) ? $result : WBugBoard_Tickets::details($result);
    }

    public function list_tickets($request)
    {
        return WBugBoard_Tickets::search([
            'scope' => sanitize_key($request['scope']),
            'status' => sanitize_key($request['status']),
            'search' => sanitize_text_field($request['search']),
            'page' => absint($request['page']) ?: 1,
            'per_page' => absint($request['per_page']) ?: 20,
        ]);
    }

    public function list_pins($request)
    {
        return WBugBoard_Tickets::search(['pins_on' => (string) $request['url'], 'per_page' => 100])['tickets'];
    }

    public function get_stats()
    {
        return WBugBoard_Tickets::stats();
    }

    public function get_ticket($request)
    {
        return $this->respond_ticket($this->ticket($request));
    }

    public function create_ticket($request)
    {
        return $this->respond_ticket(WBugBoard_Tickets::create($request));
    }

    public function update_ticket($request)
    {
        return $this->respond_ticket(WBugBoard_Tickets::update($this->ticket($request), $request));
    }

    public function delete_ticket($request)
    {
        return WBugBoard_Tickets::delete($this->ticket($request));
    }

    public function add_comment($request)
    {
        return $this->respond_ticket(WBugBoard_Tickets::comment($this->ticket($request), $request));
    }

    // --- Réglages ----------------------------------------------------------

    public function get_settings()
    {
        $team = WBugBoard_Options::selected_team_ids();

        return [
            'general' => WBugBoard_Options::general(),
            'email' => WBugBoard_Options::email(),
            'admin_email' => get_option('admin_email'),
            'priorities' => WBugBoard_Options::priorities(),
            'roles' => array_map(function ($slug, $name) {
                return ['slug' => $slug, 'name' => translate_user_role($name)];
            }, array_keys(wp_roles()->get_names()), wp_roles()->get_names()),
            'allowed_roles' => WBugBoard_Options::allowed_roles(),
            'team' => $team ? $this->format_users(get_users(['include' => $team, 'orderby' => 'display_name'])) : [],
        ];
    }

    public function save_settings($request)
    {
        $priorities = WBugBoard_Options::save_priorities($request['priorities']);
        if (is_wp_error($priorities)) {
            $priorities->add_data(['status' => 400]);

            return $priorities;
        }
        update_option('wbbd_general_settings', WBugBoard_Options::sanitize_general((array) $request['general']));
        update_option('wbbd_email_settings', WBugBoard_Options::sanitize_email((array) $request['email']));
        WBugBoard_Options::save_allowed_roles($request['allowed_roles']);
        WBugBoard_Options::save_team(array_column((array) $request['team'], 'id'));

        return $this->get_settings();
    }

    /** Recherche limitée : un site marchand peut compter des milliers de comptes. */
    public function search_users($request)
    {
        $search = sanitize_text_field($request['search']);

        return $this->format_users(get_users([
            'search' => "*$search*",
            'search_columns' => ['user_login', 'user_email', 'display_name'],
            'number' => 10,
            'orderby' => 'display_name',
        ]));
    }

    private function format_users($users)
    {
        return array_map(function ($user) {
            return ['id' => $user->ID, 'name' => $user->display_name, 'email' => $user->user_email];
        }, $users);
    }

}
