<section class="section faq" id="faq">
    <div class="container split">
      <div class="split__media">
        <header class="sec-head">
          <p class="eyebrow" data-reveal>FAQ</p>
          <h2 class="h-display h-display--sm" data-reveal>Your&nbsp;Questions,<br>Answered</h2>
        </header>
        <p class="body-text" data-reveal>Answers to&nbsp;common questions about our&nbsp;services, process, and&nbsp;support. Need more info? Feel free to&nbsp;contact us.</p>
        <div class="framed framed--faq" data-reveal>
          <span class="framed__deco"></span>
          <div class="framed__img" data-parallax><img src="<?php echo esc_url(PE_URI); ?>/assets/img/faq.webp" alt="Questions and answers" loading="lazy" width="880" height="1100" srcset="<?php echo esc_url(PE_URI); ?>/assets/img/faq-600.webp 600w, <?php echo esc_url(PE_URI); ?>/assets/img/faq.webp 880w" sizes="(max-width: 767px) 92vw, (max-width: 1099px) 46vw, 420px" decoding="async"></div>
        </div>
      </div>
      <div class="split__text">
        <div class="acc acc--gold acc--faq" data-accordion data-reveal>
<?php foreach (pe_faq_items() as $i => $f) : $open = ($i === 0); ?>
          <div class="acc__item<?php echo $open ? ' is-open' : ''; ?>"><button class="acc__head" type="button" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>"><span class="acc__num"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span><span class="acc__title"><?php echo esc_html($f[0]); ?></span><span class="acc__line"></span><span class="acc__dot"></span></button><div class="acc__body"><div><p><?php echo esc_html($f[1]); ?></p></div></div></div>
<?php endforeach; ?>
        </div>
        <a class="btn btn--outline btn--block" href="<?php echo esc_url(home_url('/#contact')); ?>" data-reveal><span>MORE ABOUT FAQ</span><?php echo pe_arrow(); ?></a>
      </div>
    </div>
  </section>
