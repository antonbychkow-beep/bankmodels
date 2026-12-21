<?php get_header(); while (have_posts()) : the_post(); ?>
  <div class="container">
    <nav class="crumbs intro-anim" style="--i:0" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home Page</a><span class="crumbs__sep" aria-hidden="true"></span><span><?php the_title(); ?></span></nav>
    <header class="list-hero legal__hero">
      <h1 class="h-display h-display--xl intro-anim" style="--i:1"><?php the_title(); ?></h1>
      <?php if (has_excerpt()) : ?><p class="legal__updated intro-anim" style="--i:3"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
    </header>
    <article class="legal">
<?php the_content(); ?>
    </article>
  </div>
<?php endwhile; get_footer(); ?>
