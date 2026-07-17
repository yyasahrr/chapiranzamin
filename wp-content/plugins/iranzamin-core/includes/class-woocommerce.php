<?php
/**
 * اتصال WooCommerce (فازهای ۳ تا ۵ پیاده‌سازی کامل).
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * تقسیم مسئولیت:
 * - ووکامرس مسئول است: سبد خرید، ساخت سفارش، پرداخت، وضعیت سفارش، روش ارسال،
 *   مالیات، کوپن، اطلاعات مشتری، فاکتور و بازپرداخت.
 * - این افزونه مسئول است: تزریق مشخصات چاپ و متادیتای درخواست به آیتم سفارش،
 *   نگه‌داشت نسخه قوانین قیمت روی سفارش، وضعیت‌های سفارشی wc-irz-* و رویدادهای
 *   پیامکی (از طریق IRZ_SMS_Adapter).
 *
 * فاز ۳: cart item data + قیمت سروری + نمایش مشخصات در سبد/سفارش/پیشخوان
 * فاز ۴: هماهنگی با Shipping Methodهای پست/تیپاکس/پیک (class-shipping)
 * فاز ۵: وضعیت‌های سفارشی (پرداخت‌شده، بررسی فایل، طراحی، چاپ، ارسال…) + پیامک
 */
final class IRZ_WooCommerce {

	// کلیدهای متای سفارش — سفارش‌های قدیمی با تغییر نرخ‌های آینده تغییر نمی‌کنند.
	public const ORDER_META_REQUEST_ID     = '_irz_request_id';
	public const ORDER_META_ORG_ID         = '_irz_org_id';
	public const ORDER_META_PRICING_RULES  = '_irz_pricing_rules_version';
	public const ORDER_META_PRICE_BREAKDOWN= '_irz_price_breakdown';
	public const ORDER_META_FILES          = '_irz_files';

	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return; // ووکامرس فعال نیست؛ ماژول بی‌اثر می‌ماند.
		}
		// فاز ۳ به بعد هوک‌های این ماژول اینجا ثبت می‌شوند.
	}
}
