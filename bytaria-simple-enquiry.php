<?php
/**
 * Plugin Name: Bytaria Simple Enquiry
 * Description: A lightweight, accessible enquiry form with email delivery and built-in spam controls. Use [bytaria_enquiry_form].
 * Version: 1.2.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Bytaria
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bytaria-simple-enquiry
 * Domain Path: /languages
 *
 * @package Bytaria_Simple_Enquiry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BYTARIA_BSE_VERSION', '1.2.0' );
define( 'BYTARIA_BSE_PATH', plugin_dir_path( __FILE__ ) );
require_once BYTARIA_BSE_PATH . 'includes/class-bytaria-bse-plugin.php';
add_action( 'plugins_loaded', array( 'Bytaria_BSE_Plugin', 'init' ) );
