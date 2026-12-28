<?php
/**
 * Ready-made blocks and pages for WPBakery (Templates panel > Default Templates),
 * the blocks under an article (FAQ, contact form, articles slider) and Kinescope videos.
 */
if (!defined('ABSPATH')) { exit; }

/* ---------------- Templates ---------------- */

function pe_tpl_row($inner) { return '[vc_row][vc_column]' . $inner . '[/vc_column][/vc_row]'; }
function pe_tpl_text($html) { return '[vc_column_text]' . $html . '[/vc_column_text]'; }
function pe_tpl_photo() { return '[vc_single_image img_size="full" el_class="pe-photo"]'; }
function pe_tpl_cols($a, $b) { return '[vc_row][vc_column width="1/2"]' . $a . '[/vc_column][vc_column width="1/2"]' . $b . '[/vc_column][/vc_row]'; }

/** The three blocks that close every article. */
function pe_tpl_article_end() { return pe_tpl_row('[pe_faq]') . pe_tpl_row('[pe_contact]') . pe_tpl_row('[pe_articles]'); }

function pe_builder_templates() {
    $p = '<p>Write your text here. Select a word to make it bold or to add a link.</p>';
    $text = pe_tpl_row(pe_tpl_text('<h2>Heading</h2>' . $p . $p));
    $list = pe_tpl_row(pe_tpl_text('<h2>Heading</h2><ul><li><strong>First point:</strong> your text here.</li><li><strong>Second point:</strong> your text here.</li><li><strong>Third point:</strong> your text here.</li></ul>'));
    $quote = pe_tpl_row(pe_tpl_text('<blockquote>“Your quote here.”</blockquote>'));
    $photo = pe_tpl_row(pe_tpl_photo());
    $hero = pe_tpl_row('[pe_hero title="Page heading" tagline="Short line under the heading"]');
    $side = pe_tpl_text('<h2>Heading</h2>' . $p);
    $list_of = [
        ['PAGE: full page (all blocks)', $hero . pe_tpl_row('[pe_intro]') . pe_tpl_row('[pe_travel side="right"]') . pe_tpl_row('[pe_portfolios]') . pe_tpl_article_end()],
        ['PAGE: contact', pe_tpl_row('[pe_page_head]') . pe_tpl_row('[pe_contact]') . pe_tpl_row('[pe_faq]')],
        ['PAGE: text and photos', pe_tpl_row('[pe_page_head]') . pe_tpl_cols($side, pe_tpl_photo()) . pe_tpl_cols(pe_tpl_photo(), $side) . pe_tpl_row('[pe_faq]') . pe_tpl_row('[pe_contact]')],
        ['ARTICLE: full article', $text . $photo . $list . $quote . $text . pe_tpl_article_end()],
        ['ARTICLE: closing blocks (FAQ, contact form, articles)', pe_tpl_article_end()],
        ['Block: first screen with photo slider', $hero],
        ['Block: page heading', pe_tpl_row('[pe_page_head]')],
        ['Block: photo left, text and accordion', pe_tpl_row('[pe_intro]')],
        ['Block: photo right, text and accordion', pe_tpl_row('[pe_intro side="right"]')],
        ['Block: photo stack left, text and accordion', pe_tpl_row('[pe_travel]')],
        ['Block: photo stack right, text and accordion', pe_tpl_row('[pe_travel side="right"]')],
        ['Block: portfolios', pe_tpl_row('[pe_portfolios]')],
        ['Block: questions and answers (FAQ)', pe_tpl_row('[pe_faq]')],
        ['Block: contact form', pe_tpl_row('[pe_contact]')],
        ['Block: articles slider', pe_tpl_row('[pe_articles]')],
        ['Block: heading and text', $text],
        ['Block: text left, photo right', pe_tpl_cols($side, pe_tpl_photo())],
        ['Block: photo left, text right', pe_tpl_cols(pe_tpl_photo(), $side)],
        ['Block: large photo', $photo],
        ['Block: two photos', pe_tpl_cols(pe_tpl_photo(), pe_tpl_photo())],
        ['Block: list with bold headings', $list],
        ['Block: quote', $quote],
        ['Block: video player', pe_tpl_row('[vc_video link=""]')],
        ['Block: video with a cover photo', pe_tpl_row('[vc_single_image img_size="full" el_class="pe-photo pe-video"]')],
    ];
    $list_of = array_merge(pe_ab_templates(), $list_of);
    return array_map(function ($t) { return ['name' => $t[0], 'content' => $t[1]]; }, $list_of);
}
/* Only the blocks that match this design (the stock templates of the plugin do not) */
add_filter('vc_load_default_templates', 'pe_builder_templates', 20);

/* A new article already has its text block and the closing blocks */
add_filter('default_content', function ($content, $post) {
    if ($content !== '' || !$post || $post->post_type !== 'post' || !defined('WPB_VC_VERSION')) { return $content; }
    return pe_tpl_row(pe_tpl_text('<h2>Heading</h2><p>Write your text here.</p>')) . pe_tpl_article_end();
}, 10, 2);

/* ---------------- Article: designed blocks go under the text, full width ---------------- */

/** ['text' => content without the designed blocks, 'after' => [[tag, shortcode], ...]] */
function pe_article_parts($raw) {
    $home = [['pe_faq', ''], ['pe_contact', ''], ['pe_articles', '']];
    if (function_exists('vc_is_page_editable') && vc_is_page_editable()) {   // visual editor: every block stays where it is edited
        return ['text' => $raw, 'after' => preg_match('/\[pe_(faq|contact|articles)[\s\]]/', $raw) ? [] : $home];
    }
    $after = []; $own = false;
    $re = '/' . get_shortcode_regex(['pe_hero', 'pe_intro', 'pe_travel', 'pe_portfolios', 'pe_faq', 'pe_contact', 'pe_articles']) . '/s';
    $text = preg_replace_callback($re, function ($m) use (&$after, &$own) {
        $after[] = [$m[2], $m[0]];
        if (in_array($m[2], ['pe_faq', 'pe_contact', 'pe_articles'], true)) { $own = true; }
        return '';
    }, $raw);
    if ($after) { $text = preg_replace('#\[vc_row[^\]]*\]\s*(?:\[vc_column[^\]]*\]\s*\[/vc_column\]\s*)+\[/vc_row\]#', '', $text); }
    return ['text' => $text, 'after' => $own ? $after : array_merge($after, $home)];   // an article without its own blocks shows those of Home
}
/** Attribute of an article block: its own value, else the default; without a shortcode the value of Home. */
function pe_block_attr($block, $key) {
    if ($block[1] === '') { return pe_home_attr($block[0], $key); }
    $a = preg_match('/' . get_shortcode_regex([$block[0]]) . '/s', $block[1], $m) ? shortcode_parse_atts($m[3]) : [];
    return is_array($a) && isset($a[$key]) ? $a[$key] : (pe_sc_defaults($block[0])[$key] ?? '');
}

/* ---------------- Video: Kinescope, Vimeo, YouTube links and files from Media ---------------- */

/** Address of the player for a pasted link: ['type' => iframe|file, 'src' => url] or null. */
function pe_video_source($link, $autoplay = false) {
    $link = trim(html_entity_decode((string) $link, ENT_QUOTES, 'UTF-8'));
    if (preg_match('#<iframe[^>]+src=["\']([^"\']+)#i', $link, $m)) { $link = $m[1]; }   // a whole embed code was pasted
    if ($link !== '' && !preg_match('#^(https?:)?/#i', $link)) { $link = 'https://' . $link; }
    $auto = $autoplay ? '1' : '';
    if (preg_match('#^(?:https?:)?//(?:www\.)?kinescope\.io/(?:embed/|preview/)?([A-Za-z0-9-]{8,40})(?:[/?\#]|$)#i', $link, $m)) {
        return ['type' => 'iframe', 'src' => 'https://kinescope.io/embed/' . $m[1] . ($auto ? '?autoplay=1' : '')];
    }
    if (preg_match('#^(?:https?:)?//(?:www\.|player\.)?vimeo\.com/(?:video/|manage/videos/|channels/[^/]+/)?(\d{6,})(?:/([0-9a-f]{6,}))?#i', $link, $m)) {
        $h = $m[2] ?? '';
        if (!$h && preg_match('#[?&]h=([0-9a-f]{6,})#i', $link, $q)) { $h = $q[1]; }
        $args = array_filter(['h' => $h, 'dnt' => '1', 'autoplay' => $auto]);
        return ['type' => 'iframe', 'src' => 'https://player.vimeo.com/video/' . $m[1] . '?' . http_build_query($args)];
    }
    if (preg_match('#^(?:https?:)?//(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^\#]*&)?v=|shorts/|embed/|live/)|youtu\.be/)([\w-]{11})#i', $link, $m)) {
        return ['type' => 'iframe', 'src' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0' . ($auto ? '&autoplay=1' : '')];
    }
    if (preg_match('#\.(mp4|webm|mov|m4v)(\?.*)?$#i', $link)) { return ['type' => 'file', 'src' => $link]; }
    return null;
}
/** Attributes of a play button that opens the video in a pop-up player. */
function pe_video_attr($link) {
    $v = pe_video_source($link, true);
    return $v ? ' data-video="' . esc_url($v['src']) . '" data-video-type="' . $v['type'] . '"' : '';
}

/* The "Video Player" element: these links always give a player, also private Vimeo links and links with extra parameters */
add_action('init', function () {
    wp_embed_register_handler('pe_video', '#^https?://(?:www\.|player\.)?(?:kinescope\.io|vimeo\.com)/.+$#i', function ($m) {
        $v = pe_video_source($m[0]);
        if (!$v) { return '<a href="' . esc_url($m[0]) . '">' . esc_html($m[0]) . '</a>'; }
        return '<iframe src="' . esc_url($v['src']) . '" width="1280" height="720" title="Video" loading="lazy" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen style="border:0"></iframe>';
    });
});

/* "Single Image": with a video link the photo becomes a video cover with a play button */
add_action('vc_after_init', function () {
    if (!function_exists('vc_add_param')) { return; }
    vc_add_param('vc_single_image', pe_vc_phone('pe_phone', 'Photo for phones (optional)', ['weight' => 2]));
    vc_add_param('vc_single_image', ['type' => 'textfield', 'heading' => 'Video link', 'param_name' => 'pe_video', 'weight' => 1, 'admin_label' => true,
        'description' => 'Optional. Paste a Kinescope, Vimeo or YouTube link (or the address of an MP4 file from Media): the photo gets a play button and opens the video.']);
});
add_filter('vc_shortcode_output', function ($out, $obj, $atts, $tag = '') {
    if ($tag !== 'vc_single_image' || !is_string($out)) { return $out; }
    if (!empty($atts['pe_phone']) && ($src = pe_phone_source($atts['pe_phone']))) {
        $out = preg_replace_callback('#<img[^>]*>#', function ($m) use ($src) { return '<picture>' . $src . $m[0] . '</picture>'; }, $out, 1);
    }
    $out = preg_replace('#<figure class="#', '<figure' . pe_ratio_style($out) . ' class="', $out, 1);
    if (empty($atts['pe_video'])) { return $out; }
    $attr = pe_video_attr($atts['pe_video']);
    if (!$attr) { return $out; }
    if (strpos($out, 'pe-video') === false) { $out = preg_replace('#class="wpb_single_image#', 'class="pe-video wpb_single_image', $out, 1); }
    return preg_replace('#<figure class="#', '<figure role="button" tabindex="0" aria-label="Play video"' . $attr . ' class="', $out, 1);
}, 10, 4);

/* An empty page starts with "Add element / Add template" at once, without the "Select layout" question */
add_filter('vc_post_custom_layout_name', function ($name) { return $name === '' ? 'default' : $name; }, 20);

/* Photos of an article are never wider than its column: the browser takes a lighter copy of a large photo */
add_filter('wp_calculate_image_sizes', function ($sizes, $size) {
    $w = is_array($size) ? (int) $size[0] : 0;
    return is_singular('post') && $w > 850 ? '(max-width: 767px) 92vw, 850px' : $sizes;
}, 10, 2);
