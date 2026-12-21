<?php get_header(); ?>
  <div class="container not-found">
    <p class="eyebrow">ERROR 404</p>
    <h1 class="h-display h-display--xl">Page not found</h1>
    <p class="body-text">The page you are looking for does not exist or has moved.</p>
    <a class="btn btn--gold" href="<?php echo esc_url(home_url('/')); ?>"><span>BACK TO HOME</span><?php echo pe_arrow(); ?></a>
  </div>
<?php get_footer(); ?>
