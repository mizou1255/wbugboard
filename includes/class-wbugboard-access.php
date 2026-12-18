<?php

namespace WBugBoard\Includes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Toutes les règles de droits du plugin.
 *
 * - Gestionnaire (`manage_options`) : tous les tickets.
 * - Équipe : les tickets qui lui sont assignés, et les siens.
 * - Rôle autorisé (client) : ses tickets, selon les réglages.
 * - Invité (lien d'invitation, version PRO) : les tickets créés avec ce lien.
 *
 * Le nonce REST est vérifié par WordPress : sans nonce valide, l'utilisateur
 * courant est anonyme.
 */
class WBugBoard_Access
{
    public static function is_manager()
    {
        return current_user_can('manage_options');
    }

    public static function is_team()
    {
        return is_user_logged_in() && isset(WBugBoard_Options::team()[get_current_user_id()]);
    }

    public static function has_allowed_role()
    {
        return is_user_logged_in()
            && !empty(array_intersect(WBugBoard_Options::allowed_roles(), wp_get_current_user()->roles));
    }

    public static function is_member()
    {
        return self::is_manager() || self::has_allowed_role() || self::is_team();
    }

    public static function can_report()
    {
        return self::is_member();
    }

    /** Accès au tableau de bord et au relevé de temps. */
    public static function sees_board()
    {
        return self::is_manager() || self::is_team();
    }

    /** Le widget respecte les rôles choisis, y compris pour les administrateurs. */
    public static function sees_widget()
    {
        return self::has_allowed_role() || self::is_team();
    }

    /** Condition SQL limitant une liste aux tickets visibles : [sql, arguments]. */
    public static function visible_sql()
    {
        if (self::is_manager()) {
            return ['1=1', []];
        }
        if (self::is_member()) {
            return ['t.deleted = 0 AND (t.user_id = %d OR t.assigned_user_id = %d)', [get_current_user_id(), get_current_user_id()]];
        }

        return ['1=0', []];
    }

    public static function can_view($ticket)
    {
        if (!$ticket) {
            return false;
        }
        if (self::is_manager()) {
            return true;
        }
        if ((int) $ticket->deleted === 1) {
            return false;
        }

        return self::is_assignee($ticket) || (self::is_author($ticket) && self::is_member());
    }

    /** Timer et priorité : gestionnaire ou assigné. */
    public static function can_work_on($ticket)
    {
        return self::can_view($ticket) && (self::is_manager() || self::is_assignee($ticket));
    }

    public static function can_change_status($ticket)
    {
        return self::can_work_on($ticket)
            || (self::can_view($ticket) && self::is_author($ticket) && WBugBoard_Options::general()['clientChangeStatus']);
    }

    public static function can_delete($ticket)
    {
        return self::can_view($ticket)
            && (self::is_manager() || (self::is_author($ticket) && WBugBoard_Options::general()['clientDeleteTicket']));
    }

    /** Droits transmis à l'interface ; le serveur les revérifie à chaque action. */
    public static function capabilities($ticket)
    {
        return [
            'status' => self::can_change_status($ticket),
            'work' => self::can_work_on($ticket),
            'assign' => self::is_manager(),
            'delete' => self::can_delete($ticket),
        ];
    }

    private static function is_author($ticket)
    {
        return is_user_logged_in() && (int) $ticket->user_id === get_current_user_id();
    }

    private static function is_assignee($ticket)
    {
        return is_user_logged_in() && (int) $ticket->assigned_user_id === get_current_user_id();
    }
}
