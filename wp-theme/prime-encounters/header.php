<!DOCTYPE html>
<html <?php pe_html_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<script>document.documentElement.classList.remove('no-js');</script>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip" href="#main">Skip to&nbsp;content</a>
<header class="site-header<?php echo pe_is_hero_page() ? ' site-header--over' : ''; ?>" data-header>
  <div class="site-header__inner">
    <button class="burger" type="button" aria-label="Open menu" aria-expanded="false" data-menu-open><span></span><span></span><span></span></button>
    <a class="logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Home"><img class="logo__mono" src="<?php echo esc_url(PE_URI); ?>/assets/img/logo-mono.svg" alt="" width="587" height="586" loading="eager" decoding="async"><img class="logo__img" src="<?php echo esc_url(PE_URI); ?>/assets/img/logo.svg" alt="Prime Encounters — Premium Introductions" width="1095" height="188" loading="eager" decoding="async"></a>
    <div class="site-header__right">
      <a class="btn btn--gold btn--sm header-cta" href="<?php echo esc_url(home_url('/#contact')); ?>"><span>Enquire</span></a>
    </div>
  </div>
  <span class="site-header__line"></span>
  <span class="read-progress" data-read-progress></span>
</header>

<div class="menu" id="menu" aria-hidden="true" data-menu>
  <div class="menu__top">
    <a class="logo logo--light" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Home"><img class="logo__mono" src="<?php echo esc_url(PE_URI); ?>/assets/img/logo-mono.svg" alt="" width="587" height="586" loading="eager" decoding="async"><img class="logo__img" src="<?php echo esc_url(PE_URI); ?>/assets/img/logo.svg" alt="Prime Encounters — Premium Introductions" width="1095" height="188" loading="eager" decoding="async"></a>
    <button class="menu__close" type="button" aria-label="Close menu" data-menu-close><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 2l16 16M18 2L2 18" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></button>
  </div>
  <nav class="menu__nav" aria-label="Menu">
    <a href="<?php echo esc_url(home_url('/#travel')); ?>"><span>01</span>Services</a>
    <a href="<?php echo esc_url(home_url('/#introduction')); ?>"><span>02</span>About Us</a>
    <a href="<?php echo esc_url(pe_articles_url()); ?>"><span>03</span>Media</a>
    <a class="menu__sub" href="<?php echo esc_url(pe_articles_url()); ?>">Articles</a>
  </nav>
  <div class="menu__foot">
    <a class="btn btn--gold btn--block" href="<?php echo esc_url(home_url('/#contact')); ?>" data-menu-close><span>PRIVATE ENQUIRY</span><svg class="i-arrow" viewBox="0 0 32 10" aria-hidden="true"><path d="M0 5H31M26.6 9.2L31 5L26.6 0.8" fill="none" stroke="currentColor" stroke-width="1"/></svg></a>
    <a class="menu__mail" href="mailto:<?php echo esc_attr(pe_setting('email')); ?>"><?php echo esc_html(pe_setting('email')); ?></a>
  </div>
</div>

<main id="main">
