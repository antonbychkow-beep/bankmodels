<?php
if (!defined('ABSPATH')) { exit; }

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    add_post_type_support('page', 'excerpt');
    add_image_size('pe-card', 800, 1200, true);
});

/* The public site is always in British English, whatever language the dashboard uses.
   Covers the html lang attribute, Open Graph, Schema and words that plugins add, such as reading time. */
if (!is_admin()) {
    add_filter('locale', function () { return 'en_GB'; }, 99);
    add_filter('determine_locale', function ($l) { return $l === 'en_US' ? 'en_GB' : $l; }, 99);
    add_action('after_setup_theme', function () {
        // Drop translations that were loaded before the theme
        switch_to_locale('en_US');
    }, 0);
    add_filter('wpseo_locale', function () { return 'en_GB'; }, 99);
    add_filter('wpseo_schema_piece_language', function () { return 'en-GB'; }, 99);
}

/** Attributes of the html tag. Plugins add their own class here, so all classes are joined into one attribute. */
function pe_html_attributes() {
    $out = preg_replace('/\blang=(["\'])[^"\']*\1/', 'lang="en-GB"', get_language_attributes());
    $classes = ['no-js'];
    $out = preg_replace_callback('/\s*\bclass=(["\'])(.*?)\1/', function ($m) use (&$classes) {
        $classes = array_merge($classes, preg_split('/\s+/', trim($m[2])));
        return '';
    }, $out);
    echo trim($out) . ' class="' . esc_attr(implode(' ', array_unique(array_filter($classes)))) . '"';
}

/** Visitors get the theme styles inside the page, so the browser does not wait for separate CSS files.
    In the visual editor and for logged-in users they stay ordinary files. */
function pe_style($handle, $file, $deps) {
    $path = PE_DIR . '/css/' . $file; $v = filemtime($path);
    if (is_user_logged_in() || is_customize_preview()) { wp_enqueue_style($handle, PE_URI . '/css/' . $file, $deps, $v); return; }
    $key = 'pe_css_' . $file; $c = get_transient($key);
    if (!is_array($c) || ($c['v'] ?? '') !== $v . PE_URI) {
        $css = preg_replace(['#/\*.*?\*/#s', '#\s+#', '#\s*([{};])\s*#'], ['', ' ', '$1'], (string) file_get_contents($path));
        $c = ['v' => $v . PE_URI, 'css' => str_replace('../assets/', PE_URI . '/assets/', $css)];
        set_transient($key, $c, WEEK_IN_SECONDS);
    }
    wp_register_style($handle, false, $deps, null);
    wp_enqueue_style($handle);
    wp_add_inline_style($handle, $c['css']);
}

/* Styles and scripts */
add_action('wp_enqueue_scripts', function () {
    pe_style('pe-style', 'style.css', []);
    pe_style('pe-wp', 'wp.css', ['pe-style']);
    if ((is_singular() && strpos((string) get_post_field('post_content', get_queried_object_id()), '[pe_a_') !== false) || (function_exists('vc_is_page_editable') && vc_is_page_editable())) {
        pe_style('pe-blocks', 'blocks.css', ['pe-wp']);
    }
    wp_enqueue_script('pe-main', PE_URI . '/js/main.js', [], filemtime(PE_DIR . '/js/main.js'), ['in_footer' => true, 'strategy' => 'defer']);
    wp_add_inline_script('pe-main', 'window.PE=' . wp_json_encode(['ajax' => admin_url('admin-ajax.php'), 'msg' => [
        'enquiry' => [pe_setting('m_enq_top'), pe_setting('m_enq_title'), pe_setting('m_enq_text')],
        'subscribe' => [pe_setting('m_sub_top'), pe_setting('m_sub_title'), pe_setting('m_sub_text')], 'close' => pe_setting('m_close')]]) . ';', 'before');

    // The theme does not use the block editor front-end styles
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('global-styles');
    wp_dequeue_style('classic-theme-styles');
}, 20);


/* Fonts are hosted in the theme (no requests to Google): preload the two main files */
add_action('wp_head', function () {
    foreach (['montserrat-normal-400-latin', 'cormorantgaramond-normal-400-latin'] as $f) {
        echo '<link rel="preload" href="' . esc_url(PE_URI . '/assets/fonts/' . $f . '.woff2') . '" as="font" type="font/woff2" crossorigin>' . "
";
    }
}, 1);

/** Home, or any page that starts with the designed first screen: same header and text sizes as Home. */
function pe_is_hero_page() {
    return is_front_page() || (is_page() && strpos((string) get_post_field('post_content', get_queried_object_id()), '[pe_hero') !== false);
}

/* Body classes used by the stylesheet */
add_filter('body_class', function ($classes) {
    if (pe_is_hero_page()) {
        $classes[] = 'page-home';
    } elseif (pe_is_articles() || is_archive() || is_search()) {
        $classes[] = 'page-inner';
        $classes[] = 'page-articles';
    } elseif (is_singular('post')) {
        $classes[] = 'page-inner';
        $classes[] = 'page-article';
    } else {
        $classes[] = 'page-inner';
        $classes[] = 'page-legal';
    }
    return $classes;
});

/* Clean <head>: no version numbers, emoji, embeds, feeds links we do not need */
remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');
add_filter('wp_img_tag_add_auto_sizes', '__return_false');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wp_shortlink_wp_head');
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_oembed_add_discovery_links');
remove_action('wp_head', 'wp_oembed_add_host_js');
remove_action('wp_head', 'feed_links_extra', 3);
remove_action('wp_head', 'rest_output_link_wp_head');
remove_action('template_redirect', 'rest_output_link_header', 11);
add_filter('xmlrpc_enabled', '__return_false');
add_filter('the_generator', '__return_empty_string');
if (!defined('DISALLOW_FILE_EDIT')) { define('DISALLOW_FILE_EDIT', true); }

/* No comments on this site */
add_action('init', function () {
    remove_post_type_support('post', 'comments');
    remove_post_type_support('post', 'trackbacks');
    remove_post_type_support('page', 'comments');
});
add_filter('comments_open', '__return_false', 20, 2);
add_filter('pings_open', '__return_false', 20, 2);
add_action('admin_menu', function () { remove_menu_page('edit-comments.php'); });

/* Articles list: 12 per page */
add_action('pre_get_posts', function ($q) {
    if (!is_admin() && $q->is_main_query() && ($q->is_home() || $q->is_archive())) {
        $q->set('posts_per_page', 12);
    }
});

/* Post excerpts: plain text for cards */
add_filter('excerpt_more', function () { return '…'; });
add_filter('excerpt_length', function () { return 40; });

/* Helpers */
function pe_url($path = '') { return esc_url(PE_URI . '/' . ltrim($path, '/')); }
function pe_img($file) { return pe_url('assets/img/' . $file); }
function pe_articles_url() {
    $id = pe_articles_page_id();
    return $id ? get_permalink($id) : home_url('/articles/');
}
function pe_arrow() {
    return '<svg class="i-arrow" viewBox="0 0 32 10" aria-hidden="true"><path d="M0 5H31M26.6 9.2L31 5L26.6 0.8" fill="none" stroke="currentColor" stroke-width="1"/></svg>';
}

/* Card image: featured image, cropped 2:3 */
function pe_card_image($size = 'medium_large') { // not pre-cropped: the card itself shows a square
    if (has_post_thumbnail()) {
        return get_the_post_thumbnail(null, $size, ['loading' => 'lazy', 'decoding' => 'async', 'alt' => get_the_title()]);
    }
    return '<img src="' . pe_img('list1.webp') . '" alt="' . esc_attr(get_the_title()) . '" loading="lazy" width="800" height="1200">';
}

/* Square cover at the top of an article: "cover" field, else the featured image */
function pe_cover_image() {
    $id = (int) get_post_meta(get_the_ID(), 'pe_cover', true);
    if (!$id) { $id = (int) get_post_thumbnail_id(); }
    if (!$id) { return ''; }
    $img = wp_get_attachment_image($id, 'large', false, ['fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(max-width: 767px) 92vw, 600px', 'alt' => get_post_meta($id, '_wp_attachment_image_alt', true) ?: get_the_title()]);
    return pe_phone_picture($img, get_post_meta(get_the_ID(), 'pe_cover_phone', true));
}

/* Adds ids to h2 headings and returns a table of contents */
function pe_prepare_article($html) {
    $toc = [];
    $used = [];
    $html = preg_replace_callback('#<h2([^>]*)>(.*?)</h2>#is', function ($m) use (&$toc, &$used) {
        $text = trim(wp_strip_all_tags($m[2]));
        if (preg_match('/\sid="([^"]+)"/', $m[1], $idm)) {
            $id = $idm[1];
            $attrs = $m[1];
        } else {
            $id = sanitize_title($text) ?: 'section';
            $base = $id; $n = 2;
            while (isset($used[$id])) { $id = $base . '-' . $n++; }
            $attrs = $m[1] . ' id="' . esc_attr($id) . '"';
        }
        $used[$id] = true;
        $toc[] = [$id, $text];
        return '<h2' . $attrs . '>' . $m[2] . '</h2>';
    }, $html);
    return ['toc' => $toc, 'html' => $html];
}

/* Images inside imported article text point to the theme folder */
add_filter('the_content', function ($c) { return str_replace('@@THEME@@', PE_URI, $c); }, 9);

/* Do not reveal login names: no /?author=1 redirect, no public user list in the REST API */
add_filter('redirect_canonical', function ($redirect, $requested) {
    if (isset($_GET['author']) || preg_match('#/author/#', $requested)) { return false; }
    return $redirect;
}, 10, 2);
add_action('parse_request', function ($wp) {
    if (isset($_GET['author']) && !is_user_logged_in()) { wp_safe_redirect(home_url('/'), 301); exit; }
});
add_filter('rest_endpoints', function ($endpoints) {
    if (!is_user_logged_in()) {
        foreach (array_keys($endpoints) as $route) {
            if (strpos($route, '/wp/v2/users') === 0) { unset($endpoints[$route]); }
        }
    }
    return $endpoints;
});
