<?php
/**
 * فعال‌سازی / غیرفعال‌سازی افزونه.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * کلاس چرخه عمر افزونه.
 */
final class IRZ_Activator {

	/**
	 * هنگام فعال‌سازی: ساخت نقش‌ها، ثبت CPTها و flush، مقداردهی گزینه‌ها.
	 */
	public static function activate(): void {
		require_once IRZ_PLUGIN_PATH . 'includes/class-roles.php';
		IRZ_Roles::add_roles();

		// CPTها و وضعیت‌ها باید پیش از flush_rewrite_rules ثبت شوند.
		require_once IRZ_PLUGIN_PATH . 'includes/class-post-types.php';
		( new IRZ_Post_Types() )->register_types();
		require_once IRZ_PLUGIN_PATH . 'includes/class-request.php';
		( new IRZ_Request() )->register_statuses();

		flush_rewrite_rules();

		require_once IRZ_PLUGIN_PATH . 'includes/class-utils.php';
		if ( false === get_option( 'irz_settings' ) ) {
			add_option( 'irz_settings', IRZ_Utils::default_settings() );
		}
		update_option( 'irz_version', IRZ_VERSION );
	}

	/**
	 * هنگام غیرفعال‌سازی: فقط بازنویسی قوانین — داده و نقش‌ها حفظ می‌شوند.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
