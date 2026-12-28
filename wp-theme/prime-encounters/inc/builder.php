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
    $s = str_replace(['``', '`{`', '`}`'], ['"', '[', ']'], (string) $s);   // how WPBakery stores quotes and brackets in a field
    return preg_replace('/\s*\|\|\s*/', '<br>', esc_html($s));
}

/** Running text of a block: links, bold, italic and lists are kept, an empty line starts a new paragraph.
    $inline = the text sits inside a <p> of the design, so paragraphs become line breaks. */
function pe_text($s, $inline = false) {
    $s = str_replace(['``', '`{`', '`}`'], ['"', '[', ']'], (string) $s);
    $s = preg_replace(['#\s*</p>\s*<p[^>]*>\s*#i', '#<br\s*/?>\n?#i', '#</?p[^>]*>#i', '/\s*\|\|\s*/'], ["\n\n", "\n", '', "\n"], str_replace("\r", '', $s)); // breaks added by the editor
    $a = ['href' => true, 'target' => true, 'rel' => true, 'title' => true];
    $s = trim(wp_kses($s, ['a' => $a, 'strong' => [], 'b' => [], 'em' => [], 'i' => []] + ($inline ? [] : ['ul' => [], 'ol' => [], 'li' => []])));
    if ($inline) { return preg_replace(['/\n\s*\n/', '/\n/'], ['<br><br>', '<br>'], $s); }
    return trim(wpautop($s));
}

/** Rich text (editor field): paragraphs, bold, links. */
function pe_rich($html) {
    $html = preg_replace(['#^\s*(</p>|<br\s*/?>)\s*#', '#\s*<p>\s*$#'], '', (string) $html); // halves of paragraphs left by the editor
    return preg_replace('#<p>\s*</p>#', '', wp_kses_post(wpautop(trim($html))));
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
/** <source> of a separate photo for phones (empty = the same photo everywhere). */
function pe_phone_source($id) {
    $u = (int) $id ? wp_get_attachment_image_url((int) $id, 'large') : '';
    if (!$u) { return ''; }
    return '<source media="(max-width: 767px)" srcset="' . esc_attr(wp_get_attachment_image_srcset((int) $id, 'large') ?: $u) . '" sizes="96vw">';
}
/** Inline style with the proportions of a photo: its size on computers is known before it is loaded. */
function pe_ratio_style($img) {
    return preg_match('/\swidth="(\d+)"/', $img, $w) && preg_match('/\sheight="(\d+)"/', $img, $h) && (int) $h[1]
        ? ' style="--r:' . round($w[1] / $h[1], 4) . '"' : '';
}
/** Puts a ready <img> into <picture> when there is a photo for phones. */
function pe_phone_picture($img, $id) {
    $s = $img !== '' ? pe_phone_source($id) : '';
    return $s ? '<picture>' . $s . $img . '</picture>' : $img;
}
function pe_vc_phone($name = 'image_m', $heading = 'Photo for phones (optional)', $extra = []) {
    return $extra + ['type' => 'attach_image', 'heading' => $heading, 'param_name' => $name, 'description' => 'Shown only on phones. Leave empty to use the same photo everywhere.'];
}
function pe_img_srcset($id, $name, $sizes) {
    static $w = ['intro' => 900, 'contact' => 1024, 'faq' => 880, 'travel1' => 825, 'travel2' => 733, 'travel3' => 733, 'port1' => 900, 'port2' => 900, 'port3' => 900];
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

/** Content of the Articles page. */
function pe_default_articles() {
    return '[vc_row][vc_column][pe_page_head text="' . esc_attr('Pictures can only be shared after you complete a verification and present your meeting request. If you are already a client.') . '"][/vc_column][/vc_row]'
        . '[vc_row][vc_column][pe_articles_grid][/vc_column][/vc_row]';
}

/** Without the plugin the row/column wrappers just pass their content through. */
add_filter('the_content', function ($c) {
    if (!shortcode_exists('vc_row')) {
        foreach (['vc_row', 'vc_column', 'vc_row_inner', 'vc_column_inner'] as $t) {
            add_shortcode($t, function ($atts, $content = '') { return do_shortcode($content); });
        }
        add_shortcode('vc_column_text', function ($atts, $content = '') { return '<div class="wpb_text_column "><div class="wpb_wrapper">' . do_shortcode(shortcode_unautop(wpautop(preg_replace('#^</p>|<p>$#', '', trim($content))))) . '</div></div>'; });
        add_shortcode('vc_single_image', function ($atts) {
            $id = (int) ($atts['image'] ?? 0);
            return $id ? '<div class="wpb_single_image ' . esc_attr($atts['el_class'] ?? '') . '"><figure class="vc_figure">' . wp_get_attachment_image($id, 'full') . '</figure></div>' : '';
        });
    }
    return $c;
}, 5);

/** wpautop must not leave stray line breaks between the sections of the home page. */
add_filter('the_content', function ($c) {
    if (strpos($c, 'vc_row') === false) { return $c; }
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
    if (is_singular() && !is_front_page()) {   // questions of this page or article; an article without closing blocks shows those of Home
        $own = get_post(get_queried_object_id());
        $has = $own && has_shortcode($own->post_content, 'pe_faq');
        if ($has) { $post = $own; }
        elseif (!is_singular('post') || ($own && preg_match('/\[pe_(contact|articles)[\s\]]/', $own->post_content))) { return $cache = []; }
    }
    if ($post && preg_match('/' . get_shortcode_regex(['pe_faq']) . '/s', $post->post_content, $m)) {
        $atts = shortcode_parse_atts($m[3]);
        $rows = pe_items(is_array($atts) ? ($atts['items'] ?? '') : '', $rows);
    }
    $cache = array_map(function ($r) { return [$r['title'], $r['text']]; }, $rows);
    return $cache;
}

/* ---------------- WPBakery: editing screens ---------------- */

/* The builder is offered on pages and on articles */
add_action('vc_before_init', function () {
    if (function_exists('vc_set_default_editor_post_types')) { vc_set_default_editor_post_types(['page', 'post']); }
});

/* In the visual editor the reveal animations must not hide anything */
add_action('wp_head', function () {
    echo '<style>.compose-mode [data-reveal],.compose-mode .intro-anim,.vc_editor [data-reveal],.vc_editor .intro-anim{opacity:1!important;transform:none!important;filter:none!important}.compose-mode .cookie,.vc_editor .cookie{display:none!important}</style>' . "\n";
});


/** "param_group" of photos: wide photo, optional phone photo, description. */
function pe_vc_photos($name, $heading, $label, $desc, $now = '', $part = 'Which part of the photo to show') {
    return [
        'type' => 'param_group', 'heading' => $heading, 'param_name' => $name, 'group' => 'Photos', 'description' => $desc, 'value' => $now,
        'params' => [
            ['type' => 'attach_image', 'heading' => $label . ': photo for computers and tablets', 'param_name' => 'desktop'],
            ['type' => 'attach_image', 'heading' => $label . ': photo for phones (optional)', 'param_name' => 'mobile'],
            ['type' => 'dropdown', 'heading' => $label . ': ' . $part, 'param_name' => 'focus', 'value' => ['Centre' => '', 'Far left' => '10', 'Left' => '28', 'A little left' => '38', 'A little right' => '62', 'Right' => '72', 'Far right' => '90'],
                'description' => 'A wide photo does not fit a tall screen, its sides are cut off. Choose the side where the people are.'],
            ['type' => 'textfield', 'heading' => $label . ': photo description (alt text)', 'param_name' => 'alt'],
        ],
    ];
}

/** Rows of a photo group: [['desktop' => id, 'mobile' => id, 'alt' => text], ...] (only rows that have a photo). */
function pe_photo_rows($raw) {
    $rows = [];
    if (is_string($raw) && $raw !== '') {
        $j = json_decode(rawurldecode($raw), true);
        foreach ((array) $j as $r) {
            if (!is_array($r)) { continue; }
            $d = (int) ($r['desktop'] ?? 0); $m = (int) ($r['mobile'] ?? 0);
            if (!$d && !$m) { continue; }
            $row = ['desktop' => $d ?: $m, 'mobile' => $m ?: $d, 'alt' => trim((string) ($r['alt'] ?? '')), 'focus' => max(0, min(100, (int) ($r['focus'] ?? 0)))];
            foreach ($rows as $seen) {   // the same photos twice in a list are shown once
                if ($seen['desktop'] === $row['desktop'] && $seen['mobile'] === $row['mobile']) { continue 2; }
            }
            $rows[] = $row;
        }
    }
    return $rows;
}

function pe_hero_slides($a) {
    $rows = pe_photo_rows($a['slides'] ?? '');
    $out = [];
    if ($rows) {
        foreach ($rows as $r) {
            $du = wp_get_attachment_image_url($r['desktop'], 'full');
            if (!$du) { continue; }
            $meta = wp_get_attachment_metadata($r['desktop']);
            $out[] = ['src' => $du, 'set' => wp_get_attachment_image_srcset($r['desktop'], 'full') ?: $du,
                'm' => wp_get_attachment_image_url($r['mobile'], 'full') ?: $du, 'alt' => $r['alt'], 'own' => true, 'focus' => $r['focus'],
                'w' => (int) ($meta['width'] ?? 1920), 'h' => (int) ($meta['height'] ?? 1080)];
        }
        if ($out) { return $out; }
    }
    $saved = pe_setting('hero');
    foreach (pe_default_hero() as $i => $d) {
        $h = is_array($saved) && isset($saved[$i]) ? $saved[$i] : [];
        $n = $i + 1;
        $di = (int) ($h['desktop'] ?? 0); $mi = (int) ($h['mobile'] ?? 0);
        $alt = !empty($h['alt']) ? $h['alt'] : $d['alt'];
        if ($di && ($u = wp_get_attachment_image_url($di, 'full'))) {
            $meta = wp_get_attachment_metadata($di);
            $s = ['src' => $u, 'set' => wp_get_attachment_image_srcset($di, 'full') ?: $u, 'w' => (int) ($meta['width'] ?? $d['w']), 'h' => (int) ($meta['height'] ?? $d['h'])];
        } else {
            $src = PE_URI . "/assets/img/{$d['desktop']}.webp";
            $s = ['src' => $src, 'set' => PE_URI . "/assets/img/{$d['desktop']}-1280.webp 1280w, " . $src . " {$d['w']}w", 'w' => $d['w'], 'h' => $d['h']];
        }
        $s['m'] = ($mi && wp_get_attachment_image_url($mi, 'full')) ? wp_get_attachment_image_url($mi, 'full') : PE_URI . "/assets/img/hero-{$n}-m.webp";
        $s['alt'] = $alt;
        $out[] = $s;
    }
    return $out;
}
function pe_focus_style($s) { return !empty($s['focus']) ? ' style="--fx:' . (int) $s['focus'] . '%"' : ''; }
function pe_hero_count($a) { return count(pe_hero_slides($a)); }
function pe_hero_html($a) {
    $o = '';
    foreach (pe_hero_slides($a) as $i => $s) {
        $first = ($i === 0); $ss = $first ? 'srcset' : 'data-srcset'; $sr = $first ? 'src' : 'data-src';
        $o .= '<div class="hero__slide' . (!empty($s['own']) ? ' hero__slide--own' : '') . ($first ? ' is-active' : '') . '"' . pe_focus_style($s) . '><picture>'
            . '<source media="(max-width: 767px) and (orientation: portrait)" ' . $ss . '="' . esc_url($s['m']) . '">'
            . '<source ' . $ss . '="' . esc_attr($s['set']) . '" sizes="100vw">'
            . '<img ' . $sr . '="' . esc_url($s['src']) . '" alt="' . esc_attr($s['alt']) . '" width="' . (int) $s['w'] . '" height="' . (int) $s['h'] . '"'
            . ($first ? ' fetchpriority="high"' : '') . ' loading="eager" decoding="async"></picture></div>' . "\n";
    }
    return $o;
}

function pe_stack_slides($a) {
    $sizes = '(max-width: 767px) 92vw, (max-width: 1099px) 46vw, 420px';
    $out = [];
    foreach (pe_photo_rows($a['photos'] ?? '') as $r) {
        $u = wp_get_attachment_image_url($r['desktop'], 'large');
        if (!$u) { continue; }
        $out[] = ['src' => $u, 'set' => wp_get_attachment_image_srcset($r['desktop'], 'large'),
            'm' => $r['mobile'] !== $r['desktop'] ? wp_get_attachment_image_url($r['mobile'], 'large') : '', 'alt' => $r['alt'], 'focus' => $r['focus'], 'w' => 800, 'h' => 1100, 'sizes' => $sizes];
    }
    if ($out) { return $out; }
    foreach ([['travel1', 825, 1100, 'Travel companion on a terrace'], ['travel2', 733, 1100, 'Evening in a luxury hotel'], ['travel3', 733, 1100, 'Seaside dinner'], ['port1', 900, 900, 'Elegant portrait']] as $d) {
        $b = PE_URI . '/assets/img/' . $d[0];
        $out[] = ['src' => $b . '.webp', 'set' => $b . '-600.webp 600w, ' . $b . '.webp ' . $d[1] . 'w', 'm' => '', 'alt' => $d[3], 'w' => $d[1], 'h' => $d[2], 'sizes' => $sizes];
    }
    return $out;
}
function pe_stack_count($a) { return count(pe_stack_slides($a)); }
function pe_stack_html($a) {
    $o = '';
    foreach (pe_stack_slides($a) as $s) {
        $o .= '<figure class="stack__slide"' . pe_focus_style($s) . '><picture>'
            . ($s['m'] ? '<source media="(max-width: 767px)" srcset="' . esc_url($s['m']) . '">' : '')
            . '<img src="' . esc_url($s['src']) . '" alt="' . esc_attr($s['alt']) . '" loading="lazy" width="' . (int) $s['w'] . '" height="' . (int) $s['h'] . '"'
            . ($s['set'] ? ' srcset="' . esc_attr($s['set']) . '" sizes="' . esc_attr($s['sizes']) . '"' : '') . ' decoding="async"></picture></figure>' . "\n";
    }
    return $o;
}

/** Photo attributes that have no default text (all empty = theme photos). */
function pe_sc_extra($tag) {
    $x = [
        'pe_hero' => ['title' => '', 'slides' => ''],
        'pe_intro' => ['side' => '', 'video' => '', 'image_m' => '', 'btn' => '', 'btn_link' => ''],
        'pe_contact' => ['image_m' => ''],
        'pe_faq' => ['image_m' => '', 'btn' => '', 'btn_link' => ''],
        'pe_travel' => ['photos' => '', 'side' => '', 'btn' => '', 'btn_link' => ''],
        'pe_portfolios' => ['c1' => '', 'c2' => '', 'c3' => '', 'c1_m' => '', 'c2_m' => '', 'c3_m' => '', 'c1_show' => '', 'c2_show' => '', 'c3_show' => '', 'btn' => '', 'btn_link' => ''],
    ];
    return $x[$tag] ?? [];
}
/** Collage of the Portfolios block: which photos are shown and the class for a collage with fewer photos. */
function pe_photo_on($a, $key) { return ($a[$key . '_show'] ?? '') !== 'no'; }
function pe_collage_class($a) {
    $main = pe_photo_on($a, 'c1'); $private = (int) pe_photo_on($a, 'c2') + (int) pe_photo_on($a, 'c3');
    if (!$main && !$private) { return null; }
    return $main && $private === 2 ? '' : ' collage--fewer collage--' . ($main ? 'main' : 'nomain') . $private;
}
function pe_vc_photo_show($key, $heading) {
    return ['type' => 'dropdown', 'heading' => $heading, 'param_name' => $key . '_show', 'group' => 'Photos', 'value' => ['Show' => '', 'Hide' => 'no']];
}
/* Buttons "Link" and "Bold" above the text fields of the blocks */
foreach (['vc_backend_editor_enqueue_js_css', 'vc_frontend_editor_enqueue_js_css'] as $pe_h) {
    add_action($pe_h, function () {
        wp_enqueue_script('pe-editor', PE_URI . '/js/editor.js', [], filemtime(PE_DIR . '/js/editor.js'), true);
        wp_enqueue_style('pe-editor', PE_URI . '/css/editor.css', [], filemtime(PE_DIR . '/css/editor.css'));
    });
}
function pe_vc_photo($name, $heading, $file = '', $desc = '') {
    return pe_media_std($file) + ['type' => 'attach_image', 'heading' => $heading, 'param_name' => $name, 'group' => 'Photos',
        'description' => $desc ?: 'Leave empty to keep the current photo.'];
}

const PE_TEXT_HELP = 'Links: select the words and press Link, or type <a href="/articles/">words</a>. An empty line starts a new paragraph.';
function pe_vc_text($name, $heading, $desc = '', $type = 'textfield') {
    $std = pe_sc_defaults($GLOBALS['pe_vc_tag'])[$name] ?? '';
    $p = ['type' => $type, 'heading' => $heading, 'param_name' => $name, 'std' => $std, 'value' => $std, 'admin_label' => true];
    if ($type === 'textarea') { $desc = trim($desc . ' ' . PE_TEXT_HELP); $p['admin_label'] = false; }
    if ($desc) { $p['description'] = $desc; }
    return $p;
}
/** Button of a block: shown or hidden, its label and address. */
function pe_vc_button() {
    return [
        ['type' => 'dropdown', 'heading' => 'Button', 'param_name' => 'btn', 'group' => 'Button', 'value' => ['Show' => '', 'Hide' => 'no'], 'description' => 'Choose Hide to remove the button from this block.'],
        ['group' => 'Button'] + pe_vc_text('button', 'Button label'),
        ['type' => 'textfield', 'heading' => 'Button link', 'param_name' => 'btn_link', 'group' => 'Button', 'description' => 'For example /articles/ or a full address. Leave empty to open the contact form.'],
    ];
}
function pe_btn_on($a) { return ($a['btn'] ?? '') !== 'no' && trim((string) ($a['button'] ?? '')) !== ''; }
function pe_btn_link($a) {
    $u = trim((string) ($a['btn_link'] ?? ''));
    if ($u === '') { return is_front_page() ? '#contact' : esc_url(home_url('/#contact')); }
    if ($u[0] === '/' && substr($u, 0, 2) !== '//') { $u = home_url($u); }
    return esc_url($u);
}
/** Which side of the section the photo is on (computers; on phones the photo is always above the text). */
function pe_vc_side() {
    return ['type' => 'dropdown', 'heading' => 'Photo position (computers)', 'param_name' => 'side', 'group' => 'Photos', 'value' => ['Left' => '', 'Right' => 'right'],
        'description' => 'Swaps the photo and the text. No need to split the row into columns.'];
}
function pe_side_class($a) { return ($a['side'] ?? '') === 'right' ? ' split--reverse' : ''; }
function pe_hero_title($a) {
    $t = trim((string) ($a['title'] ?? ''));
    return $t === '' ? '' : '<span class="brandmark__title">' . pe_t($t) . '</span>';
}
function pe_vc_image($name, $heading, $file = '') {
    return pe_media_std($file) + ['group' => 'Photos', 'type' => 'attach_image', 'heading' => $heading, 'param_name' => $name, 'description' => 'Leave empty to keep the current photo.'];
}
function pe_vc_group($tag, $heading, $titleLabel, $textLabel) {
    return [
        'type' => 'param_group', 'heading' => $heading, 'param_name' => 'items',
        'description' => 'Add, remove and reorder the items. All items are closed until clicked.',
        'value' => rawurlencode(wp_json_encode(pe_sc_items_default($tag))),
        'params' => [
            ['type' => 'textfield', 'heading' => $titleLabel, 'param_name' => 'title', 'admin_label' => true],
            ['type' => 'textarea', 'heading' => $textLabel, 'param_name' => 'text', 'description' => PE_TEXT_HELP],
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
        'description' => 'Tagline under the logo and the three slider photos.',
        'params' => [['type' => 'textfield', 'heading' => 'Heading over the photo', 'param_name' => 'title', 'admin_label' => true, 'description' => 'For example: About Us. Leave empty to show the golden Prime Encounters logo.'],
            pe_vc_text('tagline', 'Tagline', 'Small line under the heading.'), pe_vc_photos('slides', 'Slider photos', 'Slide', 'Add, remove and reorder the slides. Each slide has a wide photo for computers and an optional tall photo for phones. If the list is empty the original photos are used.',
                pe_media_rows(array_map(function ($h, $i) { return [$h['desktop'], 'hero-' . ($i + 1) . '-m', $h['alt']]; }, pe_default_hero(), array_keys(pe_default_hero()))), 'which part to show on phones')]];

    $GLOBALS['pe_vc_tag'] = 'pe_intro';
    $defs[] = ['name' => 'Photo and text', 'base' => 'pe_intro', 'icon' => 'icon-wpb-layer-shape-text',
        'description' => 'Photo, lead text and the 4-item accordion.',
        'params' => [pe_vc_text('eyebrow', 'Small heading'), pe_vc_text('title', 'Heading'), pe_vc_text('play', 'Film button label'),
            ['type' => 'textfield', 'heading' => 'Film: video link', 'param_name' => 'video', 'admin_label' => true, 'description' => 'Kinescope, Vimeo or YouTube link, or the address of an MP4 file from Media. Opens when the play button is pressed.'],
            pe_vc_text('lead', 'Lead sentence', '', 'textarea'), pe_vc_group('pe_intro', 'Accordion', 'Item title', 'Item text'),
            ...pe_vc_button(), pe_vc_image('image', 'Photo for computers and tablets', 'intro'), ['group' => 'Photos'] + pe_vc_phone(), pe_vc_side()]];

    $GLOBALS['pe_vc_tag'] = 'pe_travel';
    $defs[] = ['name' => 'Photo slider and text', 'base' => 'pe_travel', 'icon' => 'icon-wpb-layer-shape-text',
        'description' => 'Photo stack, lead text and accordion.',
        'params' => [pe_vc_text('eyebrow', 'Small heading'), pe_vc_text('title', 'Heading', $br), pe_vc_text('lead', 'Lead sentence', '', 'textarea'),
            pe_vc_group('pe_travel', 'Accordion', 'Item title', 'Item text'), ...pe_vc_button(), pe_vc_side(),
            pe_vc_photos('photos', 'Photo stack', 'Photo', 'Add, remove and reorder the photos. Each one can have a separate photo for phones. If the list is empty the original photos are used.',
                pe_media_rows([['travel1', '', 'Travel companion on a terrace'], ['travel2', '', 'Evening in a luxury hotel'], ['travel3', '', 'Seaside dinner'], ['port1', '', 'Elegant portrait']]), 'which part to show')]];

    $GLOBALS['pe_vc_tag'] = 'pe_portfolios';
    $defs[] = ['name' => 'Text and photo collage', 'base' => 'pe_portfolios', 'icon' => 'icon-wpb-images-carousel',
        'description' => 'Text block with the collage of private portfolios.', 'has_content' => true,
        'params' => [pe_vc_text('eyebrow', 'Small heading'), pe_vc_text('title', 'Heading'),
            ['type' => 'textarea_html', 'heading' => 'Text', 'param_name' => 'content', 'value' => pe_sc_content_default('pe_portfolios')],
            pe_vc_text('private', 'Label on the private photos'), pe_vc_text('note', 'Note under the collage', '', 'textarea'), ...pe_vc_button(),
            pe_vc_photo_show('c1', 'Large photo: show or hide'), pe_vc_photo('c1', 'Large photo', 'port1'), pe_vc_phone('c1_m', 'Large photo: for phones (optional)', ['group' => 'Photos']), pe_vc_photo_show('c2', 'Private photo (left): show or hide'), pe_vc_photo('c2', 'Private photo (left)', 'port2'), pe_vc_phone('c2_m', 'Private photo (left): for phones (optional)', ['group' => 'Photos']), pe_vc_photo_show('c3', 'Private photo (right): show or hide'), pe_vc_photo('c3', 'Private photo (right)', 'port3'), pe_vc_phone('c3_m', 'Private photo (right): for phones (optional)', ['group' => 'Photos'])]];

    $GLOBALS['pe_vc_tag'] = 'pe_contact';
    $defs[] = ['name' => 'Contact form', 'base' => 'pe_contact', 'icon' => 'icon-wpb-contact-form-7',
        'description' => 'Get in Touch form (enquiries go to the address in Settings → Prime Encounters).',
        'params' => [pe_vc_text('title', 'Heading'), pe_vc_text('label_name', 'Name field'), pe_vc_text('label_email', 'Email field'),
            pe_vc_text('label_phone', 'Phone field'), pe_vc_text('label_message', 'Message field'), pe_vc_text('button', 'Button label'),
            pe_vc_image('image', 'Photo for computers and tablets', 'contact'), ['group' => 'Photos'] + pe_vc_phone()]];

    $GLOBALS['pe_vc_tag'] = 'pe_faq';
    $defs[] = ['name' => 'FAQ', 'base' => 'pe_faq', 'icon' => 'icon-wpb-toggle-small-expand',
        'description' => 'Questions and answers (also used for Google FAQ results and on article pages).',
        'params' => [pe_vc_text('eyebrow', 'Small heading'), pe_vc_text('title', 'Heading', $br), pe_vc_text('text', 'Intro text', '', 'textarea'),
            pe_vc_group('pe_faq', 'Questions', 'Question', 'Answer'), ...pe_vc_button(), pe_vc_image('image', 'Photo for computers and tablets', 'faq'), ['group' => 'Photos'] + pe_vc_phone()]];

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
    // standard elements or columns were added to the Home page: they need WPBakery's own styles
    if (preg_match('/\[vc_(?!row\]|column\])/', (string) get_post_field('post_content', get_queried_object_id()))) { return; }
    wp_dequeue_style('js_composer_front');
    wp_dequeue_script('wpb_composer_front_js');
}
add_action('wp_print_styles', 'pe_drop_builder_assets', 1);
add_action('wp_print_scripts', 'pe_drop_builder_assets', 1);
add_action('wp_print_footer_scripts', 'pe_drop_builder_assets', 1);
