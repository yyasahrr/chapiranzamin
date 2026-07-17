<?php
/**
 * REST API — فضای نام irz/v1.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * قرارداد امنیتی API:
 * - همه مسیرها permission_callback صریح دارند.
 * - احراز هویت با کوکی + نانس (`X-WP-Nonce`) یا Application Password.
 * - هر مسیر فقط داده مالک جاری را برمی‌گرداند؛ افشای اطلاعات دیگران ممنوع.
 * - ورودی‌ها با args/اعتبارسنجی مسیر و sanitize سروری کنترل می‌شوند.
 *
 * فاز ۱: GET /organization/me
 * فاز ۲: POST /pricing/calculate (قیمت لحظه‌ای — محاسبه فقط سمت سرور)
 * فاز ۳-۵: GET /requests ، GET /requests/{id} ، GET /requests/{id}/files
 * فاز ۶: اتصال اپلیکیشن/فرانت مستقل با Application Password یا OAuth.
 */
final class IRZ_REST_API {

	public const NS = 'irz/v1';

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * ثبت مسیرها.
	 */
	public function routes(): void {
		register_rest_route(
			self::NS,
			'/organization/me',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'my_organization' ),
					'permission_callback' => array( $this, 'require_login' ),
				),
			)
		);
	}

	/**
	 * پیش‌شرط پایه: کاربر وارد شده باشد.
	 *
	 * @return true|WP_Error
	 */
	public function require_login() {
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'irz_unauthorized', 'برای دسترسی باید وارد حساب خود شوید.', array( 'status' => 401 ) );
		}
		return true;
	}

	/**
	 * اطلاعات سازمان کاربر جاری.
	 * اعضا فقط در صورتی برمی‌گردد که کاربر «مدیر سازمان» باشد.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function my_organization( WP_REST_Request $request ) {
		$user_id = get_current_user_id();
		$org     = IRZ_Organization::get_user_organization( $user_id );
		if ( ! $org ) {
			return new WP_Error( 'irz_no_organization', 'حساب شما به هیچ سازمانی متصل نیست.', array( 'status' => 404 ) );
		}

		$data               = IRZ_Organization::to_array( $org->ID );
		$data['can_manage'] = IRZ_Organization::user_can_manage( $user_id, $org->ID );
		if ( $data['can_manage'] ) {
			$data['members'] = IRZ_Organization::members( $org->ID );
		}

		return rest_ensure_response( $data );
	}
}
