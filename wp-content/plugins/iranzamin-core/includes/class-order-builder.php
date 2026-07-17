<?php
/**
 * ساخت سفارش/آیتم سبد خرید از روی درخواست ویزاردی (فاز ۳ پیاده‌سازی کامل).
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * جریان فاز ۳:
 *
 *   تکمیل ویزارد
 *   → ساخت/به‌روزرسانی «درخواست» با مشخصات انتخاب‌شده
 *   → اعتبارسنجی مجدد سرور + محاسبه قیمت با IRZ_Pricing_Engine
 *   → افزودن آیتم چاپی به سبد با قیمت محاسبه‌شده سروری + cart item data
 *     (مشخصات چاپ، جنس/گرماژ/ابعاد/تعداد/خدمات، فایل‌ها، breakdown قیمت،
 *      کاربر، سازمان، نسخه قوانین قیمت‌گذاری)
 *   → checkout ووکامرس (پرداخت، ارسال، مالیات، کوپن — همه مال ووکامرس)
 *   → پس از پرداخت موفق: اتصال order ↔ request و به‌روزرسانی وضعیت‌ها
 */
final class IRZ_Order_Builder {

	public function register(): void {}

	/**
	 * افزودن درخواست به سبد خرید و آماده‌سازی پرداخت.
	 *
	 * @param int $request_id شناسه درخواست.
	 * @return string|WP_Error آدرس صفحه checkout در صورت موفقیت.
	 */
	public function push_to_cart( int $request_id ) {
		return new WP_Error(
			'irz_not_implemented',
			'ساخت سفارش از درخواست در فاز ۳ پیاده‌سازی می‌شود.'
		);
	}
}
