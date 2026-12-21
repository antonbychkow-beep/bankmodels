<?php
if (!defined('ABSPATH')) { exit; }

const PE_BRAND = 'Prime Encounters';

/* ---------- Meta box: SEO fields (pages and posts) + article cover ---------- */
add_action('add_meta_boxes', function () {
    foreach (['post', 'page'] as $type) {
        add_meta_box('pe_seo', 'Search engine (SEO)', 'pe_seo_box', $type, 'normal', 'high');
    }
});
function pe_seo_box($post) {
    wp_nonce_field('pe_seo_save', 'pe_seo_nonce');
    $title = get_post_meta($post->ID, 'pe_seo_title', true);
    $desc  = get_post_meta($post->ID, 'pe_seo_description', true);
    echo '<p><label><strong>Title for search results</strong><br><input type="text" class="large-text" name="pe_seo_title" value="' . esc_attr($title) . '" placeholder="Leave empty to use the page title + ' . esc_attr(PE_BRAND) . '"></label></p>';
    echo '<p><label><strong>Description for search results</strong><br><textarea class="large-text" rows="3" name="pe_seo_description" placeholder="Up to about 160 characters">' . esc_textarea($desc) . '</textarea></label></p>';
    if ($post->post_type === 'post') {
        $cover = (int) get_post_meta($post->ID, 'pe_cover', true);
        echo '<hr><p><strong>Square cover image at the top of the article</strong> (optional; the featured image is used if empty)</p>';
        pe_media_field('pe_cover', $cover, '1200 × 1200 px');
    }
}
add_action('save_post', function ($post_id) {
    if (!isset($_POST['pe_seo_nonce']) || !wp_verify_nonce($_POST['pe_seo_nonce'], 'pe_seo_save')) { return; }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) { return; }
    if (!current_user_can('edit_post', $post_id)) { return; }
    update_post_meta($post_id, 'pe_seo_title', sanitize_text_field($_POST['pe_seo_title'] ?? ''));
    update_post_meta($post_id, 'pe_seo_description', sanitize_textarea_field($_POST['pe_seo_description'] ?? ''));
    if (isset($_POST['pe_cover'])) { update_post_meta($post_id, 'pe_cover', absint($_POST['pe_cover'])); }
});

/* ---------- Titles ---------- */
add_filter('pre_get_document_title', function ($t) {
    if (is_front_page()) { return esc_html(pe_setting('home_title')); }
    if (is_home()) {
        $id = (int) get_option('page_for_posts');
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
    if (is_home()) {
        $id = (int) get_option('page_for_posts');
        $d = $id ? get_post_meta($id, 'pe_seo_description', true) : '';
        return $d ?: 'Stories, city guides and client experiences from Prime Encounters, the elite international introductions agency.';
    }
    if (is_singular()) {
        $d = get_post_meta(get_the_ID(), 'pe_seo_description', true);
        if ($d) { return $d; }
        $e = get_the_excerpt();
        return wp_trim_words(wp_strip_all_tags($e ?: get_the_content()), 28, '…');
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
    $title = html_entity_decode(wp_get_document_title(), ENT_QUOTES, 'UTF-8');
    $desc  = pe_description();
    $img   = pe_og_image();
    $url   = pe_canonical();

    if ($desc) { echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n"; }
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
    } elseif (is_home()) {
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
        $out[] = pe_faq_node();
    } elseif (is_page()) {
        $out[] = ['@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => get_the_title(), 'url' => get_permalink()];
        $out[] = pe_breadcrumb([['Home Page', home_url('/')], [get_the_title(), get_permalink()]]);
    }
    return $out;
}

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
