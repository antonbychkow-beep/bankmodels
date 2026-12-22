<?php get_header(); ?>
<?php
while (have_posts()) : the_post();
    $pe_c = get_the_content();
    echo apply_filters('the_content', trim($pe_c) !== '' ? $pe_c : pe_default_home());
endwhile;
?>
<?php get_footer(); ?>
