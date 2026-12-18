<?php

namespace WBugBoard\Includes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Stockage et distribution des captures et pièces jointes.
 *
 * Les fichiers ont un nom aléatoire et ne sont jamais exposés par leur URL
 * directe : ils passent par admin-ajax.php, qui contrôle les droits.
 */
class WBugBoard_Files
{
    const COLUMNS = ['screenshot' => 'attachment_url', 'attachment' => 'file_attach'];

    const THUMBNAIL_WIDTH = 720;

    /** Dossier actuel, puis ceux des anciennes versions. */
    const FOLDERS = ['wbugboard', 'wbbd-uploads', 'wpit-uploads'];

    const IMAGE_MIMES = ['png' => 'image/png', 'jpg|jpeg' => 'image/jpeg'];

    const ATTACHMENT_MIMES = [
        'png' => 'image/png',
        'jpg|jpeg' => 'image/jpeg',
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    public function __construct()
    {
        add_action('wp_ajax_wbbd_file', [$this, 'serve']);
        add_action('wp_ajax_nopriv_wbbd_file', [$this, 'serve']);
    }

    public static function directory()
    {
        return wp_upload_dir(null, false)['basedir'] . '/wbugboard';
    }

    /** Crée le dossier et bloque l'accès direct (Apache ; sous nginx, seul le nom aléatoire protège). */
    public static function prepare_directory()
    {
        $dir = self::directory();
        wp_mkdir_p($dir);
        if (!file_exists($dir . '/.htaccess')) {
            file_put_contents(
                $dir . '/.htaccess',
                "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n"
            );
        }
        if (!file_exists($dir . '/index.php')) {
            file_put_contents($dir . '/index.php', "<?php\n// Silence is golden.\n");
        }

        return $dir;
    }

    public static function random_name($extension)
    {
        return bin2hex(random_bytes(16)) . '.' . strtolower($extension);
    }

    /**
     * @return string|\WP_Error Nom du fichier enregistré.
     */
    public static function store($file, $mimes)
    {
        if (!is_array($file) || !isset($file['name'], $file['tmp_name']) || !is_string($file['name'])) {
            return new \WP_Error('wbbd_upload', __('Invalid data.', 'wbugboard'), ['status' => 400]);
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';

        $type = wp_check_filetype($file['name'], $mimes);
        if (!$type['ext']) {
            return new \WP_Error('wbbd_upload', __('This file type is not allowed.', 'wbugboard'), ['status' => 400]);
        }

        self::prepare_directory();
        $file['name'] = self::random_name($type['ext']);

        add_filter('upload_dir', [self::class, 'filter_upload_dir']);
        $upload = wp_handle_upload($file, ['test_form' => false, 'mimes' => $mimes]);
        remove_filter('upload_dir', [self::class, 'filter_upload_dir']);

        if (isset($upload['error'])) {
            return new \WP_Error('wbbd_upload', __('File upload failed:', 'wbugboard') . ' ' . $upload['error'], ['status' => 400]);
        }

        return basename($upload['file']);
    }

    public static function filter_upload_dir($dirs)
    {
        $dirs['subdir'] = '/wbugboard';
        $dirs['path'] = $dirs['basedir'] . '/wbugboard';
        $dirs['url'] = $dirs['baseurl'] . '/wbugboard';

        return $dirs;
    }

    /** Chemin d'un fichier à partir de la valeur en base (nom, ou URL des anciennes versions). */
    public static function path($stored)
    {
        $name = $stored ? basename((string) wp_parse_url($stored, PHP_URL_PATH)) : '';
        if ($name === '' || $name[0] === '.') {
            return null;
        }
        $uploads = wp_upload_dir(null, false)['basedir'];
        foreach (self::FOLDERS as $folder) {
            if (is_file("$uploads/$folder/$name")) {
                return "$uploads/$folder/$name";
            }
        }

        return null;
    }

    public static function url($ticket_id, $kind, $stored)
    {
        if (!$stored) {
            return null;
        }

        return add_query_arg(
            ['action' => 'wbbd_file', 'ticket_id' => (int) $ticket_id, 'kind' => $kind],
            admin_url('admin-ajax.php')
        );
    }

    public static function delete($stored)
    {
        $path = self::path($stored);
        if ($path) {
            wp_delete_file($path);
            wp_delete_file(self::thumbnail_name($path));
        }
    }

    private static function thumbnail_name($path)
    {
        return self::directory() . '/thumb-' . pathinfo($path, PATHINFO_FILENAME) . '.jpg';
    }

    /** Miniature créée au premier affichage ; à défaut, l'image d'origine. */
    private static function thumbnail($path)
    {
        $thumbnail = self::thumbnail_name($path);
        if (is_file($thumbnail)) {
            return $thumbnail;
        }
        $editor = wp_get_image_editor($path);
        if (is_wp_error($editor) || is_wp_error($editor->resize(self::THUMBNAIL_WIDTH, null))) {
            return $path;
        }
        self::prepare_directory();
        $saved = $editor->save($thumbnail, 'image/jpeg');

        return is_wp_error($saved) ? $path : $saved['path'];
    }

    public function serve()
    {
        $kind = isset($_GET['kind']) ? sanitize_key($_GET['kind']) : '';
        $ticket = WBugBoard_Tickets::find(isset($_GET['ticket_id']) ? absint($_GET['ticket_id']) : 0);
        $is_thumbnail = $kind === 'thumbnail';
        $column = self::COLUMNS[$is_thumbnail ? 'screenshot' : $kind] ?? null;
        $allowed = WBugBoard_Access::can_view($ticket);
        if (!$column || !$allowed) {
            wp_die(
                esc_html__('You do not have access to this file.', 'wbugboard'),
                '',
                ['response' => is_user_logged_in() ? 403 : 401]
            );
        }

        $path = self::path($ticket->$column);
        if (!$path) {
            wp_die(esc_html__('File not found.', 'wbugboard'), '', ['response' => 404]);
        }

        if ($is_thumbnail) {
            $path = self::thumbnail($path);
        }

        $type = wp_check_filetype($path, self::ATTACHMENT_MIMES)['type'];
        $inline = in_array($type, self::IMAGE_MIMES, true);

        while (ob_get_level()) {
            ob_end_clean();
        }
        if ($is_thumbnail) {
            header('Cache-Control: private, max-age=86400');
        } else {
            nocache_headers();
        }
        header('Content-Type: ' . ($type ?: 'application/octet-stream'));
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($path));
        header(sprintf(
            'Content-Disposition: %s; filename="ticket-%d-%s.%s"',
            $inline ? 'inline' : 'attachment',
            $ticket->id,
            $kind,
            pathinfo($path, PATHINFO_EXTENSION)
        ));
        readfile($path);
        exit;
    }
}
