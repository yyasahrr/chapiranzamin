<?php
/**
 * اتصال Elementor / Elementor Pro.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * المنتور صرفاً لایه نمایش و رابط کاربری است؛ هیچ منطق قیمت‌گذاری، اعتبارسنجی
 * یا ساخت سفارشی اینجا قرار ندارد. این ماژول شورت‌کدها و (در فاز ۶) ویجت‌ها و
 * Dynamic Tagهای اختصاصی را ثبت می‌کند.
 *
 * نقشه راه فاز ۶ (ویجت/تگ اختصاصی):
 * [irz_request_number] [irz_request_status] [irz_user_requests]
 * [irz_order_files] [irz_live_price]
 */
final class IRZ_Elementor {

	public function register(): void {
		add_shortcode( 'irz_organization_name', array( $this, 'sc_organization_name' ) );
		add_shortcode( 'irz_user_mobile', array( $this, 'sc_user_mobile' ) );

		if ( did_action( 'elementor/loaded' ) ) {
			add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
			add_action( 'elementor/dynamic_tags/register', array( $this, 'register_dynamic_tags' ) );
		}
	}

	/**
	 * [irz_organization_name] — نام سازمان کاربر جاری (بدون افشای داده دیگران).
	 */
	public function sc_organization_name(): string {
		if ( ! is_user_logged_in() ) {
			return '';
		}
		$org = IRZ_Organization::get_user_organization( get_current_user_id() );
		return $org ? esc_html( $org->post_title ) : '';
	}

	/**
	 * [irz_user_mobile] — موبایل کاربر جاری (از Digits).
	 */
	public function sc_user_mobile(): string {
		if ( ! is_user_logged_in() ) {
			return '';
		}
		return esc_html( (string) get_user_meta( get_current_user_id(), IRZ_Digits_Integration::USER_META_MOBILE, true ) );
	}

	/**
	 * فاز ۶: ثبت ویجت‌های اختصاصی (پنل کاربر، وضعیت درخواست، قیمت زنده، …).
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager مدیر ویجت‌ها.
	 */
	public function register_widgets( $widgets_manager ): void {
		// پیاده‌سازی در فاز ۶.
	}

	/**
	 * فاز ۶: ثبت Dynamic Tagهای اختصاصی (شماره درخواست، وضعیت، نام سازمان، …).
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $dynamic_tags مدیر تگ‌ها.
	 */
	public function register_dynamic_tags( $dynamic_tags ): void {
		// پیاده‌سازی در فاز ۶.
	}
}
