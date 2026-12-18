<?php

namespace WBugBoard\Includes;

if (!defined('ABSPATH')) {
    exit;
}

class WBugBoard_Migrations
{
    /** À augmenter à chaque changement de schéma ou de données. */
    const DB_VERSION = '2.4.0-free';

    public function __construct()
    {
        add_action('init', [$this, 'maybe_upgrade'], 11); // Après le chargement des traductions
        add_action('deleted_user', [WBugBoard_Tickets::class, 'on_user_deleted']);
    }

    public function plugin_activation()
    {
        $this->upgrade();
    }

    /** Les mises à jour de plugin ne déclenchent pas le hook d'activation. */
    public function maybe_upgrade()
    {
        if (get_option('wbbd_db_version') !== self::DB_VERSION) {
            $this->upgrade();
        }
    }

    private function upgrade()
    {
        global $wpdb;

        $this->create_tables();
        $tables = [WBBD_TICKETS, WBBD_COMMENTS, WBBD_PRIORITIES, WBBD_EVENTS];
        foreach ($tables as $table) {
            if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) !== $table) {
                return; // Schéma incomplet : on réessaiera au prochain chargement.
            }
        }

        $this->insert_default_priorities();
        add_option('wbbd_allowed_roles', ['administrator']);
        WBugBoard_Files::prepare_directory();
        $this->protect_legacy_files();
        $this->convert_email_settings();
        $this->fill_page_paths();

        update_option('wbbd_db_version', self::DB_VERSION);
    }

    /** Format imposé par dbDelta : une colonne par ligne, deux espaces après PRIMARY KEY. */
    private function create_tables()
    {
        global $wpdb;

        $tickets = WBBD_TICKETS;
        $comments = WBBD_COMMENTS;
        $priorities = WBBD_PRIORITIES;
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta("CREATE TABLE $tickets (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            description longtext NOT NULL,
            priority bigint(20) unsigned NOT NULL,
            status varchar(20) DEFAULT 'new',
            attachment_url varchar(500) DEFAULT NULL,
            ticket_info longtext DEFAULT NULL,
            file_attach longtext DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            elapsed_time bigint(20) unsigned DEFAULT NULL,
            user_id bigint(20) unsigned DEFAULT NULL,
            assigned_user_id bigint(20) unsigned DEFAULT NULL,
            mode varchar(20) DEFAULT 'desktop',
            deleted tinyint(1) DEFAULT '0',
            invite_id bigint(20) unsigned DEFAULT NULL,
            guest_name varchar(100) DEFAULT NULL,
            guest_email varchar(190) DEFAULT NULL,
            page_path varchar(191) DEFAULT NULL,
            pin longtext DEFAULT NULL,
            logs longtext DEFAULT NULL,
            timer_started_at datetime DEFAULT NULL,
            issue_url varchar(255) DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY assigned_user_id (assigned_user_id),
            KEY status (status),
            KEY invite_id (invite_id),
            KEY page_path (page_path)
        ) $charset_collate;");

        dbDelta("CREATE TABLE $comments (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            ticket_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            comment longtext NOT NULL,
            source varchar(50) DEFAULT NULL,
            guest_name varchar(100) DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY ticket_id (ticket_id)
        ) $charset_collate;");

        dbDelta("CREATE TABLE $priorities (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            level int(10) NOT NULL DEFAULT '0',
            PRIMARY KEY  (id)
        ) $charset_collate;");

        $events = WBBD_EVENTS;
        dbDelta("CREATE TABLE $events (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            ticket_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL DEFAULT '0',
            guest_name varchar(100) DEFAULT NULL,
            type varchar(20) NOT NULL,
            value varchar(100) DEFAULT NULL,
            created_at datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY ticket_id (ticket_id)
        ) $charset_collate;");

    }

    /** Avant la 2.0, seuls deux e-mails de création existaient, sans variables. */
    private function convert_email_settings()
    {
        $old = get_option('wbbd_email_settings');
        if (!is_array($old) || isset($old['templates'])) {
            return;
        }
        $template = function ($prefix, $flag) use ($old) {
            return array_filter([
                'enabled' => isset($old[$flag]) ? (bool) $old[$flag] : null,
                'subject' => $old[$prefix . 'Subject'] ?? null,
                'body' => $old[$prefix . 'Body'] ?? null,
            ], function ($value) {
                return $value !== null && $value !== '';
            });
        };
        update_option('wbbd_email_settings', [
            'recipient' => !empty($old['useCustomEmail']) ? $old['notificationEmail'] ?? '' : '',
            'templates' => [
                'created_admin' => $template('admin', 'adminNotifications'),
                'created_user' => $template('user', 'userNotifications'),
            ],
        ]);
    }

    private function fill_page_paths()
    {
        global $wpdb;

        $tickets = $wpdb->get_results($wpdb->prepare('SELECT id, ticket_info FROM %i WHERE page_path IS NULL AND ticket_info IS NOT NULL', WBBD_TICKETS));
        foreach ($tickets as $ticket) {
            $url = json_decode($ticket->ticket_info, true)['url'] ?? '';
            if ($url) {
                $wpdb->query($wpdb->prepare(
                    'UPDATE %i SET page_path = %s, updated_at = updated_at WHERE id = %d',
                    WBBD_TICKETS,
                    WBugBoard_Tickets::page_path($url),
                    $ticket->id
                ));
            }
        }
    }

    private function insert_default_priorities()
    {
        global $wpdb;

        if (!$wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i', WBBD_PRIORITIES))) {
            $wpdb->insert(WBBD_PRIORITIES, ['name' => 'Basse', 'level' => 1]);
            $wpdb->insert(WBBD_PRIORITIES, ['name' => 'Moyenne', 'level' => 2]);
            $wpdb->insert(WBBD_PRIORITIES, ['name' => 'Haute', 'level' => 3]);
        }
    }

    /** Les anciens fichiers avaient un nom devinable (ticket_12.png) : on les renomme. */
    private function protect_legacy_files()
    {
        global $wpdb;

        $tickets = $wpdb->get_results($wpdb->prepare(
            'SELECT id, attachment_url, file_attach FROM %i WHERE attachment_url IS NOT NULL OR file_attach IS NOT NULL',
            WBBD_TICKETS
        ));

        foreach ($tickets as $ticket) {
            foreach (WBugBoard_Files::COLUMNS as $column) {
                $path = WBugBoard_Files::path($ticket->$column);
                if (!$path || strpos(basename($path), 'ticket_') !== 0) {
                    continue;
                }
                $name = WBugBoard_Files::random_name(pathinfo($path, PATHINFO_EXTENSION));
                $target = WBugBoard_Files::directory() . '/' . $name;
                if (!@rename($path, $target)) {
                    continue;
                }
                // updated_at inchangé : ce n'est pas une activité sur le ticket.
                $saved = $wpdb->query($wpdb->prepare(
                    'UPDATE %i SET %i = %s, updated_at = updated_at WHERE id = %d',
                    WBBD_TICKETS,
                    $column,
                    $name,
                    $ticket->id
                ));
                if ($saved === false) {
                    rename($target, $path);
                }
            }
        }
    }
}
