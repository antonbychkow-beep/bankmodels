<?php get_header(); ?>
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home Page</a><span class="crumbs__sep" aria-hidden="true"></span><span>Articles</span></nav>

    <header class="list-hero">
      <h1 class="h-display h-display--xl intro-anim" style="--i:1">Articles</h1>
      <p class="body-text intro-anim" style="--i:3">Pictures can only be&nbsp;shared after you&nbsp;complete a&nbsp;verification and&nbsp;present your&nbsp;meeting request. If&nbsp;you&nbsp;are&nbsp;already a&nbsp;client.</p>
    </header>

    <div class="grid">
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
    </div>
    <?php the_posts_pagination(['mid_size' => 1, 'prev_text' => '‹', 'next_text' => '›']); ?>
  </div>
<?php get_footer(); ?>
