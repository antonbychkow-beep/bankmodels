<?php get_header(); ?>
  <!-- 01 · HERO -->
  <section class="hero" id="top">
    <div class="hero__media" data-hero-slider>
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
    </div>
    <span class="hero__shade-top"></span><span class="hero__shade-bottom"></span>
    <div class="hero__content container">
      <h1 class="brandmark brandmark--logo intro-anim" style="--i:1"><img class="brandmark__logo" src="<?php echo esc_url(PE_URI); ?>/assets/img/logo-word.svg" alt="Prime Encounters" width="1095" height="117" loading="eager"> <span class="brandmark__tag">Elite Introductions Worldwide</span></h1>
    </div>
    <div class="hero__dots" data-hero-dots aria-hidden="true"><i></i><i></i><i></i></div>
    <a class="hero__scroll" href="#introduction" aria-label="Scroll down"><span></span></a>
  </section>

  <!-- 02 · INTRODUCTION -->
  <section class="section intro" id="introduction">
    <div class="container split">
      <div class="split__media">
        <header class="sec-head sec-head--mobile">
          <p class="eyebrow" data-reveal>IN&nbsp;THE&nbsp;HEART OF</p>
          <h2 class="h-display" data-reveal>Introduction</h2>
        </header>
        <div class="framed framed--intro" data-reveal>
          <span class="framed__deco"></span>
          <div class="framed__img" data-parallax>
            <img src="<?php echo esc_url(PE_URI); ?>/assets/img/intro.webp" alt="A quiet evening in the lounge" loading="lazy" width="900" height="900" srcset="<?php echo esc_url(PE_URI); ?>/assets/img/intro-600.webp 600w, <?php echo esc_url(PE_URI); ?>/assets/img/intro.webp 900w" sizes="(max-width: 767px) 92vw, (max-width: 1099px) 46vw, 420px" decoding="async">
            <span class="framed__shade"></span>
            <button class="play" type="button" aria-label="Watch the film"><span class="play__btn"><svg class="i-play" viewBox="0 0 10.26 12.54" aria-hidden="true"><path d="M.57.57l9.12 5.7-9.12 5.7z" fill="none" stroke="currentColor" stroke-width=".7" stroke-linejoin="round"/></svg></span><span class="play__label">WATCH THE&nbsp;FILM</span></button>
          </div>
        </div>
      </div>
      <div class="split__text">
        <header class="sec-head sec-head--desktop">
          <p class="eyebrow" data-reveal>IN&nbsp;THE&nbsp;HEART OF</p>
          <h2 class="h-display" data-reveal>Introduction</h2>
        </header>
        <p class="lead" data-reveal>Pictures can only be&nbsp;shared after you&nbsp;complete a&nbsp;verification and&nbsp;present your&nbsp;meeting request.</p>
        <div class="acc acc--plain" data-accordion data-reveal>
          <div class="acc__item is-open">
            <button class="acc__head" type="button" aria-expanded="true"><span class="acc__num">01</span><span class="acc__title">Overview</span><span class="acc__line"></span><span class="acc__dot"></span></button>
            <div class="acc__body"><div><p>Pictures can only be&nbsp;shared after you&nbsp;complete a&nbsp;verification and&nbsp;present your&nbsp;meeting request. If&nbsp;you&nbsp;are&nbsp;already a&nbsp;client of&nbsp;another trusted agency, please let us know.</p></div></div>
          </div>
          <div class="acc__item">
            <button class="acc__head" type="button" aria-expanded="false"><span class="acc__num">02</span><span class="acc__title">How&nbsp;it&nbsp;works</span><span class="acc__line"></span><span class="acc__dot"></span></button>
            <div class="acc__body"><div><p>Share your&nbsp;wishes with&nbsp;our&nbsp;concierge, pass a&nbsp;short discreet verification and&nbsp;receive a&nbsp;curated selection of&nbsp;portfolios. We&nbsp;arrange every&nbsp;detail of&nbsp;the&nbsp;first meeting.</p></div></div>
          </div>
          <div class="acc__item">
            <button class="acc__head" type="button" aria-expanded="false"><span class="acc__num">03</span><span class="acc__title">Booking policy</span><span class="acc__line"></span><span class="acc__dot"></span></button>
            <div class="acc__body"><div><p>Introductions are&nbsp;confirmed after a&nbsp;deposit. Changes are&nbsp;welcome up&nbsp;to&nbsp;48 hours before the&nbsp;meeting; every&nbsp;booking is&nbsp;handled in&nbsp;complete confidence.</p></div></div>
          </div>
          <div class="acc__item">
            <button class="acc__head" type="button" aria-expanded="false"><span class="acc__num">04</span><span class="acc__title">Partner compatibility</span><span class="acc__line"></span><span class="acc__dot"></span></button>
            <div class="acc__body"><div><p>We&nbsp;consider your&nbsp;interests, lifestyle and&nbsp;expectations, so&nbsp;that&nbsp;every&nbsp;introduction feels natural, effortless and&nbsp;genuinely enjoyable for&nbsp;both of&nbsp;you.</p></div></div>
          </div>
        </div>
        <a class="btn btn--outline btn--block" href="#contact" data-reveal><span>HOW&nbsp;WE&nbsp;WORK</span><svg class="i-arrow" viewBox="0 0 32 10" aria-hidden="true"><path d="M0 5H31M26.6 9.2L31 5L26.6 0.8" fill="none" stroke="currentColor" stroke-width="1"/></svg></a>
      </div>
    </div>
  </section>

  <!-- 03 · ELITE TRAVEL DATING -->
  <section class="section travel" id="travel">
    <div class="container split">
      <div class="split__media">
        <div class="stack" data-stack data-reveal>
          <div class="stack__stage">
            <figure class="stack__slide"><img src="<?php echo esc_url(PE_URI); ?>/assets/img/travel1.webp" alt="Travel companion on a terrace" loading="lazy" width="825" height="1100" srcset="<?php echo esc_url(PE_URI); ?>/assets/img/travel1-600.webp 600w, <?php echo esc_url(PE_URI); ?>/assets/img/travel1.webp 825w" sizes="(max-width: 767px) 92vw, (max-width: 1099px) 46vw, 420px" decoding="async"></figure>
            <figure class="stack__slide"><img src="<?php echo esc_url(PE_URI); ?>/assets/img/travel2.webp" alt="Evening in a luxury hotel" loading="lazy" width="733" height="1100" srcset="<?php echo esc_url(PE_URI); ?>/assets/img/travel2-600.webp 600w, <?php echo esc_url(PE_URI); ?>/assets/img/travel2.webp 733w" sizes="(max-width: 767px) 92vw, (max-width: 1099px) 46vw, 420px" decoding="async"></figure>
            <figure class="stack__slide"><img src="<?php echo esc_url(PE_URI); ?>/assets/img/travel3.webp" alt="Seaside dinner" loading="lazy" width="733" height="1100" srcset="<?php echo esc_url(PE_URI); ?>/assets/img/travel3-600.webp 600w, <?php echo esc_url(PE_URI); ?>/assets/img/travel3.webp 733w" sizes="(max-width: 767px) 92vw, (max-width: 1099px) 46vw, 420px" decoding="async"></figure>
            <figure class="stack__slide"><img src="<?php echo esc_url(PE_URI); ?>/assets/img/port1.webp" alt="Elegant portrait" loading="lazy" width="900" height="900" srcset="<?php echo esc_url(PE_URI); ?>/assets/img/port1-600.webp 600w, <?php echo esc_url(PE_URI); ?>/assets/img/port1.webp 900w" sizes="(max-width: 767px) 92vw, (max-width: 1099px) 46vw, 420px" decoding="async"></figure>
          </div>
          <div class="stack__controls">
            <button class="round round--outline" type="button" aria-label="Previous" data-prev><svg viewBox="0 0 24 10" aria-hidden="true"><path d="M23 5H1M5.6 9.2L1 5L5.6.8" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></button>
            <button class="round round--gold" type="button" aria-label="Next" data-next><svg viewBox="0 0 24 10" aria-hidden="true"><path d="M1 5H23M18.4 9.2L23 5L18.4.8" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></button>
            
            <span class="stack__segs" data-segs><i></i><i></i><i></i></span>
          </div>
        </div>
      </div>
      <div class="split__text">
        <header class="sec-head">
          <p class="eyebrow" data-reveal>ELITE TRAVEL COMPANION</p>
          <h2 class="h-display h-display--md" data-reveal>Elite Travel<br>Dating</h2>
        </header>
        <p class="lead" data-reveal>A&nbsp;sophisticated companion for&nbsp;business trips, holidays and&nbsp;private events&nbsp;— anywhere in&nbsp;the&nbsp;world.</p>
        <div class="acc acc--gold" data-accordion data-reveal>
          <div class="acc__item is-open">
            <button class="acc__head" type="button" aria-expanded="true"><span class="acc__num">01</span><span class="acc__title">Travel together</span><span class="acc__line"></span><span class="acc__dot"></span></button>
            <div class="acc__body"><div><p>An&nbsp;educated, elegant and&nbsp;well-travelled companion who&nbsp;feels at&nbsp;ease at&nbsp;a&nbsp;business dinner, on&nbsp;a&nbsp;yacht or&nbsp;in&nbsp;a&nbsp;gallery&nbsp;— and&nbsp;turns every&nbsp;trip into&nbsp;a&nbsp;story worth telling.</p></div></div>
          </div>
          <div class="acc__item">
            <button class="acc__head" type="button" aria-expanded="false"><span class="acc__num">02</span><span class="acc__title">Destinations</span><span class="acc__line"></span><span class="acc__dot"></span></button>
            <div class="acc__body"><div><p>Business trips, yacht weeks, private events and&nbsp;city escapes&nbsp;— your&nbsp;companion travels with&nbsp;you&nbsp;and&nbsp;takes care of&nbsp;the&nbsp;pleasant details.</p></div></div>
          </div>
          <div class="acc__item">
            <button class="acc__head" type="button" aria-expanded="false"><span class="acc__num">03</span><span class="acc__title">Travel logistics</span><span class="acc__line"></span><span class="acc__dot"></span></button>
            <div class="acc__body"><div><p>We&nbsp;coordinate flights, hotels and&nbsp;schedules discreetly, so&nbsp;that&nbsp;you&nbsp;can simply enjoy the&nbsp;journey and&nbsp;the&nbsp;company.</p></div></div>
          </div>
        </div>
        <a class="btn btn--outline btn--block" href="#contact" data-reveal><span>MORE DETAILS</span><svg class="i-arrow" viewBox="0 0 32 10" aria-hidden="true"><path d="M0 5H31M26.6 9.2L31 5L26.6 0.8" fill="none" stroke="currentColor" stroke-width="1"/></svg></a>
      </div>
    </div>
  </section>

  <!-- 04 · PORTFOLIOS -->
  <section class="section portfolios" id="portfolios">
    <div class="container split split--reverse">
      <div class="split__text">
        <header class="sec-head">
          <p class="eyebrow" data-reveal>THE&nbsp;COLLECTION</p>
          <h2 class="h-display" data-reveal>Portfolios</h2>
        </header>
        <div class="port-text" data-reveal>
          <p>Prime Encounters maintains a&nbsp;large collection of&nbsp;authentic portfolios from&nbsp;different parts of&nbsp;the&nbsp;world.</p>
          <p>This&nbsp;includes Western and&nbsp;Eastern Europe, the&nbsp;United States, the&nbsp;United Arab Emirates, and&nbsp;Latin America. Many of&nbsp;them are&nbsp;available as&nbsp;a <strong>Dubai companion</strong>, <strong>London companion</strong>, <strong>NYC companion</strong> or <strong>Milan companion</strong>, depending on&nbsp;current location and&nbsp;travel plans. You&nbsp;can also explore other destinations on&nbsp;our <a class="ilink" href="<?php echo esc_url(pe_articles_url()); ?>">Destinations</a> page.</p>
          <p>For&nbsp;returning clients, we&nbsp;often arrange a&nbsp;video session with&nbsp;the&nbsp;chosen lady before final travel arrangements.</p>
        </div>
      </div>
      <div class="split__media">
        <div class="collage">
          <figure class="collage__main" data-reveal><img src="<?php echo esc_url(PE_URI); ?>/assets/img/port1.webp" alt="Portfolio" loading="lazy" width="900" height="900" srcset="<?php echo esc_url(PE_URI); ?>/assets/img/port1-600.webp 600w, <?php echo esc_url(PE_URI); ?>/assets/img/port1.webp 900w" sizes="(max-width: 767px) 92vw, (max-width: 1099px) 46vw, 420px" decoding="async"></figure>
          <figure class="collage__private" data-reveal style="--d:.1s">
            <img src="<?php echo esc_url(PE_URI); ?>/assets/img/port2.webp" alt="" loading="lazy" width="900" height="900" srcset="<?php echo esc_url(PE_URI); ?>/assets/img/port2-600.webp 600w, <?php echo esc_url(PE_URI); ?>/assets/img/port2.webp 900w" sizes="(max-width: 767px) 92vw, (max-width: 1099px) 46vw, 420px" decoding="async">
            <span class="veil"></span>
            <span class="lock"><span class="lock__circle"><svg class="i-lock" viewBox="0 0 15 18" aria-hidden="true"><path class="lock-body" d="M.41 7.34h14.18v10.24H.41z" fill="none" stroke="currentColor" stroke-width="1.2"/><path class="lock-shackle" d="M3.41 7.34V4.85a4.09 4.09 0 0 1 8.18 0v2.49" fill="none" stroke="currentColor" stroke-width="1.2"/><path d="M7.5 11.08v2.77" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></span><span class="lock__label">PRIVATE</span></span>
          </figure>
          <figure class="collage__private" data-reveal style="--d:.2s">
            <img src="<?php echo esc_url(PE_URI); ?>/assets/img/port3.webp" alt="" loading="lazy" width="900" height="1316" srcset="<?php echo esc_url(PE_URI); ?>/assets/img/port3-600.webp 600w, <?php echo esc_url(PE_URI); ?>/assets/img/port3.webp 900w" sizes="(max-width: 767px) 92vw, (max-width: 1099px) 46vw, 420px" decoding="async">
            <span class="veil"></span>
            <span class="lock"><span class="lock__circle"><svg class="i-lock" viewBox="0 0 15 18" aria-hidden="true"><path class="lock-body" d="M.41 7.34h14.18v10.24H.41z" fill="none" stroke="currentColor" stroke-width="1.2"/><path class="lock-shackle" d="M3.41 7.34V4.85a4.09 4.09 0 0 1 8.18 0v2.49" fill="none" stroke="currentColor" stroke-width="1.2"/><path d="M7.5 11.08v2.77" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></span><span class="lock__label">PRIVATE</span></span>
          </figure>
        </div>
        <p class="note" data-reveal>Portfolios are&nbsp;shared privately, after verification.</p>
        <a class="btn btn--gold btn--block btn--shine" href="#contact" data-reveal><svg class="i-lock" viewBox="0 0 15 18" aria-hidden="true"><path class="lock-body" d="M.41 7.34h14.18v10.24H.41z" fill="none" stroke="currentColor" stroke-width="1.2"/><path class="lock-shackle" d="M3.41 7.34V4.85a4.09 4.09 0 0 1 8.18 0v2.49" fill="none" stroke="currentColor" stroke-width="1.2"/><path d="M7.5 11.08v2.77" fill="none" stroke="currentColor" stroke-width="1.2"/></svg><span>REQUEST PRIVATE ACCESS</span></a>
      </div>
    </div>
  </section>

  <?php get_template_part('template-parts/contact'); ?>

  <!-- FAQ -->
  <?php get_template_part('template-parts/faq'); ?>


  <!-- 07 · ARTICLES -->
  <section class="section articles-home" id="articles">
    <div class="container">
      <header class="sec-head sec-head--row">
        <div>
          <p class="eyebrow" data-reveal>THE&nbsp;JOURNAL</p>
          <h2 class="h-display" data-reveal>Articles</h2>
        </div>
        <div>
          <p class="body-text" data-reveal>Pictures can only be&nbsp;shared after you&nbsp;complete a&nbsp;verification and&nbsp;present your&nbsp;meeting request. If&nbsp;you&nbsp;are&nbsp;already a&nbsp;client.</p>
          <a class="link link--all" href="<?php echo esc_url(pe_articles_url()); ?>" data-reveal><span>ALL&nbsp;ARTICLES</span><svg class="i-arrow" viewBox="0 0 32 10" aria-hidden="true"><path d="M0 5H31M26.6 9.2L31 5L26.6 0.8" fill="none" stroke="currentColor" stroke-width="1"/></svg></a>
        </div>
      </header>
    </div>
    <div class="carousel" data-carousel>
      <div class="carousel__track" data-track>

<?php
$cards = new WP_Query(['post_type' => 'post', 'posts_per_page' => 6, 'ignore_sticky_posts' => true, 'post_status' => 'publish']);
$d = 0;
while ($cards->have_posts()) : $cards->the_post(); ?>
        <article class="art-card" data-reveal style="--d:<?php echo esc_attr(number_format($d, 2)); ?>s">
          <a class="art-card__img" href="<?php the_permalink(); ?>"><?php echo pe_card_image(); ?></a>
          <h3 class="art-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
          <p class="art-card__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>
          <a class="link" href="<?php the_permalink(); ?>"><span>Explore More</span><?php echo pe_arrow(); ?></a>
        </article>
<?php $d += 0.08; endwhile; wp_reset_postdata(); ?>
      </div>
      <div class="container"><div class="carousel__controls" data-reveal>
  <span class="carousel__progress"><i data-bar></i></span>
  <span class="carousel__swipe">SWIPE</span>
  <span class="carousel__arrows"><button class="round round--sm round--outline" type="button" aria-label="Previous" data-prev><svg viewBox="0 0 24 10" aria-hidden="true"><path d="M23 5H1M5.6 9.2L1 5L5.6.8" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></button><button class="round round--sm round--gold" type="button" aria-label="Next" data-next><svg viewBox="0 0 24 10" aria-hidden="true"><path d="M1 5H23M18.4 9.2L23 5L18.4.8" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></button></span>
</div>
</div>
    </div>
  </section>
<?php get_footer(); ?>
