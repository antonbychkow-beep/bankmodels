<?php
if (!defined('ABSPATH')) { exit; }

/* Settings > Prime Encounters : contact details, social links, home SEO, hero photos */
add_action('admin_menu', function () {
    add_options_page('Prime Encounters', 'Prime Encounters', 'manage_options', 'prime-encounters', 'pe_options_page');
});
add_action('admin_init', function () {
    register_setting('pe_group', 'pe_settings', ['sanitize_callback' => 'pe_sanitize_settings']);
});

function pe_sanitize_settings($in) {
    $out = [];
    foreach (['email', 'recipient'] as $k) { $out[$k] = sanitize_email($in[$k] ?? ''); }
    foreach (['x', 'pinterest', 'mastodon', 'substack'] as $k) { $out[$k] = esc_url_raw($in[$k] ?? ''); }
    $out['home_title'] = sanitize_text_field($in['home_title'] ?? '');
    $out['home_desc']  = sanitize_textarea_field($in['home_desc'] ?? '');
    $out['og_image']   = absint($in['og_image'] ?? 0);
    foreach (['f_news_title', 'f_news_sub', 'f_about_title', 'f_touch_title', 'f_touch_btn'] as $k) { $out[$k] = sanitize_text_field($in[$k] ?? ''); }
    $out['f_about_text'] = sanitize_textarea_field($in['f_about_text'] ?? '');
    foreach (['m_enq_top', 'm_enq_title', 'm_sub_top', 'm_sub_title', 'm_close'] as $k) { $out[$k] = sanitize_text_field($in[$k] ?? ''); }
    foreach (['m_enq_text', 'm_sub_text'] as $k) { $out[$k] = sanitize_textarea_field($in[$k] ?? ''); }
    $out['hero'] = [];
    for ($i = 0; $i < 4; $i++) {
        $h = $in['hero'][$i] ?? [];
        $out['hero'][$i] = [
            'desktop' => absint($h['desktop'] ?? 0),
            'mobile'  => absint($h['mobile'] ?? 0),
            'alt'     => sanitize_text_field($h['alt'] ?? ''),
        ];
    }
    return $out;
}

function pe_media_field($name, $id, $label) {
    $url = $id ? wp_get_attachment_image_url($id, 'thumbnail') : '';
    echo '<div class="pe-media" style="display:inline-block;margin:0 16px 8px 0;vertical-align:top">';
    echo '<strong style="display:block;margin-bottom:4px">' . esc_html($label) . '</strong>';
    echo '<img src="' . esc_url($url) . '" style="display:' . ($url ? 'block' : 'none') . ';max-width:120px;height:auto;margin-bottom:6px" alt="">';
    echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($id) . '">';
    echo '<button type="button" class="button pe-pick">Choose image</button> ';
    echo '<button type="button" class="button-link pe-clear">Remove</button>';
    echo '</div>';
}

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'settings_page_prime-encounters' && !in_array($hook, ['post.php', 'post-new.php'], true)) { return; }
    wp_enqueue_media();
    wp_add_inline_script('jquery-core', <<<'JS'
jQuery(function($){
  $(document).on('click','.pe-pick',function(e){
    e.preventDefault();
    var box=$(this).closest('.pe-media');
    var frame=wp.media({title:'Choose image',multiple:false,library:{type:'image'}});
    frame.on('select',function(){
      var a=frame.state().get('selection').first().toJSON();
      box.find('input[type=hidden]').val(a.id);
      box.find('img').attr('src',(a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url)).show();
    });
    frame.open();
  });
  $(document).on('click','.pe-clear',function(e){
    e.preventDefault();
    var box=$(this).closest('.pe-media');
    box.find('input[type=hidden]').val('');
    box.find('img').hide();
  });
});
JS
    );
});

function pe_options_page() {
    if (!current_user_can('manage_options')) { return; }
    $s = pe_settings();
    $hero = $s['hero'];
    ?>
    <div class="wrap">
        <h1>Prime Encounters</h1>
        <form method="post" action="options.php">
            <?php settings_fields('pe_group'); ?>

            <h2>Contact</h2>
            <table class="form-table" role="presentation">
                <tr><th><label for="pe_email">Public email</label></th>
                    <td><input id="pe_email" class="regular-text" type="email" name="pe_settings[email]" value="<?php echo esc_attr($s['email']); ?>">
                    <p class="description">Shown in the footer and menu.</p></td></tr>
                <tr><th><label for="pe_recipient">Enquiries are sent to</label></th>
                    <td><input id="pe_recipient" class="regular-text" type="email" name="pe_settings[recipient]" value="<?php echo esc_attr($s['recipient']); ?>">
                    <p class="description">Leave empty to use the public email above.</p></td></tr>
            </table>

            <h2>Social links</h2>
            <table class="form-table" role="presentation">
                <?php foreach (['x' => 'X (Twitter)', 'pinterest' => 'Pinterest', 'mastodon' => 'Mastodon', 'substack' => 'Substack'] as $k => $label) : ?>
                <tr><th><label for="pe_<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></label></th>
                    <td><input id="pe_<?php echo esc_attr($k); ?>" class="regular-text" type="url" name="pe_settings[<?php echo esc_attr($k); ?>]" value="<?php echo esc_attr($s[$k]); ?>"></td></tr>
                <?php endforeach; ?>
            </table>

            <h2>Footer texts (all pages)</h2>
            <p>The home page and the articles are edited in WPBakery (Pages and Posts). These are the texts of the footer that appears on every page. Leave a field empty to use the original text.</p>
            <table class="form-table" role="presentation">
                <?php foreach (['f_news_title' => 'Newsletter heading', 'f_news_sub' => 'Newsletter line', 'f_about_title' => 'About heading', 'f_touch_title' => 'Contact heading', 'f_touch_btn' => 'Contact button'] as $k => $label) : ?>
                <tr><th><label for="pe_<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></label></th>
                    <td><input id="pe_<?php echo esc_attr($k); ?>" class="regular-text" type="text" name="pe_settings[<?php echo esc_attr($k); ?>]" value="<?php echo esc_attr($s[$k]); ?>"></td></tr>
                <?php endforeach; ?>
                <tr><th><label for="pe_f_about_text">About text</label></th>
                    <td><textarea id="pe_f_about_text" class="large-text" rows="3" name="pe_settings[f_about_text]"><?php echo esc_textarea($s['f_about_text']); ?></textarea></td></tr>
            </table>

            <h2>Pop-up messages</h2>
            <p>The windows that open after a visitor sends a form. Leave a field empty to use the original text.</p>
            <table class="form-table" role="presentation">
                <?php foreach (['m_sub_top' => 'Newsletter: small line', 'm_sub_title' => 'Newsletter: heading', 'm_sub_text' => 'Newsletter: text', 'm_enq_top' => 'Contact form: small line', 'm_enq_title' => 'Contact form: heading', 'm_enq_text' => 'Contact form: text', 'm_close' => 'Close button'] as $k => $label) : ?>
                <tr><th><label for="pe_<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></label></th>
                    <td><?php if (substr($k, -5) === '_text') : ?><textarea id="pe_<?php echo esc_attr($k); ?>" class="large-text" rows="2" name="pe_settings[<?php echo esc_attr($k); ?>]"><?php echo esc_textarea($s[$k]); ?></textarea>
                    <?php else : ?><input id="pe_<?php echo esc_attr($k); ?>" class="regular-text" type="text" name="pe_settings[<?php echo esc_attr($k); ?>]" value="<?php echo esc_attr($s[$k]); ?>"><?php endif; ?></td></tr>
                <?php endforeach; ?>
            </table>

            <h2>Home page SEO</h2>
            <table class="form-table" role="presentation">
                <tr><th><label for="pe_home_title">Title</label></th>
                    <td><input id="pe_home_title" class="large-text" type="text" name="pe_settings[home_title]" value="<?php echo esc_attr($s['home_title']); ?>">
                    <p class="description">Up to about 60 characters.</p></td></tr>
                <tr><th><label for="pe_home_desc">Description</label></th>
                    <td><textarea id="pe_home_desc" class="large-text" rows="3" name="pe_settings[home_desc]"><?php echo esc_textarea($s['home_desc']); ?></textarea>
                    <p class="description">Up to about 160 characters.</p></td></tr>
                <tr><th>Social sharing image</th>
                    <td><?php pe_media_field('pe_settings[og_image]', (int) $s['og_image'], '1200 × 630 px'); ?></td></tr>
            </table>

            <h2>Home page photos (first screen slider)</h2>
            <p>Each slide has two photos: a wide one for computers and tablets, and a tall one for phones in portrait mode. If you leave a field empty, the photo that comes with the theme is used.</p>
            <?php $defaults = pe_default_hero(); for ($i = 0; $i < 3; $i++) :
                $h = $hero[$i] ?? []; ?>
                <fieldset style="border:1px solid #ccd0d4;padding:12px 16px;margin:0 0 16px;max-width:760px">
                    <legend><strong>Slide <?php echo (int) ($i + 1); ?></strong></legend>
                    <?php pe_media_field("pe_settings[hero][$i][desktop]", (int) ($h['desktop'] ?? 0), 'Wide photo (computer), e.g. 1920 × 1080'); ?>
                    <?php pe_media_field("pe_settings[hero][$i][mobile]", (int) ($h['mobile'] ?? 0), 'Tall photo (phone), e.g. 1024 × 1536'); ?>
                    <p><label>Photo description (alt text)<br>
                    <input class="large-text" type="text" name="pe_settings[hero][<?php echo (int) $i; ?>][alt]" value="<?php echo esc_attr($h['alt'] ?? $defaults[$i]['alt']); ?>"></label></p>
                </fieldset>
            <?php endfor; ?>

            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}
