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
 * - هر مسیر فقط داده مالک جاری یا داده عمومیِ غیرحساس (قیمتِ محاسبه‌شده از
 *   انتخاب‌های خود کاربر) را برمی‌گرداند؛ افشای اطلاعات دیگران ممنوع.
 * - ورودی‌ها با args اسکیما + sanitize سمت کنترلر پاک‌سازی می‌شوند.
 *
 * فاز ۱: GET  /organization/me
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

		register_rest_route(
			self::NS,
			'/pricing/calculate',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'calculate_price' ),
					'permission_callback' => array( $this, 'pricing_permission' ),
					'args'                => array(
						'product_id'   => array(
							'required'          => true,
							'type'              => 'integer',
							'sanitize_callback' => 'absint',
						),
						'quantity'     => array(
							'type'              => 'integer',
							'default'           => 0,
							'sanitize_callback' => 'absint',
						),
						'pages'        => array(
							'type'              => 'integer',
							'default'           => 0,
							'sanitize_callback' => 'absint',
						),
						'double_sided' => array(
							'type'              => 'boolean',
							'default'           => false,
							'sanitize_callback' => 'rest_sanitize_boolean',
						),
						'size_key'     => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_key',
						),
						'width'        => array(
							'type'              => 'number',
							'default'           => 0,
							'sanitize_callback' => array( $this, 'sanitize_nonnegative_float' ),
						),
						'height'       => array(
							'type'              => 'number',
							'default'           => 0,
							'sanitize_callback' => array( $this, 'sanitize_nonnegative_float' ),
						),
						'attributes'   => array(
							'type'    => 'object',
							'default' => array(),
						),
						'services'     => array(
							'type'    => 'array',
							'default' => array(),
						),
					),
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
	 * پیش‌شرط قیمت‌گذاری: پیش‌فرض ورود (برای باز کردن عمومی فیلتر بزنید).
	 *
	 * قیمت محاسبه‌شده داده حساسی نیست (از انتخاب‌های خود کاربر مشتق می‌شود)،
	 * اما برای جلوگیری از سوءاستفاده خودکار پیش‌فرض، ورود است.
	 *
	 * @return true|WP_Error
	 */
	public function pricing_permission() {
		/**
		 * اجازه دسترسی عمومی (مهمان) به قیمت لحظه‌ای. پیش‌فرض: false.
		 *
		 * @param bool $public آیا مهمان هم بتواند قیمت بگیرد؟
		 */
		$public = apply_filters( 'irz_pricing_public', false );
		if ( $public ) {
			return true;
		}
		return $this->require_login();
	}

	/**
	 * پاک‌سازی عدد اعشاری نامنفی.
	 *
	 * @param mixed $value ورودی.
	 */
	public function sanitize_nonnegative_float( $value ): float {
		return max( 0.0, IRZ_Product::num( $value ) );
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

	/**
	 * محاسبه قیمت لحظه‌ای — سمت سرور، تنها مرجع قیمت.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function calculate_price( WP_REST_Request $request ) {
		$engine = irz()->get( 'pricing_engine' );
		if ( ! $engine instanceof IRZ_Pricing_Engine ) {
			return new WP_Error( 'irz_engine_missing', 'موتور قیمت‌گذاری در دسترس نیست.', array( 'status' => 500 ) );
		}

		$selection = array(
			'product_id'   => $request->get_param( 'product_id' ),
			'quantity'     => $request->get_param( 'quantity' ),
			'pages'        => $request->get_param( 'pages' ),
			'double_sided' => $request->get_param( 'double_sided' ),
			'size_key'     => $request->get_param( 'size_key' ),
			'width'        => $request->get_param( 'width' ),
			'height'       => $request->get_param( 'height' ),
			'attributes'   => self::sanitize_key_map( $request->get_param( 'attributes' ) ),
			'services'     => self::sanitize_key_list( $request->get_param( 'services' ) ),
		);

		$result = $engine->calculate( $selection );
		if ( is_wp_error( $result ) ) {
			$status = 400;
			if ( 'irz_product_invalid' === $result->get_error_code() ) {
				$status = 404;
			}
			$result->add_data( array( 'status' => $status ) );
			return $result;
		}

		$result['total_formatted'] = sprintf(
			'%s %s',
			number_format_i18n( $result['total'] ),
			$result['currency']
		);

		return rest_ensure_response( $result );
	}

	/**
	 * پاک‌سازی نگاشت کلید→کلید (ویژگی‌ها).
	 *
	 * @param mixed $map ورودی.
	 */
	private static function sanitize_key_map( $map ): array {
		$out = array();
		if ( is_array( $map ) ) {
			foreach ( $map as $key => $value ) {
				if ( ! is_scalar( $value ) ) {
					continue;
				}
				$out[ sanitize_key( (string) $key ) ] = sanitize_key( (string) $value );
			}
		}
		return $out;
	}

	/**
	 * پاک‌سازی لیست کلیدها (خدمات).
	 *
	 * @param mixed $list ورودی.
	 */
	private static function sanitize_key_list( $list ): array {
		$out = array();
		if ( is_array( $list ) ) {
			foreach ( $list as $value ) {
				if ( is_scalar( $value ) && '' !== (string) $value ) {
					$out[] = sanitize_key( (string) $value );
				}
			}
		}
		return $out;
	}
}
