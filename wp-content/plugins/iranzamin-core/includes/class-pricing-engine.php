<?php
/**
 * موتور قیمت‌گذاری — تنها مرجع قیمت، سمت سرور (فاز ۲ پیاده‌سازی کامل).
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * اصل بنیادین امنیت قیمت:
 * مرورگر هرگز «مبلغ» نمی‌فرستد؛ فقط «انتخاب‌ها» را می‌فرستد. قیمت همیشه با
 * قوانین ذخیره‌شده در همین افزونه و در سمت سرور محاسبه و هنگام ساخت سفارش
 * دوباره اعتبارسنجی می‌شود، پس دستکاری JavaScript اثری ندارد.
 *
 * شکل خروجی calculate() (قرارداد فاز ۲):
 *   array(
 *     'base'          => int,    قیمت پایه محصول
 *     'material'      => int,    هزینه جنس/کاغذ/گرماژ
 *     'print'         => int,    نوع چاپ/رنگ/یک‌رو-دورو/صفحات
 *     'services'      => int,    خدمات تکمیلی (سلفون، UV، برش، صحافی…)
 *     'options'       => int,    گزینه‌های ترکیبی
 *     'quantity'      => int,   'unit' => string, 'area' => float,
 *     'subtotal'      => int,   'discount' => int, 'total' => int,
 *     'rules_version' => string, نسخه قوانین هنگام محاسبه (روی سفارش ذخیره می‌شود)
 *   )
 *
 * آماده‌سازی آینده: افزودن ضریب/هزینه «سفارش فوری» بدون تغییر امضای متد —
 * فقط یک گزینه در $selection و یک نرخ جدید در قوانین.
 */
final class IRZ_Pricing_Engine {

	public function register(): void {}

	/**
	 * محاسبه قیمت از روی انتخاب‌های کاربر.
	 *
	 * @param array $selection انتخاب‌های کاربر:
	 *  product_key، جنس، گرماژ، سایز/عرض/ارتفاع، تعداد صفحات، نوع چاپ،
	 *  یک‌رو/دورو، تعداد رنگ، خدمات تکمیلی، تعداد/متراژ، express (آینده).
	 * @return array|WP_Error
	 */
	public function calculate( array $selection ) {
		return new WP_Error(
			'irz_pricing_unavailable',
			'موتور قیمت‌گذاری در فاز ۲ فعال می‌شود.'
		);
	}
}
