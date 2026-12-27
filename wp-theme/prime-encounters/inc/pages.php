<?php
if (!defined('ABSPATH')) { exit; }

/*
 * Pages and articles made of WPBakery rows: page heading, list of articles, table of contents,
 * layout of inner pages, and the editing screen (classic screen + WPBakery Backend Editor,
 * so that SEO plugins such as Yoast show their box under the builder).
 */

/* ---------------- Editing screen ---------------- */

/* Pages and posts always open in the classic screen */
add_filter('use_block_editor_for_post_type', function ($use, $type) {
    return in_array($type, ['page', 'post'], true) && defined('WPB_VC_VERSION') ? false : $use;
}, 100, 2);

/* ... with the Backend Editor already open (new pages, and pages made of rows) */
add_filter('wpb_vc_js_status_filter', function ($status) {
    global $post;
    if (!$post instanceof WP_Post || !in_array($post->post_type, ['page', 'post'], true) || isset($_GET['classic-editor'])) { return $status; }
    return (trim($post->post_content) === '' || strpos($post->post_content, '[vc_row') !== false) ? 'true' : $status;
}, 20);

/* ---------------- Articles page ---------------- */

/* The page that holds the "Articles list" element */
add_action('save_post_page', function ($id, $post) {
    if ($post->post_status === 'publish' && strpos($post->post_content, '[pe_articles_grid') !== false) {
        update_option('pe_articles_page', $id);
    }
}, 10, 2);
function pe_articles_page_id() {
    $id = (int) get_option('page_for_posts');
    if ($id) { return $id; }
    $id = (int) get_option('pe_articles_page');
    if ($id && get_post_status($id) === 'publish') { return $id; }
    $p = get_page_by_path('articles', OBJECT, 'page');
    return $p ? (int) $p->ID : 0;
}
function pe_is_articles() {
    return is_home() || (is_page() && (int) get_queried_object_id() === pe_articles_page_id());
}
/* /articles/page/2/ is its own page for search engines */
add_filter('get_canonical_url', function ($url, $post) {
    $n = (int) get_query_var('paged');
    return ($n > 1 && (int) $post->ID === pe_articles_page_id()) ? trailingslashit($url) . 'page/' . $n . '/' : $url;
}, 10, 2);

/* ---------------- Elements ---------------- */

add_shortcode('pe_page_head', function ($atts) {
    $a = shortcode_atts(['title' => '', 'text' => ''], $atts, 'pe_page_head');
    $title = trim($a['title']) !== '' ? pe_t($a['title']) : esc_html(get_the_title(get_queried_object_id() ?: get_the_ID()));
    return '<div class="container pe-full"><nav class="crumbs" aria-label="Breadcrumb"><a href="' . esc_url(home_url('/')) . '">Home Page</a>'
        . '<span class="crumbs__sep" aria-hidden="true"></span><span>' . str_replace('<br>', ' ', $title) . '</span></nav>'
        . '<header class="list-hero"><h1 class="h-display h-display--xl intro-anim" style="--i:1">' . $title . '</h1>'
        . (trim($a['text']) !== '' ? '<p class="body-text intro-anim" style="--i:3">' . pe_text($a['text'], true) . '</p>' : '') . '</header></div>';
});

add_shortcode('pe_articles_grid', function ($atts) {
    $a = shortcode_atts(['count' => '12', 'link' => 'Explore More', 'empty' => 'New articles are coming soon.'], $atts, 'pe_articles_grid');
    $page = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
    $q = new WP_Query(['post_type' => 'post', 'post_status' => 'publish', 'ignore_sticky_posts' => true,
        'posts_per_page' => max(1, min(48, (int) $a['count'])), 'paged' => $page]);
    $o = '<div class="container pe-full"><div class="grid">';
    $d = 0;
    while ($q->have_posts()) {
        $q->the_post();
        $url = esc_url(get_permalink());
        $o .= '<article class="art-card art-card--list" data-reveal style="--d:' . esc_attr(number_format(($d % 3) * 0.1, 1)) . 's">'
            . '<a class="art-card__img" href="' . $url . '">' . pe_card_image() . '</a>'
            . '<h3 class="art-card__title"><a href="' . $url . '">' . get_the_title() . '</a></h3>'
            . '<p class="art-card__excerpt">' . esc_html(get_the_excerpt()) . '</p>'
            . '<a class="link" href="' . $url . '"><span>' . esc_html($a['link']) . '</span>' . pe_arrow() . '</a></article>';
        $d++;
    }
    if (!$d) { $o .= '<p class="empty-note">' . esc_html($a['empty']) . '</p>'; }
    $o .= '</div>';
    $links = paginate_links(['total' => $q->max_num_pages, 'current' => $page, 'mid_size' => 1, 'prev_text' => '‹', 'next_text' => '›']);
    if ($links) { $o .= '<nav class="navigation pagination" aria-label="Articles"><div class="nav-links">' . $links . '</div></nav>'; }
    wp_reset_postdata();
    return $o . '</div>';
});

/* Filled in by pe_prepare_text(), when all the headings are known */
add_shortcode('pe_toc', function ($atts) {
    $a = shortcode_atts(['title' => 'Contents'], $atts, 'pe_toc');
    return '<!--pe-toc:' . esc_html(str_replace('--', '', $a['title'])) . '-->';
});

add_action('vc_before_init', function () {
    if (!function_exists('vc_map')) { return; }
    $base = ['category' => 'Prime Encounters', 'show_settings_on_create' => false];
    $text = function ($name, $heading, $std, $desc = '', $type = 'textfield') {
        return ['type' => $type, 'heading' => $heading, 'param_name' => $name, 'value' => $std, 'std' => $std, 'description' => $desc, 'admin_label' => true];
    };
    vc_map($base + ['name' => 'Page heading', 'base' => 'pe_page_head', 'icon' => 'icon-wpb-ui-custom_heading',
        'description' => 'Breadcrumbs, H1 and a short text at the top of a page.',
        'params' => [$text('title', 'Heading (H1)', '', 'Leave empty to use the page title.'), $text('text', 'Text under the heading', '', '', 'textarea')]]);
    vc_map($base + ['name' => 'Articles list', 'base' => 'pe_articles_grid', 'icon' => 'icon-wpb-application-icon-large',
        'description' => 'All published articles as cards. New articles appear automatically.',
        'params' => [$text('count', 'Articles per page', '12'), $text('link', 'Link label', 'Explore More'), $text('empty', 'Text when there are no articles', 'New articles are coming soon.')]]);
    vc_map($base + ['name' => 'Table of contents', 'base' => 'pe_toc', 'icon' => 'icon-wpb-toggle-small-expand',
        'description' => 'Built automatically from the H2 headings of the page.',
        'params' => [$text('title', 'Label', 'Contents')]]);
});

/* ---------------- Layout ---------------- */

function pe_toc_html($toc, $label) {
    if (!$toc) { return ''; }
    $o = '<details class="toc-drop" data-reveal><summary><span>' . $label . '</span><i aria-hidden="true"></i></summary>'
        . '<nav class="toc-drop__body" aria-label="' . esc_attr($label) . '"><ol class="toc">';
    foreach ($toc as $t) { $o .= '<li><a href="#' . esc_attr($t[0]) . '">' . esc_html($t[1]) . '</a></li>'; }
    return $o . '</ol></nav></details>';
}

/** Text made of rows: heading anchors, table of contents, reveal animation. Returns ['toc', 'html']. */
function pe_prepare_text($html) {
    if (strpos($html, 'wpb_text_column') !== false || strpos($html, '<div class="ab ') !== false) {
        // the animation attribute is added here, so the text in the editor stays clean
        $html = preg_replace('#<(p|h2|h3|ul|ol|blockquote)(?=[\s>])(?![^>]*data-reveal)#i', '<$1 data-reveal', $html);
        $html = preg_replace('#<div(\s+)class="wpb_single_image#', '<div data-reveal$1class="wpb_single_image', $html);
        $html = str_replace('<div class="ab ab--', '<div data-reveal class="ab ab--', $html);
    }
    $art = pe_prepare_article($html);
    $art['html'] = preg_replace_callback('#(?:<p[^>]*>\s*)?<!--pe-toc:(.*?)-->(?:\s*</p>)?#s', function ($m) use ($art) { return pe_toc_html($art['toc'], $m[1]); }, $art['html']);
    return $art;
}

/** Pages: designed sections and columns use the full width, plain text keeps the narrow column. */
function pe_page_layout($raw) {
    $sections = preg_match('/\[pe_(?!toc|a_)/', $raw);
    return [
        'full' => (bool) $sections,
        'head' => strpos($raw, '[pe_page_head') === false && strpos($raw, '[pe_hero') === false,
        'wide' => (bool) preg_match('/\[vc_column[^\]]* width="(?!1\/1")/', $raw),
    ];
}

/** Text blocks placed between the designed sections get the article typography. */
function pe_style_text_columns($html) {
    return preg_replace('#class="wpb_text_column #', 'class="prose wpb_text_column ', $html);
}

/* The same typography inside the visual (frontend) editor, where the blocks are drawn by the editor itself */
add_action('wp_footer', function () {
    if (!function_exists('vc_is_page_editable') || !vc_is_page_editable()) { return; }
    echo '<script>setInterval(function(){document.querySelectorAll(".builder-page .wpb_text_column:not(.prose),.page-home .wpb_text_column:not(.prose)").forEach(function(e){e.classList.add("prose")})},500);</script>' . "\n";
});

/** FAQ and contact form under an article: the same texts and photos as on the Home page. */
function pe_home_element($tag) {
    $front = (int) get_option('page_on_front');
    $post = $front ? get_post($front) : null;
    if ($post && preg_match('/' . get_shortcode_regex([$tag]) . '/s', $post->post_content, $m)) { return do_shortcode($m[0]); }
    return do_shortcode('[' . $tag . ']');
}
function pe_home_attr($tag, $key) {
    $front = (int) get_option('page_on_front');
    $post = $front ? get_post($front) : null;
    $a = [];
    if ($post && preg_match('/' . get_shortcode_regex([$tag]) . '/s', $post->post_content, $m)) { $a = shortcode_parse_atts($m[3]); }
    return is_array($a) && isset($a[$key]) ? $a[$key] : (pe_sc_defaults($tag)[$key] ?? '');
}

/* ---------------- Existing HTML -> rows ---------------- */

/**
 * Splits a text (plain HTML) into WPBakery rows: one row per H2 section, text in "Text Block",
 * pictures in "Single Image". $image(src, alt) returns a media library ID.
 */
function pe_html_to_rows($html, $image, $toc = false) {
    $body = $html;
    if (preg_match('#<div class="prose legal__body">(.*)</div>\s*$#s', trim($html), $m)) { $body = $m[1]; $toc = true; }
    $body = preg_replace('#\sdata-reveal(="[^"]*")?#', '', $body);
    $body = preg_replace('#<svg.*?</svg>#s', '', $body);
    $body = preg_replace('#\s*\n\s*#', "\n", trim($body));
    $rows = []; $row = ''; $text = '';
    $flush = function () use (&$row, &$text) {
        if (trim($text) !== '') { $row .= '[vc_column_text]' . "\n" . trim($text) . "\n" . '[/vc_column_text]'; }
        $text = '';
    };
    foreach (preg_split('#(?=<h2[\s>])|(<figure.*?</figure>)#s', $body, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $part) {
        if (strpos($part, '<figure') === 0) {
            $flush();
            preg_match('#<img[^>]*\ssrc="([^"]+)"#', $part, $s); preg_match('#\salt="([^"]*)"#', $part, $al);
            $id = isset($s[1]) ? (int) $image($s[1], html_entity_decode($al[1] ?? '', ENT_QUOTES, 'UTF-8')) : 0;
            if ($id) { $row .= '[vc_single_image image="' . $id . '" img_size="full" el_class="pe-photo' . (strpos($part, 'post-video') ? ' pe-video' : '') . '"]'; }
            continue;
        }
        if (strpos($part, '<h2') === 0) {
            $flush();
            if ($row !== '') { $rows[] = $row; $row = ''; }
        }
        $text .= $part;
    }
    $flush();
    if ($row !== '') { $rows[] = $row; }
    if ($toc) { array_unshift($rows, '[pe_toc]'); }
    return implode("\n", array_map(function ($r) { return '[vc_row][vc_column]' . $r . '[/vc_column][/vc_row]'; }, $rows));
}
