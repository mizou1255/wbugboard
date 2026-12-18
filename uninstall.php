<?php
/**
 * Suppression du plugin : les données ne sont effacées que si l'option
 * « Supprimer toutes les données à la désinstallation » est cochée.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// La version gratuite et PRO partagent les mêmes données : rien n'est effacé tant que l'autre est installée.
$wbbd_other = 'wbugboard-pro/wbugboard-pro.php';
if (file_exists(WP_PLUGIN_DIR . '/' . $wbbd_other)) {
    return;
}

$wbbd_settings = get_option('wbbd_general_settings', []);
if (empty($wbbd_settings['deleteDataOnUninstall'])) {
    return;
}

global $wpdb;

foreach (['wbbd_tickets', 'wbbd_ticket_comments', 'wbbd_priorities', 'wbbd_events', 'wbbd_invites', 'wbbd_time'] as $wbbd_table) {
    $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . $wbbd_table));
}

foreach (['wbbd_general_settings', 'wbbd_email_settings', 'wbbd_allowed_roles', 'wbbd_team_users', 'wbbd_webhook', 'wbbd_billing', 'wbbd_github', 'wbbd_license', 'wbbd_db_version'] as $wbbd_option) {
    delete_option($wbbd_option);
}

remove_role('wbbd_developer');

require_once ABSPATH . 'wp-admin/includes/file.php';
if (WP_Filesystem()) {
    global $wp_filesystem;
    $wbbd_uploads = wp_upload_dir(null, false)['basedir'];
    foreach (['/wbugboard', '/wbbd-uploads', '/wpit-uploads'] as $wbbd_folder) {
        if ($wp_filesystem->is_dir($wbbd_uploads . $wbbd_folder)) {
            $wp_filesystem->delete($wbbd_uploads . $wbbd_folder, true);
        }
    }
}
