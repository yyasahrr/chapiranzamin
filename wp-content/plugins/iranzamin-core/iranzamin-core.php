<?php
/**
 * Plugin Name:       Iranzamin Core — هسته چاپ ایران‌زمین
 * Plugin URI:        https://github.com/yyasahrr/chapiranzamin
 * Description:       منطق اصلی سایت چاپ ایران‌زمین: سازمان‌ها و اعضای آن‌ها، درخواست‌ها، موتور قیمت‌گذاری سمت سرور، اتصال WooCommerce (سبد خرید/سفارش/پرداخت)، گردش کار با Gravity Flow، اعلان پیامکی، نقش‌ها و دسترسی‌ها، REST API و یکپارچه‌سازی Elementor Pro و Digits. هیچ منطقی در قالب قرار نمی‌گیرد.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Iranzamin
 * License:           GPL-2.0-or-later
 * Text Domain:       iranzamin-core
 * Domain Path:       /languages
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

// حداقل نسخه PHP — در غیر این صورت افزونه بی‌اثر می‌ماند و هشدار می‌دهد.
if ( version_compare( phpversion(), '7.4', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>افزونه «هسته چاپ ایران‌زمین» به PHP نسخه ۷٫۴ یا بالاتر نیاز دارد.</p></div>';
		}
	);
	return;
}

define( 'IRZ_VERSION', '0.1.0' );
define( 'IRZ_PLUGIN_FILE', __FILE__ );
define( 'IRZ_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'IRZ_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'IRZ_MIN_WP', '6.0' );

/**
 * لودر خودکار کلاس‌ها به سبک استاندارد وردپرس:
 * IRZ_Digits_Integration → includes/class-digits-integration.php
 */
spl_autoload_register(
	static function ( string $class ): void {
		if ( 0 !== strpos( $class, 'IRZ_' ) ) {
			return;
		}
		$slug = strtolower( str_replace( '_', '-', substr( $class, 4 ) ) );
		$file = IRZ_PLUGIN_PATH . 'includes/class-' . $slug . '.php';
		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);

// چرخه عمر افزونه.
register_activation_hook( __FILE__, array( 'IRZ_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'IRZ_Activator', 'deactivate' ) );

/**
 * دسترسی سراسری به نمونه افزونه.
 *
 * @return IRZ_Plugin
 */
if ( ! function_exists( 'irz' ) ) {
	function irz(): IRZ_Plugin {
		return IRZ_Plugin::instance();
	}
}

add_action(
	'plugins_loaded',
	static function (): void {
		load_plugin_textdomain( 'iranzamin-core', false, dirname( plugin_basename( IRZ_PLUGIN_FILE ) ) . '/languages' );
		irz()->boot();
	},
	20
);
