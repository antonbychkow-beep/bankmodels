<?php
if (!defined('ABSPATH')) { exit; }

/*
 * One-time setup when the theme is activated:
 * general settings (all in English), pages, the first article, and clean-up of WordPress demo content.
 * It never deletes anything you wrote yourself and it runs only once.
 */
add_action('after_switch_theme', 'pe_install');

function pe_sideload($file, $post_id, $title) {
    $src = PE_DIR . '/assets/img/' . $file;
    if (!file_exists($src)) { return 0; }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $tmp = wp_tempnam($file);
    copy($src, $tmp);
    $id = media_handle_sideload(['name' => $file, 'tmp_name' => $tmp], $post_id, $title);
    if (is_wp_error($id)) { @unlink($tmp); return 0; }
    update_post_meta($id, '_wp_attachment_image_alt', $title);
    return (int) $id;
}

function pe_make_page($title, $slug, $content = '', $excerpt = '', $desc = '') {
    $existing = get_page_by_path($slug, OBJECT, 'page');
    if ($existing) {
        // WordPress creates its own empty draft "Privacy Policy" page: fill and publish it
        if ($existing->post_status === 'draft' && $content !== '') {
            wp_update_post(['ID' => $existing->ID, 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content, 'post_excerpt' => $excerpt]);
            if ($desc) { update_post_meta($existing->ID, 'pe_seo_description', $desc); }
        }
        return $existing->ID;
    }
    $id = wp_insert_post([
        'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title,
        'post_name' => $slug, 'post_content' => $content, 'post_excerpt' => $excerpt,
    ]);
    if ($desc) { update_post_meta($id, 'pe_seo_description', $desc); }
    return $id;
}

function pe_content($file) {
    $p = PE_DIR . '/content/' . $file;
    return file_exists($p) ? file_get_contents($p) : '';
}

function pe_install() {
    if (get_option('pe_installed')) { return; }

    update_option('blogname', 'Prime Encounters');
    update_option('blogdescription', 'Elite Introductions Worldwide');
    update_option('default_comment_status', 'closed');
    update_option('default_ping_status', 'closed');
    update_option('default_pingback_flag', 0);
    update_option('comment_registration', 1);
    update_option('blog_public', 1);
    update_option('posts_per_page', 12);
    update_option('timezone_string', get_option('timezone_string') ?: 'Europe/London');
    update_option('date_format', 'j F Y');
    update_option('use_smilies', 0);

    // Remove WordPress demo content (only if untouched)
    $hello = get_post(1);
    if ($hello && $hello->post_name === 'hello-world') { wp_delete_post(1, true); }
    $sample = get_post(2);
    if ($sample && $sample->post_name === 'sample-page') { wp_delete_post(2, true); }

    // Pages
    $home     = pe_make_page('Home', 'home', function_exists('pe_default_home') ? pe_default_home() : '');
    $articles = pe_make_page('Articles', 'articles', pe_default_articles(), '', 'Stories, city guides and client experiences from Prime Encounters, the elite international introductions agency.');
    $privacy = pe_make_page('Privacy Policy', 'privacy-policy', pe_html_to_rows(pe_content('privacy-policy.html'), '__return_zero'), 'Last updated: July 2026',
        'How Prime Encounters collects, uses, stores and protects your personal information — GDPR compliant, discreet and transparent.');
    pe_make_page('Cookie Policy', 'cookie-policy', pe_html_to_rows(pe_content('cookie-policy.html'), '__return_zero'), 'Last updated: July 2026',
        'Cookie Policy of Prime Encounters: what cookies we use, why we use them and how you can manage your preferences.');
    pe_make_page('Terms of Service', 'terms-of-service', pe_html_to_rows(pe_content('terms-of-service.html'), '__return_zero'), 'Last updated: July 2026',
        'Terms of Service of Prime Encounters: booking policy, terms of engagement, payments and confidentiality.');
    update_option('wp_page_for_privacy_policy', $privacy);
    update_option('show_on_front', 'page');
    update_option('page_on_front', $home);
    update_option('page_for_posts', 0);
    update_option('pe_articles_page', $articles);

    // Articles: the first one is real, the rest are drafts waiting for text
    $list = [
        ['Luxury Without Ownership: The Lifestyle of Modern Success', 'luxury-without-ownership', 'list1.webp', true],
        ['Bachelor by Design', 'bachelor-by-design', 'list2.webp', false],
        ['Does She Love You Or Your Wallet?', 'does-she-love-you-or-your-wallet', 'list3.webp', false],
        ['Gentlemen’s Guide: Luxury Companion Tips and Advice', 'gentlemens-guide-luxury-companion-tips-and-advice', 'list4.webp', false],
        ['Elite Introductions for Busy Men', 'elite-introductions-for-busy-men', 'list5.webp', false],
        ['The Unique Advantages of Elite Travel Companions', 'the-unique-advantages-of-elite-travel-companions', 'list6.webp', false],
    ];
    foreach ($list as $i => $a) {
        if (get_page_by_path($a[1], OBJECT, 'post')) { continue; }
        $real = $a[3];
        $id = wp_insert_post([
            'post_type' => 'post',
            'post_status' => $real ? 'publish' : 'draft',
            'post_title' => $a[0],
            'post_name' => $a[1],
            'post_date' => $real ? '2026-12-15 10:00:00' : current_time('mysql'),
            'post_content' => $real ? pe_content('luxury-without-ownership.html') : '',
            'post_excerpt' => $real
                ? 'Welcome to Prime Encounters Premium Introduction Service for Upscale Daters Worldwide.'
                : 'Material reward is important, but it is even more important to have the opportunity to gain new advanced knowledge directly.',
        ]);
        if (!$id || is_wp_error($id)) { continue; }
        if ($real) {
            wp_update_post(['ID' => $id, 'post_content' => pe_html_to_rows(pe_content('luxury-without-ownership.html'), function ($src, $alt) use ($id) {
                return pe_sideload(basename($src), $id, $alt);
            })]);
        }
        $thumb = pe_sideload($a[2], $id, $a[0]);
        if ($thumb) { set_post_thumbnail($id, $thumb); }
        if ($real) {
            $cover = pe_sideload('post-hero.webp', $id, 'A couple racing jet skis along the Riviera coast');
            if ($cover) { update_post_meta($id, 'pe_cover', $cover); }
            update_post_meta($id, 'pe_seo_description', 'From rented yachts to temporary relationships: why the modern affluent lifestyle is shifting from ownership to access.');
        }
    }

    global $wp_rewrite;
    $wp_rewrite->set_permalink_structure('/%postname%/');
    $wp_rewrite->flush_rules(false);
    update_option('pe_installed', PE_VERSION);
}
