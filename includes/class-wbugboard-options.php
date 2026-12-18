<?php

namespace WBugBoard\Includes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Accès centralisé aux réglages : valeurs par défaut et nettoyage.
 */
class WBugBoard_Options
{
    const STATUSES = ['new', 'in_progress', 'waiting', 'resolved', 'closed'];

    private static $team = null;

    public static function general_defaults()
    {
        return [
            'activatePlugin' => true,
            'defaultStatus' => 'new',
            'maintenanceMode' => false,
            'clientChangeStatus' => false,
            'clientDeleteTicket' => false,
            'deleteDataOnUninstall' => false,
        ];
    }

    public static function general()
    {
        $settings = array_intersect_key((array) get_option('wbbd_general_settings', []), self::general_defaults())
            + self::general_defaults();
        $settings['defaultStatus'] = self::is_status($settings['defaultStatus']) ? $settings['defaultStatus'] : 'new';

        return $settings;
    }

    public static function sanitize_general($input)
    {
        $clean = self::general();
        foreach (self::general_defaults() as $key => $default) {
            if (is_bool($default) && isset($input[$key])) {
                $clean[$key] = rest_sanitize_boolean($input[$key]);
            }
        }
        if (isset($input['defaultStatus']) && self::is_status($input['defaultStatus'])) {
            $clean['defaultStatus'] = $input['defaultStatus'];
        }

        return $clean;
    }

    public static function email_defaults()
    {
        $template = function ($subject, $body) {
            return ['enabled' => true, 'subject' => $subject, 'body' => $body];
        };

        return [
            'recipient' => '',
            'templates' => [
                'created_admin' => $template(
                    __('New ticket #{ticket_id}: {ticket_title}', 'wbugboard'),
                    __('{actor} reported a problem on {page_url}.', 'wbugboard')
                ),
                'created_user' => $template(
                    __('Ticket #{ticket_id} received', 'wbugboard'),
                    __('Your ticket "{ticket_title}" has been sent. You will be notified of any reply.', 'wbugboard')
                ),
                'comment' => $template(
                    __('New comment on ticket #{ticket_id}', 'wbugboard'),
                    __('{actor} commented on "{ticket_title}": {comment}', 'wbugboard')
                ),
            ],
        ];
    }

    public static function email()
    {
        $saved = (array) get_option('wbbd_email_settings', []);
        $settings = self::email_defaults();
        $settings['recipient'] = $saved['recipient'] ?? '';
        foreach ($settings['templates'] as $event => $template) {
            $settings['templates'][$event] = array_merge($template, $saved['templates'][$event] ?? []);
        }

        return $settings;
    }

    public static function sanitize_email($input)
    {
        $clean = self::email();
        if (isset($input['recipient'])) {
            $clean['recipient'] = sanitize_email($input['recipient']);
        }
        foreach ($clean['templates'] as $event => $template) {
            $new = $input['templates'][$event] ?? [];
            $clean['templates'][$event] = [
                'enabled' => rest_sanitize_boolean($new['enabled'] ?? $template['enabled']),
                'subject' => sanitize_text_field($new['subject'] ?? $template['subject']),
                'body' => wp_kses($new['body'] ?? $template['body'], WBugBoard_Tickets::HTML),
            ];
        }

        return $clean;
    }

    public static function allowed_roles()
    {
        return (array) get_option('wbbd_allowed_roles', ['administrator']);
    }

    public static function save_allowed_roles($roles)
    {
        $known = array_keys(wp_roles()->roles);
        update_option('wbbd_allowed_roles', array_values(array_intersect(array_map('strval', (array) $roles), $known)));
    }

    /** Membres choisis dans les réglages, sans ceux qui tiennent leur accès du rôle Développeur. */
    public static function selected_team_ids()
    {
        return array_values(array_unique(array_filter(array_map('absint', (array) get_option('wbbd_team_users', [])))));
    }

    public static function save_team($ids)
    {
        update_option('wbbd_team_users', array_values(array_unique(array_filter(array_map('absint', (array) $ids)))));
        self::$team = null;
    }

    /** Équipe complète : [id => nom]. */
    public static function team()
    {
        if (self::$team === null) {
            $ids = self::selected_team_ids();
            $users = $ids ? get_users(['include' => $ids, 'orderby' => 'display_name', 'fields' => ['ID', 'display_name']]) : [];
            self::$team = array_column($users, 'display_name', 'ID');
        }

        return self::$team;
    }

    public static function is_status($status)
    {
        return in_array($status, self::STATUSES, true);
    }

    public static function status_labels()
    {
        return [
            'new' => __('New', 'wbugboard'),
            'in_progress' => __('In progress', 'wbugboard'),
            'waiting' => __('Waiting', 'wbugboard'),
            'resolved' => __('Resolved', 'wbugboard'),
            'closed' => __('Closed', 'wbugboard'),
        ];
    }

    public static function priorities()
    {
        global $wpdb;

        return array_map(function ($row) {
            return ['id' => (int) $row->id, 'name' => $row->name, 'level' => (int) $row->level];
        }, $wpdb->get_results($wpdb->prepare('SELECT id, name, level FROM %i ORDER BY level, id', WBBD_PRIORITIES)));
    }

    /**
     * Enregistre la liste complète, dans l'ordre (de la moins à la plus urgente).
     *
     * @return true|\WP_Error
     */
    public static function save_priorities($items)
    {
        global $wpdb;

        $clean = [];
        foreach ((array) $items as $item) {
            $name = mb_substr(sanitize_text_field($item['name'] ?? ''), 0, 100);
            if ($name !== '') {
                $clean[] = ['id' => absint($item['id'] ?? 0), 'name' => $name];
            }
        }
        if (!$clean) {
            return new \WP_Error('wbbd_priorities', __('Keep at least one priority.', 'wbugboard'));
        }

        $existing = array_column(self::priorities(), 'name', 'id');
        $removed = array_diff(array_keys($existing), array_column($clean, 'id'));
        foreach ($removed as $id) {
            $used = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE priority = %d', WBBD_TICKETS, $id));
            if ($used) {
                return new \WP_Error('wbbd_priorities', sprintf(
                    // translators: 1: priority name, 2: number of tickets.
                    __('"%1$s" is used by %2$d ticket(s). Change their priority before deleting it.', 'wbugboard'),
                    $existing[$id],
                    $used
                ));
            }
        }

        foreach ($removed as $id) {
            $wpdb->delete(WBBD_PRIORITIES, ['id' => $id], ['%d']);
        }
        foreach ($clean as $index => $item) {
            $row = ['name' => $item['name'], 'level' => $index + 1];
            if (isset($existing[$item['id']])) {
                $wpdb->update(WBBD_PRIORITIES, $row, ['id' => $item['id']], ['%s', '%d'], ['%d']);
            } else {
                $wpdb->insert(WBBD_PRIORITIES, $row, ['%s', '%d']);
            }
        }

        return true;
    }
}
