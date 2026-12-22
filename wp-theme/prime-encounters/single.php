<?php get_header(); while (have_posts()) : the_post(); ?>
  <article data-article>
    <div class="container">
      <nav class="crumbs intro-anim" style="--i:0" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home Page</a><span class="crumbs__sep" aria-hidden="true"></span><span><?php the_title(); ?></span></nav>

      <div class="post-layout">
        <div class="post-main">
          <div class="post-cover intro-anim" style="--i:1">
            <div class="post-img post-img--sq"><?php echo pe_cover_image(); ?></div>
          </div>

          <header class="post-hero">
            <h1 class="post-title intro-anim" style="--i:2"><?php the_title(); ?></h1>
            <?php if (has_excerpt()) : ?><p class="post-intro intro-anim" style="--i:4"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
          </header>

          <?php $parts = pe_article_parts(get_the_content()); $art = pe_prepare_text(apply_filters('the_content', $parts['text'])); ?>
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

        <aside class="post-aside" aria-label="Related articles">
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
        </aside>
      </div>
    </div>
  </article>

<?php foreach ($parts['after'] as $pe_b) :
  if ($pe_b[0] !== 'pe_articles') { echo $pe_b[1] === '' ? pe_home_element($pe_b[0]) : do_shortcode($pe_b[1]); continue; } ?>
  <section class="section articles-home" id="articles">
    <div class="container">
      <header class="sec-head sec-head--center">
        <h2 class="h-display" data-reveal><?php echo pe_t(pe_block_attr($pe_b, 'title')); ?></h2>
        <p class="body-text" data-reveal><?php echo pe_t(pe_block_attr($pe_b, 'text')); ?></p>
      </header>
    </div>
    <div class="carousel" data-carousel>
      <div class="carousel__track" data-track>

<?php
$cards = new WP_Query(['post_type' => 'post', 'posts_per_page' => 6, 'ignore_sticky_posts' => true, 'post_status' => 'publish', 'post__not_in' => [get_the_ID()]]);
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
<?php endforeach; ?>





  
<?php endwhile; get_footer(); ?>
