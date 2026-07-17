<?php
/**
 * توابع کمکی مشترک (تنظیمات، نرمال‌سازی ارقام/موبایل/شناسه ملی).
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * ابزارهای عمومی هسته.
 */
final class IRZ_Utils {

	/**
	 * مقادیر پیش‌فرض تنظیمات افزونه.
	 */
	public static function default_settings(): array {
		return array(
			'org_form_id'    => 0,                 // شناسه فرم سازمانی در Gravity Forms.
			'org_field_map'  => array(),           // نگاشت کلید فیلد سیستم → Field ID گرویتی فرمز.
			'request_prefix' => 'IRZ-',            // پیشوند شماره درخواست/کد پیگیری.
			'sms_driver'     => 'none',            // درایور پیامک: none | log | درایورهای فاز ۵.
		);
	}

	/**
	 * خواندن تنظیمات با fallback به پیش‌فرض‌ها (با کش درون درخواست).
	 */
	public static function settings(): array {
		static $cache = null;
		if ( null === $cache ) {
			$cache = wp_parse_args( (array) get_option( 'irz_settings', array() ), self::default_settings() );
		}
		return $cache;
	}

	/**
	 * خواندن یک کلید از تنظیمات.
	 *
	 * @param string $key     کلید تنظیم.
	 * @param mixed  $default مقدار پیش‌فرض در صورت نبود کلید.
	 * @return mixed
	 */
	public static function setting( string $key, $default = null ) {
		$settings = self::settings();
		return $settings[ $key ] ?? $default;
	}

	/**
	 * تبدیل ارقام فارسی و عربی به لاتین.
	 */
	public static function to_en_digits( string $value ): string {
		return strtr(
			$value,
			array(
				'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
				'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
				'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			)
		);
	}

	/**
	 * فقط ارقام (پس از تبدیل به لاتین).
	 */
	public static function digits_only( string $value ): string {
		return (string) preg_replace( '/\D+/', '', self::to_en_digits( $value ) );
	}

	/**
	 * نرمال‌سازی موبایل ایران به قالب 09xxxxxxxxx
	 * (پشتیبانی از +98 و 0098 و ارقام فارسی).
	 */
	public static function normalize_mobile( string $raw ): string {
		$digits = self::digits_only( $raw );
		if ( 0 === strpos( $digits, '0098' ) ) {
			$digits = '0' . substr( $digits, 4 );
		} elseif ( 0 === strpos( $digits, '98' ) && 12 === strlen( $digits ) ) {
			$digits = '0' . substr( $digits, 2 );
		}
		return $digits;
	}

	/**
	 * اعتبارسنجی موبایل ایران (۰۹ و ۹ رقم بعد از آن).
	 */
	public static function is_valid_mobile( string $mobile ): bool {
		return (bool) preg_match( '/^09\d{9}$/', self::normalize_mobile( $mobile ) );
	}

	/**
	 * اعتبارسنجی شناسه ملی شرکت‌ها — ۱۱ رقم.
	 */
	public static function is_valid_national_id( string $raw ): bool {
		return (bool) preg_match( '/^\d{11}$/', self::digits_only( $raw ) );
	}
}
