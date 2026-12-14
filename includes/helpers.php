<?php

/**
 * Load google fonts.
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit;
}

class Flipbox_Helper
{

    private static $instance;

    /**
     * Registers the plugin.
     */
    public static function register()
    {
        if (null === self::$instance) {
            self::$instance = new self;
        }
        return self::$instance;
    }

    /**
     * The Constructor.
     */
    public function __construct()
    {
        add_action('admin_enqueue_scripts', array($this, 'enqueues'));
    }

    /**
     * Load fonts.
     *
     * @access public
     */
    public function enqueues($hook)
    {
        /**
         * Only for Admin Add/Edit Pages
         */
        $query_string = isset($_SERVER['QUERY_STRING']) ? sanitize_text_field(wp_unslash($_SERVER['QUERY_STRING'])) : '';

        // strpos() instead of str_contains(): str_contains() is PHP 8.0+ and fatals below it.
        if ($hook == 'post-new.php' || $hook == 'post.php' || $hook == 'site-editor.php' || ($hook == 'themes.php' && !empty($query_string) && strpos($query_string, 'gutenberg-edit-site') !== false)) {
            $controls_asset_path = EB_FLIPBOX_BLOCKS_ADMIN_PATH . '/dist/modules.asset.php';
            if (!file_exists($controls_asset_path)) {
                return;
            }

            // `include`, not `include_once`: include_once returns bool true rather than the
            // array when the file has already been included, which then fatals on PHP 8
            // at array_merge(null).
            $controls_dependencies = include $controls_asset_path;
            if (!is_array($controls_dependencies) || !isset($controls_dependencies['dependencies'])) {
                return;
            }

            wp_register_script(
                "eb-flipbox-blocks-controls-util",
                EB_FLIPBOX_BLOCKS_ADMIN_URL . '/dist/modules.js',
                array_merge($controls_dependencies['dependencies']),
                $controls_dependencies['version'],
                true
            );

            /**
             * `FlipboxLocalize`, not `EssentialBlocksLocalize`.
             *
             * wp_localize_script() prints a plain global `var`. Every Essential
             * Blocks plugin printed the same name, so whichever printed last
             * replaced everyone else's data, and the bundles read it at render
             * time; a last printer without `responsiveBreakpoints` turned every
             * plugin's editor media queries into `max-width: undefinedpx`.
             *
             * The build maps the free `EssentialBlocksLocalize` /
             * `eb_conditional_localize` references in dist/modules.js onto these
             * names (config/localize.js, config/modules.webpack.config.js).
             */
            wp_localize_script('eb-flipbox-blocks-controls-util', 'FlipboxLocalize', array(
                // Kept as a float: helpers compare it numerically (`eb_wp_version >= 5.8`).
                'eb_wp_version'         => (float) get_bloginfo('version'),
                'eb_wp_version_string'  => get_bloginfo('version'),
                'rest_rootURL'          => get_rest_url(),
                'eb_plugins_url'        => EB_FLIPBOX_BLOCKS_ADMIN_URL,
                'ajax_url'              => admin_url('admin-ajax.php'),
                'responsiveBreakpoints' => self::get_responsive_breakpoints(),
                'googleFont'            => 'true',
                'fontAwesome'           => 'true',
                'is_pro_active'         => 'false',
                // Destructured / indexed without an optional chain by the controls.
                'all_blocks'            => (object) array(),
                'all_blocks_default'    => (object) array(),
            ));

            if ($hook == 'post-new.php' || $hook == 'post.php') {
                wp_localize_script('eb-flipbox-blocks-controls-util', 'FlipboxConditionalLocalize', array(
                    'editor_type' => 'edit-post'
                ));
            } else if ($hook == 'site-editor.php') {
                wp_localize_script('eb-flipbox-blocks-controls-util', 'FlipboxConditionalLocalize', array(
                    'editor_type' => 'edit-site'
                ));
            }

			wp_register_style(
				'essential-blocks-iconpicker-css',
				EB_FLIPBOX_BLOCKS_ADMIN_URL . 'dist/style-modules.css',
				[],
				EB_FLIPBOX_BLOCKS_VERSION,
				'all'
			);

            wp_enqueue_style(
                'flipbox-controls-css',
                EB_FLIPBOX_BLOCKS_ADMIN_URL . '/dist/modules.css',
                array('essential-blocks-iconpicker-css', 'flipbox-fontawesome'),
                $controls_dependencies['version'],
                'all'
            );
        }
    }
    /**
     * Responsive breakpoints handed to the editor controls.
     *
     * Defaults match the frontend style handler (tablet 1024, mobile 767). If
     * Essential Blocks saved custom breakpoints, use those instead.
     *
     * @return array{tablet:int,mobile:int}
     */
    public static function get_responsive_breakpoints()
    {
        $breakpoints = array(
            'tablet' => 1024,
            'mobile' => 767,
        );

        $eb_settings = get_option('eb_settings', array());
        if (!is_array($eb_settings) || empty($eb_settings['responsiveBreakpoints'])) {
            return $breakpoints;
        }

        $saved = $eb_settings['responsiveBreakpoints'];
        if (is_string($saved)) {
            $saved = json_decode(html_entity_decode(stripslashes($saved)), true);
        }
        if (!is_array($saved)) {
            return $breakpoints;
        }

        foreach (array('tablet', 'mobile') as $device) {
            if (isset($saved[$device]) && is_numeric($saved[$device]) && (int) $saved[$device] > 0) {
                $breakpoints[$device] = (int) $saved[$device];
            }
        }

        return $breakpoints;
    }

    public static function get_block_register_path($blockname, $blockPath)
    {
        // version_compare(), never a float cast: (float) "5.10" is 5.1 and (float) "7.0.3"
        // silently drops the patch, so any x.10+ release would take the wrong branch.
        // '< 5.7' is the exact equivalent of the previous '<= 5.6' float test.
        if (version_compare(get_bloginfo('version'), '5.7', '<')) {
            return $blockname;
        } else {
            return $blockPath;
        }
    }
}
Flipbox_Helper::register();
