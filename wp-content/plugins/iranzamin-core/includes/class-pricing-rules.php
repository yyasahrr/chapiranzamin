<?php
/**
 * کتابخانه نرخ‌های مصوب + نسخه‌بندی قوانین قیمت‌گذاری.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * «کتابخانه نرخ‌ها» گزینه‌های مشترک بین محصولات را یک‌جا نگه می‌دارد:
 * - گروه‌های ویژگی (جنس/کاغذ، گرماژ، نوع چاپ، تعداد رنگ و…) با نرخ هر گزینه
 * - خدمات تکمیلی (سلفون، لمینت، UV، برش، خط تا، صحافی، پرفراژ و…)
 * - تنظیمات سراسری (واحد پول، گام رند کردن)
 *
 * هر تغییر در کتابخانه یا کارت نرخ یک محصول → نسخه قوانین bump می‌شود تا
 * نسخه روی سفارش‌های آینده (فاز ۳) ذخیره شود و سفارش‌های قبلی تغییر نکنند.
 */
final class IRZ_Pricing_Rules {

	/** CPT نرخ‌های مصوب — رزرو برای توسعه آینده (در صورت نیاز به نرخ‌نامه جدا). */
	public const RULE_CPT = 'irz_pricing_rule';

	private const LIBRARY_OPT = 'irz_pricing_library';
	private const VERSION_OPT = 'irz_pricing_rules_version';

	public function register(): void {
		// داده از option خوانده می‌شود؛ ثبت CPT آینده در صورت نیاز اینجا انجام می‌شود.
	}

	// ------------------------------------------------------------- کتابخانه

	/**
	 * خواندن کل کتابخانه نرخ‌ها (با fallback به پیش‌فرض).
	 *
	 * ساختار:
	 * array(
	 *   'globals'          => array( 'currency' => 'تومان', 'round_step' => 100 ),
	 *   'attribute_groups' => array( group_key => array( 'label' =>, 'options' => array(
	 *       option_key => array( 'label' =>, 'price_add' => float, 'factor' => float ) ) ) ),
	 *   'services'         => array( service_key => array( 'label' =>, 'price' => float, 'type' => ) ),
	 * )
	 */
	public static function get_library(): array {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}

		$library = get_option( self::LIBRARY_OPT );
		if ( ! is_array( $library ) || empty( $library ) ) {
			$library = self::default_library();
			add_option( self::LIBRARY_OPT, $library );
		}

		$library = wp_parse_args(
			$library,
			array(
				'globals'          => array(),
				'attribute_groups' => array(),
				'services'         => array(),
			)
		);

		$cache = $library;
		return $library;
	}

	/**
	 * تنظیمات سراسری قیمت‌گذاری (واحد پول، گام رند).
	 */
	public static function get_globals(): array {
		$library = self::get_library();
		return wp_parse_args(
			(array) $library['globals'],
			array(
				'currency'   => 'تومان',
				'round_step' => 100,
			)
		);
	}

	/**
	 * کتابخانه پیش‌فرض — ساختار رایج چاپخانه با نرخ صفر؛ مدیر نرخ مصوب را وارد می‌کند.
	 */
	public static function default_library(): array {
		return array(
			'globals'          => array(
				'currency'   => 'تومان',
				'round_step' => 100,
			),
			'attribute_groups' => array(
				'paper'      => array(
					'label'   => 'جنس / نوع کاغذ',
					'options' => array(
						'glossy'    => array( 'label' => 'گلاسه', 'price_add' => 0, 'factor' => 1 ),
						'offset'    => array( 'label' => 'تحریر', 'price_add' => 0, 'factor' => 1 ),
						'kraft'     => array( 'label' => 'کرافت', 'price_add' => 0, 'factor' => 1 ),
						'cardboard' => array( 'label' => 'مقوا', 'price_add' => 0, 'factor' => 1 ),
					),
				),
				'grammage'   => array(
					'label'   => 'گرماژ',
					'options' => array(
						'g80'  => array( 'label' => '۸۰ گرم', 'price_add' => 0, 'factor' => 1 ),
						'g100' => array( 'label' => '۱۰۰ گرم', 'price_add' => 0, 'factor' => 1 ),
						'g135' => array( 'label' => '۱۳۵ گرم', 'price_add' => 0, 'factor' => 1 ),
						'g170' => array( 'label' => '۱۷۰ گرم', 'price_add' => 0, 'factor' => 1 ),
						'g250' => array( 'label' => '۲۵۰ گرم', 'price_add' => 0, 'factor' => 1 ),
						'g300' => array( 'label' => '۳۰۰ گرم', 'price_add' => 0, 'factor' => 1 ),
					),
				),
				'print_type' => array(
					'label'   => 'نوع چاپ',
					'options' => array(
						'offset'       => array( 'label' => 'افست', 'price_add' => 0, 'factor' => 1 ),
						'digital'      => array( 'label' => 'دیجیتال', 'price_add' => 0, 'factor' => 1 ),
						'large_format' => array( 'label' => 'لارج‌فرمت', 'price_add' => 0, 'factor' => 1 ),
					),
				),
				'colors'     => array(
					'label'   => 'تعداد رنگ',
					'options' => array(
						'c4' => array( 'label' => 'چهار رنگ', 'price_add' => 0, 'factor' => 1 ),
						'c1' => array( 'label' => 'تک‌رنگ', 'price_add' => 0, 'factor' => 1 ),
					),
				),
			),
			'services'         => array(
				'lamination_matte' => array( 'label' => 'سلفون مات', 'price' => 0, 'type' => 'per_unit' ),
				'lamination_gloss' => array( 'label' => 'سلفون براق', 'price' => 0, 'type' => 'per_unit' ),
				'laminate'         => array( 'label' => 'لمینت', 'price' => 0, 'type' => 'per_unit' ),
				'uv_spot'          => array( 'label' => 'UV موضعی', 'price' => 0, 'type' => 'fixed' ),
				'cutting'          => array( 'label' => 'برش', 'price' => 0, 'type' => 'fixed' ),
				'crease'           => array( 'label' => 'خط تا', 'price' => 0, 'type' => 'per_unit' ),
				'binding'          => array( 'label' => 'صحافی', 'price' => 0, 'type' => 'fixed' ),
				'perforation'      => array( 'label' => 'پرفراژ', 'price' => 0, 'type' => 'fixed' ),
				'punch'            => array( 'label' => 'پانچ', 'price' => 0, 'type' => 'fixed' ),
			),
		);
	}

	/**
	 * پاک‌سازی ورودی فرم کتابخانه (callback register_setting).
	 * در صورت تغییر واقعی، نسخه قوانین هم bump می‌شود.
	 *
	 * @param mixed $input ورودی خام فرم.
	 */
	public static function sanitize_library( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$old   = self::get_library();

		$clean = array(
			'globals'          => array(),
			'attribute_groups' => array(),
			'services'         => array(),
		);

		// تنظیمات سراسری.
		$globals = (array) ( $input['globals'] ?? array() );
		$clean['globals']['currency']   = sanitize_text_field( (string) ( $globals['currency'] ?? 'تومان' ) );
		$clean['globals']['round_step'] = max( 1, (int) IRZ_Product::num( $globals['round_step'] ?? 100, 100 ) );

		// گروه‌های ویژگی — گزینه‌ها به‌صورت متن خط‌به‌خط: key | label | price_add | factor
		$groups_in = (array) ( $input['groups'] ?? array() );
		$g_keys    = array_map( 'sanitize_key', (array) ( $groups_in['key'] ?? array() ) );
		$g_labels  = (array) ( $groups_in['label'] ?? array() );
		$g_options = (array) ( $groups_in['options'] ?? array() );

		foreach ( $g_labels as $i => $label ) {
			$label = sanitize_text_field( (string) $label );
			if ( '' === $label ) {
				continue;
			}
			$group_key = $g_keys[ $i ] ?? '';
			$group_key = '' !== $group_key ? $group_key : 'grp_' . ( (int) $i + 1 );
			if ( isset( $clean['attribute_groups'][ $group_key ] ) ) {
				$group_key .= '_' . wp_generate_password( 4, false, false );
			}

			$options = array();
			foreach ( explode( "\n", (string) ( $g_options[ $i ] ?? '' ) ) as $line ) {
				$line = trim( $line );
				if ( '' === $line ) {
					continue;
				}
				$parts  = array_map( 'trim', explode( '|', $line ) );
				$o_label = sanitize_text_field( (string) ( $parts[1] ?? $parts[0] ) );
				if ( '' === $o_label ) {
					continue;
				}
				$o_key = sanitize_key( (string) ( $parts[0] ?? '' ) );
				if ( '' === $o_key ) {
					$o_key = 'opt_' . count( $options ) + 1;
				}
				$options[ $o_key ] = array(
					'label'     => $o_label,
					'price_add' => IRZ_Product::num( $parts[2] ?? 0 ),
					'factor'    => IRZ_Product::num( $parts[3] ?? 1, 1 ) > 0 ? IRZ_Product::num( $parts[3] ?? 1, 1 ) : 1.0,
				);
			}

			$clean['attribute_groups'][ $group_key ] = array(
				'label'   => $label,
				'options' => $options,
			);
		}

		// خدمات — آرایه‌های موازی: key[], label[], price[], type[].
		$services_in = (array) ( $input['services'] ?? array() );
		$s_keys      = array_map( 'sanitize_key', (array) ( $services_in['key'] ?? array() ) );
		$s_labels    = (array) ( $services_in['label'] ?? array() );
		$s_prices    = (array) ( $services_in['price'] ?? array() );
		$s_types     = (array) ( $services_in['type'] ?? array() );
		$valid_types = array_keys( IRZ_Product::service_types() );

		foreach ( $s_labels as $i => $label ) {
			$label = sanitize_text_field( (string) $label );
			if ( '' === $label ) {
				continue;
			}
			$service_key = $s_keys[ $i ] ?? '';
			$service_key = '' !== $service_key ? $service_key : 'svc_' . ( (int) $i + 1 );
			if ( isset( $clean['services'][ $service_key ] ) ) {
				$service_key .= '_' . wp_generate_password( 4, false, false );
			}
			$type = sanitize_key( (string) ( $s_types[ $i ] ?? 'fixed' ) );
			if ( ! in_array( $type, $valid_types, true ) ) {
				$type = 'fixed';
			}
			$clean['services'][ $service_key ] = array(
				'label' => $label,
				'price' => IRZ_Product::num( $s_prices[ $i ] ?? 0 ),
				'type'  => $type,
			);
		}

		// افزایش نسخه در صورت تغییر واقعی کتابخانه.
		if ( md5( wp_json_encode( $clean ) ) !== md5( wp_json_encode( $old ) ) ) {
			self::bump_version();
		}

		return $clean;
	}

	// -------------------------------------------------------------- نسخه‌بندی

	/**
	 * نسخه فعلی قوانین قیمت‌گذاری.
	 */
	public static function current_version(): string {
		return (string) get_option( self::VERSION_OPT, '1' );
	}

	/**
	 * افزایش نسخه قوانین — فقط از مسیرهای ادمین (sanitize کتابخانه / ذخیره کارت
	 * نرخ محصول) فراخوانی می‌شود.
	 */
	public static function bump_version(): string {
		$version = (string) ( (int) self::current_version() + 1 );
		update_option( self::VERSION_OPT, $version, false );
		return $version;
	}
}
