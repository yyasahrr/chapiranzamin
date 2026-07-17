<?php
/**
 * مدل «محصول چاپی» — خواندن و نرمال‌سازی کارت نرخ محصول.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * هر محصول چاپی یک پست از CPT `irz_print_product` است و کارت نرخ آن در
 * متاهای `_irz_*` نگهداری می‌شود. گزینه‌های مشترک (جنس، گرماژ، نوع چاپ، رنگ)
 * و خدمات تکمیلی از «کتابخانه نرخ‌ها» (IRZ_Pricing_Rules) خوانده می‌شوند و هر
 * محصول می‌تواند آن‌ها را فعال و در صورت نیاز override کند.
 */
final class IRZ_Product {

	public const META_UNIT              = '_irz_unit';
	public const META_BASE_PRICE        = '_irz_base_price';
	public const META_MIN_QTY           = '_irz_min_qty';
	public const META_MAX_QTY           = '_irz_max_qty';
	public const META_QTY_STEP          = '_irz_qty_step';
	public const META_TIERS             = '_irz_tiers';
	public const META_PAGES             = '_irz_pages';
	public const META_SIDES             = '_irz_sides';
	public const META_SIZE              = '_irz_size';
	public const META_ATTR_GROUPS       = '_irz_attr_groups';
	public const META_ATTR_OVERRIDES    = '_irz_attr_overrides';
	public const META_SERVICES          = '_irz_services';
	public const META_SERVICE_OVERRIDES = '_irz_service_overrides';
	public const META_DISCOUNTS         = '_irz_discounts';
	public const META_RULES             = '_irz_rules';
	public const META_CARD_HASH         = '_irz_card_hash';

	public function register(): void {
		// CPT در IRZ_Post_Types ثبت می‌شود؛ این کلاس سرویس خواندن/نرمال‌سازی است.
	}

	/**
	 * واحدهای محاسبه قیمت.
	 */
	public static function units(): array {
		return array(
			'item'  => 'عدد',
			'sheet' => 'برگ',
			'sqm'   => 'متر مربع',
			'set'   => 'سری / بسته',
		);
	}

	/**
	 * حالت‌های ابعاد محصول.
	 */
	public static function size_modes(): array {
		return array(
			'none'   => 'بدون ابعاد',
			'fixed'  => 'فقط سایزهای ثابت',
			'custom' => 'فقط ابعاد سفارشی (متراژ)',
			'both'   => 'ثابت یا سفارشی',
		);
	}

	/**
	 * انواع قیمت خدمت تکمیلی.
	 */
	public static function service_types(): array {
		return array(
			'fixed'    => 'مبلغ ثابت به ازای سفارش',
			'per_unit' => 'به ازای هر واحد',
			'per_sqm'  => 'به ازای هر متر مربع',
			'percent'  => 'درصدی از مبلغ چاپ',
		);
	}

	/**
	 * انواع تخفیف.
	 */
	public static function discount_types(): array {
		return array(
			'percent' => 'درصدی',
			'fixed'   => 'مبلغ ثابت',
		);
	}

	/**
	 * تبدیل ورودی به عدد اعشاری امن (پشتیبانی از ارقام فارسی و جداکننده).
	 *
	 * @param mixed $value   ورودی.
	 * @param float $default مقدار پیش‌فرض برای ورودی غیرعددی.
	 */
	public static function num( $value, float $default = 0.0 ): float {
		if ( ! is_scalar( $value ) ) {
			return $default;
		}
		$value = str_replace( array( ',', '٬', ' ' ), '', IRZ_Utils::to_en_digits( (string) $value ) );
		return is_numeric( $value ) ? (float) $value : $default;
	}

	/**
	 * ساخت کارت نرخ نرمال‌شده یک محصول (با کش درون درخواست).
	 *
	 * @param int $product_id شناسه محصول.
	 * @return array|WP_Error
	 */
	public static function rate_card( int $product_id ) {
		static $cache = array();
		if ( isset( $cache[ $product_id ] ) ) {
			return $cache[ $product_id ];
		}

		if ( IRZ_Post_Types::PRODUCT !== get_post_type( $product_id ) ) {
			return new WP_Error( 'irz_product_invalid', 'محصول چاپی معتبر نیست.' );
		}

		$library = IRZ_Pricing_Rules::get_library();

		// واحد قیمت.
		$unit = (string) get_post_meta( $product_id, self::META_UNIT, true );
		if ( ! isset( self::units()[ $unit ] ) ) {
			$unit = 'item';
		}

		// نرخ پلکانی تعداد — قیمت «واحد» در هر پله.
		$tiers = array();
		foreach ( (array) get_post_meta( $product_id, self::META_TIERS, true ) as $tier ) {
			if ( ! is_array( $tier ) ) {
				continue;
			}
			$tier_qty   = absint( $tier['qty'] ?? 0 );
			$tier_price = self::num( $tier['price'] ?? 0 );
			if ( $tier_qty > 0 && $tier_price > 0 ) {
				$tiers[] = array(
					'qty'   => $tier_qty,
					'price' => $tier_price,
				);
			}
		}
		usort(
			$tiers,
			static function ( $a, $b ) {
				return $a['qty'] <=> $b['qty'];
			}
		);

		// صفحات.
		$pages_meta = (array) get_post_meta( $product_id, self::META_PAGES, true );
		$pages      = array(
			'enabled' => ! empty( $pages_meta['enabled'] ),
			'min'     => max( 1, absint( $pages_meta['min'] ?? 1 ) ),
			'max'     => max( 0, absint( $pages_meta['max'] ?? 0 ) ),
		);

		// یک‌رو / دورو.
		$sides_meta = (array) get_post_meta( $product_id, self::META_SIDES, true );
		$sides      = array(
			'enabled'       => ! empty( $sides_meta['enabled'] ),
			'double_factor' => max( 1.0, self::num( $sides_meta['double_factor'] ?? 1.8, 1.8 ) ),
		);

		// ابعاد.
		$size_meta = (array) get_post_meta( $product_id, self::META_SIZE, true );
		$size_mode = (string) ( $size_meta['mode'] ?? 'none' );
		if ( ! isset( self::size_modes()[ $size_mode ] ) ) {
			$size_mode = 'none';
		}
		$sizes = array();
		foreach ( (array) ( $size_meta['sizes'] ?? array() ) as $i => $size ) {
			if ( ! is_array( $size ) ) {
				continue;
			}
			$label = sanitize_text_field( (string) ( $size['label'] ?? '' ) );
			if ( '' === $label ) {
				continue;
			}
			$key     = sanitize_key( (string) ( $size['key'] ?? '' ) );
			$sizes[] = array(
				'key'       => '' !== $key ? $key : 'size_' . ( (int) $i + 1 ),
				'label'     => $label,
				'width'     => self::num( $size['width'] ?? 0 ),
				'height'    => self::num( $size['height'] ?? 0 ),
				'factor'    => self::num( $size['factor'] ?? 1, 1 ),
				'price_add' => self::num( $size['price_add'] ?? 0 ),
			);
		}
		$custom_meta = (array) ( $size_meta['custom'] ?? array() );
		$size        = array(
			'mode'   => $size_mode,
			'sizes'  => $sizes,
			'custom' => array(
				'min_w'   => self::num( $custom_meta['min_w'] ?? 0 ),
				'max_w'   => self::num( $custom_meta['max_w'] ?? 0 ),
				'min_h'   => self::num( $custom_meta['min_h'] ?? 0 ),
				'max_h'   => self::num( $custom_meta['max_h'] ?? 0 ),
				'min_sqm' => self::num( $custom_meta['min_sqm'] ?? 0 ),
			),
		);

		// گروه‌های ویژگی فعال (از کتابخانه) + overrideهای محصول.
		$groups_enabled = array_map( 'sanitize_key', (array) get_post_meta( $product_id, self::META_ATTR_GROUPS, true ) );
		$overrides      = (array) get_post_meta( $product_id, self::META_ATTR_OVERRIDES, true );
		$attributes     = array();
		foreach ( $groups_enabled as $group_key ) {
			if ( empty( $library['attribute_groups'][ $group_key ] ) ) {
				continue;
			}
			$group   = $library['attribute_groups'][ $group_key ];
			$options = array();
			foreach ( (array) ( $group['options'] ?? array() ) as $option_key => $option ) {
				$ov        = (array) ( $overrides[ $group_key ][ $option_key ] ?? array() );
				$price_add = isset( $ov['price_add'] ) && '' !== (string) $ov['price_add']
					? self::num( $ov['price_add'] )
					: self::num( $option['price_add'] ?? 0 );
				$factor    = isset( $ov['factor'] ) && '' !== (string) $ov['factor']
					? self::num( $ov['factor'], 1 )
					: self::num( $option['factor'] ?? 1, 1 );

				$options[ $option_key ] = array(
					'label'     => (string) ( $option['label'] ?? $option_key ),
					'price_add' => $price_add,
					'factor'    => $factor > 0 ? $factor : 1.0,
				);
			}
			$attributes[ $group_key ] = array(
				'label'   => (string) ( $group['label'] ?? $group_key ),
				'options' => $options,
			);
		}

		// خدمات تکمیلی فعال (از کتابخانه) + overrideهای محصول.
		$service_keys      = array_map( 'sanitize_key', (array) get_post_meta( $product_id, self::META_SERVICES, true ) );
		$service_overrides = (array) get_post_meta( $product_id, self::META_SERVICE_OVERRIDES, true );
		$services          = array();
		foreach ( $service_keys as $service_key ) {
			if ( empty( $library['services'][ $service_key ] ) ) {
				continue;
			}
			$service = $library['services'][ $service_key ];
			$ov      = (array) ( $service_overrides[ $service_key ] ?? array() );
			$price   = isset( $ov['price'] ) && '' !== (string) $ov['price']
				? self::num( $ov['price'] )
				: self::num( $service['price'] ?? 0 );
			$type    = isset( $ov['type'] ) && '' !== (string) $ov['type']
				? sanitize_key( (string) $ov['type'] )
				: sanitize_key( (string) ( $service['type'] ?? 'fixed' ) );
			if ( ! isset( self::service_types()[ $type ] ) ) {
				$type = 'fixed';
			}

			$services[ $service_key ] = array(
				'label' => (string) ( $service['label'] ?? $service_key ),
				'price' => $price,
				'type'  => $type,
			);
		}

		// تخفیف‌ها.
		$discounts = array();
		foreach ( (array) get_post_meta( $product_id, self::META_DISCOUNTS, true ) as $i => $discount ) {
			if ( ! is_array( $discount ) ) {
				continue;
			}
			$label = sanitize_text_field( (string) ( $discount['label'] ?? '' ) );
			$value = self::num( $discount['value'] ?? 0 );
			if ( $value <= 0 ) {
				continue;
			}
			$type = sanitize_key( (string) ( $discount['type'] ?? 'percent' ) );
			if ( ! isset( self::discount_types()[ $type ] ) ) {
				$type = 'percent';
			}
			$discounts[] = array(
				'key'     => sanitize_key( (string) ( $discount['key'] ?? '' ) ) ?: 'disc_' . ( (int) $i + 1 ),
				'label'   => '' !== $label ? $label : 'تخفیف',
				'type'    => $type,
				'value'   => $value,
				'min_qty' => absint( $discount['min_qty'] ?? 0 ),
			);
		}

		// قواعد شرطی: ضریب وقتی گزینه خاصی انتخاب شود.
		$rules = array();
		foreach ( (array) get_post_meta( $product_id, self::META_RULES, true ) as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}
			$attr   = sanitize_key( (string) ( $rule['attr'] ?? '' ) );
			$option = sanitize_key( (string) ( $rule['option'] ?? '' ) );
			$factor = self::num( $rule['factor'] ?? 1, 1 );
			if ( '' !== $attr && '' !== $option && $factor > 0 && 1.0 !== $factor ) {
				$rules[] = array(
					'attr'   => $attr,
					'option' => $option,
					'factor' => $factor,
				);
			}
		}

		$card = array(
			'id'         => $product_id,
			'name'       => get_the_title( $product_id ),
			'unit'       => $unit,
			'unit_label' => self::units()[ $unit ],
			'base_price' => self::num( get_post_meta( $product_id, self::META_BASE_PRICE, true ) ),
			'min_qty'    => max( 1, absint( get_post_meta( $product_id, self::META_MIN_QTY, true ) ) ),
			'max_qty'    => max( 0, absint( get_post_meta( $product_id, self::META_MAX_QTY, true ) ) ),
			'qty_step'   => max( 1, absint( get_post_meta( $product_id, self::META_QTY_STEP, true ) ) ),
			'tiers'      => $tiers,
			'pages'      => $pages,
			'sides'      => $sides,
			'size'       => $size,
			'attributes' => $attributes,
			'services'   => $services,
			'discounts'  => $discounts,
			'rules'      => $rules,
		);

		/**
		 * فیلتر نهایی کارت نرخ محصول — نقطه توسعه برای فرمول‌های کاملاً سفارشی.
		 *
		 * @param array $card       کارت نرخ نرمال‌شده.
		 * @param int   $product_id شناسه محصول.
		 */
		$card = apply_filters( 'irz_product_rate_card', $card, $product_id );

		$cache[ $product_id ] = $card;
		return $card;
	}
}
