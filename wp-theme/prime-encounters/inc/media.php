<?php
/** The photos of the theme as ordinary files in Media, so they can be replaced and removed in the editor. */
if (!defined('ABSPATH')) { exit; }

/** file of the theme => title in Media */
function pe_media_files() {
    return [
        'travel1' => 'Home photo slider 1', 'travel2' => 'Home photo slider 2', 'travel3' => 'Home photo slider 3', 'port1' => 'Home collage large photo',
        'port2' => 'Home collage private photo 1', 'port3' => 'Home collage private photo 2', 'intro' => 'Home intro photo',
        'contact' => 'Home contact form photo', 'faq' => 'Home FAQ photo',
        'hero-1-m' => 'First screen 1 for phones', 'hero-2-m' => 'First screen 2 for phones', 'hero-3-m' => 'First screen 3 for phones',
        'hero-1' => 'First screen 1 for computers', 'hero-2' => 'First screen 2 for computers', 'hero-3' => 'First screen 3 for computers',
    ];
}

/** Copies the photos to Media once, a few at a time. Every file is tried once: a photo deleted in Media does not come back. */
function pe_media_import() {
    $done = (array) get_option('pe_media', []);
    $left = array_diff_key(pe_media_files(), $done);
    if (!$left || get_transient('pe_media_lock')) { return; }
    set_transient('pe_media_lock', 1, 120);
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $start = microtime(true);
    foreach ($left as $file => $title) {
        $done[$file] = 0;
        update_option('pe_media', $done);
        $src = PE_DIR . '/assets/img/' . $file . '.webp';
        $up = is_readable($src) ? wp_upload_bits(sanitize_title($title) . '.webp', null, file_get_contents($src)) : ['error' => 'no file'];
        if (empty($up['error'])) {
            $id = wp_insert_attachment(['post_title' => $title, 'post_mime_type' => 'image/webp', 'post_status' => 'inherit'], $up['file']);
            if ($id && !is_wp_error($id)) {
                $done[$file] = (int) $id;
                update_option('pe_media', $done);
                wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $up['file']));
            }
        }
        if (microtime(true) - $start > 5) { break; }
    }
    delete_transient('pe_media_lock');
    if (array_diff_key(pe_media_files(), $done)) { wp_schedule_single_event(time() + 30, 'pe_media_import'); }
}
add_action('pe_media_import', 'pe_media_import');
add_action('init', function () {
    if (count((array) get_option('pe_media', [])) < count(pe_media_files()) && !wp_next_scheduled('pe_media_import')) {
        wp_schedule_single_event(time(), 'pe_media_import');
    }
});

/** Media id of a theme photo (0 = not there). Needed only on editing screens. */
function pe_media_id($file) {
    if (!is_admin()) { return 0; }
    $id = (int) (((array) get_option('pe_media', []))[$file] ?? 0);
    return $id && get_post_type($id) === 'attachment' ? $id : 0;
}
/** Start value of a photo field: the photo that is on the site now. */
function pe_media_std($file) {
    $id = pe_media_id($file);
    return $id ? ['value' => (string) $id, 'std' => (string) $id] : [];
}
/** Start value of a photo list. $rows: [[file, phone file or '', alt], ...] */
function pe_media_rows($rows) {
    $o = [];
    foreach ($rows as $r) {
        if (!($d = pe_media_id($r[0]))) { return ''; }
        $o[] = ['desktop' => (string) $d, 'mobile' => $r[1] && ($m = pe_media_id($r[1])) ? (string) $m : '', 'alt' => $r[2]];
    }
    return rawurlencode(wp_json_encode($o));
}
