<?php

/**
 * Plugin Name:     Flipbox
 * Plugin URI:         https://essential-blocks.com
 * Description:     Deliver your content beautifully to grab attention with an animated Flipbox block.
 * Version:         1.4.3
 * Author:          WPDeveloper
 * Author URI:         https://wpdeveloper.net
 * License:         GPL-2.0-or-later
 * License URI:     https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:     flipbox
 * Requires at least: 6.0
 * Tested up to:    7.0
 * Requires PHP:    7.4
 *
 * @package         flipbox
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers all block assets so that they can be enqueued through the block editor
 * in the corresponding context.
 *
 * @see https://developer.wordpress.org/block-editor/tutorials/block-tutorial/applying-styles-with-stylesheets/
 */

if ( ! defined( 'EB_FLIPBOX_BLOCKS_VERSION' ) ) {
    define( 'EB_FLIPBOX_BLOCKS_VERSION', '1.4.3' );
}
if ( ! defined( 'EB_FLIPBOX_BLOCKS_ADMIN_URL' ) ) {
    define( 'EB_FLIPBOX_BLOCKS_ADMIN_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'EB_FLIPBOX_BLOCKS_ADMIN_PATH' ) ) {
    define( 'EB_FLIPBOX_BLOCKS_ADMIN_PATH', dirname( __FILE__ ) );
}

require_once __DIR__ . '/includes/font-loader.php';
require_once __DIR__ . '/includes/helpers.php';

/**
 * `lib/style-handler` is a git submodule. It is absent from a checkout that was
 * never initialised with `git submodule update --init`, so requiring it
 * unconditionally fatals the whole site. Guard it.
 */
if ( file_exists( __DIR__ . '/lib/style-handler/style-handler.php' ) ) {
    require_once __DIR__ . '/lib/style-handler/style-handler.php';
}

function create_block_flipbox_block_init() {
    $script_asset_path = EB_FLIPBOX_BLOCKS_ADMIN_PATH . "/dist/index.asset.php";
    if ( ! file_exists( $script_asset_path ) ) {
        throw new Error(
            'You need to run `npm start` or `npm run build` for the "flipbox/flipbox-block" block first.'
        );
    }
    $index_js         = EB_FLIPBOX_BLOCKS_ADMIN_URL . 'dist/index.js';
    $script_asset     = require $script_asset_path;
    $all_dependencies = array_merge( $script_asset['dependencies'], [
        'wp-blocks',
        'wp-i18n',
        'wp-element',
        'wp-block-editor',
        'eb-flipbox-blocks-controls-util',
        'essential-blocks-eb-animation'
    ] );

    wp_register_script(
        'eb-flipbox-block-editor-js',
        $index_js,
        $all_dependencies,
        $script_asset['version']
    );

    $load_animation_js = EB_FLIPBOX_BLOCKS_ADMIN_URL . 'assets/js/eb-animation-load.js';
    wp_register_script(
        'essential-blocks-eb-animation',
        $load_animation_js,
        [],
        EB_FLIPBOX_BLOCKS_VERSION,
        true
    );

	$frontend_js = EB_FLIPBOX_BLOCKS_ADMIN_URL . 'dist/frontend/index.js';
    wp_register_script(
        'essential-blocks-frontend-js',
        $frontend_js,
        ['essential-blocks-eb-animation'],
        EB_FLIPBOX_BLOCKS_VERSION,
        true
    );

    $animate_css = EB_FLIPBOX_BLOCKS_ADMIN_URL . 'assets/css/animate.min.css';
    wp_register_style(
        'essential-blocks-animation',
        $animate_css,
        [],
        EB_FLIPBOX_BLOCKS_VERSION
    );

    $fontpicker_theme = 'assets/css/fonticonpicker.base-theme.react.css';
    wp_register_style(
        'fontpicker-default-theme',
        plugins_url( $fontpicker_theme, __FILE__ ),
        [],
        EB_FLIPBOX_BLOCKS_VERSION
    );

    $fontpicker_material_theme = 'assets/css/fonticonpicker.material-theme.react.css';
    wp_register_style(
        'fontpicker-matetial-theme',
        plugins_url( $fontpicker_material_theme, __FILE__ ),
        [],
        EB_FLIPBOX_BLOCKS_VERSION
    );

    /**
     * Font Awesome 6.5.1 under this plugin's own handle.
     *
     * `fontawesome-frontend-css` is registered by several Essential Blocks
     * plugins from their own copies (some ship Font Awesome 5), and
     * wp_register_style() keeps only the first. Depending on the shared name made
     * this block's icons whatever version won the load order, so FA6-only icons
     * the picker offers drew as blank space.
     */
    $fontawesome_css = 'assets/css/fontawesome/css/all.min.css';
    wp_register_style(
        'flipbox-fontawesome',
        plugins_url( $fontawesome_css, __FILE__ ),
        [],
        EB_FLIPBOX_BLOCKS_VERSION
    );

    $style_css      = EB_FLIPBOX_BLOCKS_ADMIN_URL . 'dist/style.css';
    $style_css_path = EB_FLIPBOX_BLOCKS_ADMIN_PATH . '/dist/style.css';
    // filemtime() emits a warning and returns false when the file is missing;
    // on PHP 8 that false then reaches wp_register_style() as the version.
    $style_css_ver = file_exists( $style_css_path ) ? filemtime( $style_css_path ) : EB_FLIPBOX_BLOCKS_VERSION;
    wp_register_style(
        'eb-flipbox-block-frontend-style',
        $style_css,
        ['flipbox-fontawesome', 'essential-blocks-animation'],
        $style_css_ver
    );

    $eb_has_block = WP_Block_Type_Registry::get_instance()->is_registered( 'essential-blocks/flipbox' );
    $block_args   = [
        'editor_script'   => 'eb-flipbox-block-editor-js',
        'style'           => 'eb-flipbox-block-frontend-style',
        'render_callback' => function ( $attributes, $content ) {
            if ( ! is_admin() ) {
                wp_enqueue_script( 'essential-blocks-frontend-js' );
            }
            return $content;
        }
    ];

    // Essential Blocks has its own version of this block under another name. Posts saved
    // with this one still need its render callback and front-end assets, so keep it
    // registered, but leave out the editor bundle, which can't run beside Essential Blocks.
    if ( $eb_has_block ) {
        unset( $block_args['editor_script'] );
    }

    register_block_type(
        Flipbox_Helper::get_block_register_path( 'flipbox/flipbox-block', EB_FLIPBOX_BLOCKS_ADMIN_PATH ),
        $block_args
    );
}
add_action( 'init', 'create_block_flipbox_block_init', 99 );

/**
 * Block icons are filled #6C3BFF, which almost disappears on the highlighted row of
 * the "/" inserter, a selected List View row and the drag chip. Recolour them there,
 * as Essential Blocks does. The handle is shared, so the stylesheet prints once when
 * several of these plugins are active.
 */
function flipbox_block_icon_selected_style() {
    wp_enqueue_style(
        'eb-block-icon-selected',
        plugins_url( 'assets/css/block-icon-selected.css', __FILE__ ),
        [],
        EB_FLIPBOX_BLOCKS_VERSION
    );
}
add_action( 'enqueue_block_editor_assets', 'flipbox_block_icon_selected_style' );

/**
 * Let Essential Blocks' animation assets win on the front end when it is active.
 *
 * Both plugins register these handles and the first registration wins. This
 * plugin's loader doesn't set `window.ebAnimationLoaded`, so Essential Blocks'
 * failsafe would reveal every animated block without playing it. Essential Blocks
 * registers its own at priority 20 and handles the same `.eb___animated` classes.
 */
function flipbox_use_essential_blocks_animation() {
    if ( defined( 'ESSENTIAL_BLOCKS_VERSION' ) ) {
        wp_deregister_script( 'essential-blocks-eb-animation' );
        wp_deregister_style( 'essential-blocks-animation' );
    }
}
add_action( 'wp_enqueue_scripts', 'flipbox_use_essential_blocks_animation', 19 );
