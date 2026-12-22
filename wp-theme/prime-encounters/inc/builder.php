<?php
/**
 * WPBakery Page Builder support.
 *
 * The home page is a list of "Prime Encounters" elements (shortcodes). Their markup is generated into
 * inc/builder-render.php (see build_builder.py); the wording shown today is the default of every field,
 * so an element without attributes looks exactly like the original design.
 * The shortcodes work without the plugin too; WPBakery only adds the editing screens (vc_map below).
 */
if (!defined('ABSPATH')) { exit; }

require_once __DIR__ . '/builder-render.php';

/* ---------------- helpers used by the render functions ---------------- */

/** Plain text field: escaped, " || " becomes a line break. */
function pe_t($s) {
    return preg_replace('/\s*\|\|\s*/', '<br>', esc_html((string) $s));
}

/** Rich text (editor field): paragraphs, bold, links. */
function pe_rich($html) {
    return wp_kses_post(wpautop(trim((string) $html)));
}

/** Rows of a "param_group" field: urlencoded JSON -> list of ['title','text']. */
function pe_items($raw, $default) {
    $rows = [];
    if (is_string($raw) && $raw !== '') {
        $j = json_decode(rawurldecode($raw), true);
        if (is_array($j)) {
            foreach ($j as $r) {
                if (is_array($r) && trim((string) ($r['title'] ?? '')) !== '') {
                    $rows[] = ['title' => (string) $r['title'], 'text' => (string) ($r['text'] ?? '')];
                }
            }
        }
    }
    return $rows ?: $default;
}

function pe_img_src($id, $file) {
    $id = (int) $id;
    if ($id && ($u = wp_get_attachment_image_url($id, 'large'))) { return $u; }
    return PE_URI . '/assets/img/' . $file;
}
function pe_img_srcset($id, $name, $sizes) {
    static $w = ['intro' => 900, 'contact' => 1024, 'faq' => 880];
    $id = (int) $id;
    if ($id && ($set = wp_get_attachment_image_srcset($id, 'large'))) {
        return 'srcset="' . esc_attr($set) . '" sizes="' . esc_attr($sizes) . '"';
    }
    $base = PE_URI . '/assets/img/' . $name;
    return 'srcset="' . esc_url($base . '-600.webp') . ' 600w, ' . esc_url($base . '.webp') . ' ' . ($w[$name] ?? 900) . 'w" sizes="' . esc_attr($sizes) . '"';
}

/** Content of the Home page when it has none yet: all elements with their default texts. */
function pe_default_home() {
    $o = '';
    foreach (['pe_hero', 'pe_intro', 'pe_travel', 'pe_portfolios', 'pe_contact', 'pe_faq', 'pe_articles'] as $t) {
        $o .= '[vc_row][vc_column][' . $t . '][/vc_column][/vc_row]';
    }
    return $o;
}

/** Without the plugin the row/column wrappers just pass their content through. */
add_filter('the_content', function ($c) {
    if (!shortcode_exists('vc_row')) {
        foreach (['vc_row', 'vc_column', 'vc_row_inner', 'vc_column_inner'] as $t) {
            add_shortcode($t, function ($atts, $content = '') { return do_shortcode($content); });
        }
    }
    return $c;
}, 5);

/** wpautop must not leave stray line breaks between the sections of the home page. */
add_filter('the_content', function ($c) {
    if (!is_front_page()) { return $c; }
    $c = preg_replace('#(</div>)\s*<br\s*/?>\s*(<div class="vc_row)#', '$1$2', $c);
    return preg_replace('#<p>\s*</p>#', '', $c);
}, 20);

/** The FAQ of the home page also feeds the FAQ rich result (structured data) and the FAQ on article pages. */
function pe_faq_items() {
    static $cache = null;
    if ($cache !== null) { return $cache; }
    $rows = pe_sc_items_default('pe_faq');
    $front = (int) get_option('page_on_front');
    $post = $front ? get_post($front) : null;
    if ($post && preg_match('/' . get_shortcode_regex(['pe_faq']) . '/s', $post->post_content, $m)) {
        $atts = shortcode_parse_atts($m[3]);
        $rows = pe_items(is_array($atts) ? ($atts['items'] ?? '') : '', $rows);
    }
    $cache = array_map(function ($r) { return [$r['title'], $r['text']]; }, $rows);
    return $cache;
}

/* ---------------- WPBakery: editing screens ---------------- */

/* The builder is offered on pages and on articles */
add_action('init', function () {
    if (!get_option('pe_builder_types_set')) {
        update_option('wpb_js_content_types', ['page', 'post']);
        update_option('pe_builder_types_set', 1);
    }
}, 20);

/* In the visual editor the reveal animations must not hide anything */
add_action('wp_head', function () {
    echo '<style>.compose-mode [data-reveal],.compose-mode .intro-anim,.vc_editor [data-reveal],.vc_editor .intro-anim{opacity:1!important;transform:none!important;filter:none!important}</style>' . "\n";
});

function pe_vc_text($name, $heading, $desc = '', $type = 'textfield') {
    $std = pe_sc_defaults($GLOBALS['pe_vc_tag'])[$name] ?? '';
    $p = ['type' => $type, 'heading' => $heading, 'param_name' => $name, 'std' => $std, 'value' => $std];
    if ($desc) { $p['description'] = $desc; }
    return $p;
}
function pe_vc_image($name, $heading) {
    return ['type' => 'attach_image', 'heading' => $heading, 'param_name' => $name, 'description' => 'Leave empty to keep the current photo.'];
}
function pe_vc_group($tag, $heading, $titleLabel, $textLabel) {
    return [
        'type' => 'param_group', 'heading' => $heading, 'param_name' => 'items',
        'description' => 'Add, remove and reorder the items. The first one is open by default.',
        'value' => rawurlencode(wp_json_encode(pe_sc_items_default($tag))),
        'params' => [
            ['type' => 'textfield', 'heading' => $titleLabel, 'param_name' => 'title', 'admin_label' => true],
            ['type' => 'textarea', 'heading' => $textLabel, 'param_name' => 'text'],
        ],
    ];
}

add_action('vc_before_init', function () {
    if (!function_exists('vc_map')) { return; }
    $cat = 'Prime Encounters';
    $br = 'Use || for a line break.';
    $defs = [];

    $GLOBALS['pe_vc_tag'] = 'pe_hero';
    $defs[] = ['name' => 'Hero (first screen)', 'base' => 'pe_hero', 'icon' => 'icon-wpb-images-stack',
        'description' => 'Tagline under the logo. The slider photos are in Settings → Prime Encounters.',
        'params' => [pe_vc_text('tagline', 'Tagline')]];

    $GLOBALS['pe_vc_tag'] = 'pe_intro';
    $defs[] = ['name' => 'Introduction', 'base' => 'pe_intro', 'icon' => 'icon-wpb-layer-shape-text',
        'description' => 'Photo, lead text and the 4-item accordion.',
        'params' => [pe_vc_text('eyebrow', 'Small heading'), pe_vc_text('title', 'Heading'), pe_vc_text('play', 'Film button label'),
            pe_vc_text('lead', 'Lead sentence', '', 'textarea'), pe_vc_group('pe_intro', 'Accordion', 'Item title', 'Item text'),
            pe_vc_text('button', 'Button label'), pe_vc_image('image', 'Photo')]];

    $GLOBALS['pe_vc_tag'] = 'pe_travel';
    $defs[] = ['name' => 'Elite Travel', 'base' => 'pe_travel', 'icon' => 'icon-wpb-layer-shape-text',
        'description' => 'Photo stack, lead text and accordion.',
        'params' => [pe_vc_text('eyebrow', 'Small heading'), pe_vc_text('title', 'Heading', $br), pe_vc_text('lead', 'Lead sentence', '', 'textarea'),
            pe_vc_group('pe_travel', 'Accordion', 'Item title', 'Item text'), pe_vc_text('button', 'Button label')]];

    $GLOBALS['pe_vc_tag'] = 'pe_portfolios';
    $defs[] = ['name' => 'Portfolios', 'base' => 'pe_portfolios', 'icon' => 'icon-wpb-images-carousel',
        'description' => 'Text block with the collage of private portfolios.', 'has_content' => true,
        'params' => [pe_vc_text('eyebrow', 'Small heading'), pe_vc_text('title', 'Heading'),
            ['type' => 'textarea_html', 'heading' => 'Text', 'param_name' => 'content', 'value' => pe_sc_content_default('pe_portfolios')],
            pe_vc_text('private', 'Label on the private photos'), pe_vc_text('note', 'Note under the collage'), pe_vc_text('button', 'Button label')]];

    $GLOBALS['pe_vc_tag'] = 'pe_contact';
    $defs[] = ['name' => 'Contact form', 'base' => 'pe_contact', 'icon' => 'icon-wpb-contact-form-7',
        'description' => 'Get in Touch form (enquiries go to the address in Settings → Prime Encounters).',
        'params' => [pe_vc_text('title', 'Heading'), pe_vc_text('label_name', 'Name field'), pe_vc_text('label_email', 'Email field'),
            pe_vc_text('label_phone', 'Phone field'), pe_vc_text('label_message', 'Message field'), pe_vc_text('button', 'Button label'),
            pe_vc_image('image', 'Photo')]];

    $GLOBALS['pe_vc_tag'] = 'pe_faq';
    $defs[] = ['name' => 'FAQ', 'base' => 'pe_faq', 'icon' => 'icon-wpb-toggle-small-expand',
        'description' => 'Questions and answers (also used for Google FAQ results and on article pages).',
        'params' => [pe_vc_text('eyebrow', 'Small heading'), pe_vc_text('title', 'Heading', $br), pe_vc_text('text', 'Intro text', '', 'textarea'),
            pe_vc_group('pe_faq', 'Questions', 'Question', 'Answer'), pe_vc_text('button', 'Button label'), pe_vc_image('image', 'Photo')]];

    $GLOBALS['pe_vc_tag'] = 'pe_articles';
    $defs[] = ['name' => 'Articles slider', 'base' => 'pe_articles', 'icon' => 'icon-wpb-application-icon-large',
        'description' => 'Latest articles. New ones appear automatically when you publish a post.',
        'params' => [pe_vc_text('eyebrow', 'Small heading'), pe_vc_text('title', 'Heading'), pe_vc_text('text', 'Intro text', '', 'textarea'),
            pe_vc_text('link', 'Link label'), pe_vc_text('count', 'How many articles (1–12)')]];

    foreach ($defs as $d) {
        $d['category'] = $cat;
        $d['show_settings_on_create'] = false;
        vc_map($d);
    }
});

/* The home page does not need WPBakery's front-end CSS/JS (its wrappers are neutralised in wp.css).
   Dropping them keeps the page fast; they stay in the visual editor and on pages that use rows and columns. */
function pe_drop_builder_assets() {
    if (!is_front_page() || is_customize_preview()) { return; }
    if (function_exists('vc_is_page_editable') && vc_is_page_editable()) { return; }
    wp_dequeue_style('js_composer_front');
    wp_dequeue_script('wpb_composer_front_js');
}
add_action('wp_print_styles', 'pe_drop_builder_assets', 1);
add_action('wp_print_scripts', 'pe_drop_builder_assets', 1);
add_action('wp_print_footer_scripts', 'pe_drop_builder_assets', 1);
