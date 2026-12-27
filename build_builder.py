#!/usr/bin/env python3
"""Turns the generated home page into WPBakery-ready shortcodes.

Run after build_theme.py. It reads wp-theme/prime-encounters/front-page.php + template-parts,
extracts every editable text as a shortcode attribute (the current wording stays the default),
writes inc/builder-render.php (the render functions) and rewrites front-page.php so that it
prints the page content (shortcodes) of the Home page.
The hand-written inc/builder.php registers the elements in WPBakery (vc_map).
"""
import re, html, json, pathlib

T = pathlib.Path(__file__).parent / "wp-theme" / "prime-encounters"
NB = "\u00a0"

def plain(s):
    """HTML text -> plain text for a text field (<br> becomes ' || ')."""
    s = re.sub(r'<br\s*/?>', ' || ', s)
    return html.unescape(s).strip()

def rich(s):
    return s.replace('&nbsp;', NB).strip()

def sub_all(src, pattern, repl, minimum=1, flags=re.S):
    out, n = re.subn(pattern, repl, src, flags=flags)
    assert n >= minimum, ("pattern not found", pattern[:70])
    return out

def phpq(v):
    return json.dumps(v, ensure_ascii=False)

front = (T / "front-page.php").read_text()
contact = (T / "template-parts/contact.php").read_text()
faq = (T / "template-parts/faq.php").read_text()

def section(src, cls):
    m = re.search(r'<section class="' + cls + r'"[^>]*>.*?</section>', src, re.S)
    assert m, cls
    return m.group(0)

funcs = []     # (tag, php function source)
defaults = {}  # tag -> {attr: default}
items_defaults = {}

def echo_t(key):
    return "<?php echo pe_t($a['%s']); ?>" % key

def acc_loop():
    return ("<?php foreach ($items as $i => $it) : ?>\n"
            "          <div class=\"acc__item\"><button class=\"acc__head\" type=\"button\" aria-expanded=\"false\"><span class=\"acc__num\"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span><span class=\"acc__title\"><?php echo pe_t($it['title']); ?></span><span class=\"acc__line\"></span><span class=\"acc__dot\"></span></button><div class=\"acc__body\"><div><?php echo pe_text($it['text']); ?></div></div></div>\n"
            "<?php endforeach; ?>")

ACC_RE = r'<div class="acc__item[^"]*">\s*<button class="acc__head"[^>]*><span class="acc__num">\d+</span><span class="acc__title">(.*?)</span>.*?<div class="acc__body"><div><p>(.*?)</p></div></div>\s*</div>'

def take_items(sec):
    its = [{"title": plain(t), "text": plain(x)} for t, x in re.findall(ACC_RE, sec, re.S)]
    assert its
    first = re.search(ACC_RE, sec, re.S)
    start = sec.rfind('<div class="acc__item', 0, first.start() + 5)
    # everything from the first item to the end of the last item
    last = list(re.finditer(ACC_RE, sec, re.S))[-1]
    return its, sec[:first.start()] + acc_loop() + sec[last.end():]

def image_fix(sec, name, key):
    sec = sec_re(sec, r'src="<\?php echo esc_url\(PE_URI\); \?>/assets/img/%s\.webp"' % name,
                 'src="<?php echo esc_url(pe_img_src($a[\'%s\'], \'%s.webp\')); ?>"' % (key, name))
    sec = sec_re(sec, r'srcset="[^"]*" sizes="([^"]*)"',
                 lambda m: "<?php echo pe_img_srcset($a['%s'], '%s', '%s'); ?>" % (key, name, m.group(1)))
    return sec

def sec_re(s, pat, repl):
    out, n = re.subn(pat, repl, s, count=1, flags=re.S)
    assert n == 1, pat[:60]
    return out

def make(tag, body, attrs, items=None, content=None):
    """body = PHP/HTML template that uses $a / $items / $content"""
    pre = "    $a = shortcode_atts(pe_sc_defaults('%s'), $atts, '%s');\n" % (tag, tag)
    if items is not None:
        pre += "    $items = pe_items($a['items'], pe_sc_items_default('%s'));\n" % tag
    if content is not None:
        pre += "    $content = trim((string) $content) !== '' ? $content : pe_sc_content_default('%s');\n" % tag
    funcs.append("function pe_sc_%s($atts = [], $content = '') {\n%s    ob_start(); ?>\n%s\n<?php\n    return ob_get_clean();\n}\nadd_shortcode('%s', 'pe_sc_%s');\n" % (tag, pre, body, tag, tag))
    defaults[tag] = attrs
    if items is not None:
        items_defaults[tag] = items
    if content is not None:
        defaults.setdefault("_content", {})[tag] = content

# ------------------------------------------------------------------ hero
s = section(front, 'hero')
tag_default = plain(re.search(r'<span class="brandmark__tag">(.*?)</span>', s).group(1))
s = sec_re(s, r'<span class="brandmark__tag">.*?</span>', '<span class="brandmark__tag">' + echo_t('tagline') + '</span>')
make('pe_hero', s, {'tagline': tag_default})

# ------------------------------------------------------------------ introduction
s = section(front, 'section intro')
a = {}
a['eyebrow'] = plain(re.search(r'<p class="eyebrow" data-reveal>(.*?)</p>', s).group(1))
a['title'] = plain(re.search(r'<h2 class="h-display[^"]*" data-reveal>(.*?)</h2>', s).group(1))
a['play'] = plain(re.search(r'<span class="play__label">(.*?)</span>', s).group(1))
a['lead'] = plain(re.search(r'<p class="lead" data-reveal>(.*?)</p>', s).group(1))
a['button'] = plain(re.search(r'<a class="btn btn--outline btn--block" href="#contact" data-reveal><span>(.*?)</span>', s).group(1))
a['image'] = ''
s = sub_all(s, r'<p class="eyebrow" data-reveal>.*?</p>', '<p class="eyebrow" data-reveal>' + echo_t('eyebrow') + '</p>', 2)
s = sub_all(s, r'(<h2 class="h-display[^"]*" data-reveal>).*?</h2>', lambda m: m.group(1) + echo_t('title') + '</h2>', 2)
s = sec_re(s, r'<span class="play__label">.*?</span>', '<span class="play__label">' + echo_t('play') + '</span>')
s = sec_re(s, r'<p class="lead" data-reveal>.*?</p>', '<p class="lead" data-reveal>' + echo_t('lead') + '</p>')
s = sec_re(s, r'(<a class="btn btn--outline btn--block" href="#contact" data-reveal><span>).*?(</span>)', lambda m: m.group(1) + echo_t('button') + m.group(2))
its, s = take_items(s)
s = image_fix(s, 'intro', 'image')
a['items'] = ''
make('pe_intro', s, a, items=its)

# ------------------------------------------------------------------ travel
s = section(front, 'section travel')
a = {}
a['eyebrow'] = plain(re.search(r'<p class="eyebrow" data-reveal>(.*?)</p>', s).group(1))
a['title'] = plain(re.search(r'<h2 class="h-display[^"]*" data-reveal>(.*?)</h2>', s).group(1))
a['lead'] = plain(re.search(r'<p class="lead" data-reveal>(.*?)</p>', s).group(1))
a['button'] = plain(re.search(r'<a class="btn btn--outline btn--block" href="#contact" data-reveal><span>(.*?)</span>', s).group(1))
s = sec_re(s, r'<p class="eyebrow" data-reveal>.*?</p>', '<p class="eyebrow" data-reveal>' + echo_t('eyebrow') + '</p>')
s = sec_re(s, r'(<h2 class="h-display[^"]*" data-reveal>).*?</h2>', lambda m: m.group(1) + echo_t('title') + '</h2>')
s = sec_re(s, r'<p class="lead" data-reveal>.*?</p>', '<p class="lead" data-reveal>' + echo_t('lead') + '</p>')
s = sec_re(s, r'(<a class="btn btn--outline btn--block" href="#contact" data-reveal><span>).*?(</span>)', lambda m: m.group(1) + echo_t('button') + m.group(2))
its, s = take_items(s)
a['items'] = ''
make('pe_travel', s, a, items=its)

# ------------------------------------------------------------------ portfolios
s = section(front, 'section portfolios')
a = {}
a['eyebrow'] = plain(re.search(r'<p class="eyebrow" data-reveal>(.*?)</p>', s).group(1))
a['title'] = plain(re.search(r'<h2 class="h-display[^"]*" data-reveal>(.*?)</h2>', s).group(1))
a['private'] = plain(re.search(r'<span class="lock__label">(.*?)</span>', s).group(1))
a['note'] = plain(re.search(r'<p class="note" data-reveal>(.*?)</p>', s).group(1))
a['button'] = plain(re.search(r'<a class="btn btn--gold btn--block btn--shine" href="#contact" data-reveal>.*?<span>(.*?)</span></a>', s, re.S).group(1))
pt = re.search(r'<div class="port-text" data-reveal>\s*(.*?)\s*</div>', s, re.S)
port_content = rich(re.sub(r'\n\s*', '\n', pt.group(1)))
port_content = port_content.replace('<?php echo esc_url(pe_articles_url()); ?>', '/articles/')
s = sec_re(s, r'<p class="eyebrow" data-reveal>.*?</p>', '<p class="eyebrow" data-reveal>' + echo_t('eyebrow') + '</p>')
s = sec_re(s, r'(<h2 class="h-display[^"]*" data-reveal>).*?</h2>', lambda m: m.group(1) + echo_t('title') + '</h2>')
s = sec_re(s, r'(<div class="port-text" data-reveal>).*?(</div>)', lambda m: m.group(1) + "\n          <?php echo pe_rich($content); ?>\n        " + m.group(2))
s = sub_all(s, r'<span class="lock__label">.*?</span>', '<span class="lock__label">' + echo_t('private') + '</span>', 2)
s = sec_re(s, r'<p class="note" data-reveal>.*?</p>', '<p class="note" data-reveal>' + echo_t('note') + '</p>')
s = sec_re(s, r'(<a class="btn btn--gold btn--block btn--shine" href="#contact" data-reveal>.*?<span>).*?(</span></a>)', lambda m: m.group(1) + echo_t('button') + m.group(2))
make('pe_portfolios', s, a, content=port_content)

# ------------------------------------------------------------------ contact
s = contact
a = {}
a['title'] = plain(re.search(r'<h2 class="h-display h-display--sm contact__title">(.*?)</h2>', s).group(1))
labels = re.findall(r'<span>([^<]*)</span><i></i>', s)
assert len(labels) == 4, labels
for k, l in zip(['label_name', 'label_email', 'label_phone', 'label_message'], labels):
    a[k] = plain(l)
a['button'] = plain(re.search(r'<button class="btn btn--gold btn--shine contact__btn" type="submit"><span>(.*?)</span>', s).group(1))
a['image'] = ''
s = sec_re(s, r'(<h2 class="h-display h-display--sm contact__title">).*?</h2>', lambda m: m.group(1) + echo_t('title') + '</h2>')
for k, l in zip(['label_name', 'label_email', 'label_phone', 'label_message'], labels):
    s = sec_re(s, r'<span>' + re.escape(l) + r'</span><i></i>', '<span>' + echo_t(k) + '</span><i></i>')
s = sec_re(s, r'(<button class="btn btn--gold btn--shine contact__btn" type="submit"><span>).*?(</span>)', lambda m: m.group(1) + echo_t('button') + m.group(2))
s = image_fix(s, 'contact', 'image')
make('pe_contact', s, a)

# ------------------------------------------------------------------ faq
s = faq
a = {}
a['eyebrow'] = plain(re.search(r'<p class="eyebrow" data-reveal>(.*?)</p>', s).group(1))
a['title'] = plain(re.search(r'<h2 class="h-display[^"]*" data-reveal>(.*?)</h2>', s).group(1))
a['text'] = plain(re.search(r'<p class="body-text" data-reveal>(.*?)</p>', s).group(1))
a['button'] = plain(re.search(r'data-reveal><span>(MORE[^<]*)</span>', s).group(1))
a['image'] = ''
s = sec_re(s, r'<p class="eyebrow" data-reveal>.*?</p>', '<p class="eyebrow" data-reveal>' + echo_t('eyebrow') + '</p>')
s = sec_re(s, r'(<h2 class="h-display[^"]*" data-reveal>).*?</h2>', lambda m: m.group(1) + echo_t('title') + '</h2>')
s = sec_re(s, r'<p class="body-text" data-reveal>.*?</p>', '<p class="body-text" data-reveal>' + echo_t('text') + '</p>')
s = sec_re(s, r'(data-reveal><span>)MORE[^<]*(</span>)', lambda m: m.group(1) + echo_t('button') + m.group(2))
s = sec_re(s, r'<\?php foreach \(pe_faq_items\(\) as \$i => \$f\) : \?>.*?<\?php endforeach; \?>',
           "<?php foreach ($items as $i => $it) : ?>\n          <div class=\"acc__item\"><button class=\"acc__head\" type=\"button\" aria-expanded=\"false\"><span class=\"acc__num\"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span><span class=\"acc__title\"><?php echo pe_t($it['title']); ?></span><span class=\"acc__line\"></span><span class=\"acc__dot\"></span></button><div class=\"acc__body\"><div><?php echo pe_text($it['text']); ?></div></div></div>\n<?php endforeach; ?>")
s = image_fix(s, 'faq', 'image')
faq_items = json.load(open(pathlib.Path(__file__).parent / 'faq-defaults.json'))
a['items'] = ''
make('pe_faq', s, a, items=faq_items)

# ------------------------------------------------------------------ articles
s = section(front, 'section articles-home')
a = {}
a['eyebrow'] = plain(re.search(r'<p class="eyebrow" data-reveal>(.*?)</p>', s).group(1))
a['title'] = plain(re.search(r'<h2 class="h-display[^"]*" data-reveal>(.*?)</h2>', s).group(1))
a['text'] = plain(re.search(r'<p class="body-text" data-reveal>(.*?)</p>', s).group(1))
a['link'] = plain(re.search(r'<a class="link link--all".*?data-reveal><span>(.*?)</span>', s, re.S).group(1))
a['count'] = '6'
s = sec_re(s, r'<p class="eyebrow" data-reveal>.*?</p>', '<p class="eyebrow" data-reveal>' + echo_t('eyebrow') + '</p>')
s = sec_re(s, r'(<h2 class="h-display[^"]*" data-reveal>).*?</h2>', lambda m: m.group(1) + echo_t('title') + '</h2>')
s = sec_re(s, r'<p class="body-text" data-reveal>.*?</p>', '<p class="body-text" data-reveal>' + echo_t('text') + '</p>')
s = sec_re(s, r'(<a class="link link--all".*?data-reveal><span>).*?(</span>)', lambda m: m.group(1) + echo_t('link') + m.group(2))
s = sec_re(s, r"'posts_per_page' => 6", "'posts_per_page' => max(1, min(12, (int) $a['count']))")
make('pe_articles', s, a)

# ------------------------------------------------------------------ write files
out = ["<?php\n/* GENERATED by build_builder.py — do not edit by hand. Render functions of the home-page elements. */\nif (!defined('ABSPATH')) { exit; }\n"]
out += funcs
content_defaults = defaults.pop("_content")
out.append("function pe_sc_defaults($tag) {\n    static $d = null;\n    if ($d === null) { $d = json_decode(%s, true); }\n    return $d[$tag] ?? [];\n}\n" % phpq(json.dumps(defaults, ensure_ascii=False)))
out.append("function pe_sc_items_default($tag) {\n    static $d = null;\n    if ($d === null) { $d = json_decode(%s, true); }\n    return $d[$tag] ?? [];\n}\n" % phpq(json.dumps(items_defaults, ensure_ascii=False)))
out.append("function pe_sc_content_default($tag) {\n    static $d = null;\n    if ($d === null) { $d = json_decode(%s, true); }\n    return $d[$tag] ?? '';\n}\n" % phpq(json.dumps(content_defaults, ensure_ascii=False)))
(T / "inc/builder-render.php").write_text("\n".join(out))
(T / "front-page.php").write_text("<?php get_header(); ?>\n<?php\nwhile (have_posts()) : the_post();\n    $pe_c = get_the_content();\n    echo apply_filters('the_content', trim($pe_c) !== '' ? $pe_c : pe_default_home());\nendwhile;\n?>\n<?php get_footer(); ?>\n")

# ------------------------------------------------------------------ photo fields (patched into the generated render code)
R = T / "inc/builder-render.php"
src = R.read_text()
SIZES = "(max-width: 767px) 92vw, (max-width: 1099px) 46vw, 420px"
def img_swap(src, name, key):
    pat_src = 'src="<?php echo esc_url(PE_URI); ?>/assets/img/%s.webp"' % name
    assert src.count(pat_src) >= 1, name
    i = src.index(pat_src)
    src = src[:i] + 'src="<?php echo esc_url(pe_img_src($a[\'%s\'], \'%s.webp\')); ?>"' % (key, name) + src[i + len(pat_src):]
    m = re.compile(r'srcset="<\?php echo esc_url\(PE_URI\); \?>/assets/img/%s-600\.webp 600w, .*?" sizes="[^"]*"' % name, re.S).search(src, i)
    assert m, name
    return src[:m.start()] + "<?php echo pe_img_srcset($a['%s'], '%s', '%s'); ?>" % (key, name, SIZES) + src[m.end():]
a0 = src.index('<figure class="stack__slide">')
a1 = src.index('</figure>', src.rindex('<figure class="stack__slide">')) + len('</figure>')
src = src[:a0] + "<?php echo pe_stack_html($a); ?>" + src[a1:]
src = src.replace('<span class="stack__segs" data-segs><i></i><i></i><i></i></span>', '<span class="stack__segs" data-segs><?php echo str_repeat("<i></i>", max(1, pe_stack_count($a))); ?></span>')
for key, name in (('c1', 'port1'), ('c2', 'port2'), ('c3', 'port3')):
    # collage images come after the stack, so search from the portfolios function on
    head, tail = src.split("function pe_sc_pe_portfolios", 1)
    tail = img_swap(tail, name, key)
    src = head + "function pe_sc_pe_portfolios" + tail
for tag in ('pe_hero', 'pe_intro', 'pe_travel', 'pe_portfolios'):
    src = src.replace("shortcode_atts(pe_sc_defaults('%s')," % tag, "shortcode_atts(pe_sc_defaults('%s') + pe_sc_extra('%s')," % (tag, tag))
# hero: slides come from the element (add / remove / reorder), else Settings > Prime Encounters, else the theme photos
h0 = src.index("<?php\n$slides = pe_default_hero();")
h1 = src.index("endforeach; ?>", h0) + len("endforeach; ?>")
src = src[:h0] + "<?php echo pe_hero_html($a); ?>" + src[h1:]
src = src.replace('<div class="hero__dots" data-hero-dots aria-hidden="true"><i></i><i></i><i></i></div>', '<div class="hero__dots" data-hero-dots aria-hidden="true"><?php echo str_repeat("<i></i>", max(1, pe_hero_count($a))); ?></div>')
# hero heading: own text instead of the logo; photo side in Introduction and Elite Travel
src, n = re.subn(r'(<img class="brandmark__logo".*?loading="eager">)', lambda m: "<?php if ($pe_h = pe_hero_title($a)) : echo $pe_h; else : ?>" + m.group(1) + "<?php endif; ?>", src, count=1, flags=re.S)
assert n == 1
for tag in ('pe_intro', 'pe_travel'):
    i = src.index("function pe_sc_" + tag); j = src.index('<div class="container split">', i)
    src = src[:j] + '<div class="container split<?php echo pe_side_class($a); ?>">' + src[j + len('<div class="container split">'):]
i = src.index('function pe_sc_pe_intro'); b = '<button class="play" type="button" aria-label="Watch the film">'
assert b in src[i:]
src = src[:i] + src[i:].replace(b, b[:-1] + "<?php echo pe_video_attr($a['video']); ?>>", 1)
# separate photo for phones: every photo of a block is wrapped in <picture>
for tag in ('pe_contact', 'pe_faq'):
    src = src.replace("shortcode_atts(pe_sc_defaults('%s')," % tag, "shortcode_atts(pe_sc_defaults('%s') + pe_sc_extra('%s')," % (tag, tag))
src, n = re.subn(r"<img src=\"<\?php echo esc_url\(pe_img_src\(\$a\['(\w+)'\].*? decoding=\"async\">",
                 lambda m: "<picture><?php echo pe_phone_source($a['%s_m']); ?>%s</picture>" % (m[1], m[0]), src)
assert n == 6, n
# buttons: can be hidden or lead to another address (fields "Button" and "Button link")
for tag in ('pe_intro', 'pe_travel', 'pe_portfolios', 'pe_faq'):
    i = src.index("function pe_sc_%s(" % tag); j = src.index("add_shortcode('%s'" % tag, i)
    part, n = re.subn(r'<a class="(btn btn--(?:outline|gold) btn--block[^"]*)" href="(?:#contact|<\?php echo esc_url\(home_url\(\'/#contact\'\)\); \?>)" data-reveal>(.*?)</a>',
                      lambda m: "<?php if (pe_btn_on($a)) : ?><a class=\"%s\" href=\"<?php echo pe_btn_link($a); ?>\" data-reveal>%s</a><?php endif; ?>" % (m[1], m[2]), src[i:j], flags=re.S)
    assert n == 1, (tag, n)
    src = src[:i] + part + src[j:]
# running text accepts links and paragraphs
for key in ('lead', 'text', 'note'):
    src, n = re.subn(r'(<p class="(?:lead|body-text|note)" data-reveal>)<\?php echo pe_t\(\$a\[\'%s\'\]\); \?>' % key, lambda m: m[1] + "<?php echo pe_text($a['%s'], true); ?>" % key, src)
    assert n == {'lead': 2, 'text': 2, 'note': 1}[key], (key, n)
# one h2 per block: the phone copy of the Introduction heading is not a second h2 in the code
i = src.index('sec-head--mobile'); j = src.index('</header>', i)
src = src[:i] + src[i:j].replace('<h2 class="h-display" data-reveal>', '<div class="h-display" role="heading" aria-level="2" data-reveal>').replace('</h2>', '</div>') + src[j:]
# collage: any photo can be hidden
i = src.index('function pe_sc_pe_portfolios'); j = src.index("add_shortcode('pe_portfolios'", i)
part = src[i:j].replace('<div class="collage">', '<?php if (pe_collage_class($a) !== null) : ?><div class="collage<?php echo pe_collage_class($a); ?>">')
figs = re.findall(r'<figure class="collage__.*?</figure>', part, re.S); assert len(figs) == 3
for k, f in zip(('c1', 'c2', 'c3'), figs):
    part = part.replace(f, "<?php if (pe_photo_on($a, '%s')) : ?>%s<?php endif; ?>" % (k, f))
e = part.index('</div>', part.rindex('</figure>')) + 6
part = part[:e] + '<?php endif; ?>' + part[e:]
src = src[:i] + part + src[j:]
assert "pe_hero_html" in src and "pe_hero_count" in src and "pe_stack_html" in src and "pe_stack_count" in src
R.write_text(src)
print("builder:", ", ".join(defaults), "| items:", {k: len(v) for k, v in items_defaults.items()})
