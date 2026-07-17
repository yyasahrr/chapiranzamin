<?php
/**
 * حمل‌ونقل (فاز ۴ پیاده‌سازی کامل).
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * اصل بنیادین: هزینه ارسال هرگز داخل موتور قیمت‌گذاری چاپ محاسبه نمی‌شود.
 * WooCommerce و Shipping Methodهای آن مسئول‌اند و مبلغ ارسال جداگانه به سفارش
 * اضافه می‌شود:
 *
 *   قیمت محصول و خدمات (Pricing Engine) + هزینه حمل‌ونقل (WooCommerce) = مبلغ نهایی
 *
 * فاز ۴:
 * - در صورت نصب افزونه‌های ایرانی پست/تیپاکس/پیک: فقط هماهنگی با هوک‌های همان
 *   افزونه‌ها (پس از بررسی ZIP نسخه نصب‌شده).
 * - در غیر این صورت: ثبت یک WC_Shipping_Method اختصاصی «پیک درون‌شهری» در همین
 *   کلاس با فیلتر `woocommerce_shipping_methods`.
 */
final class IRZ_Shipping {

	public function register(): void {
		// فاز ۴: add_filter( 'woocommerce_shipping_methods', array( $this, 'register_methods' ) );
	}
}
