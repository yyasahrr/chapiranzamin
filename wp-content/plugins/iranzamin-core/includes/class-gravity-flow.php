<?php
/**
 * اتصال Gravity Flow — گردش کار سازمانی، ارجاع و تأیید (فاز ۵ پیاده‌سازی کامل).
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * فاز ۵ در این کلاس پیاده‌سازی می‌شود:
 * - تعریف Stepهای اختصاصی (بررسی فایل، تأیید طراحی، ارجاع به کارشناس، نیازمند اصلاح)
 * - همگام‌سازی وضعیت «درخواست» (irz_request) و وضعیت‌های سفارش ووکامرس با مراحل Flow
 * - تریگر اعلان پیامکی روی تغییر مرحله (از طریق اکشن irz_send_sms)
 * - اعمال دسترسی کارشناس به سفارش‌ها/فایل‌های ارجاع‌شده (irz_view_assigned_*)
 *
 * نام دقیق هوک‌ها پس از بررسی ZIP افزونه Gravity Flow نهایی می‌شود؛
 * در نبود افزونه، این ماژول کاملاً بی‌اثر است.
 */
final class IRZ_Gravity_Flow {

	public function register(): void {
		if ( ! class_exists( 'Gravity_Flow_API' ) && ! function_exists( 'gravity_flow' ) ) {
			return;
		}
		// فاز ۵: ثبت Stepها و اتصال وضعیت‌ها.
	}
}
