<?php

function add_baiduAudio_js()
{
    if (get_option('baidu_ai_audio_enable') != 'checked') {
        return;
    }
    $uri = get_stylesheet_directory_uri() . '/pandastudio_plugins/baiduAudio';
    $fallback = wp_get_theme()->get('Version');
    wp_enqueue_script('nirvana-baidu-audio', $uri . '/baiduAudio.js', array('jquery', 'niRvana'), nirvana_asset_version('pandastudio_plugins/baiduAudio/baiduAudio.js', $fallback), array('in_footer' => true));
    wp_enqueue_style('nirvana-baidu-audio', $uri . '/baiduAudio.css', array(), nirvana_asset_version('pandastudio_plugins/baiduAudio/baiduAudio.css', $fallback));
}
add_action('wp_enqueue_scripts', 'add_baiduAudio_js');
add_filter('modify_pandastudio_translation_array', 'add_baiduAudio_translation_array');
function add_baiduAudio_translation_array($translation_array)
{
    $enable = get_option('baidu_ai_audio_enable') == 'checked';
    $bd_tok = $enable ? get_cache('bd_audio_tok') : false;
    if ($enable && $bd_tok == false) {
        $bd_key = 'fKTeA2Gju6WsXMHWXvouDitG';
        $bd_secret = 'U01XiwxeOqd4YnYXGggCyveOtgfR9OyN';
        $bd_url = 'https://openapi.baidu.com/oauth/2.0/token?grant_type=client_credentials&client_id=' . $bd_key . '&client_secret=' . $bd_secret;
        $bd_response = wp_remote_get($bd_url, array('timeout' => 5));
        if (!is_wp_error($bd_response) && wp_remote_retrieve_response_code($bd_response) == 200) {
            $bd_response = json_decode(wp_remote_retrieve_body($bd_response), true);
            if (!empty($bd_response['access_token']) && !empty($bd_response['expires_in'])) {
                set_cache('bd_audio_tok', ['access_token' => $bd_response['access_token'], 'session_key' => isset($bd_response['session_key']) ? $bd_response['session_key'] : ''], $bd_response['expires_in'] * 0.9);
                $bd_tok = get_cache('bd_audio_tok');
            }
        }
    }
    $bd_tok = is_array($bd_tok) ? $bd_tok : array();
    $translation_array['baiduAudio'] = array_merge($bd_tok, array(
        'spd' => get_option('baidu_ai_audio_spd') ? get_option('baidu_ai_audio_spd') : 5,
        'pit' => get_option('baidu_ai_audio_pit') ? get_option('baidu_ai_audio_pit') : 5,
        'per' => get_option('baidu_ai_audio_per') ? get_option('baidu_ai_audio_per') : 0,
        'enable' => $enable
    ));
    return $translation_array;
}
add_filter('modify_pandastudio_options', 'add_baiduAudio_to_options');
function add_baiduAudio_to_options($options)
{
    $new_file = file_get_contents(__DIR__ . "/baiduAudio_option.json", false);
    $new_arr = json_decode($new_file, true);
    $new_arr = is_array($new_arr) ? $new_arr : array();
    $newOptions = array_merge($options, $new_arr);
    return $newOptions;
}
