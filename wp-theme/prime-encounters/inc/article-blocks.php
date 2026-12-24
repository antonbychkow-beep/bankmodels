<?php
/**
 * "Article blocks": small designed blocks an article is assembled from (Add Element > Article blocks,
 * and Templates > Default Templates > "Article block: ..."). They keep the width of the article column.
 * Nothing has a hidden default: an empty field is simply not shown.
 */
if (!defined('ABSPATH')) { exit; }

/* ---------------- helpers ---------------- */

function pe_ab_editing() { return (function_exists('vc_is_page_editable') && vc_is_page_editable()) || (is_preview() && current_user_can('edit_posts')); }
/** Rows of a "param_group" field that have at least one of the given keys filled. */
function pe_ab_rows($raw, $keys) {
    $j = is_string($raw) && $raw !== '' ? json_decode(rawurldecode($raw), true) : [];
    return array_values(array_filter(is_array($j) ? $j : [], function ($r) use ($keys) {
        foreach ($keys as $k) { if (is_array($r) && trim((string) ($r[$k] ?? '')) !== '') { return true; } }
        return false;
    }));
}
function pe_ab_p($s) { return nl2br(pe_t($s)); }
function pe_ab_h($s, $class = 'ab__title') { return trim((string) $s) === '' ? '' : '<h3 class="' . $class . '">' . pe_t($s) . '</h3>'; }
function pe_ab_img($id, $class, $sizes = '(max-width: 767px) 92vw, 850px', $phone = 0) {
    $id = (int) $id;
    $img = $id ? wp_get_attachment_image($id, 'large', false, ['sizes' => $sizes, 'loading' => 'lazy', 'decoding' => 'async']) : '';
    if ($img) { return '<span' . ($class === 'ab-img--own' ? pe_ratio_style($img) : '') . ' class="ab-img ' . $class . '">' . pe_phone_picture($img, $phone) . '</span>'; }
    return pe_ab_editing() ? '<span class="ab-img ab-img--empty ' . $class . '">Choose a photo</span>' : '';
}
/** Value of a link field ("url:...|title:...|target:...") as [url, title, target]. */
function pe_ab_link($raw) {
    $o = ['url' => '', 'title' => '', 'target' => ''];
    foreach (explode('|', (string) $raw) as $p) {
        $x = explode(':', $p, 2);
        if (count($x) === 2 && isset($o[$x[0]])) { $o[$x[0]] = trim(rawurldecode($x[1])); }
    }
    return $o;
}
/** The contact form of the same page when it has one, otherwise the one on the Home page. */
function pe_ab_contact_url() {
    $p = get_post(); $c = $p ? $p->post_content : '';
    $here = strpos($c, '[pe_contact') !== false || ($p && $p->post_type === 'post' && !preg_match('/\[pe_(faq|articles)[\s\]]/', $c));
    return $here ? '#contact' : home_url('/#contact');
}
function pe_ab_button($label, $link, $class = 'btn btn--gold') {
    if (trim((string) $label) === '') { return ''; }
    $l = pe_ab_link($link);
    return '<a class="' . $class . '" href="' . esc_url($l['url'] ?: pe_ab_contact_url()) . '"' . ($l['target'] ? ' target="_blank" rel="noopener"' : '') . '><span>' . pe_t($label) . '</span>' . pe_arrow() . '</a>';
}

/* ---------------- render ---------------- */

function pe_ab_html($name, $a, $content) {
    $g = function ($k) use ($a) { return is_array($a) && isset($a[$k]) ? $a[$k] : ''; };
    $rich = pe_rich($content);
    $o = ''; $mod = '';
    switch ($name) {
        case 'lead': $o = $rich; break;
        case 'note':
            if ($g('label') . $g('title') . $rich === '') { break; }
            $mod = $g('style') === 'dark' ? 'dark' : '';
            $o = ($g('label') !== '' ? '<p class="ab__label">' . pe_t($g('label')) . '</p>' : '') . pe_ab_h($g('title')) . '<div class="ab__text">' . $rich . '</div>';
            break;
        case 'columns':
            if ($rich !== '') { $o = pe_ab_h($g('title')) . '<div class="ab__text">' . $rich . '</div>'; }
            break;
        case 'checklist':
            foreach (pe_ab_rows($g('items'), ['text']) as $r) { $o .= '<li>' . pe_ab_p($r['text']) . '</li>'; }
            if ($o) { $mod = $g('style') === 'arrows' ? 'arrows' : ''; $o = pe_ab_h($g('title')) . '<ul class="ab-list">' . $o . '</ul>'; }
            break;
        case 'steps':
            foreach (pe_ab_rows($g('items'), ['title', 'text']) as $i => $r) {
                $o .= '<li><span class="ab-num">' . sprintf('%02d', $i + 1) . '</span><div>' . pe_ab_h($r['title'] ?? '', 'ab__sub') . (($r['text'] ?? '') !== '' ? '<p>' . pe_ab_p($r['text']) . '</p>' : '') . '</div></li>';
            }
            if ($o) { $o = pe_ab_h($g('title')) . '<ol class="ab-steps">' . $o . '</ol>'; }
            break;
        case 'compare':
            foreach (['left', 'right'] as $s) {
                $li = '';
                foreach (pe_ab_rows($g($s), ['text']) as $r) { $li .= '<li>' . pe_ab_p($r['text']) . '</li>'; }
                if ($li) { $o .= '<div class="ab-compare__col ab-compare__col--' . $s . '">' . pe_ab_h($g($s . '_title'), 'ab__sub') . '<ul class="ab-list">' . $li . '</ul></div>'; }
            }
            if ($o) { $o = pe_ab_h($g('title')) . '<div class="ab-compare">' . $o . '</div>'; }
            break;
        case 'numbers':
            foreach (pe_ab_rows($g('items'), ['value']) as $r) { $o .= '<div class="ab-stat"><b>' . pe_t($r['value']) . '</b><span>' . pe_ab_p($r['label'] ?? '') . '</span></div>'; }
            if ($o) { $o = pe_ab_h($g('title')) . '<div class="ab-stats">' . $o . '</div>'; }
            break;
        case 'table':
            $n = 0; $rows = pe_ab_rows($g('rows'), ['c1', 'c2', 'c3', 'c4']);
            foreach (array_merge([['c1' => $g('h1'), 'c2' => $g('h2'), 'c3' => $g('h3'), 'c4' => $g('h4')]], $rows) as $r) { for ($i = 1; $i < 5; $i++) { if (trim((string) ($r["c$i"] ?? '')) !== '') { $n = max($n, $i); } } }
            foreach ($rows as $r) { $o .= '<tr>'; for ($i = 1; $i <= $n; $i++) { $t = $i === 1 ? 'th scope="row"' : 'td'; $o .= "<$t>" . pe_ab_p($r["c$i"] ?? '') . '</' . substr($t, 0, 2) . '>'; } $o .= '</tr>'; }
            if ($o) {
                $h = ''; for ($i = 1; $i <= $n; $i++) { $h .= '<th scope="col">' . pe_t($g("h$i")) . '</th>'; }
                $o = pe_ab_h($g('title')) . '<div class="ab-table" tabindex="0"><table>' . ($g('h1') . $g('h2') . $g('h3') . $g('h4') !== '' ? '<thead><tr>' . $h . '</tr></thead>' : '') . '<tbody>' . $o . '</tbody></table></div>';
            }
            break;
        case 'accordion':
            foreach (pe_ab_rows($g('items'), ['title']) as $r) { $o .= '<details class="ab-acc"><summary><span>' . pe_t($r['title']) . '</span><i aria-hidden="true"></i></summary><p>' . pe_ab_p($r['text'] ?? '') . '</p></details>'; }
            if ($o) { $o = pe_ab_h($g('title')) . '<div class="ab-accs">' . $o . '</div>'; }
            break;
        case 'quote':
            if (trim($g('text')) === '') { break; }
            $ph = (int) $g('image') ? pe_ab_img($g('image'), 'ab-img--round', '96px') : '';
            $by = trim($g('author') . $g('role')) !== '' || $ph ? '<figcaption>' . $ph . '<span><b>' . pe_t($g('author')) . '</b>' . ($g('role') !== '' ? '<small>' . pe_t($g('role')) . '</small>' : '') . '</span></figcaption>' : '';
            $o = '<figure class="ab-quote"><div class="ab-quote__text">' . pe_ab_p($g('text')) . '</div>' . $by . '</figure>';
            break;
        case 'person':
            if ($g('name') . $rich === '') { break; }
            $o = '<div class="ab-person">' . pe_ab_img($g('image'), 'ab-img--round', '160px') . '<div>' . ($g('role') !== '' ? '<p class="ab__label">' . pe_t($g('role')) . '</p>' : '') . pe_ab_h($g('name')) . '<div class="ab__text">' . $rich . '</div></div></div>';
            break;
        case 'photo':
            $im = pe_ab_img($g('image'), 'ab-img--' . (in_array($g('shape'), ['square', 'wide', 'tall'], true) ? $g('shape') : 'own'), '(max-width: 767px) 92vw, 850px', $g('image_m'));
            if ($im) { $o = '<figure class="ab-photo">' . $im . ($g('caption') !== '' ? '<figcaption>' . pe_ab_p($g('caption')) . '</figcaption>' : '') . '</figure>'; }
            break;
        case 'gallery':
            $ids = array_filter(array_map('intval', explode(',', $g('images')))); $n = $g('cols') === '3' ? 3 : 2;
            foreach ($ids ?: (pe_ab_editing() ? array_fill(0, $n, 0) : []) as $id) { $o .= pe_ab_img($id, $g('shape') === 'tall' ? 'ab-img--tall' : 'ab-img--square', '(max-width: 767px) 46vw, 420px'); }
            if ($o) { $o = '<figure class="ab-photo"><div class="ab-gallery ab-gallery--' . $n . '">' . $o . '</div>' . ($g('caption') !== '' ? '<figcaption>' . pe_ab_p($g('caption')) . '</figcaption>' : '') . '</figure>'; }
            break;
        case 'photo_text':
            $im = pe_ab_img($g('image'), 'ab-img--' . ($g('shape') === 'tall' ? 'tall' : 'square'), '(max-width: 767px) 92vw, 420px', $g('image_m'));
            if ($im === '' && $g('title') . $rich === '') { break; }
            $mod = $g('side') === 'right' ? 'right' : '';
            $o = '<div class="ab-split">' . $im . '<div>' . pe_ab_h($g('title')) . '<div class="ab__text">' . $rich . '</div>' . pe_ab_button($g('button'), $g('link')) . '</div></div>';
            break;
        case 'cards':
            foreach (pe_ab_rows($g('items'), ['title', 'text', 'image']) as $r) { $o .= '<div class="ab-card">' . ((int) ($r['image'] ?? 0) ? pe_ab_img($r['image'], 'ab-img--square', '(max-width: 767px) 92vw, 420px') : '') . pe_ab_h($r['title'] ?? '', 'ab__sub') . (($r['text'] ?? '') !== '' ? '<p>' . pe_ab_p($r['text']) . '</p>' : '') . '</div>'; }
            if ($o) { $o = pe_ab_h($g('title')) . '<div class="ab-cards ab-cards--' . ($g('cols') === '3' ? 3 : 2) . '">' . $o . '</div>'; }
            break;
        case 'banner':
            if (trim($g('title') . $g('text') . $g('button')) === '') { break; }
            $im = (int) $g('image') ? wp_get_attachment_image((int) $g('image'), 'large', false, ['class' => 'ab-banner__bg', 'loading' => 'lazy', 'sizes' => '(max-width: 767px) 92vw, 850px', 'alt' => '']) : '';
            $im = pe_phone_picture($im, $g('image_m'));
            $o = '<div class="ab-banner' . ($im ? ' ab-banner--photo' : '') . '">' . $im . '<div>' . pe_ab_h($g('title')) . ($g('text') !== '' ? '<p>' . pe_ab_p($g('text')) . '</p>' : '') . pe_ab_button($g('button'), $g('link')) . '</div></div>';
            break;
        case 'button': $o = pe_ab_button($g('button'), $g('link')); $mod = $g('align') === 'center' ? 'center' : ''; break;
        case 'read_also':
            $l = pe_ab_link($g('link')); $id = $l['url'] ? url_to_postid($l['url']) : 0;
            $t = $g('title') !== '' ? $g('title') : ($id ? html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8') : $l['title']);
            if ($l['url'] && $t !== '') { $o = '<a class="ab-read" href="' . esc_url($l['url']) . '">' . ($id && get_post_thumbnail_id($id) ? pe_ab_img(get_post_thumbnail_id($id), 'ab-img--square', '160px') : '') . '<span><small>' . pe_t($g('label') !== '' ? $g('label') : 'Read also') . '</small><b>' . pe_t($t) . '</b></span>' . pe_arrow() . '</a>'; }
            break;
        case 'divider': $o = '<span class="ab-divider" role="presentation"><i></i></span>'; break;
    }
    if ($o === '') {
        if (!pe_ab_editing()) { return ''; }
        $o = '<p class="ab-hint">' . esc_html(pe_ab_map()[$name]['name']) . ': open this block and fill it in</p>';
    }
    return '<div class="ab ab--' . $name . ($mod ? ' ab--' . $mod : '') . '">' . $o . '</div>';
}

/* ---------------- fields ---------------- */

function pe_ab_map() {
    static $m = null;
    if ($m) { return $m; }
    $f = function ($type, $name, $heading, $desc = '', $x = []) { return ['type' => $type, 'param_name' => $name, 'heading' => $heading, 'description' => $desc] + $x; };
    $t = function ($name, $heading, $desc = '') use ($f) { return $f('textfield', $name, $heading, $desc, ['admin_label' => true]); };
    $long = function ($name, $heading, $desc = '') use ($f) { return $f('textarea', $name, $heading, $desc); };
    $img = function ($name = 'image', $heading = 'Photo', $desc = '') use ($f) { return $f('attach_image', $name, $heading, $desc); };
    $sel = function ($name, $heading, $values, $desc = '') use ($f) { return $f('dropdown', $name, $heading, $desc, ['value' => $values]); };
    $group = function ($name, $heading, $params) use ($f) { return $f('param_group', $name, $heading, 'Add, remove and reorder the items.', ['value' => '', 'params' => $params]); };
    $html = $f('textarea_html', 'content', 'Text');
    $title = $t('title', 'Heading', 'Optional.');
    $button = [$t('button', 'Button label', 'Leave empty if no button is needed.'), $f('vc_link', 'link', 'Button link', 'Leave empty to open the contact form.')];
    $shape = ['Square' => '', 'Vertical' => 'tall'];
    $m = [
        'lead' => ['Opening paragraph', 'Large elegant text for the beginning of an article.', [$html]],
        'note' => ['Highlighted text', 'A framed box: advice, important note, key takeaway.', [$t('label', 'Small label', 'For example: GOOD TO KNOW.'), $title, $html, $sel('style', 'Background', ['Light' => '', 'Dark' => 'dark'])]],
        'columns' => ['Text in two columns', 'Long text in two columns (one column on phones).', [$title, $html]],
        'checklist' => ['Checklist', 'A list with golden check marks or arrows.', [$title, $sel('style', 'Marks', ['Check marks' => '', 'Arrows' => 'arrows']), $group('items', 'Points', [$f('textarea', 'text', 'Text', '', ['admin_label' => true])])]],
        'steps' => ['Numbered steps', 'Step 01, 02, 03 with a heading and a text.', [$title, $group('items', 'Steps', [$t('title', 'Step heading'), $long('text', 'Text')])]],
        'compare' => ['Comparison', 'Two lists side by side: do and don’t, pros and cons.', [$title, $t('left_title', 'Left list: heading'), $group('left', 'Left list', [$f('textarea', 'text', 'Text', '', ['admin_label' => true])]), $t('right_title', 'Right list: heading'), $group('right', 'Right list', [$f('textarea', 'text', 'Text', '', ['admin_label' => true])])]],
        'numbers' => ['Numbers', 'Large golden figures with captions.', [$title, $group('items', 'Numbers', [$t('value', 'Number', 'For example: 24 h, 100%.'), $t('label', 'Caption')])]],
        'table' => ['Table', 'Up to four columns.', [$title, $t('h1', 'Column 1: heading'), $t('h2', 'Column 2: heading'), $t('h3', 'Column 3: heading', 'Leave empty if there are only two columns.'), $t('h4', 'Column 4: heading'), $group('rows', 'Rows', [$t('c1', 'Column 1'), $t('c2', 'Column 2'), $t('c3', 'Column 3'), $t('c4', 'Column 4')])]],
        'accordion' => ['Accordion', 'Headings that open a text when clicked.', [$title, $group('items', 'Items', [$t('title', 'Heading'), $long('text', 'Text')])]],
        'quote' => ['Quote with author', 'Large quote, name, position and a small photo.', [$long('text', 'Quote'), $t('author', 'Name', 'Optional.'), $t('role', 'Position', 'Optional.'), $img('image', 'Photo', 'Optional, shown as a small circle.')]],
        'person' => ['Expert or author', 'Round photo, name, position and a text.', [$img(), $t('name', 'Name'), $t('role', 'Position'), $html]],
        'photo' => ['Photo with caption', 'One photo with a line of text under it.', [$img(), pe_vc_phone(), $t('caption', 'Caption', 'Optional.'), $sel('shape', 'Shape', ['As in the file' => '', 'Square' => 'square', 'Vertical' => 'tall', 'Horizontal' => 'wide'])]],
        'gallery' => ['Photo gallery', 'Several photos in two or three columns.', [$f('attach_images', 'images', 'Photos'), $sel('cols', 'Columns', ['2' => '', '3' => '3']), $sel('shape', 'Shape', $shape), $t('caption', 'Caption', 'Optional.')]],
        'photo_text' => ['Photo and text', 'Photo on one side, text on the other, optional button.', array_merge([$img(), pe_vc_phone(), $sel('side', 'Photo position (computers)', ['Left' => '', 'Right' => 'right']), $sel('shape', 'Photo shape', $shape), $title, $html], $button)],
        'cards' => ['Cards', 'Two or three cards with a heading, a text and an optional photo.', [$title, $sel('cols', 'Columns', ['2' => '', '3' => '3']), $group('items', 'Cards', [$t('title', 'Heading'), $long('text', 'Text'), $img('image', 'Photo', 'Optional.')])]],
        'banner' => ['Banner with button', 'Dark banner that invites to the contact form or another page.', array_merge([$t('title', 'Heading'), $long('text', 'Text')], $button, [$img('image', 'Background photo', 'Optional.'), pe_vc_phone('image_m', 'Background photo for phones (optional)')])],
        'button' => ['Button', 'One golden button.', array_merge($button, [$sel('align', 'Position', ['Left' => '', 'Center' => 'center'])])],
        'read_also' => ['Read also', 'A link to another article with its photo and title.', [$f('vc_link', 'link', 'Article', 'Press “Select URL” and choose an article.'), $t('label', 'Small label', 'Leave empty for “Read also”.'), $t('title', 'Title', 'Leave empty to use the title of the article.')]],
        'divider' => ['Divider', 'A thin golden line between two parts.', []],
    ];
    foreach ($m as $k => $v) { $m[$k] = ['name' => $v[0], 'description' => $v[1], 'params' => $v[2]]; }
    return $m;
}

foreach (['lead', 'note', 'columns', 'checklist', 'steps', 'compare', 'numbers', 'table', 'accordion', 'quote', 'person', 'photo', 'gallery', 'photo_text', 'cards', 'banner', 'button', 'read_also', 'divider'] as $pe_ab) {
    add_shortcode('pe_a_' . $pe_ab, function ($atts, $content = '') use ($pe_ab) { return pe_ab_html($pe_ab, $atts, $content); });
}
add_action('vc_before_init', function () {
    if (!function_exists('vc_map')) { return; }
    $w = 60;
    foreach (pe_ab_map() as $k => $d) {
        vc_map(['name' => $d['name'], 'base' => 'pe_a_' . $k, 'category' => 'Article blocks', 'description' => $d['description'], 'params' => $d['params'],
            'icon' => 'icon-wpb-layer-shape-text', 'weight' => $w--, 'show_settings_on_create' => (bool) $d['params']]);
    }
});

/* ---------------- templates ---------------- */

/** Shortcode of a block with sample texts. Lists are given as arrays. */
function pe_ab_sc($name, $atts = [], $content = null) {
    $s = '[pe_a_' . $name;
    foreach ($atts as $k => $v) { $s .= ' ' . $k . '="' . (is_array($v) ? rawurlencode(wp_json_encode($v)) : esc_attr($v)) . '"'; }
    return $s . ']' . ($content === null ? '' : $content . '[/pe_a_' . $name . ']');
}
function pe_ab_samples() {
    $p = '<p>Write your text here. Select a word to make it bold or to add a link.</p>';
    $txt = [['text' => 'First point'], ['text' => 'Second point'], ['text' => 'Third point']];
    $items = [['title' => 'First heading', 'text' => 'Write your text here.'], ['title' => 'Second heading', 'text' => 'Write your text here.'], ['title' => 'Third heading', 'text' => 'Write your text here.']];
    return [
        'lead' => pe_ab_sc('lead', [], '<p>Open the article with one or two beautiful sentences.</p>'),
        'note' => pe_ab_sc('note', ['label' => 'GOOD TO KNOW', 'title' => 'Heading'], $p),
        'note_dark' => pe_ab_sc('note', ['label' => 'IMPORTANT', 'title' => 'Heading', 'style' => 'dark'], $p),
        'columns' => pe_ab_sc('columns', ['title' => 'Heading'], $p . $p . $p . $p),
        'checklist' => pe_ab_sc('checklist', ['title' => 'Heading', 'items' => $txt]),
        'steps' => pe_ab_sc('steps', ['title' => 'Heading', 'items' => $items]),
        'compare' => pe_ab_sc('compare', ['title' => 'Heading', 'left_title' => 'Do', 'left' => $txt, 'right_title' => 'Don’t', 'right' => $txt]),
        'numbers' => pe_ab_sc('numbers', ['items' => [['value' => '00', 'label' => 'Caption'], ['value' => '00', 'label' => 'Caption'], ['value' => '00', 'label' => 'Caption']]]),
        'table' => pe_ab_sc('table', ['title' => 'Heading', 'h1' => 'Column 1', 'h2' => 'Column 2', 'h3' => 'Column 3', 'rows' => [['c1' => 'First row', 'c2' => 'Text', 'c3' => 'Text'], ['c1' => 'Second row', 'c2' => 'Text', 'c3' => 'Text'], ['c1' => 'Third row', 'c2' => 'Text', 'c3' => 'Text']]]),
        'accordion' => pe_ab_sc('accordion', ['title' => 'Heading', 'items' => $items]),
        'quote' => pe_ab_sc('quote', ['text' => '“Your quote here.”', 'author' => 'Name', 'role' => 'Position']),
        'person' => pe_ab_sc('person', ['name' => 'Name', 'role' => 'POSITION'], $p),
        'photo' => pe_ab_sc('photo', ['caption' => 'Photo caption']),
        'gallery' => pe_ab_sc('gallery', []),
        'gallery3' => pe_ab_sc('gallery', ['cols' => '3']),
        'photo_text' => pe_ab_sc('photo_text', ['title' => 'Heading'], $p),
        'photo_text_r' => pe_ab_sc('photo_text', ['title' => 'Heading', 'side' => 'right'], $p),
        'cards' => pe_ab_sc('cards', ['title' => 'Heading', 'items' => array_slice($items, 0, 2)]),
        'cards3' => pe_ab_sc('cards', ['title' => 'Heading', 'cols' => '3', 'items' => $items]),
        'banner' => pe_ab_sc('banner', ['title' => 'Begin your story', 'text' => 'Tell us about yourself in complete confidence.', 'button' => 'PRIVATE ENQUIRY']),
        'button' => pe_ab_sc('button', ['button' => 'PRIVATE ENQUIRY']),
        'read_also' => pe_ab_sc('read_also', []),
        'divider' => pe_ab_sc('divider'),
    ];
}
/** [name, content] for the Templates panel: ready articles, then single blocks. */
function pe_ab_templates() {
    $s = pe_ab_samples();
    $text = pe_tpl_text('<h2>Heading</h2><p>Write your text here. Select a word to make it bold or to add a link.</p>');
    $make = function ($keys) use ($s, $text) { return implode('', array_map(function ($k) use ($s, $text) { return pe_tpl_row($k === 'text' ? $text : $s[$k]); }, $keys)) . pe_tpl_article_end(); };
    $out = [
        ['ARTICLE: guide (steps, checklist, advice)', $make(['lead', 'text', 'steps', 'note', 'text', 'checklist', 'photo', 'text', 'quote', 'banner'])],
        ['ARTICLE: photo story (photos and text)', $make(['lead', 'photo', 'text', 'photo_text', 'photo_text_r', 'quote', 'gallery', 'text', 'banner'])],
        ['ARTICLE: comparison (table, pros and cons)', $make(['lead', 'text', 'table', 'compare', 'note_dark', 'text', 'cards', 'accordion', 'banner'])],
        ['ARTICLE: expert opinion (interview)', $make(['lead', 'person', 'text', 'quote', 'text', 'numbers', 'photo', 'text', 'read_also', 'banner'])],
        ['ARTICLE: all article blocks (choose and delete the rest)', $make(array_keys($s))],
    ];
    $names = ['note_dark' => 'Highlighted text, dark', 'gallery' => 'Photo gallery, 2 columns', 'gallery3' => 'Photo gallery, 3 columns', 'photo_text' => 'Photo left, text right', 'photo_text_r' => 'Photo right, text left', 'cards' => 'Two cards', 'cards3' => 'Three cards'];
    foreach ($s as $k => $c) { $out[] = ['Article block: ' . lcfirst($names[$k] ?? pe_ab_map()[$k]['name']), pe_tpl_row($c)]; }
    return $out;
}
