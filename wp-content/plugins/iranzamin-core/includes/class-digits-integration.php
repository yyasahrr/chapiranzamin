<?php
/**
 * اتصال Digits — ورود/ثبت‌نام موبایلی با OTP.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Digits مسئول ایجاد حساب، ورود OTP و بازیابی است؛ این افزونه هیچ سیستم ورود
 * موازی نمی‌سازد (از جمله Gravity Forms User Registration غیرفعال می‌ماند).
 *
 * کار این ماژول:
 * 1) خواندن شماره موبایل کاربر ساخته‌شده توسط Digits و ذخیره نرمال آن در
 *    متای `irz_mobile` (منبع واحد موبایل برای پیامک/سفارش‌ها).
 * 2) اتصال خودکار سازمان‌های «در انتظار» (فرم مهمان) پس از اولین ورود.
 *
 * نکته فنی: نام دقیق هوک‌ها و کلیدهای متای Digits پس از دریافت ZIP افزونه و
 * بررسی سورس نسخه نصب‌شده نهایی می‌شود. تا آن زمان از هوک‌های استاندارد وردپرس
 * (`user_register` که Digits نیز آن را تریگر می‌کند) و تشخیص چندکلیدی متا
 * استفاده می‌کنیم که بی‌خطر و سازگار است؛ کلیدها با فیلتر قابل اصلاح‌اند.
 */
final class IRZ_Digits_Integration {

	/** متای واحد موبایل کاربر در کل سیستم. */
	public const USER_META_MOBILE = 'irz_mobile';

	public function register(): void {
		add_action( 'user_register', array( $this, 'capture_mobile' ), 30 );
		add_action( 'wp_login', array( $this, 'capture_mobile_on_login' ), 30, 2 );
		add_action( 'irz_user_mobile_known', array( $this, 'claim_pending_organizations' ), 10, 2 );

		// پس از بررسی ZIP افزونه Digits، هوک اختصاصی آن (در صورت وجود) اینجا
		// به همان متد capture_mobile متصل می‌شود تا تشخیص دقیق‌تر و سریع‌تر شود.
	}

	/**
	 * ثبت/به‌روزرسانی موبایل نرمال کاربر هنگام ساخت حساب.
	 */
	public function capture_mobile( int $user_id ): void {
		$mobile = self::detect_mobile( $user_id );
		if ( '' !== $mobile ) {
			update_user_meta( $user_id, self::USER_META_MOBILE, $mobile );

			/**
			 * موبایل معتبر کاربر شناسایی شد.
			 *
			 * @param int    $user_id شناسه کاربر.
			 * @param string $mobile  موبایل نرمال 09xxxxxxxxx
			 */
			do_action( 'irz_user_mobile_known', $user_id, $mobile );
		}
	}

	/**
	 * همین کار را هنگام ورود هم انجام می‌دهیم تا کاربران قدیمی هم پوشش داده شوند.
	 *
	 * @param string  $user_login نام کاربری.
	 * @param WP_User $user       کاربر.
	 */
	public function capture_mobile_on_login( string $user_login, WP_User $user ): void {
		$this->capture_mobile( (int) $user->ID );
	}

	/**
	 * تشخیص موبایل کاربر از متاهای رایج Digits/ووکامرس یا نام کاربری.
	 * اولین مقدار معتبر برمی‌گردد؛ لیست کلیدها با فیلتر `irz_mobile_meta_keys`
	 * قابل تنظیم است (پس از بررسی سورس Digits دقیق‌سازی می‌شود).
	 */
	public static function detect_mobile( int $user_id ): string {
		$keys = apply_filters(
			'irz_mobile_meta_keys',
			array(
				self::USER_META_MOBILE,
				'digits_phone',
				'digits_phone_no',
				'digits_mobile',
				'digt_mobile',
				'billing_phone',
				'phone',
				'mobile',
			)
		);

		foreach ( (array) $keys as $key ) {
			$raw = get_user_meta( $user_id, (string) $key, true );
			if ( ! is_scalar( $raw ) || '' === $raw ) {
				continue;
			}
			$mobile = IRZ_Utils::normalize_mobile( (string) $raw );
			if ( IRZ_Utils::is_valid_mobile( $mobile ) ) {
				return $mobile;
			}
		}

		$user = get_userdata( $user_id );
		if ( $user ) {
			// Digits معمولاً شماره موبایل را به‌عنوان نام کاربری می‌سازد.
			$mobile = IRZ_Utils::normalize_mobile( $user->user_login );
			if ( IRZ_Utils::is_valid_mobile( $mobile ) ) {
				return $mobile;
			}
		}

		return '';
	}

	/**
	 * اتصال خودکار سازمان‌های «در انتظار» (ثبت فرم توسط مهمان) به کاربری که
	 * با همان شماره تازه وارد شده یا ساخته شده است.
	 */
	public function claim_pending_organizations( int $user_id, string $mobile ): void {
		$orgs = get_posts(
			array(
				'post_type'      => IRZ_Post_Types::ORG,
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'   => IRZ_Organization::META_PENDING_PHONE,
						'value' => $mobile,
					),
				),
			)
		);

		foreach ( $orgs as $org_id ) {
			$linked = IRZ_Organization::link_user( (int) $org_id, $user_id, IRZ_Roles::ORG_MANAGER, true );
			if ( ! is_wp_error( $linked ) ) {
				delete_post_meta( (int) $org_id, IRZ_Organization::META_PENDING_PHONE );
			}
		}
	}
}
