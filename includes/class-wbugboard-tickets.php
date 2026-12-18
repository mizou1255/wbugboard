<?php

namespace WBugBoard\Includes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Tickets, commentaires et historique. Les droits sont vérifiés en amont (WBugBoard_Rest).
 */
class WBugBoard_Tickets
{
    const MODES = ['desktop', 'tablet', 'mobile', 'backend'];

    /** HTML produit par l'éditeur de l'interface. */
    const HTML = [
        'p' => [], 'br' => [], 'div' => [], 'b' => [], 'strong' => [], 'i' => [], 'em' => [], 'u' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'a' => ['href' => []],
    ];

    public static function find($id)
    {
        global $wpdb;

        return $id ? $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d', WBBD_TICKETS, $id)) : null;
    }

    // --- Lecture -----------------------------------------------------------

    public static function search($filters)
    {
        global $wpdb;

        [$where, $args] = WBugBoard_Access::visible_sql();
        $where = [$where];
        if (empty($filters['archived'])) {
            $where[] = 't.deleted = 0';
        }
        if (($filters['scope'] ?? '') === 'assigned') {
            $where[] = 't.assigned_user_id = %d';
            $args[] = get_current_user_id();
        } elseif (($filters['scope'] ?? '') === 'mine' && is_user_logged_in()) {
            $where[] = 't.user_id = %d';
            $args[] = get_current_user_id();
        }
        foreach (['status' => 't.status = %s', 'mode' => 't.mode = %s', 'priority' => 't.priority = %d', 'author' => 't.user_id = %d', 'assignee' => 't.assigned_user_id = %d'] as $key => $sql) {
            if (!empty($filters[$key])) {
                $where[] = $sql;
                $args[] = $filters[$key];
            }
        }
        if (($filters['search'] ?? '') !== '') {
            $where[] = '(t.title LIKE %s OR t.page_path LIKE %s OR t.id = %d)';
            $like = '%' . $wpdb->esc_like($filters['search']) . '%';
            array_push($args, $like, $like, absint(ltrim($filters['search'], '#')));
        }
        if (isset($filters['pins_on'])) {
            $where[] = "t.page_path = %s AND t.pin IS NOT NULL AND t.status NOT IN ('resolved', 'closed')";
            $args[] = self::page_path($filters['pins_on']);
        }
        $where = implode(' AND ', $where);

        $per_page = min(100, max(1, (int) ($filters['per_page'] ?? 20)));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT t.*, (SELECT COUNT(*) FROM %i c WHERE c.ticket_id = t.id) AS comments_count
            FROM %i t WHERE $where ORDER BY t.id DESC LIMIT %d OFFSET %d",
            array_merge([WBBD_COMMENTS, WBBD_TICKETS], $args, [$per_page, ($page - 1) * $per_page])
        ));
        $total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i t WHERE $where", array_merge([WBBD_TICKETS], $args)));

        return [
            'tickets' => array_map([self::class, 'summary'], $rows),
            'total' => $total,
            'page' => $page,
            'pages' => (int) ceil($total / $per_page),
        ];
    }

    public static function summary($ticket)
    {
        return [
            'id' => (int) $ticket->id,
            'title' => $ticket->title,
            'status' => $ticket->status,
            'priority' => (int) $ticket->priority,
            'mode' => $ticket->mode,
            'page_path' => $ticket->page_path,
            'thumbnail' => WBugBoard_Files::url($ticket->id, 'thumbnail', $ticket->attachment_url),
            'author' => self::author_name($ticket),
            'guest' => (bool) $ticket->invite_id,
            'assignee' => $ticket->assigned_user_id
                ? ['id' => (int) $ticket->assigned_user_id, 'name' => self::user_name($ticket->assigned_user_id)]
                : null,
            'comments_count' => (int) ($ticket->comments_count ?? 0),
            'archived' => (bool) (int) $ticket->deleted,
            'created_at' => self::date($ticket->created_at),
            'pin' => json_decode((string) $ticket->pin, true),
        ];
    }

    public static function details($ticket)
    {
        return self::summary($ticket) + [
            'description' => wp_kses_post($ticket->description), // Anciens tickets compris
            'screenshot' => WBugBoard_Files::url($ticket->id, 'screenshot', $ticket->attachment_url),
            'attachment' => WBugBoard_Files::url($ticket->id, 'attachment', $ticket->file_attach),
            'info' => self::visible_info($ticket),
            'can' => WBugBoard_Access::capabilities($ticket),
            'thread' => self::thread($ticket),
        ];
    }

    /** Les versions du site aident l'équipe, mais ne regardent ni le client ni l'invité. */
    private static function visible_info($ticket)
    {
        $info = json_decode((string) $ticket->ticket_info, true);
        if (is_array($info) && !WBugBoard_Access::can_work_on($ticket)) {
            unset($info['site']);
        }

        return $info;
    }

    /** Commentaires et changements, du plus ancien au plus récent. */
    private static function thread($ticket)
    {
        global $wpdb;

        $comments = array_map(function ($row) use ($ticket) {
            return [
                'key' => 'c' . $row->id,
                'type' => 'comment',
                'author' => self::thread_author($row),
                'own' => is_user_logged_in()
                    ? (int) $row->user_id === get_current_user_id()
                    : !(int) $row->user_id,
                'html' => wp_kses($row->comment, self::HTML + ['span' => ['class' => []]]),
                'date' => self::date($row->created_at),
            ];
        }, $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE ticket_id = %d ORDER BY id', WBBD_COMMENTS, $ticket->id)));

        $events = array_map(function ($row) {
            return [
                'key' => 'e' . $row->id,
                'type' => $row->type,
                'author' => self::thread_author($row),
                'value' => self::event_value($row),
                'date' => self::date($row->created_at),
            ];
        }, $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE ticket_id = %d ORDER BY id', WBBD_EVENTS, $ticket->id)));

        $thread = array_merge($events, $comments); // Tri stable : à la même seconde, la création reste en tête
        usort($thread, function ($a, $b) {
            return strcmp($a['date'], $b['date']);
        });

        return $thread;
    }

    private static function event_value($event)
    {
        if ($event->type === 'assigned') {
            return $event->value ? self::user_name($event->value) : '';
        }
        if ($event->type === 'priority') {
            return array_column(WBugBoard_Options::priorities(), 'name', 'id')[$event->value] ?? '';
        }

        return $event->value; // Statut : libellé et couleur côté interface.
    }

    public static function stats()
    {
        global $wpdb;

        [$where, $args] = WBugBoard_Access::visible_sql();
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT t.status, COUNT(*) AS total FROM %i t WHERE $where AND t.deleted = 0 GROUP BY t.status",
            array_merge([WBBD_TICKETS], $args)
        ));
        $counts = array_map('intval', array_column($rows, 'total', 'status'));

        return [
            'statuses' => array_merge(array_fill_keys(WBugBoard_Options::STATUSES, 0), $counts),
            'total' => array_sum($counts),
            'authors' => WBugBoard_Access::is_manager() ? self::authors() : [],
        ];
    }

    private static function authors()
    {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            'SELECT DISTINCT u.ID AS id, u.display_name AS name FROM %i t JOIN %i u ON u.ID = t.user_id ORDER BY u.display_name',
            WBBD_TICKETS,
            $wpdb->users
        ));
    }

    // --- Écriture ----------------------------------------------------------

    /** @return object|\WP_Error Le ticket créé. */
    public static function create(\WP_REST_Request $request)
    {
        global $wpdb;

        $title = mb_substr(sanitize_text_field($request['title']), 0, 255);
        $priority = absint($request['priority']);

        if ($title === '') {
            return self::error(__('Give the ticket a title.', 'wbugboard'));
        }
        if (!in_array($priority, array_column(WBugBoard_Options::priorities(), 'id'), true)) {
            return self::error(__('Invalid priority.', 'wbugboard'));
        }

        $files = self::store_files($request->get_file_params());
        if (is_wp_error($files)) {
            return $files;
        }

        $info = self::sanitize_info($request['info']);
        $assignee = absint($request['assignee']);
        $inserted = $wpdb->insert(WBBD_TICKETS, $files + [
            'title' => $title,
            'description' => wp_kses((string) $request['description'], self::HTML),
            'priority' => $priority,
            'status' => WBugBoard_Options::general()['defaultStatus'],
            'user_id' => get_current_user_id() ?: null,
            'assigned_user_id' => isset(WBugBoard_Options::team()[$assignee]) ? $assignee : null,
            'ticket_info' => $info ? wp_json_encode($info) : null,
            'page_path' => $info && $info['url'] ? self::page_path($info['url']) : null,
            'pin' => self::sanitize_pin($request['pin']),
            'mode' => in_array($request['mode'], self::MODES, true) ? $request['mode'] : 'desktop',
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql'),
        ]);
        if (!$inserted) {
            array_map([WBugBoard_Files::class, 'delete'], array_filter($files));

            return self::error(__('The ticket could not be saved.', 'wbugboard'), 500);
        }

        $ticket = self::find($wpdb->insert_id);
        self::log_event($ticket, 'created');
        WBugBoard_Notifications::ticket_created($ticket);

        return $ticket;
    }

    /** Seuls les champs présents sont modifiés, chacun selon ses propres droits. */
    public static function update($ticket, \WP_REST_Request $request)
    {
        $changes = [];

        if ($request['status'] !== null) {
            if (!WBugBoard_Access::can_change_status($ticket)) {
                return self::forbidden();
            }
            if (!WBugBoard_Options::is_status($request['status'])) {
                return self::error(__('Invalid status.', 'wbugboard'));
            }
            $changes['status'] = $request['status'];
        }
        if ($request['priority'] !== null) {
            if (!WBugBoard_Access::can_work_on($ticket)) {
                return self::forbidden();
            }
            $changes['priority'] = absint($request['priority']);
            if (!in_array($changes['priority'], array_column(WBugBoard_Options::priorities(), 'id'), true)) {
                return self::error(__('Invalid priority.', 'wbugboard'));
            }
        }
        if ($request['assignee'] !== null) {
            if (!WBugBoard_Access::is_manager()) {
                return self::forbidden();
            }
            $assignee = absint($request['assignee']);
            if ($assignee && !isset(WBugBoard_Options::team()[$assignee])) {
                return self::error(__('This person is not in the team.', 'wbugboard'));
            }
            $changes['assigned_user_id'] = $assignee ?: null;
        }

        $changes = array_filter($changes, function ($value, $column) use ($ticket) {
            return (string) $value !== (string) $ticket->$column;
        }, ARRAY_FILTER_USE_BOTH);
        if (!$changes) {
            return $ticket;
        }
        if (!self::save($ticket->id, $changes)) {
            return self::error(__('The change could not be saved.', 'wbugboard'), 500);
        }

        $updated = self::find($ticket->id);
        if (isset($changes['status'])) {
            self::log_event($updated, 'status', $changes['status']);
        }
        if (isset($changes['priority'])) {
            self::log_event($updated, 'priority', $changes['priority']);
        }
        if (array_key_exists('assigned_user_id', $changes)) {
            self::log_event($updated, 'assigned', $changes['assigned_user_id']);
        }

        return $updated;
    }

    public static function delete($ticket)
    {
        global $wpdb;

        if (!$wpdb->delete(WBBD_TICKETS, ['id' => $ticket->id], ['%d'])) {
            return self::error(__('The ticket could not be deleted.', 'wbugboard'), 500);
        }
        $wpdb->delete(WBBD_COMMENTS, ['ticket_id' => $ticket->id], ['%d']);
        $wpdb->delete(WBBD_EVENTS, ['ticket_id' => $ticket->id], ['%d']);
        WBugBoard_Files::delete($ticket->attachment_url);
        WBugBoard_Files::delete($ticket->file_attach);

        return ['archived' => false];
    }

    public static function comment($ticket, \WP_REST_Request $request)
    {
        global $wpdb;

        // Échappé plus bas, pas nettoyé : on doit pouvoir citer une balise HTML.
        $text = mb_substr(trim(str_replace("\r", '', wp_check_invalid_utf8((string) $request['text']))), 0, 10000);
        if ($text === '') {
            return self::error(__('Write a comment first.', 'wbugboard'));
        }
        $html = str_replace("\n", '<br>', htmlspecialchars($text, ENT_QUOTES));
        $mentioned = [];

        $inserted = $wpdb->insert(WBBD_COMMENTS, [
            'ticket_id' => $ticket->id,
            'user_id' => get_current_user_id(),
            'comment' => $html,
            'source' => WBugBoard_Access::can_work_on($ticket) ? 'back' : 'front',
            'created_at' => current_time('mysql'),
        ]);
        if (!$inserted) {
            return self::error(__('The comment could not be saved.', 'wbugboard'), 500);
        }
        WBugBoard_Notifications::comment_added($ticket, $html, $mentioned);

        return $ticket;
    }

    private static function save($id, $changes)
    {
        global $wpdb;

        return $wpdb->update(WBBD_TICKETS, $changes + ['updated_at' => current_time('mysql')], ['id' => $id]) !== false;
    }

    private static function log_event($ticket, $type, $value = null)
    {
        global $wpdb;

        $wpdb->insert(WBBD_EVENTS, [
            'ticket_id' => $ticket->id,
            'user_id' => get_current_user_id(),
            'type' => $type,
            'value' => $value,
            'created_at' => current_time('mysql'),
        ]);
    }

    /** Remplace l'ancien ON DELETE SET NULL des clés étrangères. */
    public static function on_user_deleted($user_id)
    {
        global $wpdb;

        foreach (['user_id', 'assigned_user_id'] as $column) {
            $wpdb->update(WBBD_TICKETS, [$column => null], [$column => $user_id]);
        }
        WBugBoard_Options::save_team(array_diff(WBugBoard_Options::selected_team_ids(), [(int) $user_id]));
    }

    // --- Nettoyage et mise en forme ----------------------------------------

    private static function store_files($uploaded)
    {
        $files = ['attachment_url' => null, 'file_attach' => null];
        $expected = ['attachment_url' => ['screenshot', WBugBoard_Files::IMAGE_MIMES]];
        foreach ($expected as $column => [$field, $mimes]) {
            if (empty($uploaded[$field])) {
                continue;
            }
            $stored = WBugBoard_Files::store($uploaded[$field], $mimes);
            if (is_wp_error($stored)) {
                array_map([WBugBoard_Files::class, 'delete'], array_filter($files));

                return $stored;
            }
            $files[$column] = $stored;
        }

        return $files;
    }

    /** Champ par champ : sanitize_text_field() sur le JSON entier abîmerait les URL encodées. */
    private static function sanitize_info($json)
    {
        $info = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($info)) {
            return null;
        }
        $clean = [];
        foreach (['url', 'referrer'] as $key) {
            $clean[$key] = isset($info[$key]) && is_string($info[$key]) ? esc_url_raw($info[$key], ['http', 'https']) : '';
        }
        foreach (['title', 'userAgent', 'browserLanguage', 'platform', 'screenResolution', 'viewportSize'] as $key) {
            $clean[$key] = isset($info[$key]) && is_scalar($info[$key]) ? mb_substr(sanitize_text_field($info[$key]), 0, 500) : '';
        }

        return $clean;
    }

    private static function sanitize_pin($json)
    {
        $pin = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($pin) || !is_string($pin['selector'] ?? null) || $pin['selector'] === '' || strlen($pin['selector']) > 1000) {
            return null;
        }
        $ratio = function ($value) {
            return is_numeric($value) ? round(min(1, max(0, (float) $value)), 4) : 0.5;
        };

        return wp_json_encode(['selector' => $pin['selector'], 'x' => $ratio($pin['x'] ?? null), 'y' => $ratio($pin['y'] ?? null)]);
    }

    /** Identifie une page sans son domaine ni les paramètres de suivi. */
    public static function page_path($url)
    {
        $parts = wp_parse_url($url) ?: [];
        parse_str($parts['query'] ?? '', $query);
        foreach (array_keys($query) as $key) {
            if (preg_match('/^(utm_|wbbd_|fbclid$|gclid$)/', $key)) {
                unset($query[$key]);
            }
        }
        $path = ($parts['path'] ?? '/') . ($query ? '?' . http_build_query($query) : '');

        return mb_substr($path, 0, 191);
    }

    private static function date($local)
    {
        return $local ? get_gmt_from_date($local, 'Y-m-d\TH:i:s\Z') : null;
    }

    public static function user_name($user_id)
    {
        $user = $user_id ? get_userdata($user_id) : false;

        return $user ? $user->display_name : __('Deleted user', 'wbugboard');
    }

    public static function author_name($ticket)
    {
        return $ticket->guest_name ?: self::user_name($ticket->user_id);
    }

    private static function thread_author($row)
    {
        return $row->guest_name ?: self::user_name($row->user_id);
    }

    public static function actor_name($ticket)
    {
        return is_user_logged_in() ? wp_get_current_user()->display_name : $ticket->guest_name;
    }

    private static function error($message, $status = 400)
    {
        return new \WP_Error('wbbd_error', $message, ['status' => $status]);
    }

    private static function forbidden()
    {
        return self::error(__('You cannot make this change.', 'wbugboard'), 403);
    }
}
