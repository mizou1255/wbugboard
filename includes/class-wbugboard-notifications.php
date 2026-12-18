<?php

namespace WBugBoard\Includes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * E-mails liés aux tickets. Ils partent après la réponse, pour ne pas ralentir l'interface.
 */
class WBugBoard_Notifications
{
    private static $queue = [];

    public static function ticket_created($ticket)
    {
        $recipient = WBugBoard_Options::email()['recipient'] ?: get_option('admin_email');
        self::add('created_admin', $recipient, $ticket, admin_url('admin.php?page=wbugboard&ticket=' . $ticket->id));
        self::add('created_user', self::author_email($ticket), $ticket);
    }

    /** Une personne mentionnée reçoit seulement l'e-mail de mention. */
    public static function comment_added($ticket, $html, $mentioned)
    {
        $extra = ['{comment}' => html_entity_decode(wp_strip_all_tags(str_replace('<br>', ' ', $html)), ENT_QUOTES)];
        self::to_participants('comment', $ticket, $extra, $mentioned);
    }

    private static function to_participants($event, $ticket, $extra = [], $except = [])
    {
        foreach (array_unique([(int) $ticket->user_id, (int) $ticket->assigned_user_id]) as $user_id) {
            if (!in_array($user_id, $except, true)) {
                self::to_user($event, $user_id, $ticket, $extra);
            }
        }
    }

    private static function to_user($event, $user_id, $ticket, $extra = [])
    {
        $user = $user_id && (int) $user_id !== get_current_user_id() ? get_userdata($user_id) : false;
        if (!$user) {
            return;
        }
        $has_board = isset(WBugBoard_Options::team()[$user->ID]) || user_can($user, 'manage_options');
        self::add(
            $event,
            $user->user_email,
            $ticket,
            $has_board ? admin_url('admin.php?page=wbugboard&ticket=' . $ticket->id) : null,
            $extra
        );
    }

    private static function author_email($ticket)
    {
        $user = $ticket->user_id ? get_userdata($ticket->user_id) : false;

        return $user ? $user->user_email : $ticket->guest_email;
    }

    private static function add($event, $to, $ticket, $url = null, $extra = [])
    {
        $template = WBugBoard_Options::email()['templates'][$event];
        if (!$template['enabled'] || !is_email((string) $to)) {
            return;
        }

        $info = json_decode((string) $ticket->ticket_info, true) ?: [];
        $page = $info['url'] ?? home_url('/');
        $url = $url ?: strtok($page, '#') . '#wbbd-ticket-' . $ticket->id;
        $priorities = array_column(WBugBoard_Options::priorities(), 'name', 'id');
        $values = $extra + [
            '{ticket_id}' => $ticket->id,
            '{ticket_title}' => $ticket->title,
            '{ticket_url}' => $url,
            '{page_url}' => $page,
            '{status}' => WBugBoard_Options::status_labels()[$ticket->status] ?? $ticket->status,
            '{priority}' => $priorities[$ticket->priority] ?? '',
            '{assignee}' => $ticket->assigned_user_id ? WBugBoard_Tickets::user_name($ticket->assigned_user_id) : '',
            '{actor}' => WBugBoard_Tickets::actor_name($ticket),
            '{site_name}' => wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES),
            '{comment}' => '',
        ];

        $body = strtr(wpautop($template['body']), array_map('esc_html', $values));
        self::$queue[] = [
            $to,
            wp_strip_all_tags(strtr($template['subject'], $values)),
            '<div style="font:15px/1.6 -apple-system,Segoe UI,sans-serif;color:#211c38;max-width:560px">' . $body
                . '<p><a href="' . esc_url($url) . '" style="display:inline-block;padding:10px 16px;border-radius:8px;background:#5b34da;color:#fff;text-decoration:none">'
                . esc_html__('Open the ticket', 'wbugboard') . '</a></p></div>',
        ];
        if (count(self::$queue) === 1) {
            add_action('shutdown', [self::class, 'send']);
        }
    }

    public static function send()
    {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        foreach (self::$queue as [$to, $subject, $body]) {
            wp_mail($to, $subject, $body, ['Content-Type: text/html; charset=UTF-8']);
        }
        self::$queue = [];
    }
}
