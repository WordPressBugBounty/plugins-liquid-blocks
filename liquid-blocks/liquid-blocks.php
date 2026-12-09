<?php
/*
Plugin Name: Liquid Blocks
Plugin URI: https://lqd.jp/wp/plugin.html
Description: A magic tool to master WordPress blocks.
Author: LIQUID DESIGN Ltd.
Author URI: https://lqd.jp/wp/
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: liquid-blocks
Version: 1.3.10
*/
/*  Copyright 2019 LIQUID DESIGN Ltd. (email : info@lqd.jp)

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License, version 2, as
	published by the Free Software Foundation.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, write to the Free Software
*/

// ------------------------------------
// Plugin
// ------------------------------------
$liquid_blocks_data = get_file_data( __FILE__, array( 'version' => 'Version'));

// api
if ( is_admin() ) {
    $liquid_blocks_api = require_once 'inc/api.php';
    $liquid_blocks_json = $liquid_blocks_api('https://lqd.jp/wp/data/p/liquid-blocks.json', 'liquid_blocks_json');
}

// LIQUID PRO ライセンス認証（共有ファイル・他プラグインと多重同梱可）
require_once plugin_dir_path( __FILE__ ) . 'inc/liquid-pro.php';

// notices
function liquid_blocks_admin_notices() {
    global $liquid_blocks_json;
    if( !empty($liquid_blocks_json) ) {
        if ( isset( $_GET['liquid_admin_notices_dismissed'] ) && current_user_can( 'manage_options' ) ) {
            set_transient( 'liquid_admin_notices', 'dismissed', 60*60*24*180 );
        }
        if ( isset( $_GET['liquid_admin_offer_dismissed'] ) && current_user_can( 'manage_options' ) ) {
            set_transient( 'liquid_admin_offer', 'dismissed', 60*60*24*180 );
        }
        if( !empty($liquid_blocks_json['news']) && get_transient( 'liquid_admin_notices' ) != 'dismissed' ){
            echo '<div class="notice notice-info" style="position: relative;"><p>'.wp_kses_post($liquid_blocks_json['news']).'</p><a href="?liquid_admin_notices_dismissed" style="position: absolute; right: 10px; top: 10px;">&times;</a></div>';
        }
        if( !empty($liquid_blocks_json['offer']) && get_transient( 'liquid_admin_offer' ) != 'dismissed' ){
            echo '<div class="notice notice-info" style="position: relative;"><p>'.wp_kses_post($liquid_blocks_json['offer']).'</p><a href="?liquid_admin_offer_dismissed" style="position: absolute; right: 10px; top: 10px;">&times;</a></div>';
        }
    }
}
add_action( 'admin_notices', 'liquid_blocks_admin_notices' );

// get_option
$liquid_blocks_toggle = get_option( 'liquid_blocks_toggle' );
$liquid_blocks_no = get_option( 'liquid_blocks_no' ) ? get_option( 'liquid_blocks_no' ) : [];
$liquid_blocks_type = get_option( 'liquid_blocks_type' ) ? get_option( 'liquid_blocks_type' ) : [];
$liquid_blocks_name = get_option( 'liquid_blocks_name' ) ? get_option( 'liquid_blocks_name' ) : [];
$liquid_blocks_clean = get_option( 'liquid_blocks_clean' ) ? get_option( 'liquid_blocks_clean' ) : [];
if( empty( $liquid_blocks_toggle ) ){
    add_action( 'init', 'liquid_blocks_init' );
    add_action( 'enqueue_block_assets', 'liquid_blocks_assets' );
    add_action( 'enqueue_block_editor_assets', 'liquid_blocks_enqueue_block_editor_assets' );
    add_action( 'admin_footer', 'liquid_blocks_admin_footer' );
    add_action( 'plugins_loaded', function () {
        load_plugin_textdomain(
            'liquid-blocks',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages/'
        );
    } );
}

// plugin_action_links
function liquid_blocks_plugin_action_links( $links ) {
	$settings = '<a href="' . esc_url( admin_url('admin.php?page=liquid-blocks') ) . '">'
	    . esc_html__( 'Settings', 'liquid-blocks' ) . '</a>';
    if ( function_exists( 'is_liquid_pro' ) && is_liquid_pro() ) {
        array_unshift( $links, $settings );
    } else {
        $pro = '<a href="' . esc_url( 'https://lqd.jp/wp/plugin/blocks_pro.html' ) . '" target="_blank" rel="noopener" style="font-weight:bold;">'
            . esc_html__( 'Get Pro', 'liquid-blocks' ) . '</a>';
        array_unshift( $links, $pro, $settings );
    }
    return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename(__FILE__), 'liquid_blocks_plugin_action_links' );

function liquid_blocks_assets() {
    global $liquid_blocks_data;
    wp_enqueue_style( 'liquid-blocks', plugins_url( 'css/block.css' , __FILE__ ), array( 'swiper' ), $liquid_blocks_data['version'] );
    // slider
    wp_enqueue_style( 'swiper', plugins_url( 'css/swiper-bundle.min.css' , __FILE__ ), array() );
    wp_enqueue_script( 'swiper', plugins_url( 'lib/swiper-bundle.min.js' , __FILE__ ), array() );
    wp_enqueue_script( 'liquid-blocks', plugins_url( 'lib/liquid-blocks.js' , __FILE__ ), array( 'swiper' ) );
    // エディター用スタイルもここで読み込む。
    // ※ enqueue_block_editor_assets は親ドキュメントにしか読み込まれず、
    //    iframe 化されたエディター（WP 7.1 で全面適用）のキャンバス内に届かないため、
    //    タブ/スライダーのエディターレイアウトが崩れる（enqueue_block_assets は iframe 内にも反映される）
    if ( is_admin() ) {
        wp_enqueue_style( 'liquid-blocks-editor', plugins_url( 'css/block-editor.css' , __FILE__ ), array(), $liquid_blocks_data['version'] );
    }
}

function liquid_blocks_enqueue_block_editor_assets(){
    global $liquid_blocks_data, $liquid_blocks_no, $liquid_blocks_type, $liquid_blocks_name, $pagenow;
    // wp-edit-post 依存の block.js は新ウィジェットエディターでは読み込まない（wp-editor 競合の Notice 回避）
    $liquid_blocks_skip_block = ( $pagenow == 'widgets.php' || $pagenow == 'customize.php' );
    // wp_enqueue_script
    wp_enqueue_script( 'clipboard' );
    wp_enqueue_script( 'liquid-blocks-template', plugins_url( 'lib/template.js', __FILE__ ), array(), $liquid_blocks_data['version'] );
    // ライセンス認証の結果を各ブロック JS に渡す（判定は PHP 側の is_liquid_pro()）
    wp_add_inline_script( 'liquid-blocks-template', 'window.LIQUID_PRO = { enabled: ' . ( is_liquid_pro() ? 'true' : 'false' ) . ' };', 'before' );
    if ( ! $liquid_blocks_skip_block ) {
        wp_enqueue_script( 'liquid-blocks-block', plugins_url( 'lib/block.js', __FILE__ ), array( 'wp-blocks', 'wp-i18n', 'wp-element', 'wp-block-editor', 'wp-plugins', 'wp-edit-post', 'wp-components', 'liquid-blocks-template', 'clipboard' ), $liquid_blocks_data['version'] );
    }
    // 書式（Mark/Big/Small/Underline）は wp-edit-post 非依存のため全画面でエンキュー
    wp_enqueue_script( 'liquid-blocks-format', plugins_url( 'lib/block-format.js', __FILE__ ), array( 'wp-rich-text', 'wp-block-editor', 'wp-element', 'wp-i18n' ), $liquid_blocks_data['version'] );
    wp_enqueue_script( 'liquid-blocks-cards', plugins_url( 'lib/block-cards.js', __FILE__ ), array( 'wp-blocks', 'wp-i18n', 'wp-element', 'wp-block-editor', 'wp-components' ) );
    wp_enqueue_script( 'liquid-blocks-tabs', plugins_url( 'lib/block-tabs.js', __FILE__ ), array( 'wp-blocks', 'wp-i18n', 'wp-element', 'wp-block-editor', 'wp-components' ) );
    wp_enqueue_script( 'liquid-blocks-table', plugins_url( 'lib/block-table.js', __FILE__ ), array('wp-blocks', 'wp-i18n', 'wp-hooks', 'wp-element', 'wp-components', 'wp-compose', 'wp-block-editor') );
    wp_enqueue_script( 'liquid-blocks-fixed', plugins_url( 'lib/block-fixed.js', __FILE__ ), array( 'wp-blocks', 'wp-i18n', 'wp-hooks', 'wp-element', 'wp-components', 'wp-compose', 'wp-block-editor', 'wp-data' ) );

    // wp_set_script_translations
    wp_set_script_translations( 'liquid-blocks', 'liquid-blocks', plugin_dir_path( __FILE__ ) . 'languages' );
    if ( ! $liquid_blocks_skip_block ) {
        wp_set_script_translations( 'liquid-blocks-block', 'liquid-blocks', plugin_dir_path( __FILE__ ) . 'languages' );
    }
    wp_set_script_translations( 'liquid-blocks-format', 'liquid-blocks', plugin_dir_path( __FILE__ ) . 'languages' );
    wp_set_script_translations( 'liquid-blocks-cards', 'liquid-blocks', plugin_dir_path( __FILE__ ) . 'languages' );
    wp_set_script_translations( 'liquid-blocks-tabs', 'liquid-blocks', plugin_dir_path( __FILE__ ) . 'languages' );
    wp_set_script_translations( 'liquid-blocks-slider', 'liquid-blocks', plugin_dir_path( __FILE__ ) . 'languages' );
    wp_set_script_translations( 'liquid-blocks-custom-field', 'liquid-blocks', plugin_dir_path( __FILE__ ) . 'languages' );
    wp_set_script_translations( 'liquid-blocks-if-conditions', 'liquid-blocks', plugin_dir_path( __FILE__ ) . 'languages' );
    wp_set_script_translations( 'liquid-blocks-table', 'liquid-blocks', plugin_dir_path( __FILE__ ) . 'languages' );
    wp_set_script_translations( 'liquid-blocks-fixed', 'liquid-blocks', plugin_dir_path( __FILE__ ) . 'languages' );

    // wp_localize_script
    wp_localize_script( 'liquid-blocks-template', 'liquid_blocks_imgurl', array( plugins_url( 'images/', __FILE__ ) ) );
    if ( ! $liquid_blocks_skip_block ) {
        wp_localize_script( 'liquid-blocks-block', 'liquid_blocks_imgurl', array( plugins_url( 'images/', __FILE__ ) ) );
        wp_localize_script( 'liquid-blocks-block', 'liquid_blocks_no', $liquid_blocks_no );
        wp_localize_script( 'liquid-blocks-block', 'liquid_blocks_type', $liquid_blocks_type );
        wp_localize_script( 'liquid-blocks-block', 'liquid_blocks_name', $liquid_blocks_name );
    }

    // wp_enqueue_style
    wp_enqueue_style( 'liquid-blocks', plugins_url( 'css/block.css' , __FILE__ ), array(), $liquid_blocks_data['version'] );
    wp_enqueue_style( 'liquid-blocks-editor', plugins_url( 'css/block-editor.css' , __FILE__ ), array(), $liquid_blocks_data['version'] );

    // theme.json の layout.contentSize をブレークポイントとして使用
    $content_size = '';
    if (function_exists('wp_get_global_settings')) {
        // まず theme.json 由来を取りに行く（環境差に強い）
        // 該当パスが無いと設定全体（配列）が返るため、文字列のときだけ採用する
        $global_content_size = wp_get_global_settings(['layout', 'contentSize'], ['origin' => 'base']);
        if (is_string($global_content_size)) {
            $content_size = $global_content_size;
        }
    }
    $content_size = trim((string) $content_size);
    // フォールバック：theme.json に無い / 空なら、テーマが定義したグローバル変数 $content_width を採用
    $theme_content_width = isset($GLOBALS['content_width']) ? $GLOBALS['content_width'] : null;
    if ($content_size === '' && is_numeric($theme_content_width) && (int) $theme_content_width > 0) {
        $content_size = (int) $theme_content_width . 'px';
    }
    // media query に使えない値（var(...)）は無効扱い
    $usable_bp = ($content_size !== '' && stripos($content_size, 'var(') === false);
    $settings = array(
        'hasContentSize' => $usable_bp,
        'breakpoint'     => $usable_bp ? $content_size : '',
    );
    // WordPress 7.1 以降：theme.json の settings.viewport（@mobile / @tablet）のメディアクエリ
    // 未定義・不正値のときはコアの既定値（480px / 782px）になる
    if (function_exists('wp_get_global_settings') && method_exists('WP_Theme_JSON', 'get_viewport_media_queries')) {
        $global_settings  = wp_get_global_settings();
        $viewport_queries = WP_Theme_JSON::get_viewport_media_queries(
            (is_array($global_settings) && isset($global_settings['viewport'])) ? $global_settings['viewport'] : null
        );
        $settings['viewport'] = array(
            'mobile' => isset($viewport_queries['@mobile']) ? (string) $viewport_queries['@mobile'] : '',
            'tablet' => isset($viewport_queries['@tablet']) ? (string) $viewport_queries['@tablet'] : '',
        );
    }
    wp_add_inline_script(
        'liquid-blocks-table',
        'window.LiquidBlocksBlockTableSettings=' . wp_json_encode($settings) . ';',
        'before'
    );
}

function liquid_blocks_admin_footer() {
    global $pagenow, $post;
    if( $pagenow == 'post.php' || $pagenow == 'post-new.php' ){
        if ( apply_filters( 'replace_editor', false, $post ) !== true ) {
	       if ( use_block_editor_for_post( $post ) ) {
?>
<!-- Gallery -->
<div id="liquid_blocks_modal" class="liquid_blocks_modal" style="display:none;">
    <div class="liquid_blocks_modal_gallery">

    <?php
    /* ブロックCSS＋グローバルスタイル＋テーマCSSを読み込んだプレビュー === */
    if ( ! function_exists( 'liquid_blocks_preview_src' ) ) {
        function liquid_blocks_preview_src( $raw_html ) {
            $rendered = function_exists('do_blocks') ? do_blocks($raw_html) : apply_filters('the_content', $raw_html);

            $links = '';
            $styles = wp_styles();
            if ( wp_style_is('wp-block-library','registered') && ! empty($styles->registered['wp-block-library']->src) ) {
                $href = $styles->registered['wp-block-library']->src;
                if ( 0 !== strpos($href,'http') ) $href = site_url($href);
                $links .= '<link rel="stylesheet" href="'.esc_url($href).'">';
            } else {
                $links .= '<link rel="stylesheet" href="'.esc_url( includes_url('css/dist/block-library/style.min.css') ).'">';
            }
            if ( function_exists('wp_get_global_stylesheet') ) {
                $links .= '<style>'.wp_get_global_stylesheet().'</style>';
            }
            $links .= '<link rel="stylesheet" href="'.esc_url( get_stylesheet_uri() ).'">';

            $doc = '<!doctype html><html><head><meta charset="'.esc_attr( get_bloginfo('charset') ).'">'.$links.'<style>img{max-width:100%;height:auto;display:block}</style></head><body>'.$rendered.'</body></html>';

            return 'data:text/html;charset=UTF-8;base64,'.base64_encode($doc);
        }
    }

    /* === Site Editor のユーザーパターン（wp_block）を一覧表示 === */
    $user_args = array(
        'post_type'      => array( 'wp_block' ),         // Site Editor で作るユーザーパターン
        'post_status'    => array( 'publish' ),
        'posts_per_page' => -1,
        'orderby'        => 'date',                      // 安定のため日付→ID
        'order'          => 'ASC',
    );
    $uquery = new WP_Query( $user_args );

    if ( $uquery->have_posts() ) {
        echo '<h3>' . esc_html__( 'Block Patterns', 'liquid-blocks' ) . ' <small>User</small></h3>';
        echo '<script>if(!window.LiquidGallery){window.LiquidGallery={}}; if(!LiquidGallery["user"]){LiquidGallery["user"]=[]}</script>';

        $i = 0;
        while ( $uquery->have_posts() ) {
            $uquery->the_post();
            $post_id        = get_the_ID();
            $pattern_title  = get_the_title();
            if ( ! $pattern_title ) {
                $pattern_title = __( 'Untitled pattern', 'liquid-blocks' );
            }

            // 生のブロックコンテンツ（クリック時にそのまま parse → insert）
            $raw = get_post_field( 'post_content', $post_id );
            if ( ! $raw ) {
                continue;
            }

            // プレビューURL（コアCSS適用の実HTMLを返す）
            $preview_src = liquid_blocks_preview_src( $raw );

            // JSに詰める（JSONエンコードで安全に）
            $raw_no_newline = preg_replace( "/\r|\n/", '', $raw );
            $raw_json       = wp_json_encode( $raw_no_newline );

            // 画像 + タイトル（既存と同フォーマット）
            echo '<script>LiquidGallery["user"][' . (int) $i . '] = ' . $raw_json . ';</script>';
            echo '<a onclick="LiquidGalleryButton(LiquidGallery[\'user\'][' . (int) $i . '], this)" class="liquid_blocks_iframe">';
            
            // iframe
            $frame_w    = 420;        // サムネイル枠の見た目幅
            $frame_h    = 280;        // サムネイル枠の見た目高さ
            $desktop_vw = 1280;       // PCレイアウトとして見せたい幅（ブレークポイント用）
            $scale      = $frame_w / $desktop_vw;
            $desktop_h  = (int) round($frame_h / $scale);
            $preview_src = liquid_blocks_preview_src( $raw );
            echo '<iframe src="'.esc_attr($preview_src).'"
                    style="width:'.$desktop_vw.'px;height:'.$desktop_h.'px;
                            transform:scale('.$scale.');transform-origin:0 0;
                            border:0;pointer-events:none;display:block;background:#fff"
                    loading="lazy" referrerpolicy="no-referrer"></iframe>';

            echo '<span>' . ( (int) ($i + 1) ) . ': ' . esc_html( $pattern_title ) . '</span>';
            echo '</a>';

            $i++;
        }
        wp_reset_postdata();
    }
    ?>

    <?php
    /* === liquid_block === */
    $args = array(
        'post_type' => array( 'liquid_block' ),
        'post_status' => array( 'publish' ),
        'posts_per_page' => -1,
        'order' => 'ASC',
    );
    $the_query = new WP_Query( $args );
    if ( $the_query->have_posts() ) {
        $i = 0;
        echo '<h3>'.__( 'Block Patterns', 'liquid-blocks' ).' <small>Patterns</small></h3>';
        echo '<script>LiquidGallery[\'Patterns\'] = []</script>';
        while ( $the_query->have_posts() ) {
            $j = $i + 1;
            $the_query->the_post();
            $pattern_title = get_the_title();
            if( !$pattern_title ){
                $pattern_title = __( 'Untitled block', 'liquid-blocks' );
            }
            $pattern_content = get_the_content();
            $pattern_categories = array();
            $terms = get_the_terms( 0, 'liquid_patterns' );
            if( !empty( $terms ) && !is_wp_error( $terms ) ){
                foreach( $terms as $term ){
                    $pattern_categories[] = $term->slug;
                }
            }
            if( has_post_thumbnail() ) {
                $thumbnail_id = get_post_thumbnail_id();
                $src_info = wp_get_attachment_image_src($thumbnail_id, $size = array(600,400));
                $src = $src_info ? $src_info[0] : '';
                $class = '';
            } else {
                $src = plugins_url( 'images/noimage.png', __FILE__ );
                $class = 'liquid_noimage';
            }
            if( $pattern_content ){
                $pattern_content = str_replace( array("\r", "\n"), '', $pattern_content );
                echo '<script>LiquidGallery[\'Patterns\']['.$i.'] = '.wp_json_encode($pattern_content).';</script>';
                echo '<a onclick="LiquidGalleryButton(LiquidGallery[\'Patterns\']['.$i.'], this)" class="liquid_blocks_img '.$class.'"><img src="'.$src.'" alt=""><span>'.$j.': '.$pattern_title.'</span></a>';
                $i++;
            }
        }
        wp_reset_postdata();
    }
    ?>

        <h3><?php _e( 'Headlines', 'liquid-blocks' ); ?> <small>Headlines</small></h3>
        <script>LiquidGalleryList('Headlines');</script>
        <h3><?php _e( 'Layouts', 'liquid-blocks' ); ?> <small>Layouts</small></h3>
        <script>LiquidGalleryList('Layouts');</script>
        <h3><?php _e( 'Price list', 'liquid-blocks' ); ?> <small>Price</small></h3>
        <script>LiquidGalleryList('Price');</script>
        <h3><?php _e( 'CTA: Call To Action', 'liquid-blocks' ); ?> <small>CTA</small></h3>
        <script>LiquidGalleryList('CTA');</script>
        <h3><?php _e( 'Landing pages', 'liquid-blocks' ); ?> <small>Landing</small></h3>
        <script>LiquidGalleryList('Landing');</script>
        <h3><?php _e( 'Recommended Plugins', 'liquid-blocks' ); ?></h3>
        <a href="https://wordpress.org/plugins/liquid-speech-balloon/" target="_blank"><img src="<?php echo plugins_url( 'images/Recommend/liquid-speech-balloon.png', __FILE__ ); ?>" alt=""></a>
    </div>
</div>
<!-- Multiple -->
<div id="liquid_blocks_buttons" class="liquid_blocks_buttons">
    <a id="liquid_blocks_copy" class="liquid_blocks_copy liquid_blocks_btn none"><?php _e( 'Copy', 'liquid-blocks' ); ?></a><script>LiquidGalleryCopy();</script>
    <a id="liquid_blocks_insert" onclick="LiquidGalleryInsert()" class="liquid_blocks_btn none"><?php _e( 'Insert', 'liquid-blocks' ); ?><span id="liquid_blocks_count"></span></a>
    <a id="liquid_blocks_multiple" onclick="LiquidGalleryMultiple()" class="liquid_blocks_btn"><?php _e( 'Select', 'liquid-blocks' ); ?></a>
    <a id="liquid_blocks_cancel" onclick="LiquidGalleryCancel()" class="liquid_blocks_btn none"><?php _e( 'Cancel', 'liquid-blocks' ); ?></a>
    <a id="liquid_blocks_close" onclick="LiquidGalleryClose()" class="liquid_blocks_btn"><?php _e( 'Close', 'liquid-blocks' ); ?></a>
</div>
<?php
            }
        }
    }
}

// ------------------------------------
// init
// ------------------------------------

// block_categories
function liquid_block_categories($categories, $post) {
    return array_merge(
        $categories,
        array(
            array(
                'slug'  => 'liquid',
                'title' => 'LIQUID',
            ),
        )
    );
}
add_filter('block_categories_all', 'liquid_block_categories', 10, 2);

function liquid_blocks_init(){
    global $liquid_blocks_clean;

	// pattern_category
	register_block_pattern_category(
		'liquid_headlines',
		array( 'label' => __( 'Headlines', 'liquid-blocks' ) )
	);
    // img_path
    $path = plugins_url( 'images/', __FILE__ );

    // slider
    register_block_type( 'liquid/slider', array(
        'editor_script' => 'liquid-blocks-slider',
        'editor_style'  => 'liquid-blocks-editor',
        'attributes' => array(
            'fields' => array(
                'type' => 'array',
            ),
            'delay' => array(
                'type' => 'number',
            ),
            'speed' => array(
                'type' => 'number',
            ),
            'slidesPerView' => array(
                'type' => 'number',
            ),
            'animationType' => array(
                'type' => 'string',
            ),
        ),
    ) );
    wp_register_script( 
        'liquid-blocks-slider', 
        plugins_url( 'lib/block-slider.js', __FILE__ ), 
        array( 'wp-blocks', 'wp-i18n', 'wp-element', 'wp-block-editor', 'wp-components' ) 
    );

    // カスタムフィールド
    register_block_type('liquid/custom-field', array(
        'editor_script' => 'liquid-blocks-custom-field',
        'render_callback' => 'liquid_blocks_render_custom_field',
    ));
    wp_register_script(
        'liquid-blocks-custom-field',
        plugin_dir_url(__FILE__) . 'lib/block-custom-field.js',
        array('wp-blocks', 'wp-i18n', 'wp-element', 'wp-block-editor', 'wp-components')
    );

    // isカスタム
    register_block_type( 'liquid/if-conditions', array(
        'editor_script'   => 'liquid-blocks-if-conditions',
        'render_callback' => 'liquid_blocks_is_custom',
    ) );
    wp_register_script( 
        'liquid-blocks-if-conditions', 
        plugins_url( 'lib/block-if-conditions.js', __FILE__ ), 
        array( 'wp-blocks', 'wp-i18n', 'wp-element', 'wp-block-editor', 'wp-components' ) 
    );
    function liquid_blocks_is_custom( $attributes, $content ) {
        $visibility   = isset( $attributes['visibility'] ) ? $attributes['visibility'] : '';
        $role         = isset( $attributes['role'] ) ? $attributes['role'] : '';
        $parameters = isset( $attributes['parameters'] ) ? sanitize_text_field($attributes['parameters']) : '';
        $conditionType = isset( $attributes['conditionType'] ) ? $attributes['conditionType'] : '';

        // helper: Not Match 判定の共通化
        $invert = ( $conditionType === 'not_match' );

        // is_user_logged_in
        if ( 'is_user_logged_in' === $visibility ) {
            if( ! $conditionType ){
                if ( ! is_user_logged_in() ) { return ''; }
                // role
                if ( $role ) {
                    $current_user = wp_get_current_user();
                    if ( ! in_array( $role, (array) $current_user->roles, true ) ) { return ''; }
                }
            } else {
                if ( is_user_logged_in() ) { return ''; }
            }
        }
        // is_front_page
        if ( 'is_front_page' === $visibility ) {
            if( ! $conditionType ){
                if ( ! is_front_page() ) { return ''; }
            } else {
                if ( is_front_page() ) { return ''; }
            }
        }
        // is_front_page
        if ( 'is_front_page' === $visibility ) {
            if( ! $conditionType ){
                if ( ! is_front_page() ) { return ''; }
            } else {
                if ( is_front_page() ) { return ''; }
            }
        }
        // is_home
        if ( 'is_home' === $visibility ) {
            if( ! $conditionType ){
                if ( ! is_home() ) { return ''; }
            } else {
                if ( is_home() ) { return ''; }
            }
        }
        // is_page
        if ( 'is_page' === $visibility ) {
            if( ! $conditionType ){
                if ( ! is_page($parameters) ) { return ''; }
            } else {
                if ( is_page($parameters) ) { return ''; }
            }
        }
        // is_single
        if ( 'is_single' === $visibility ) {
            if( ! $conditionType ){
                if ( ! is_single($parameters) ) { return ''; }
            } else {
                if ( is_single($parameters) ) { return ''; }
            }
        }
        // is_singular
        if ( 'is_singular' === $visibility ) {
            if( ! $conditionType ){
                if ( ! is_singular($parameters) ) { return ''; }
            } else {
                if ( is_singular($parameters) ) { return ''; }
            }
        }
        // is_archive
        if ( 'is_archive' === $visibility ) {
            if( ! $conditionType ){
                if ( ! is_archive() ) { return ''; }
            } else {
                if ( is_archive() ) { return ''; }
            }
        }
        // is_category
        if ( 'is_category' === $visibility ) {
            if( ! $conditionType ){
                if ( ! is_category($parameters) ) { return ''; }
            } else {
                if ( is_category($parameters) ) { return ''; }
            }
        }
        // is_tag
        if ( 'is_tag' === $visibility ) {
            if( ! $conditionType ){
                if ( ! is_tag($parameters) ) { return ''; }
            } else {
                if ( is_tag($parameters) ) { return ''; }
            }
        }
        // is_author
        if ( 'is_author' === $visibility ) {
            if( ! $conditionType ){
                if ( ! is_author($parameters) ) { return ''; }
            } else {
                if ( is_author($parameters) ) { return ''; }
            }
        }
        // is_tax
        if ( 'is_tax' === $visibility ) {
            if( ! $conditionType ){
                if ( ! is_tax($parameters) ) { return ''; }
            } else {
                if ( is_tax($parameters) ) { return ''; }
            }
        }
        // has_post_format
        if ( 'has_post_format' === $visibility ) {
            if( ! $conditionType ){
                if ( ! has_post_format($parameters) ) { return ''; }
            } else {
                if ( has_post_format($parameters) ) { return ''; }
            }
        }
        // wp_is_mobile
        if ( 'wp_is_mobile' === $visibility ) {
            if( ! $conditionType ){
                if ( ! wp_is_mobile() ) { return ''; }
            } else {
                if ( wp_is_mobile() ) { return ''; }
            }
        }
        // get_locale
        if ( 'get_locale' === $visibility ) {
            $locale = function_exists('get_locale') ? (string) get_locale() : '';
            $list = array_filter( array_map( 'trim', preg_split( '/[,\s]+/', $parameters ) ) );
            $matched = false;
            foreach ( $list as $p ) {
                if ( $p !== '' && strpos( $locale, $p ) === 0 ) { // prefix match
                    $matched = true;
                    break;
                }
            }
            if ( ! $invert ) {
                if ( ! $matched ) { return ''; }
            } else {
                if ( $matched ) { return ''; }
            }
        }

        // content
        return '<div class="liquid-if-conditions">' . $content . '</div>';
    }

    // fixed
    register_block_type('liquid/fixed', array(
        'editor_script'   => 'liquid-blocks-fixed',
        'style'           => 'liquid-blocks-fixed',
        'render_callback' => 'liquid_blocks_render_fixed',
        'attributes'      => array(
            'positionX'       => array('type' => 'string',  'default' => 'right'), // left/right
            'positionY'       => array('type' => 'string',  'default' => 'bottom'),   // top/bottom
            'offsetTop'       => array('type' => 'string',  'default' => '0px'),
            'offsetBottom'    => array('type' => 'string',  'default' => '0px'),
            'offsetLeft'      => array('type' => 'string',  'default' => '0px'),
            'offsetRight'     => array('type' => 'string',  'default' => '0px'),

            'showOnScroll'    => array('type' => 'boolean', 'default' => false),
            'scrollThreshold' => array('type' => 'number',  'default' => 200),
            'scrollMode'      => array('type' => 'string',  'default' => 'after'), // after/up/down

            'closeable'       => array('type' => 'boolean', 'default' => false),
            'closePersist'    => array('type' => 'boolean', 'default' => true),
            'persistKey'      => array('type' => 'string',  'default' => ''), // 自動生成
        ),
    ));

    // ------------------------------------
    // unregister_block_pattern
    // ------------------------------------
    if( !empty($liquid_blocks_clean) ){
        add_action( 'after_setup_theme', function() {
            remove_theme_support( 'core-block-patterns' );
        } );
        add_filter( 'should_load_remote_block_patterns', '__return_false' );
    }

    // register_post_type
	register_post_type(
		'liquid_block',
		array(
			'public'		    => true,
			'description'		=> __( 'Block Pattern Manager', 'liquid-blocks' ),
			'hierarchical'		=> false,
			'has_archive' 		=> false,
			'labels'		    => array(
                'name'               => __( 'Block Pattern', 'liquid-blocks' ),
                'menu_name'          => __( 'Block Pattern', 'liquid-blocks' ),
                'singular_name'      => __( 'Block Pattern', 'liquid-blocks' ),
                'all_items'          => __( 'Block Pattern List', 'liquid-blocks' ),
                'add_new'            => __( 'Add New', 'liquid-blocks' ),
                'add_new_item'       => __( 'Add New', 'liquid-blocks' ),
                'edit_item'          => __( 'Edit', 'liquid-blocks' ),
            ),
			'publicly_queryable'	=> false,
			'show_ui'		    => true,
			'show_in_menu'		=> false,
			'show_in_nav_menus'	=> false,
			'show_in_admin_bar'	=> true,
			'capability_type'	=> 'post',
			'menu_position'		=> 9,
			'query_var'		    => false,
			'exclude_from_search'	=> true,
			'publicly_queryable'	=> false,
			'supports'              => array(
                'title',
                'editor',
                'author',
                'thumbnail',
			),
			'taxonomies'		=> array('liquid_block'),
			'show_in_rest'      => true,
		)
	);
	register_taxonomy(
		'liquid_patterns',
		'liquid_block',
		array(
			'label'			    => __( 'Block Pattern Category', 'liquid-blocks' ),
			'hierarchical'		=> false,
            'public'		    => false,
			'show_ui'		    => true,
			'show_in_rest'		=> true,
            'show_tagcloud'		=> false,
			'labels'		    => array(
                'singular_name'	    => __( 'Block Pattern Category', 'liquid-blocks' ),
                'add_new_item'      => __( 'Add New', 'liquid-blocks' ),
                'separate_items_with_commas'    => __( 'Press the Enter key.', 'liquid-blocks' ),
            ),
		)
	);

	$terms = get_terms( array( 'taxonomy' => 'liquid_patterns', 'get'=>'all' ) );
	if( !empty( $terms ) && !is_wp_error( $terms ) ){
		foreach( $terms as $term ){
            register_block_pattern_category(
                $term->slug,
                array( 'label' => $term->name )
            );
		}
	}

    // register_block_pattern self-made
	$args = array(
		'post_type' => array( 'liquid_block' ),
		'post_status' => array( 'publish' ),
		'posts_per_page' => -1,
		'order' => 'ASC',
	);
	$the_query = new WP_Query( $args );
	if ( $the_query->have_posts() ) {
		$i = 0;
		while ( $the_query->have_posts() ) {
			$the_query->the_post();
			$pattern_title = get_the_title();
			if( !$pattern_title ){
				$pattern_title = __( 'Untitled block', 'liquid-blocks' );
			}
			$pattern_content = get_the_content();
			$pattern_categories = array();
			$terms = get_the_terms( 0, 'liquid_patterns' );
			if( !empty( $terms ) && !is_wp_error( $terms ) ){
				foreach( $terms as $term ){
					$pattern_categories[] = $term->slug;
				}
			}
			if( $pattern_content ){
				register_block_pattern(
					'liquid/liquid_pattern_' . $i,
					array(
						'title'      => $pattern_title,
						'content'    => $pattern_content,
						'categories' => $pattern_categories,
					)
				);
				$i++;
			}
		}
		wp_reset_postdata();
    }
}

// カスタムフィールドブロックのレンダリング
function liquid_blocks_render_custom_field($attributes) {
    // カスタムフィールドキーと投稿IDの取得
    $fieldKey = isset($attributes['fieldKey']) ? $attributes['fieldKey'] : '';
    $postId = isset($attributes['postId']) && !empty($attributes['postId']) ? intval($attributes['postId']) : get_the_ID();
    
    // フィールドタイプを取得（テキストか画像か）
    $fieldType = isset($attributes['fieldType']) ? $attributes['fieldType'] : 'text';

    // デフォルトの alignment を設定
    $alignment = isset($attributes['alignment']) ? $attributes['alignment'] : 'left';

    // 追加CSSクラスを取得
    $customClass = isset($attributes['className']) ? $attributes['className'] : '';

    // スタイル属性を構築
    $style = 'text-align:' . esc_attr($alignment) . ';';

    // カスタムフィールドデータの取得
    if (!empty($fieldKey)) {
        $fieldValue = get_post_meta($postId, $fieldKey, true);

        // フィールドタイプに基づいて処理を分ける
        if ($fieldType === 'image') {
            // 画像の場合
            if (is_array($fieldValue)) {
                // 繰り返し画像フィールドの場合の処理
                $output = '<div class="liquid_custom_field_repeatable">';
                foreach ($fieldValue as $mediaId) {
                    $image_url = wp_get_attachment_url($mediaId);
                    if ($image_url) {
                        $output .= '<div class="liquid_custom_field_item"><img src="' . esc_url($image_url) . '" alt="" /></div>';
                    }
                }
                $output .= '</div>';
            } else {
                // 単一画像フィールドの場合
                $image_url = wp_get_attachment_url($fieldValue);
                if ($image_url) {
                    $output = '<div class="liquid_custom_field_item"><img src="' . esc_url($image_url) . '" alt="" /></div>';
                }
            }
        } else {
            // テキストの場合
            if (is_array($fieldValue)) {
                // 繰り返しテキストフィールドの場合の処理
                $output = '<div class="liquid_custom_field_repeatable">';
                foreach ($fieldValue as $value) {
                    $output .= '<div class="liquid_custom_field_item">' . esc_html($value) . '</div>';
                }
                $output .= '</div>';
            } else {
                // 単一テキストフィールドの場合の処理
                $output = '<div class="liquid_custom_field_item">' . esc_html($fieldValue) . '</div>';
            }
        }

        // 追加CSSクラスを適用してカスタムフィールドの内容をスタイル付きのdivでラップ
        return '<div class="liquid_custom_field ' . esc_attr($customClass) . '" style="' . esc_attr($style) . '">' . $output . '</div>';
    } else {
        return '<div class="liquid_custom_field ' . esc_attr($customClass) . '">' . __('No custom field selected.', 'liquid-blocks') . '</div>';
    }
}

// Fixedブロックのレンダリング
function liquid_blocks_render_fixed($attributes, $content, $block) {
    $x = $attributes['positionX'] ?? 'right';
    $y = $attributes['positionY'] ?? 'top';

    $style = array(
        'position:fixed',
        'z-index:9999',
    );

    if ($y === 'top') {
        $style[] = 'top:' . ($attributes['offsetTop'] ?? '0');
    } else {
        $style[] = 'bottom:' . ($attributes['offsetBottom'] ?? '0');
    }

    if ($x === 'left') {
        $style[] = 'left:' . ($attributes['offsetLeft'] ?? '0');
    } else {
        $style[] = 'right:' . ($attributes['offsetRight'] ?? '0');
    }

    $persist_key = trim((string)($attributes['persistKey'] ?? ''));
    $close_persist = !empty($attributes['closePersist']) && $persist_key !== '';

    $wrapper_attrs = get_block_wrapper_attributes(array(
        'class' => 'liquid-fixed',
        'style' => implode(';', $style) . ';',
        'data-liquid-fixed'           => '1',
        'data-liquid-scroll'          => !empty($attributes['showOnScroll']) ? '1' : '0',
        'data-liquid-scroll-threshold'=> (string)($attributes['scrollThreshold'] ?? 0),
        'data-liquid-scroll-mode'     => (string)($attributes['scrollMode'] ?? 'after'),
        'data-liquid-close'           => !empty($attributes['closeable']) ? '1' : '0',
        'data-liquid-close-key'       => $persist_key,
        'data-liquid-close-persist'   => $close_persist ? '1' : '0',
    ));

    return '<div ' . $wrapper_attrs . '>' . $content . '</div>';
}

// ------------------------------------
// Admin
// ------------------------------------
function liquid_blocks_admin() {
    add_menu_page(
        'LIQUID BLOCKS',
        'LIQUID BLOCKS',
        'administrator',
        'liquid-blocks',
        'liquid_blocks_admin_page',
        'dashicons-screenoptions'
    );
    add_theme_page(
        __( 'Patterns', 'liquid-blocks' ),
        __( 'Patterns', 'liquid-blocks' ),
        'administrator',
        'edit.php?post_type=liquid_block'
    );
    // 親メニューと同名の先頭子メニュー（自動生成）を削除
    remove_submenu_page( 'liquid-blocks', 'liquid-blocks' );

    // License ページ（liquid-pro.php 共通。option 共有のため他プラグインと重複表示されてもよい）
    if ( function_exists( 'liquid_pro_render_page' ) ) {
        add_submenu_page(
            'liquid-blocks',
            'License',
            'License',
            'manage_options',
            'liquid-blocks-license',
            'liquid_pro_render_page'
        );
    }
    register_setting(
        'liquid_blocks_group',
        'liquid_blocks_toggle',
        'liquid_blocks_toggle_validation'
    );
    register_setting(
        'liquid_blocks_group',
        'liquid_blocks_no', array(
            'sanitize_callback' => function( $input ) {
                if ( ! is_array( $input ) ) {
                    return array();
                }
                return array_map( 'absint', $input );
            },
        )
    );
    register_setting(
        'liquid_blocks_group',
        'liquid_blocks_type', array(
            'sanitize_callback' => function( $input ) {
                if ( ! is_array( $input ) ) {
                    return array();
                }
                return array_map( 'sanitize_text_field', $input );
            },
        )
    );
    register_setting(
        'liquid_blocks_group',
        'liquid_blocks_name', array(
            'sanitize_callback' => function( $input ) {
                if ( ! is_array( $input ) ) {
                    return array();
                }
                return array_map( 'sanitize_text_field', $input );
            },
        )
    );
    register_setting(
        'liquid_blocks_group',
        'liquid_blocks_clean', array(
            'sanitize_callback' => 'absint',
        )
    );
}
add_action( 'admin_menu', 'liquid_blocks_admin' );

add_action( 'admin_enqueue_scripts', function( $hook ) {
    // Recommend の開閉 UI（Pro 版のみ）。判定は PHP 側の is_liquid_pro()
    if ( $hook !== 'toplevel_page_liquid-blocks' || ! is_liquid_pro() ) {
        return;
    }
    wp_enqueue_script(
        'liquid-blocks-settings',
        plugins_url( 'lib/liquid-blocks-settings.js', __FILE__ ),
        array( 'jquery' ),
        '1.0.0',
        true
    );
} );

function liquid_blocks_toggle_validation( $input ) {
     $input = (int) $input;
     if ( $input === 0 || $input === 1 ) {
          return $input;
     } else {
          add_settings_error(
               'liquid_blocks_toggle',
               'liquid_blocks_toggle_validation_error',
               __( 'illegal data', 'liquid-blocks' ),
               'error'
          );
     }
}

function liquid_blocks_admin_page() {
     global $liquid_blocks_json, $liquid_blocks_toggle, $liquid_blocks_no, $liquid_blocks_type, $liquid_blocks_name, $liquid_blocks_clean;
     if( empty( $liquid_blocks_toggle ) ){
          $toggle_on = 'checked="checked"';
          $toggle_off = '';
     } else {
          $toggle_on = '';
          $toggle_off = 'checked="checked"';
     }
     if( empty( $liquid_blocks_clean ) ){
          $clean_on = 'checked="checked"';
          $clean_off = '';
     } else {
          $clean_on = '';
          $clean_off = 'checked="checked"';
     }
?>
<div class="wrap">
<h1>LIQUID BLOCKS<?php if ( is_liquid_pro() ) { ?><span style="display:inline-block;vertical-align:middle;background:#2271b1;color:#fff;font-size:12px;font-weight:600;line-height:1;padding:4px 8px;border-radius:3px;margin-left:8px;letter-spacing:0.05em;">PRO</span><?php } ?></h1>

<div id="poststuff">

<!-- Recommend -->
<?php if( !empty($liquid_blocks_json) && !empty($liquid_blocks_json['recommend']) ){ ?>
<div class="postbox" id="liquid-blocks-recommend">
<h2 style="border-bottom: 1px solid #eee; cursor:pointer;"><?php _e( 'Recommend', 'liquid-blocks' ); ?></h2>
<div class="inside"><?php echo wp_kses_post($liquid_blocks_json['recommend']); ?></div>
</div>
<?php } ?>

<!-- Settings -->
<div class="postbox">
    <h2 style="border-bottom: 1px solid #eee;"><?php _e( 'Settings', 'liquid-blocks' ); ?></h2>
    <div class="inside">
        <form method="post" action="options.php">
        <?php
            settings_fields( 'liquid_blocks_group' );
            do_settings_sections( 'default' );
        ?>
        <?php if ( function_exists('register_block_pattern') ) { ?>
        <?php if ( ! is_liquid_pro() ) { ?>
        <h3 class="liquid-blocks-pro-ttl"><?php _e( 'LIQUID BLOCKS Pro', 'liquid-blocks' ); ?></h3>
        <div class="liquid-blocks-pro-box">
        <p><?php _e('Unlock all features with the Pro version.', 'liquid-blocks'); ?></p>
        <ul style="list-style:disc;padding-left:1.5em;margin-bottom:1.5em;">
            <li><?php _e('Unlimited Slider and Tabs (free version: up to 10 each)', 'liquid-blocks'); ?></li>
            <li><?php _e('Fixed blocks and If conditional blocks: Advanced options', 'liquid-blocks'); ?></li>
        </ul>
        <a href="https://lqd.jp/wp/plugin/blocks_pro.html" target="_blank" rel="noopener" class="button button-primary" style="font-size:14px;height:auto;padding:8px 20px;"><?php _e( 'Get Pro', 'liquid-blocks' ); ?></a>
        </div>
        <?php } ?>
        <h3><?php _e( 'Block Pattern Manager', 'liquid-blocks' ); ?></h3>
        <a href="site-editor.php?p=%2Fpattern" class="button button-primary"><?php _e( 'Block Pattern Manager', 'liquid-blocks' ); ?></a>
        <h3><?php _e( 'Enable default block pattern', 'liquid-blocks' ); ?></h3>
        <p>
            <label for="liquid_blocks_clean_on"><input type="radio" id="liquid_blocks_clean_on" name="liquid_blocks_clean" value="0" <?php echo $clean_on; ?>>On</label>
            <label for="liquid_blocks_clean_off"><input type="radio" id="liquid_blocks_clean_off" name="liquid_blocks_clean" value="1" <?php echo $clean_off; ?>>Off</label>
        </p>
        <?php } ?>
        <h3><?php _e( 'Shortcuts', 'liquid-blocks' ); ?></h3>
        <p><?php _e( 'Sidebar shortcut button settings.', 'liquid-blocks' ); ?><br><?php _e( 'Enter any name, gallery category name, and number.', 'liquid-blocks' ); ?></p>
        <?php
        for ($i=0; $i<10; $i++) {
            $j = $i + 1;
            $no = !empty($liquid_blocks_no[$i]) ? $liquid_blocks_no[$i] : "";
            $type = !empty($liquid_blocks_type[$i]) ? $liquid_blocks_type[$i] : "";
            $name = !empty($liquid_blocks_name[$i]) ? $liquid_blocks_name[$i] : "";
            echo '<p>'.$j.' Name:<input type="text" name="liquid_blocks_name['.$i.']" value="'.esc_html($name).'" placeholder="intro"> ';
            echo 'Type:<input type="text" name="liquid_blocks_type['.$i.']" value="'.esc_html($type).'" placeholder="Headlines"> ';
            echo 'No:<input type="number" name="liquid_blocks_no['.$i.']" value="'.esc_html($no).'"></p>';
        }
        ?>
        <h3><?php _e( 'Enable', 'liquid-blocks' ); ?> LIQUID BLOCKS</h3>
        <p>
            <label for="liquid_blocks_toggle_on"><input type="radio" id="liquid_blocks_toggle_on" name="liquid_blocks_toggle" value="0" <?php echo $toggle_on; ?>>On</label>
            <label for="liquid_blocks_toggle_off"><input type="radio" id="liquid_blocks_toggle_off" name="liquid_blocks_toggle" value="1" <?php echo $toggle_off; ?>>Off</label>
        </p>
        <?php submit_button(); ?>
        </form>
    </div>
</div>

</div><!-- /poststuff -->
<hr><a href="https://lqd.jp/wp/" target="_blank">LIQUID PRESS</a>
</div><!-- /wrap -->
<?php } ?>