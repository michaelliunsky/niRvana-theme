<?php

$theme_uri = get_stylesheet_directory_uri();
$theme_version = wp_get_theme()->get('Version');
$is_production = ! ( defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ) && wp_get_environment_type() !== 'development';
$is_production = apply_filters('nirvana_production_assets', $is_production);
function is_login_page()
{
    return in_array($GLOBALS['pagenow'], array('wp-login.php', 'wp-register.php'));
}
function pf_framework_frontend_config()
{
    $theme = wp_get_theme();
    $current_user = wp_get_current_user();
    $config = array(
        'route' => esc_url_raw(rest_url()),
        'blog_name' => get_bloginfo('name'),
        'nonce' => wp_create_nonce('wp_rest'),
        'home' => home_url(),
        'theme' => array(
            'uri' => $theme->get('ThemeURI'),
            'author_uri' => $theme->get('AuthorURI'),
            'name' => $theme->get('Name'),
            'version' => $theme->get('Version'),
            'route' => get_stylesheet_directory_uri(),
        ),
        'dark_mode' => array(
            'enable' => get_option('enable_dark_mode'),
        ),
        'current_user' => array(
            'logged_in' => is_user_logged_in(),
            'name' => $current_user->user_login,
            'email' => $current_user->user_email,
            'id' => $current_user->ID,
        ),
    );
    return apply_filters('modify_pandastudio_translation_array', $config);
}
// 开发模式: 逐文件加载. 全部脚本依赖 WP 核心 jQuery 3, 由 wp_enqueue_script 队列保证顺序.
$dev_scripts = array(
    'assets/js/jQuery.forceCache.js',
    'assets/js/jquery.custom-scrollbars.js',
    'assets/js/vendor/jquery.qrcode.min.js',
    'assets/js/pdmessage.js',
    'assets/js/vendor/bootstrap.min.js',
    'assets/js/vendor/color-thief.js',
    'assets/js/vendor/stackblur.min.js',
    'assets/js/vendor/circleMagic.min.js',
    'assets/js/vendor/mustache.min.js',
    'assets/js/pandaSlider.js',
    'assets/js/pandaTab.js',
    'assets/js/jquery.vue.js',
    'assets/js/jv-element.js',
    'assets/js/user-center-login.js',
    'assets/js/vendor/masonry.pkgd.min.js',
    'assets/js/jquery.imgcomplete.js',
    'assets/js/vendor/highlight.min.js',
    'assets/js/vendor/highlightjs-line-numbers.js',
    'assets/js/theme.js'
);
$dev_styles = array(
    'assets/css/vendor/bootstrap.min.css',
    'assets/css/vendor/bootstrap_xxs.css',
    'assets/css/vendor/bootstrap_24.css',
    'assets/css/vendor/bootstrap_xl.css',
    'assets/css/pdmessage-my.css',
    'assets/css/fontawesome.css',
    'assets/css/jv-element.css',
    'assets/css/user-center-login.css',
    'assets/css/style.css',
    'assets/css/highlightjs.css'
);
add_action('wp_enqueue_scripts', function () use ($theme_uri, $theme_version) {
    if (is_admin() || is_login_page()) {
        return;
    }
    wp_enqueue_style('nirvana-extend', $theme_uri . '/extend/css/style.css', array(), nirvana_asset_version('extend/css/style.css', $theme_version));
}, 5);
add_action('wp_enqueue_scripts', function () use ($is_production, $theme_uri, $theme_version, $dev_scripts, $dev_styles) {
    if (is_admin() || is_login_page()) {
        return;
    }
    wp_enqueue_script('jquery');
    wp_enqueue_script('comment-reply');
    if ($is_production) {
        wp_enqueue_style('niRvana', $theme_uri . '/assets/minify/app.min.css', array('nirvana-extend'), nirvana_asset_version('assets/minify/app.min.css', $theme_version));
        wp_enqueue_script('niRvana', $theme_uri . '/assets/minify/app.min.js', array('jquery'), nirvana_asset_version('assets/minify/app.min.js', $theme_version), array('in_footer' => true));
        $last_style = 'niRvana';
    } else {
        $prev = 'nirvana-extend';
        foreach ($dev_styles as $i => $file) {
            $handle = 'nirvana-dev-css-' . $i;
            wp_enqueue_style($handle, $theme_uri . '/' . $file, array($prev), nirvana_asset_version($file, $theme_version));
            $prev = $handle;
        }
        $last_style = $prev;
        $prev = 'jquery';
        $last = count($dev_scripts) - 1;
        foreach ($dev_scripts as $i => $file) {
            $handle = ($i === $last) ? 'niRvana' : 'nirvana-dev-' . $i;
            wp_enqueue_script($handle, $theme_uri . '/' . $file, array($prev), nirvana_asset_version($file, $theme_version), array('in_footer' => true));
            $prev = $handle;
        }
    }
    // WP 核心 jQuery 无冲突模式不提供全局 $, 为主题脚本提供别名
    wp_add_inline_script('jquery', 'window.$ = window.jQuery;');
    wp_add_inline_script('jquery', 'window.pandastudio_framework = ' . wp_json_encode(pf_framework_frontend_config()) . ';', 'after');
    wp_enqueue_script('nirvana-custom', $theme_uri . '/extend/js/custom.min.js', array('niRvana'), nirvana_asset_version('extend/js/custom.min.js', $theme_version), array('in_footer' => true));
    if (_opt('design_font') == 'checked') {
        wp_enqueue_style('nirvana-font', $theme_uri . '/assets/minify/play_font.min.css', array($last_style), nirvana_asset_version('assets/minify/play_font.min.css', $theme_version));
        $last_style = 'nirvana-font';
    }
    if (get_option('custom_css')) {
        wp_add_inline_style($last_style, _opt('custom_css'));
    }
    if (get_option('custom_javascript')) {
        wp_add_inline_script('niRvana', 'try{' . _opt('custom_javascript') . '}catch(e){console.log(e)}', 'after');
    }
    if (array_key_exists('s', $_GET)) {
        $s = isset($_GET['s']) ? esc_js(wp_unslash($_GET['s'])) : '';
        wp_add_inline_script('niRvana', 'function mounted_hook() {this.show_global_search();this.global_search_query = "' . $s . '";this.global_search_post = true;this.global_search_gallery = true;this.global_search();}', 'before');
    }
});
add_action('wp_footer', function () {
    global $pf_dirty_selector;
    if (empty($pf_dirty_selector)) {
        return;
    }
    $css = implode(',', $pf_dirty_selector) . '{display:inline !important;font-size:0 !important;line-height:0 !important;float:left}'
        . 'p+' . implode(',p+', $pf_dirty_selector) . ','
        . 'h2+' . implode(',h2+', $pf_dirty_selector) . ','
        . 'h3+' . implode(',h3+', $pf_dirty_selector) . ','
        . '{display:none !important}';
    wp_register_style('nirvana-anticopy', false, array(), null);
    wp_enqueue_style('nirvana-anticopy');
    wp_add_inline_style('nirvana-anticopy', $css);
    wp_add_inline_script('niRvana', 'pandastudio_framework.article_dirty_selector = ' . wp_json_encode($pf_dirty_selector) . ';', 'before');
}, 1);
