<?php
/**
 * مدیریت نرخ‌های مصوب و نسخه‌بندی قوانین قیمت‌گذاری (فاز ۲ پیاده‌سازی کامل).
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * فاز ۲ در این کلاس پیاده‌سازی می‌شود:
 * - CPT «irz_pricing_rule» و پنل مدیریت نرخ‌ها در پیشخوان برای: محصولات/خدمات،
 *   واحد محاسبه (تعداد/متراژ/صفحه/…)، نرخ بر اساس تعداد و متراژ، حداقل/حداکثر،
 *   جنس‌ها، گرماژها، انواع چاپ، ضرایب ابعاد، هزینه خدمات تکمیلی، قواعد ترکیب،
 *   تخفیف‌ها و شرایط خاص هر محصول (+ ضریب سفارش فوری در آینده).
 *
 * نسخه قوانین قیمت‌گذاری:
 * هر ذخیره نرخ در پیشخوان، نسخه را bump می‌کند و نسخه هنگام ساخت سفارش در متای
 * سفارش ذخیره می‌شود (class-woocommerce) تا تغییر نرخ‌های آینده روی سفارش‌های
 * قبلی اثر نگذارد.
 */
final class IRZ_Pricing_Rules {

	/** CPT نرخ‌های مصوب — در فاز ۲ ثبت می‌شود. */
	public const RULE_CPT = 'irz_pricing_rule';

	private const VERSION_OPT = 'irz_pricing_rules_version';

	public function register(): void {
		// فاز ۲: register_post_type( self::RULE_CPT, … ) + پنل نرخ‌ها در پیشخوان.
	}

	/**
	 * نسخه فعلی قوانین قیمت‌گذاری.
	 */
	public static function current_version(): string {
		return (string) get_option( self::VERSION_OPT, '1' );
	}

	/**
	 * افزایش نسخه قوانین — فقط در Admin و پس از ذخیره نرخ‌ها (با nonce و
	 * دسترسی irz_manage_pricing) فراخوانی می‌شود.
	 */
	public static function bump_version(): string {
		$version = (string) ( (int) self::current_version() + 1 );
		update_option( self::VERSION_OPT, $version, false );
		return $version;
	}
}
