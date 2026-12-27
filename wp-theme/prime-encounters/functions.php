<?php
/**
 * Prime Encounters theme.
 * Classic PHP theme. The home page is built from WPBakery Page Builder elements (inc/builder.php); the theme also works without the plugin.
 */
if (!defined('ABSPATH')) { exit; }

define('PE_VERSION', '1.0.0');
define('PE_DIR', get_template_directory());
define('PE_URI', get_template_directory_uri());

require_once PE_DIR . '/inc/data.php';
require_once PE_DIR . '/inc/media.php';
require_once PE_DIR . '/inc/builder.php';
require_once PE_DIR . '/inc/pages.php';
require_once PE_DIR . '/inc/templates.php';
require_once PE_DIR . '/inc/article-blocks.php';
require_once PE_DIR . '/inc/setup.php';
require_once PE_DIR . '/inc/options.php';
require_once PE_DIR . '/inc/seo.php';
require_once PE_DIR . '/inc/forms.php';
require_once PE_DIR . '/inc/install.php';
