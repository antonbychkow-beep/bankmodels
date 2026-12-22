<?php get_header(); while (have_posts()) : the_post();
$raw = get_the_content();
$lay = pe_page_layout($raw);
$html = apply_filters('the_content', $raw);
$text = strpos($raw, '[pe_hero') !== false ? ['html' => $html] : pe_prepare_text($html); // pages made of the designed sections stay as they are
if ($lay['head']) : ?>
  <div class="container">
    <nav class="crumbs intro-anim" style="--i:0" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home Page</a><span class="crumbs__sep" aria-hidden="true"></span><span><?php the_title(); ?></span></nav>
    <header class="list-hero legal__hero">
      <h1 class="h-display h-display--xl intro-anim" style="--i:1"><?php the_title(); ?></h1>
      <?php if (has_excerpt()) : ?><p class="legal__updated intro-anim" style="--i:3"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
    </header>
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
