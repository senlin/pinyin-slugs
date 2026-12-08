<?php
/*
Plugin Name: Pinyin Slugs
Plugin URI: https://so-wp.com/plugin/pinyin-slugs
Description: Transforms Simplified or Traditional Chinese character titles into Pinyin to create a permalink friendly slug.
Author: SO WP
Version: 2.4.1
Author URI: https://so-wp.com
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: so-pinyin-slugs
*/

/**
 * Copyright 2014-2026  Pieter Bos  (email : pieter@so-wp.com)
 *
 * The Pinyin Slugs plugin is a fork of the original [Pinyin Permalinks](http://wordpress.org/plugins/pinyin-permalink/) plugin
 * by user [xiaole_tao](http://profiles.wordpress.org/xiaole_tao/) who has seemingly abandoned his plugin as he never responded to emails.
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License, version 2, as
 * published by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */

// For debugging purposes
//error_reporting(E_ALL);
//ini_set("display_errors", 1);
//define('WP-DEBUG', true);

/**
 * Prevent direct access to files
 */
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 * Rewrite of the plugin
 *
 * @since 2014.07.28
 */
class SOPS_Load {

    function __construct() {

        global $sops;

        /* Set up an empty class for the global $sops object. */
        $sops = new stdClass;

        /* Set the init. */
        add_action( 'admin_init', array( $this, 'init' ) );

        /* Set the constants needed by the plugin. */
        add_action( 'plugins_loaded', array( $this, 'constants' ) );

        /* Load the functions files. */
        add_action( 'plugins_loaded', array( $this, 'includes' ) );

        /* Load the admin files. */
        add_action( 'plugins_loaded', array( $this, 'admin' ) );

    }

    /**
     * Init plugin options to white list our options
     */
    function init() {

        register_setting( 'sops_plugin_options', 'sops_options', 'sops_validate_field' );

    }


    /**
     * Defines constants used by the plugin.
     *
     * @since 2014.07.28
     */
    function constants() {

        /* Set the version number of the plugin. */
        define( 'SOPS_VERSION', '2.4.1' );

        /* Set constant path to the plugin directory. */
        define( 'SOPS_DIR', trailingslashit( plugin_dir_path( __FILE__ ) ) );

        /* Set constant path to the plugin URL. */
        define( 'SOPS_URI', trailingslashit( plugin_dir_url( __FILE__ ) ) );

        /* Set the constant path to the inc directory. */
        define( 'SOPS_INCLUDES', SOPS_DIR . trailingslashit( 'inc' ) );

        /* Set the constant path to the admin directory. */
        define( 'SOPS_ADMIN', SOPS_DIR . trailingslashit( 'admin' ) );

    }

    /**
     * Loads the initial files needed by the plugin.
     *
     * @since 2014.07.28
     */
    function includes() {

        /* Load the plugin functions file. */
        require_once( SOPS_INCLUDES . 'functions.php' );

        /**
         * Hook inside SOPS_Load::includes(), after functions.php has been included.
         * The 3 makes WordPress pass the raw title and the context to the callback.
         */
        /* add filter once the file has been included as per suggestion of Polylang Pro author - //github.com/senlin/so-pinyin-slugs/issues/6#issuecomment-284342159 */
        add_filter( 'sanitize_title', 'sops_getPinyinSlug', 1, 3 );

        /* Load the dictionary file. */
        global $sops_dictPinyin;
        $sops_dictPinyin = require_once( SOPS_INCLUDES . 'dictionary.php' );

    }

    /**
     * Loads the admin functions and files.
     *
     * @since 2014.07.28
     */
    function admin() {

        /* Only load files if in the WordPress admin. */
        if ( is_admin() ) {

            /* Load the main admin file. */
            require_once( SOPS_ADMIN . 'settings.php' );

        }
    }

}

$sops_load = new SOPS_Load();

/**
 * Register activation/deactivation hooks
 * @since 2014.07.28
 */
register_activation_hook( __FILE__, 'sops_add_default' );
register_uninstall_hook( __FILE__, 'sops_delete_plugin_options' );

add_action( 'admin_menu', 'sops_add_options_page' );

function sops_add_options_page() {
    // Add the new admin menu and page and save the returned hook suffix
    $hook = add_options_page(
        esc_html__( 'Pinyin Slugs Settings', 'so-pinyin-slugs' ),
        esc_html__( 'Pinyin Slugs', 'so-pinyin-slugs' ),
        'manage_options',
        'so-pinyin-slugs',
        'sops_render_form'
    );
    // Use the hook suffix to compose the hook and register an action executed when plugin's options page is loaded
    add_action( 'admin_print_styles-' . $hook , 'sops_load_settings_style' );
}


/**
 * Define default option settings
 * @since 2014.07.28
 */
function sops_add_default() {

    $tmp = get_option( 'sops_options' );

    if ( ( ! is_array( $tmp ) ) ) {

        $default = array(
            'slug_length' => '100'
        );

        update_option( 'sops_options', $default, true );

    }

}

/**
 * Delete options table entries ONLY when plugin deactivated AND deleted
 * @since 2014.07.28
 */
function sops_delete_plugin_options() {

    delete_option( 'sops_options' );

}

/**
 * Register and enqueue the settings stylesheet
 * @since 2014.07.28
 */
function sops_load_settings_style() {

    wp_register_style( 'custom_sops_settings_css', SOPS_URI . 'css/settings.css', false, SOPS_VERSION );

    wp_enqueue_style( 'custom_sops_settings_css' );

}

/**
 * Set-up Filter Hook
 * @since 2014.07.28
 * @edit 2026.08.18
 */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'sops_plugin_action_links' );


/**
 * Sanitize and validate input. Accepts an array, return a sanitized array.
 * @since 2014.07.29
 */
function sops_validate_field( $data ) {

    // strip html from textboxes
    $data['slug_length'] =  wp_filter_nohtml_kses( $data['slug_length'] ); // Sanitize input (strip html tags, and escape characters)

    return $data;
}

/**
 * Display a Settings link on the main Plugins page
 * @since 2014.07.28
 * @edit 2026.08.16
 */
function sops_plugin_action_links( $links ) {

    $sops_links = '<a href="' . esc_url( admin_url( 'options-general.php?page=so-pinyin-slugs' ) ) . '">' . esc_html__( 'Settings', 'so-pinyin-slugs' ) . '</a>';
    // make the 'Settings' link appear first
    array_unshift( $links, $sops_links );

    return $links;
}


/** The End **/
