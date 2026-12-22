#!/usr/bin/env python3
"""Generates the WordPress theme templates from the static site.

Run after `python3 build.py`:   python3 build_theme.py
Writes:  wp-theme/prime-encounters/{header,footer,front-page,home,single,page,404,index}.php,
         template-parts/*.php, content/*.html and copies css/, js/, assets/ into the theme.
Hand-written files (functions.php, inc/*, css/wp.css, style.css) are never touched.
"""
import json, pathlib, re, shutil

ROOT = pathlib.Path(__file__).parent
T = ROOT / "wp-theme" / "prime-encounters"

def read(name): return (ROOT / name).read_text()

def between(html, start, end, include=False):
    a = html.index(start); b = html.index(end, a)
    return html[a:b + (len(end) if include else 0)]

P_URI = "<?php echo esc_url(PE_URI); ?>"
HOME = "<?php echo esc_url(home_url('/')); ?>"

def wp_urls(h):
    # internal links
    h = re.sub(r'href="index\.html#([\w-]+)"', lambda m: f'href="<?php echo esc_url(home_url(\'/#{m.group(1)}\')); ?>"', h)
    h = h.replace('href="index.html"', f'href="{HOME}"')
    h = h.replace('href="articles.html"', 'href="<?php echo esc_url(pe_articles_url()); ?>"')
    h = h.replace('href="luxury-without-ownership.html"', 'href="<?php echo esc_url(home_url(\'/luxury-without-ownership/\')); ?>"')
    for old, new in (("terms-of-service.html", "terms-of-service"), ("privacy-policy.html", "privacy-policy"), ("cookies.html", "cookie-policy")):
        h = h.replace(f'href="{old}"', f'href="<?php echo esc_url(home_url(\'/{new}/\')); ?>"')
    # theme assets (src, srcset, data-src, data-srcset, svg masks are in css)
    h = re.sub(r'(?<![\w/.-])assets/', P_URI + '/assets/', h)
    return h

def cut_main(html):
    a = html.index('<main id="main">') + len('<main id="main">')
    return html[a:html.index('</main>')]

index, articles, post = read("index.html"), read("articles.html"), read("luxury-without-ownership.html")
def write(path, text):
    p = T / path; p.parent.mkdir(parents=True, exist_ok=True); p.write_text(text)

# ---------------------------------------------------------------- header / footer
body_open = re.search(r'<body[^>]*>', articles)
after_body = articles[body_open.end():articles.index('<main id="main">')]
after_main = articles[articles.index('</main>') + len('</main>'):]
after_main = re.sub(r'<script src="js/main\.js[^"]*" defer></script>\s*', '', after_main)
after_main = after_main.replace('</body>', '').replace('</html>', '')

header_html = wp_urls(after_body)
header_html = re.sub(r'class="site-header[^"]*"', 'class="site-header<?php echo pe_is_hero_page() ? \' site-header--over\' : \'\'; ?>"', header_html, count=1)
header_html = header_html.replace('mailto:info@primeencounters.com', 'mailto:<?php echo esc_attr(pe_setting(\'email\')); ?>')
header_html = header_html.replace('>info@primeencounters.com</a>', '><?php echo esc_html(pe_setting(\'email\')); ?></a>')
header_html = header_html.replace('aria-label="Home"', 'aria-label="Home"')
header_html = re.sub(r'\s*<a class="menu__sub"[^>]*>Articles</a>', lambda m: m.group(0), header_html)
write("header.php", """<!DOCTYPE html>
<html <?php language_attributes(); ?> class="no-js">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
""" + header_html + '<main id="main">\n')

footer_html = wp_urls(after_main)
footer_html = footer_html.replace('mailto:info@primeencounters.com', 'mailto:<?php echo esc_attr(pe_setting(\'email\')); ?>')
footer_html = footer_html.replace('>info@primeencounters.com</a>', '><?php echo esc_html(pe_setting(\'email\')); ?></a>')
footer_html = footer_html.replace('https://x.com/Bankmodels1', "<?php echo esc_url(pe_setting('x')); ?>")
footer_html = footer_html.replace('https://www.pinterest.co.uk/bankmodelsagency/', "<?php echo esc_url(pe_setting('pinterest')); ?>")
footer_html = re.sub(r'© 20\d\d', '© <?php echo esc_html(max(2027, (int) gmdate(\'Y\'))); ?>', footer_html)
# editable footer texts (Settings > Prime Encounters)
for old, key in (("GET THE&nbsp;NEWS", "f_news_title"), ("BE&nbsp;THE&nbsp;FIRST TO&nbsp;RECEIVE THE&nbsp;NEWS", "f_news_sub"), ("EXCLUSIVE &amp; DISCREET", "f_about_title"),
                 ("GET IN&nbsp;TOUCH", "f_touch_title"), ("PRIVATE ENQUIRY", "f_touch_btn")):
    assert footer_html.count(">" + old + "<") >= 1, old
    footer_html = footer_html.replace(">" + old + "<", ">" + "<?php echo esc_html(pe_setting('%s')); ?>" % key + "<", 1)
m = re.search(r'(<div class="footer-about">.*?<p>)(.*?)(</p>)', footer_html, re.S)
assert m
footer_html = footer_html[:m.start(2)] + "<?php echo esc_html(pe_setting('f_about_text')); ?>" + footer_html[m.end(2):]
# honeypot in the newsletter form
footer_html = footer_html.replace('<div class="newsletter__fields">', '<input class="pe-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">\n        <div class="newsletter__fields">')
write("footer.php", "</main>\n" + footer_html + "<?php wp_footer(); ?>\n</body>\n</html>\n")

# ---------------------------------------------------------------- shared sections
contact = between(index, '<section class="section contact" id="contact">', '</section>', True)
contact = contact.replace('<label class="field"><input type="text" name="name"', '<input class="pe-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">\n          <label class="field"><input type="text" name="name"', 1)
write("template-parts/contact.php", wp_urls(contact) + "\n")

faq_open = between(index, '<section class="section faq" id="faq">', '<div class="acc acc--gold acc--faq" data-accordion data-reveal>', True)
faq_tail = '</div>\n        <a class="btn btn--outline btn--block" href="' + "<?php echo esc_url(home_url('/#contact')); ?>" + '" data-reveal><span>MORE ABOUT FAQ</span>' + "<?php echo pe_arrow(); ?>" + '</a>\n      </div>\n    </div>\n  </section>\n'
faq_loop = """
<?php foreach (pe_faq_items() as $i => $f) : $open = ($i === 0); ?>
          <div class="acc__item<?php echo $open ? ' is-open' : ''; ?>"><button class="acc__head" type="button" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>"><span class="acc__num"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span><span class="acc__title"><?php echo esc_html($f[0]); ?></span><span class="acc__line"></span><span class="acc__dot"></span></button><div class="acc__body"><div><p><?php echo esc_html($f[1]); ?></p></div></div></div>
<?php endforeach; ?>
        """
write("template-parts/faq.php", wp_urls(faq_open) + faq_loop + faq_tail)

# hero slider
hero = """<div class="hero__media" data-hero-slider>
<?php
$slides = pe_default_hero();
$saved = pe_setting('hero');
foreach ($slides as $i => $d) :
    $h = is_array($saved) && isset($saved[$i]) ? $saved[$i] : [];
    $desk_id = (int) ($h['desktop'] ?? 0); $mob_id = (int) ($h['mobile'] ?? 0);
    $alt = !empty($h['alt']) ? $h['alt'] : $d['alt'];
    $n = $i + 1;
    if ($desk_id && ($du = wp_get_attachment_image_url($desk_id, 'full'))) {
        $desk_src = $du; $desk_set = wp_get_attachment_image_srcset($desk_id, 'full') ?: $du;
        $meta = wp_get_attachment_metadata($desk_id); $w = (int) ($meta['width'] ?? $d['w']); $hh = (int) ($meta['height'] ?? $d['h']);
    } else {
        $desk_src = PE_URI . "/assets/img/{$d['desktop']}.webp";
        $desk_set = PE_URI . "/assets/img/{$d['desktop']}-1280.webp 1280w, " . $desk_src . " {$d['w']}w";
        $w = $d['w']; $hh = $d['h'];
    }
    $mob_src = ($mob_id && wp_get_attachment_image_url($mob_id, 'full')) ? wp_get_attachment_image_url($mob_id, 'full') : PE_URI . "/assets/img/hero-{$n}-m.webp";
    $first = ($i === 0);
?>
      <div class="hero__slide<?php echo $first ? ' is-active' : ''; ?>"><picture><source media="(max-width: 767px) and (orientation: portrait)" <?php echo $first ? 'srcset' : 'data-srcset'; ?>="<?php echo esc_url($mob_src); ?>"><source <?php echo $first ? 'srcset' : 'data-srcset'; ?>="<?php echo esc_attr($desk_set); ?>" sizes="100vw"><img <?php echo $first ? 'src' : 'data-src'; ?>="<?php echo esc_url($desk_src); ?>" alt="<?php echo esc_attr($alt); ?>" width="<?php echo (int) $w; ?>" height="<?php echo (int) $hh; ?>"<?php echo $first ? ' fetchpriority="high"' : ''; ?> loading="eager" decoding="async"></picture></div>
<?php endforeach; ?>
    </div>"""

def carousel_loop(kind):
    return """
<?php
$cards = new WP_Query(['post_type' => 'post', 'posts_per_page' => 6, 'ignore_sticky_posts' => true, 'post_status' => 'publish'%s]);
$d = 0;
while ($cards->have_posts()) : $cards->the_post(); ?>
        <article class="art-card" data-reveal style="--d:<?php echo esc_attr(number_format($d, 2)); ?>s">
          <a class="art-card__img" href="<?php the_permalink(); ?>"><?php echo pe_card_image(); ?></a>
          <h3 class="art-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
          <p class="art-card__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>
          <a class="link" href="<?php the_permalink(); ?>"><span>Explore More</span><?php echo pe_arrow(); ?></a>
        </article>
<?php $d += 0.08; endwhile; wp_reset_postdata(); ?>
      """ % (", 'post__not_in' => [get_the_ID()]" if kind == "single" else "")

def articles_section(html, kind):
    # the carousel block of the static page, with the cards replaced by a loop
    sec = between(html, '<section class="section articles-home" id="articles">', '</section>', True)
    a = sec.index('<div class="carousel__track" data-track>') + len('<div class="carousel__track" data-track>')
    b = sec.index('</div>\n      <div class="container"><div class="carousel__controls"')
    return sec[:a] + "\n" + carousel_loop(kind) + sec[b:]

# ---------------------------------------------------------------- front page
fm = cut_main(index)
a = fm.index('<div class="hero__media" data-hero-slider>'); b = fm.index('<span class="hero__shade-top">')
fm = fm[:a] + "@@HERO@@\n    " + fm[b:]
fm = re.sub(r'<!-- 05 · CONTACT -->.*?<!-- 06 · FAQ -->', '<?php get_template_part(\'template-parts/contact\'); ?>\n\n  <!-- FAQ -->', fm, flags=re.S) if '<!-- 06 · FAQ -->' in fm else fm
# contact + faq sections (the built page contains them inline)
fm = re.sub(r'<section class="section contact" id="contact">.*?</section>', "<?php get_template_part('template-parts/contact'); ?>", fm, count=1, flags=re.S)
fm = re.sub(r'<section class="section faq" id="faq">.*?</section>', "<?php get_template_part('template-parts/faq'); ?>", fm, count=1, flags=re.S)
fm = re.sub(r'<section class="section articles-home" id="articles">.*?</section>', "@@ARTICLES@@", fm, count=1, flags=re.S)
fm = wp_urls(fm).replace("@@HERO@@", hero).replace("@@ARTICLES@@", wp_urls(articles_section(index, "home")))
write("front-page.php", "<?php get_header(); ?>\n" + fm.strip("\n") + "\n<?php get_footer(); ?>\n")

# ---------------------------------------------------------------- articles list (posts page)
lm = cut_main(articles)
lm = lm.replace('<nav class="crumbs" aria-label="Breadcrumb"><a href="index.html">Home Page</a>', '<nav class="crumbs" aria-label="Breadcrumb"><a href="index.html">Home Page</a>')
a = lm.index('<div class="grid">') + len('<div class="grid">'); b = lm.index('</div>\n  </div>\n')
grid = """
<?php $d = 0; if (have_posts()) : while (have_posts()) : the_post(); ?>
      <article class="art-card art-card--list" data-reveal style="--d:<?php echo esc_attr(number_format(($d % 3) * 0.1, 1)); ?>s">
        <a class="art-card__img" href="<?php the_permalink(); ?>"><?php echo pe_card_image(); ?></a>
        <h3 class="art-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
        <p class="art-card__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>
        <a class="link" href="<?php the_permalink(); ?>"><span>Explore More</span><?php echo pe_arrow(); ?></a>
      </article>
<?php $d++; endwhile; else : ?>
      <p class="empty-note">New articles are coming soon.</p>
<?php endif; ?>
    """
lm = lm[:a] + grid + lm[b:]
lm = lm.replace('    </div>\n  </div>\n', '    </div>\n    <?php the_posts_pagination([\'mid_size\' => 1, \'prev_text\' => \'‹\', \'next_text\' => \'›\']); ?>\n  </div>\n', 1) if False else lm
lm = lm.rstrip() + "\n"
# pagination after the grid
lm = lm.replace('<div class="grid">', '<div class="grid">', 1)
lm = wp_urls(lm)
lm = lm.replace('</div>\n  </div>\n', "</div>\n    <?php the_posts_pagination(['mid_size' => 1, 'prev_text' => '‹', 'next_text' => '›']); ?>\n  </div>\n", 1) if lm.count('</div>\n  </div>\n') else lm
write("home.php", "<?php get_header(); ?>\n" + lm.strip("\n") + "\n<?php get_footer(); ?>\n")

# ---------------------------------------------------------------- generic page (legal)
legal = read("privacy-policy.html")
pm = cut_main(legal)
pm = re.sub(r'<span>Privacy Policy</span></nav>', '<span><?php the_title(); ?></span></nav>', pm)
pm = pm.replace('<h1 class="h-display h-display--xl intro-anim" style="--i:1">Privacy Notice &amp; Policy</h1>', '<h1 class="h-display h-display--xl intro-anim" style="--i:1"><?php the_title(); ?></h1>')
pm = re.sub(r'<p class="legal__updated intro-anim" style="--i:3">.*?</p>', '<?php if (has_excerpt()) : ?><p class="legal__updated intro-anim" style="--i:3"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>', pm)
a = pm.index('<article class="legal">') + len('<article class="legal">'); b = pm.index('</article>')
pm = pm[:a] + "\n<?php the_content(); ?>\n    " + pm[b:]
pm = wp_urls(pm)
a = pm.index('<article class="legal">'); b = pm.index('</article>') + len('</article>')
page_head, page_tail = pm[:a].rstrip(), pm[b:]
write("page.php", """<?php get_header(); while (have_posts()) : the_post();
$raw = get_the_content();
$lay = pe_page_layout($raw);
$html = apply_filters('the_content', $raw);
$text = strpos($raw, '[pe_hero') !== false ? ['html' => $html] : pe_prepare_text($html); // pages made of the designed sections stay as they are
if ($lay['head']) : ?>
""" + page_head.strip("\n") + """
  </div>
<?php endif;
if ($lay['full']) : ?>
  <div class="builder-page">
<?php echo pe_style_text_columns($text['html']); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div>
<?php else : ?>
  <div class="container">
    <article class="legal<?php echo $lay['wide'] ? ' legal--wide' : ''; ?>">
      <?php $wrap = strpos($text['html'], 'legal__body') === false; if ($wrap) : ?><div class="prose legal__body"><?php endif; ?>
<?php echo $text['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <?php if ($wrap) : ?></div><?php endif; ?>
    </article>
  </div>
<?php endif;
endwhile; get_footer(); ?>
""")

# legal bodies -> content/ (page content imported on activation)
def legal_body(name, out):
    h = read(name)
    a = h.index('<article class="legal">') + len('<article class="legal">'); b = h.index('</article>', a)
    body = h[a:b].strip("\n")
    body = re.sub(r'href="(index|articles|terms-of-service|privacy-policy|cookies)\.html"', lambda m: 'href="/' + {"index": "", "articles": "articles/", "terms-of-service": "terms-of-service/", "privacy-policy": "privacy-policy/", "cookies": "cookie-policy/"}[m.group(1)] + '"', body)
    write("content/" + out, body + "\n")
legal_body("privacy-policy.html", "privacy-policy.html")
legal_body("cookies.html", "cookie-policy.html")
legal_body("terms-of-service.html", "terms-of-service.html")

# article body -> content/
h = post
a = h.index('<div class="prose">') + len('<div class="prose">'); b = h.index('</div>\n        </div>\n\n        <aside')
art = h[a:b].strip("\n")
art = re.sub(r'href="articles\.html"', 'href="/articles/"', art)
art = re.sub(r'(?<![\w/.-])assets/', '@@THEME@@/assets/', art)   # replaced with the theme URL when the page is shown
write("content/luxury-without-ownership.html", art + "\n")

# ---------------------------------------------------------------- single article
sm = cut_main(post)
sm = re.sub(r'<span>High[^<]*Travel[^<]*With</span>', '<span><?php the_title(); ?></span>', sm)
assert 'High' not in sm.split('<h1')[0], 'crumb not replaced'
sm = re.sub(r'<div class="post-img post-img--sq"><img src="assets/img/post-hero\.webp"[^>]*></div>', '<div class="post-img post-img--sq"><?php echo pe_cover_image(); ?></div>', sm)
sm = re.sub(r'<h1 class="post-title intro-anim" style="--i:2">.*?</h1>', '<h1 class="post-title intro-anim" style="--i:2"><?php the_title(); ?></h1>', sm)
sm = re.sub(r'<p class="post-intro intro-anim" style="--i:4">.*?</p>', '<?php if (has_excerpt()) : ?><p class="post-intro intro-anim" style="--i:4"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>', sm)
# toc + prose
a = sm.index('<details class="toc-drop" data-reveal>'); b = sm.index('<aside class="post-aside"')
prose_block = """<?php $parts = pe_article_parts(get_the_content()); $art = pe_prepare_text(apply_filters('the_content', $parts['text'])); ?>
          <?php if ($art['toc']) : ?>
          <details class="toc-drop" data-reveal>
            <summary><span>Table of Contents</span><i aria-hidden="true"></i></summary>
            <nav class="toc-drop__body" aria-label="Table of contents">
              <ol class="toc">
<?php foreach ($art['toc'] as $t) : ?>
                <li><a href="#<?php echo esc_attr($t[0]); ?>"><?php echo esc_html($t[1]); ?></a></li>
<?php endforeach; ?>
              </ol>
            </nav>
          </details>
          <?php endif; ?>

          <div class="prose">
<?php echo $art['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </div>
        </div>

        """
sm = sm[:a] + prose_block + sm[b:]
# related
a = sm.index('<aside class="post-aside"'); b = sm.index('</aside>') + len('</aside>')
aside = """<aside class="post-aside" aria-label="Related articles">
          <div class="post-aside__inner">
            <h2 class="post-aside__title" data-reveal>Related Articles</h2>
<?php
$rel = new WP_Query(['post_type' => 'post', 'posts_per_page' => 3, 'post__not_in' => [get_the_ID()], 'ignore_sticky_posts' => true, 'post_status' => 'publish']);
$d = 0.05;
while ($rel->have_posts()) : $rel->the_post(); ?>
            <article class="side-card" data-reveal style="--d:<?php echo esc_attr($d); ?>s">
              <div>
                <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                <p><?php echo esc_html(get_the_excerpt()); ?></p>
                <a class="link" href="<?php the_permalink(); ?>"><span>Explore More</span><?php echo pe_arrow(); ?></a>
              </div>
            </article>
<?php $d += 0.07; endwhile; wp_reset_postdata(); ?>
          </div>
        </aside>"""
sm = sm[:a] + aside + sm[b:]
sm = re.sub(r'<section class="section faq" id="faq">.*?</section>', "@@BLOCKS@@", sm, count=1, flags=re.S)
sm = re.sub(r'<section class="section contact" id="contact">.*?</section>', "", sm, count=1, flags=re.S)
sm = re.sub(r'<section class="section articles-home" id="articles">.*?</section>', "", sm, count=1, flags=re.S)
arts = wp_urls(articles_section(post, "single"))
arts, n1 = re.subn(r'(<h2 class="h-display"[^>]*>).*?</h2>', lambda m: m.group(1) + "<?php echo pe_t(pe_block_attr($pe_b, 'title')); ?></h2>", arts, count=1)
arts, n2 = re.subn(r'(<p class="body-text" data-reveal>).*?</p>', lambda m: m.group(1) + "<?php echo pe_t(pe_block_attr($pe_b, 'text')); ?></p>", arts, count=1)
assert n1 == n2 == 1
sm = wp_urls(sm).replace("@@BLOCKS@@", "<?php foreach ($parts['after'] as $pe_b) :\n  if ($pe_b[0] !== 'pe_articles') { echo $pe_b[1] === '' ? pe_home_element($pe_b[0]) : do_shortcode($pe_b[1]); continue; } ?>\n  " + arts + "\n<?php endforeach; ?>")
write("single.php", "<?php get_header(); while (have_posts()) : the_post(); ?>\n" + sm.strip("\n") + "\n<?php endwhile; get_footer(); ?>\n")

# ---------------------------------------------------------------- 404 / index
write("404.php", """<?php get_header(); ?>
  <div class="container not-found">
    <p class="eyebrow">ERROR 404</p>
    <h1 class="h-display h-display--xl">Page not found</h1>
    <p class="body-text">The page you are looking for does not exist or has moved.</p>
    <a class="btn btn--gold" href="<?php echo esc_url(home_url('/')); ?>"><span>BACK TO HOME</span><?php echo pe_arrow(); ?></a>
  </div>
<?php get_footer(); ?>
""")
write("index.php", "<?php\n// Fallback template: the articles list.\nrequire __DIR__ . '/home.php';\n")

# ---------------------------------------------------------------- copy assets
for d in ("css", "js"):
    (T / d).mkdir(exist_ok=True)
shutil.copy(ROOT / "css" / "style.css", T / "css" / "style.css")
shutil.copy(ROOT / "js" / "main.js", T / "js" / "main.js")
if (T / "assets").exists():
    shutil.rmtree(T / "assets")
shutil.copytree(ROOT / "assets", T / "assets")
icons = T / "assets" / "icons"; icons.mkdir(exist_ok=True)
for f in ("favicon.ico", "favicon-32.png", "apple-touch-icon.png", "icon-192.png", "icon-512.png"):
    shutil.copy(ROOT / f, icons / f)
man = json.loads(read("site.webmanifest"))
man.update({"name": "Prime Encounters — Elite Introductions Worldwide", "short_name": "Prime Encounters", "start_url": "/"})
(icons / "site.webmanifest").write_text(json.dumps(man, indent=1))
print("theme generated in", T)

import subprocess, sys
subprocess.run([sys.executable, str(ROOT / "build_builder.py")], check=True)
