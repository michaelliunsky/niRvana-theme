<?php

function pf_framework_admin_config() {
    return array(
        'route' => esc_url_raw( rest_url() ),
        'nonce' => wp_create_nonce( 'wp_rest' ),
    );
}

function pf_framework_enqueue_admin_assets( $hook_suffix ) {
    global $meta_screens;
    $is_option_page = isset( $GLOBALS['pandastudio_option_hook'] ) && $hook_suffix === $GLOBALS['pandastudio_option_hook'];
    $screen = get_current_screen();
    $is_meta_screen = $screen && in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) && ! $screen->is_block_editor() && is_array( $meta_screens ) && in_array( $screen->post_type, $meta_screens, true );
    if ( ! $is_option_page && ! $is_meta_screen ) {
        if ( $screen && $screen->is_block_editor() ) {
            wp_add_inline_script( 'pandastudio-blocks', 'window.pandastudio_framework = ' . wp_json_encode( pf_framework_admin_config() ) . ';', 'before' );
        }
        return;
    }
    $framework_uri = get_stylesheet_directory_uri() . '/pandastudio_framework/assets';
    $version_fallback = wp_get_theme()->get( 'Version' );
    $color = get_user_meta( get_current_user_id(), 'admin_color', true );
    $support_colors = array( 'blue', 'coffee', 'ectoplasm', 'fresh', 'light', 'midnight', 'ocean', 'sunrise' );
    $color = in_array( $color, $support_colors, true ) ? $color : 'fresh';
    $rewrite = $is_option_page ? 'css/rewrite.css' : 'css/rewrite_post_screen.css';
    wp_enqueue_media();
    wp_enqueue_script( 'nirvana-admin-vue', $framework_uri . '/js/vue.js', array(), nirvana_asset_version( 'pandastudio_framework/assets/js/vue.js', $version_fallback ), array( 'in_footer' => true ) );
    wp_enqueue_script( 'nirvana-admin-element-ui', $framework_uri . '/js/element-ui.js', array( 'nirvana-admin-vue' ), nirvana_asset_version( 'pandastudio_framework/assets/js/element-ui.js', $version_fallback ), array( 'in_footer' => true ) );
    wp_enqueue_style( 'nirvana-admin-color', $framework_uri . '/css/' . $color . '.css', array(), nirvana_asset_version( 'pandastudio_framework/assets/css/' . $color . '.css', $version_fallback ) );
    wp_enqueue_style( 'nirvana-admin-rewrite', $framework_uri . '/' . $rewrite, array( 'nirvana-admin-color' ), nirvana_asset_version( 'pandastudio_framework/assets/' . $rewrite, $version_fallback ) );
    wp_enqueue_style( 'nirvana-admin-font-awesome', $framework_uri . '/css/font-awesome.css', array( 'nirvana-admin-rewrite' ), nirvana_asset_version( 'pandastudio_framework/assets/css/font-awesome.css', $version_fallback ) );
    if ( $is_option_page ) {
        global $wpdb;
        $category_selector = array();
        $categories = $wpdb->get_results(
            "SELECT {$wpdb->terms}.term_id, name FROM {$wpdb->terms}
             LEFT JOIN {$wpdb->term_taxonomy} ON {$wpdb->term_taxonomy}.term_id = {$wpdb->terms}.term_id
             WHERE {$wpdb->term_taxonomy}.taxonomy = 'category'
             ORDER BY term_id asc"
        );
        foreach ( $categories as $category ) {
            $category_selector[] = array(
                'label' => $category->name,
                'value' => $category->term_id,
            );
        }
        $config = array_merge( pf_framework_admin_config(), array(
            'blog_name' => get_bloginfo( 'name' ),
            'categorySelector' => $category_selector,
        ) );
        wp_enqueue_script( 'nirvana-option-rest', $framework_uri . '/template/option_rest.js', array( 'jquery', 'nirvana-admin-vue', 'nirvana-admin-element-ui' ), nirvana_asset_version( 'pandastudio_framework/assets/template/option_rest.js', $version_fallback ), array( 'in_footer' => true ) );
        wp_add_inline_script( 'nirvana-option-rest', 'window.pandastudio_framework = ' . wp_json_encode( $config ) . ';', 'before' );
    } else {
        $post = get_post();
        $meta_config = array_merge( pf_framework_admin_config(), array(
            'postID' => $post ? $post->ID : 0,
            'postType' => $post ? $post->post_type : '',
            'jqueryUrl' => includes_url( 'js/jquery/jquery.js' ),
        ) );
        wp_enqueue_script( 'nirvana-meta-rest', $framework_uri . '/template/meta_rest.js', array( 'jquery', 'nirvana-admin-vue', 'nirvana-admin-element-ui' ), nirvana_asset_version( 'pandastudio_framework/assets/template/meta_rest.js', $version_fallback ), array( 'in_footer' => true ) );
        wp_add_inline_script( 'nirvana-meta-rest', 'window.nirvanaMetaConfig = ' . wp_json_encode( $meta_config ) . ';', 'before' );
    }
}
add_action( 'admin_enqueue_scripts', 'pf_framework_enqueue_admin_assets' );

add_action( 'rest_api_init', function() {
    register_rest_route(
        'pandastudio/framework',
        '/get_option_json/',
        array(
            'methods' => 'get',
            'callback' => 'get_option_json_by_RestAPI',
            'permission_callback' => function () {
                return current_user_can( 'manage_options' );
            },
        )
    );
} );

function get_option_json_by_RestAPI() {
    $option_json_file = file_get_contents( __DIR__ . '/option.json', false );

    if ( strlen( $option_json_file ) > 10 ) {
        $option_json = json_decode( $option_json_file, true );
    } else {
        $option_json = array();
    }

    $option_json = apply_filters( 'modify_pandastudio_options', $option_json );

    return $option_json;
}

add_action( 'rest_api_init', function() {
    register_rest_route(
        'pandastudio/framework',
        '/get_posttype_and_meta_json/',
        array(
            'methods' => 'get',
            'callback' => 'get_posttype_and_meta_json_by_RestAPI',
            'permission_callback' => function () {
                return current_user_can( 'publish_posts' );
            },
        )
    );
} );

function get_posttype_and_meta_json_by_RestAPI() {
    $posttype_and_meta_json_file = file_get_contents( __DIR__ . '/posttype_and_meta.json', false );

    if ( strlen( $posttype_and_meta_json_file ) > 10 ) {
        $posttype_and_meta_json = json_decode( $posttype_and_meta_json_file, true );
    } else {
        $posttype_and_meta_json = array();
    }

    $posttype_and_meta_json = apply_filters( 'modify_pandastudio_posttype_and_meta', $posttype_and_meta_json );

    return $posttype_and_meta_json;
}

$posttype_and_meta_file = file_get_contents( __DIR__ . '/posttype_and_meta.json', false );

if ( strlen( $posttype_and_meta_file ) > 10 ) {
    $posttype_and_meta = get_posttype_and_meta_json_by_RestAPI();
    $myPostTypes = $posttype_and_meta['myPostTypes'];
    $meta_tabs = $posttype_and_meta['meta'];
    $meta_screens = array();

    foreach ( $meta_tabs as $tab ) {
        foreach ( $tab['screen'] as $screen ) {
            array_push( $meta_screens, $screen );
        }
    }

    include_once( 'assets/template/posttype_json.php' );
    include_once( 'assets/template/meta_rest.php' );
}

$option_file = file_get_contents( __DIR__ . '/option.json', false );

if ( strlen( $option_file ) > 10 ) {
    include_once( 'assets/template/option_rest.php' );
}
