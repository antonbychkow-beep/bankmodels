<?php
if (!defined('ABSPATH')) { exit; }

const PE_BRAND = 'Prime Encounters';

/* ---------- SEO plugins ----------
 * When Yoast SEO (or another SEO plugin) is active, it is in charge of titles, descriptions, social tags,
 * canonical links and structured data. The theme keeps only what those plugins do not add: icons and the FAQ data. */
function pe_seo_plugin() {
    return defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION') || defined('THE_SEO_FRAMEWORK_VERSION');
}
/* First run with Yoast: the titles and descriptions already written for the site are copied into its fields */
add_action('admin_init', function () {
    if (!defined('WPSEO_VERSION') || get_option('pe_yoast_copied')) { return; }
    update_option('pe_yoast_copied', 1);
    $front = (int) get_option('page_on_front');
    foreach (get_posts(['post_type' => ['page', 'post'], 'post_status' => 'any', 'numberposts' => -1]) as $p) {
        $t = $p->ID === $front ? pe_setting('home_title') : get_post_meta($p->ID, 'pe_seo_title', true);
        $d = $p->ID === $front ? pe_setting('home_desc') : get_post_meta($p->ID, 'pe_seo_description', true);
        if (!$t && $p->ID === pe_articles_page_id()) { $t = 'Articles — ' . PE_BRAND . ' Journal'; }
        if ($t && !get_post_meta($p->ID, '_yoast_wpseo_title', true)) { update_post_meta($p->ID, '_yoast_wpseo_title', wp_slash($t)); }
        if ($d && !get_post_meta($p->ID, '_yoast_wpseo_metadesc', true)) { update_post_meta($p->ID, '_yoast_wpseo_metadesc', wp_slash($d)); }
    }
});
/* Yoast caches its data: make sure the copied texts are used straight away */
foreach (['wpseo_title' => '_yoast_wpseo_title', 'wpseo_metadesc' => '_yoast_wpseo_metadesc'] as $pe_f => $pe_k) {
    add_filter($pe_f, function ($v) use ($pe_k) {
        $m = is_singular() ? get_post_meta(get_queried_object_id(), $pe_k, true) : '';
        return ($m && strpos($m, '%%') === false) ? $m : $v;
    });
}
/* Texts typed in WPBakery's own SEO window win over the theme's fields */
function pe_wpb_seo($key) {
    if (!is_singular() || !defined('WPB_VC_VERSION')) { return ''; }
    $m = json_decode((string) get_post_meta(get_queried_object_id(), '_wpb_post_custom_seo_settings', true), true);
    return is_array($m) ? trim((string) ($m[$key] ?? '')) : '';
}

/* ---------- Meta box: SEO fields (pages and posts) + article cover ---------- */
add_action('add_meta_boxes', function () {
    foreach (['post', 'page'] as $type) {
        if (pe_seo_plugin() && $type === 'page') { continue; }
        add_meta_box('pe_seo', pe_seo_plugin() ? 'Article cover' : 'Search engine (SEO)', 'pe_seo_box', $type, 'normal', 'high');
    }
});
function pe_seo_box($post) {
    wp_nonce_field('pe_seo_save', 'pe_seo_nonce');
    $title = get_post_meta($post->ID, 'pe_seo_title', true);
    $desc  = get_post_meta($post->ID, 'pe_seo_description', true);
    if (!pe_seo_plugin()) {
    echo '<p><label><strong>Title for search results</strong><br><input type="text" class="large-text" name="pe_seo_title" value="' . esc_attr($title) . '" placeholder="Leave empty to use the page title + ' . esc_attr(PE_BRAND) . '"></label></p>';
    echo '<p><label><strong>Description for search results</strong><br><textarea class="large-text" rows="3" name="pe_seo_description" placeholder="Up to about 160 characters">' . esc_textarea($desc) . '</textarea></label></p>';
    }
    if ($post->post_type === 'post') {
        $cover = (int) get_post_meta($post->ID, 'pe_cover', true);
        echo '<p><strong>Square cover image at the top of the article</strong> (optional; the featured image is used if empty)</p>';
        pe_media_field('pe_cover', $cover, '1200 × 1200 px');
        echo '<p><strong>Cover image for phones</strong> (optional; the same cover is used if empty)</p>';
        pe_media_field('pe_cover_phone', (int) get_post_meta($post->ID, 'pe_cover_phone', true), '1000 × 1000 px or taller');
    }
}
add_action('save_post', function ($post_id) {
    if (!isset($_POST['pe_seo_nonce']) || !wp_verify_nonce($_POST['pe_seo_nonce'], 'pe_seo_save')) { return; }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) { return; }
    if (!current_user_can('edit_post', $post_id)) { return; }
    if (isset($_POST['pe_seo_title'])) { update_post_meta($post_id, 'pe_seo_title', sanitize_text_field(wp_unslash($_POST['pe_seo_title']))); }
    if (isset($_POST['pe_seo_description'])) { update_post_meta($post_id, 'pe_seo_description', sanitize_textarea_field(wp_unslash($_POST['pe_seo_description']))); }
    if (isset($_POST['pe_cover_phone'])) { update_post_meta($post_id, 'pe_cover_phone', absint($_POST['pe_cover_phone'])); }
    if (isset($_POST['pe_cover'])) { update_post_meta($post_id, 'pe_cover', absint($_POST['pe_cover'])); }
});

/* ---------- Titles ---------- */
add_filter('pre_get_document_title', function ($t) {
    if (pe_seo_plugin() || pe_wpb_seo('title')) { return $t; }
    if (is_front_page()) { return esc_html(pe_setting('home_title')); }
    if (pe_is_articles()) {
        $id = pe_articles_page_id();
        $custom = $id ? get_post_meta($id, 'pe_seo_title', true) : '';
        return esc_html($custom ?: 'Articles — ' . PE_BRAND . ' Journal');
    }
    if (is_singular()) {
        $custom = get_post_meta(get_the_ID(), 'pe_seo_title', true);
        if ($custom) { return esc_html($custom); }
        $t = html_entity_decode(get_the_title(), ENT_QUOTES, 'UTF-8');
        $full = $t . ' — ' . PE_BRAND;
        return esc_html(mb_strlen($full) > 62 ? $t : $full);   // keep the title within what Google shows
    }
    if (is_404()) { return 'Page not found — ' . PE_BRAND; }
    return $t;
}, 20);

function pe_description() {
    if (is_front_page()) { return pe_setting('home_desc'); }
    if (pe_is_articles()) {
        $id = pe_articles_page_id();
        $d = $id ? get_post_meta($id, 'pe_seo_description', true) : '';
        return $d ?: 'Stories, city guides and client experiences from Prime Encounters, the elite international introductions agency.';
    }
    if (is_singular()) {
        $d = get_post_meta(get_the_ID(), 'pe_seo_description', true);
        if ($d) { return $d; }
        $e = has_excerpt() ? get_the_excerpt() : preg_replace('/\[\/?[a-z_]+[^\]]*\]/', ' ', get_the_content());
        return wp_trim_words(wp_strip_all_tags($e), 28, '…');
    }
    return '';
}

function pe_og_image() {
    if (is_singular() && has_post_thumbnail()) {
        $u = get_the_post_thumbnail_url(null, 'large');
        if ($u) { return $u; }
    }
    $id = (int) pe_setting('og_image');
    if ($id && ($u = wp_get_attachment_image_url($id, 'full'))) { return $u; }
    return PE_URI . '/assets/img/hero.jpg';
}

function pe_canonical() {
    if (is_front_page()) { return home_url('/'); }
    if (is_home()) { return pe_articles_url(); }
    if (is_singular()) { return get_permalink(); }
    return '';
}

/* ---------- <head> output ---------- */
add_action('wp_head', function () {
    $icons = PE_URI . '/assets/icons/';
    echo '<meta name="theme-color" content="#1b1a18">' . "\n";
    echo '<link rel="icon" href="' . esc_url($icons . 'favicon.ico') . '" sizes="any">' . "\n";
    echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url($icons . 'favicon-32.png') . '">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url($icons . 'apple-touch-icon.png') . '">' . "\n";
    echo '<link rel="manifest" href="' . esc_url($icons . 'site.webmanifest') . '">' . "\n";

    if (is_404() || is_search()) { return; }
    if (pe_seo_plugin()) {
        if ((is_front_page() || is_singular()) && pe_faq_items()) {
            echo '<script type="application/ld+json">' . wp_json_encode(pe_faq_node(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
        }
        return;
    }
    $title = html_entity_decode(wp_get_document_title(), ENT_QUOTES, 'UTF-8');
    $desc  = pe_description();
    $img   = pe_og_image();
    $url   = pe_canonical();

    if ($desc && !pe_wpb_seo('description')) { echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n"; }
    if ($url && !is_singular()) { echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n"; }
    echo '<meta property="og:type" content="' . (is_singular('post') ? 'article' : 'website') . '">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr(PE_BRAND) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    if ($desc) { echo '<meta property="og:description" content="' . esc_attr($desc) . '">' . "\n"; }
    if ($url) { echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n"; }
    echo '<meta property="og:image" content="' . esc_url($img) . '">' . "\n";
    echo '<meta property="og:image:alt" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta property="og:locale" content="en_GB">' . "\n";
    if (is_singular('post')) {
        echo '<meta property="article:published_time" content="' . esc_attr(get_the_date('c')) . '">' . "\n";
        echo '<meta property="article:modified_time" content="' . esc_attr(get_the_modified_date('c')) . '">' . "\n";
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($title) . '">' . "\n";
    if ($desc) { echo '<meta name="twitter:description" content="' . esc_attr($desc) . '">' . "\n"; }
    echo '<meta name="twitter:image" content="' . esc_url($img) . '">' . "\n";

    foreach (pe_jsonld() as $node) {
        echo '<script type="application/ld+json">' . wp_json_encode($node, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
    }
}, 5);

/* ---------- Structured data ---------- */
function pe_org_node() {
    $s = pe_settings();
    return [
        '@type' => 'Organization',
        '@id' => home_url('/#organization'),
        'name' => PE_BRAND,
        'alternateName' => 'Premium Introductions Worldwide',
        'description' => 'The elite international introductions agency.',
        'url' => home_url('/'),
        'logo' => PE_URI . '/assets/img/logo-mark.png',
        'email' => $s['email'],
        'sameAs' => array_values(array_filter([$s['x'], $s['mastodon'], $s['pinterest'], $s['substack']])),
    ];
}
function pe_breadcrumb($items) {
    $list = [];
    foreach ($items as $i => $it) {
        $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $it[0], 'item' => $it[1]];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
}
function pe_faq_node() {
    $q = [];
    foreach (pe_faq_items() as $f) {
        $q[] = ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]];
    }
    return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $q];
}
function pe_jsonld() {
    $out = [];
    if (is_front_page()) {
        $out[] = ['@context' => 'https://schema.org'] + pe_org_node();
        $out[] = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => PE_BRAND, 'url' => home_url('/'), 'inLanguage' => 'en-GB'];
        $out[] = pe_faq_node();
    } elseif (pe_is_articles()) {
        $out[] = ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Articles', 'url' => pe_articles_url()];
        $out[] = pe_breadcrumb([['Home Page', home_url('/')], ['Articles', pe_articles_url()]]);
    } elseif (is_singular('post')) {
        $img = pe_og_image();
        $out[] = [
            '@context' => 'https://schema.org', '@type' => 'Article',
            'headline' => get_the_title(),
            'description' => pe_description(),
            'image' => $img,
            'datePublished' => get_the_date('c'),
            'dateModified' => get_the_modified_date('c'),
            'author' => ['@type' => 'Organization', 'name' => PE_BRAND],
            'publisher' => ['@type' => 'Organization', 'name' => PE_BRAND, 'logo' => ['@type' => 'ImageObject', 'url' => PE_URI . '/assets/img/logo-mark.png']],
            'mainEntityOfPage' => get_permalink(),
        ];
        $out[] = pe_breadcrumb([['Home Page', home_url('/')], [get_the_title(), get_permalink()]]);
        if (pe_faq_items()) { $out[] = pe_faq_node(); }
    } elseif (is_page()) {
        $out[] = ['@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => get_the_title(), 'url' => get_permalink()];
        $out[] = pe_breadcrumb([['Home Page', home_url('/')], [get_the_title(), get_permalink()]]);
    }
    return $out;
}

/* Yoast stores its 404 and search titles in the language it was installed in; these are always in English */
foreach (['wpseo_title', 'wpseo_opengraph_title'] as $pe_f) {
    add_filter($pe_f, function ($title) {
        if (is_404()) { return 'Page not found — ' . PE_BRAND; }
        if (is_search()) { return 'Search — ' . PE_BRAND; }
        return $title;
    }, 99);
}

/* The home page never has nofollow. On all other pages the choice made in Yoast is kept. */
add_filter('wpseo_robots_array', function ($robots) {
    if (is_front_page() && is_array($robots) && ($robots['follow'] ?? '') === 'nofollow') { $robots['follow'] = 'follow'; }
    return $robots;
}, 99);

/* ---------- Yoast: articles are signed by the agency, never by the WordPress account (its name is the login) ---------- */
add_filter('wpseo_schema_needs_author', '__return_false');
add_filter('wpseo_schema_article', function ($data) {
    $data['author'] = ['@type' => 'Organization', '@id' => home_url('/#organization'), 'name' => PE_BRAND];
    return $data;
});
add_filter('wpseo_meta_author', function () { return PE_BRAND; });
add_filter('wpseo_enhanced_slack_data', function ($data) {
    unset($data[__('Written by', 'wordpress-seo')]);
    return $data;
});

/* ---------- robots + sitemap ---------- */
add_filter('wp_sitemaps_add_provider', function ($provider, $name) {
    return in_array($name, ['users', 'taxonomies'], true) ? false : $provider; // no author or category pages in the sitemap
}, 10, 2);
add_filter('wp_robots', function ($robots) {
    if (is_404() || is_search()) { $robots['noindex'] = true; }
    return $robots;
});
/* Author archives lead nowhere on this site */
add_action('template_redirect', function () {
    if (is_author() || is_date()) { wp_safe_redirect(home_url('/'), 301); exit; }
});

/* Image alt text fallback for post thumbnails */
add_filter('wp_get_attachment_image_attributes', function ($attr, $att) {
    if (empty($attr['alt'])) { $attr['alt'] = get_the_title($att->post_parent ?: $att->ID); }
    return $attr;
}, 10, 2);

/* Attachment pages are thin content: send visitors to the article, or home */
add_action('template_redirect', function () {
    if (is_attachment()) {
        $parent = wp_get_post_parent_id(get_the_ID());
        wp_safe_redirect($parent ? get_permalink($parent) : home_url('/'), 301);
        exit;
    }
});
