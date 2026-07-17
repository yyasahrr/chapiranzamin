<?php
/**
 * موتور قیمت‌گذاری — تنها مرجع قیمت، سمت سرور.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * اصل بنیادین امنیت قیمت:
 * مرورگر هرگز «مبلغ» نمی‌فرستد؛ فقط «انتخاب‌ها» را می‌فرستد. قیمت همیشه با
 * کارت نرخ ذخیره‌شده در دیتابیس و در سمت سرور محاسبه می‌شود و هنگام ساخت سفارش
 * (فاز ۳) دوباره محاسبه و اعتبارسنجی خواهد شد؛ پس دستکاری JavaScript اثری ندارد.
 *
 * خط لوله محاسبه:
 *   ۱) اعتبارسنجی تعداد (حداقل/حداکثر/گام)، صفحات، ابعاد، گزینه‌ها و خدمات
 *   ۲) قیمت واحد = نرخ پلکانی بر اساس تعداد (یا قیمت پایه) + افزایه‌های ویژگی/سایز
 *   ۳) مبلغ پایه = قیمت واحد × تعداد (× صفحات) × ضریب ابعاد (متراژ به متر مربع)
 *   ۴) ضرایب ضربدری: دورو + ضریب گزینه‌ها + قواعد شرطی
 *   ۵) خدمات تکمیلی: ثابت | به‌ازای واحد | به‌ازای متر مربع | درصدی از مبلغ چاپ
 *   ۶) تخفیف: بهترین قانون مجاز به‌صورت خودکار (درصدی یا مبلغ ثابت)
 *   ۷) رند کردن نهایی بر اساس گام رند تنظیم‌شده
 *
 * آماده‌سازی آینده: «سفارش فوری» بعداً بدون تغییر این API با یک قاعده شرطی یا
 * فیلتر `irz_pricing_result` (ضریب روی نتیجه) اضافه می‌شود.
 */
final class IRZ_Pricing_Engine {

	public function register(): void {}

	/**
	 * محاسبه قیمت از روی انتخاب‌های کاربر.
	 *
	 * @param array $selection {
	 *     @type int   $product_id   شناسه محصول چاپی (الزامی).
	 *     @type int   $quantity     تعداد (پیش‌فرض: حداقل تعداد).
	 *     @type int   $pages        تعداد صفحات (اگر محصول پشتیبانی کند الزامی).
	 *     @type bool  $double_sided چاپ دورو؟
	 *     @type string $size_key    کلید سایز ثابت.
	 *     @type float $width        عرض سفارشی به سانتی‌متر.
	 *     @type float $height       ارتفاع سفارشی به سانتی‌متر.
	 *     @type array $attributes   نگاشت group_key => option_key.
	 *     @type array $services     لیست کلیدهای خدمت انتخاب‌شده.
	 * }
	 * @return array|WP_Error
	 */
	public function calculate( array $selection ) {
		$errors = new WP_Error();

		// ------------------------------------------------------------ محصول
		$product_id = absint( $selection['product_id'] ?? 0 );
		if ( ! $product_id ) {
			return new WP_Error( 'irz_no_product', 'شناسه محصول الزامی است.' );
		}
		$card = IRZ_Product::rate_card( $product_id );
		if ( is_wp_error( $card ) ) {
			return $card;
		}

		$notes = array();

		// ------------------------------------------------------------ تعداد
		$qty = absint( $selection['quantity'] ?? 0 );
		if ( $qty <= 0 ) {
			$qty = $card['min_qty'];
		}
		if ( $qty < $card['min_qty'] ) {
			$errors->add( 'irz_qty_min', sprintf( 'حداقل تعداد این محصول %s است.', number_format_i18n( $card['min_qty'] ) ) );
		}
		if ( $card['max_qty'] > 0 && $qty > $card['max_qty'] ) {
			$errors->add( 'irz_qty_max', sprintf( 'حداکثر تعداد این محصول %s است.', number_format_i18n( $card['max_qty'] ) ) );
		}
		if ( $card['qty_step'] > 1 && 0 !== ( $qty % $card['qty_step'] ) ) {
			$errors->add( 'irz_qty_step', sprintf( 'تعداد باید مضرب %s باشد.', number_format_i18n( $card['qty_step'] ) ) );
		}

		// ------------------------------------------------------ قیمت واحد (پله)
		$unit_price = $card['base_price'];
		foreach ( $card['tiers'] as $tier ) {
			if ( $qty >= $tier['qty'] ) {
				$unit_price = $tier['price'];
			} else {
				break;
			}
		}
		if ( $unit_price <= 0 ) {
			$errors->add( 'irz_no_rate', 'نرخ مصوب این محصول تعریف نشده است؛ لطفاً با پشتیبانی تماس بگیرید.' );
		}

		// ------------------------------------------------------------ صفحات
		$qty_units = $qty;
		if ( $card['pages']['enabled'] ) {
			$pages = absint( $selection['pages'] ?? 0 );
			if ( $pages <= 0 ) {
				$errors->add( 'irz_pages_required', 'تعداد صفحات برای این محصول الزامی است.' );
			} else {
				if ( $pages < $card['pages']['min'] ) {
					$errors->add( 'irz_pages_min', sprintf( 'حداقل صفحات %s است.', number_format_i18n( $card['pages']['min'] ) ) );
				}
				if ( $card['pages']['max'] > 0 && $pages > $card['pages']['max'] ) {
					$errors->add( 'irz_pages_max', sprintf( 'حداکثر صفحات %s است.', number_format_i18n( $card['pages']['max'] ) ) );
				}
				$qty_units = $qty * $pages;
				$notes[]   = sprintf( '%s صفحه', number_format_i18n( $pages ) );
			}
		}

		// ------------------------------------------------- ویژگی‌ها (انتخابی)
		$selected_attributes = is_array( $selection['attributes'] ?? null ) ? $selection['attributes'] : array();
		$unit_adds           = 0.0;
		$factors             = array( 1.0 );

		foreach ( $card['attributes'] as $group_key => $group ) {
			$option_key = isset( $selected_attributes[ $group_key ] ) ? sanitize_key( (string) $selected_attributes[ $group_key ] ) : '';
			if ( '' === $option_key ) {
				$errors->add( 'irz_attr_required', sprintf( 'انتخاب «%s» الزامی است.', $group['label'] ) );
				continue;
			}
			if ( empty( $group['options'][ $option_key ] ) ) {
				$errors->add( 'irz_attr_invalid', sprintf( 'گزینه انتخاب‌شده برای «%s» معتبر نیست.', $group['label'] ) );
				continue;
			}
			$option = $group['options'][ $option_key ];
			if ( $option['price_add'] > 0 ) {
				$unit_adds += $option['price_add'];
				$notes[]    = sprintf( '%s: %s (+%s به ازای واحد)', $group['label'], $option['label'], number_format_i18n( $option['price_add'] ) );
			} else {
				$notes[] = sprintf( '%s: %s', $group['label'], $option['label'] );
			}
			if ( abs( $option['factor'] - 1.0 ) > 1e-9 ) {
				$factors[] = $option['factor'];
			}
		}

		// ------------------------------------------------ قواعد شرطی (ضریب)
		foreach ( $card['rules'] as $rule ) {
			$selected_option = isset( $selected_attributes[ $rule['attr'] ] ) ? sanitize_key( (string) $selected_attributes[ $rule['attr'] ] ) : '';
			if ( $selected_option === $rule['option'] ) {
				$factors[] = $rule['factor'];
				$notes[]   = sprintf( 'ضریب شرطی ×%s اعمال شد.', (string) $rule['factor'] );
			}
		}

		// ------------------------------------------------------------- ابعاد
		$dim_factor = 1.0;
		$area_sqm   = 0.0;
		if ( 'none' !== $card['size']['mode'] ) {
			$size_key = sanitize_key( (string) ( $selection['size_key'] ?? '' ) );
			$width    = max( 0.0, IRZ_Product::num( $selection['width'] ?? 0 ) );
			$height   = max( 0.0, IRZ_Product::num( $selection['height'] ?? 0 ) );

			$fixed_size = null;
			if ( '' !== $size_key ) {
				foreach ( $card['size']['sizes'] as $size ) {
					if ( $size['key'] === $size_key ) {
						$fixed_size = $size;
						break;
					}
				}
				if ( null === $fixed_size ) {
					$errors->add( 'irz_size_invalid', 'سایز انتخاب‌شده معتبر نیست.' );
				}
			}

			if ( $fixed_size ) {
				if ( $fixed_size['price_add'] > 0 ) {
					$unit_adds += $fixed_size['price_add'];
				}
				if ( $fixed_size['factor'] > 0 && abs( $fixed_size['factor'] - 1.0 ) > 1e-9 ) {
					$factors[] = $fixed_size['factor'];
				}
				$notes[] = sprintf( 'سایز: %s', $fixed_size['label'] );
			} elseif ( $width > 0 && $height > 0 && in_array( $card['size']['mode'], array( 'custom', 'both' ), true ) ) {
				$custom = $card['size']['custom'];
				if ( $custom['min_w'] > 0 && $width < $custom['min_w'] ) {
					$errors->add( 'irz_w_min', sprintf( 'حداقل عرض %s سانتی‌متر است.', (string) $custom['min_w'] ) );
				}
				if ( $custom['max_w'] > 0 && $width > $custom['max_w'] ) {
					$errors->add( 'irz_w_max', sprintf( 'حداکثر عرض %s سانتی‌متر است.', (string) $custom['max_w'] ) );
				}
				if ( $custom['min_h'] > 0 && $height < $custom['min_h'] ) {
					$errors->add( 'irz_h_min', sprintf( 'حداقل ارتفاع %s سانتی‌متر است.', (string) $custom['min_h'] ) );
				}
				if ( $custom['max_h'] > 0 && $height > $custom['max_h'] ) {
					$errors->add( 'irz_h_max', sprintf( 'حداکثر ارتفاع %s سانتی‌متر است.', (string) $custom['max_h'] ) );
				}

				$area_sqm   = ( $width * $height ) / 10000.0;
				$dim_factor = max( $area_sqm, $custom['min_sqm'] );
				if ( $dim_factor <= 0 ) {
					$dim_factor = 1.0;
				}
				$notes[] = sprintf(
					'ابعاد سفارشی: %s×%s سانتی‌متر (%s متر مربع)',
					(string) $width,
					(string) $height,
					number_format( $area_sqm, 3 )
				);
			} else {
				$errors->add( 'irz_size_required', 'انتخاب سایز یا وارد کردن ابعاد سفارشی الزامی است.' );
			}
		}

		// ------------------------------------------------------ یک‌رو / دورو
		$double_sided = ! empty( $selection['double_sided'] );
		if ( $double_sided ) {
			if ( ! $card['sides']['enabled'] ) {
				$errors->add( 'irz_sides_invalid', 'چاپ دورو برای این محصول فعال نیست.' );
			} else {
				$factors[] = $card['sides']['double_factor'];
				$notes[]   = sprintf( 'چاپ دورو (ضریب ×%s)', (string) $card['sides']['double_factor'] );
			}
		}

		// ------------------------------------------------ خدمات (اعتبارسنجی)
		$selected_services = array_filter( array_map( 'sanitize_key', (array) ( $selection['services'] ?? array() ) ) );
		foreach ( $selected_services as $service_key ) {
			if ( empty( $card['services'][ $service_key ] ) ) {
				$errors->add( 'irz_service_invalid', sprintf( 'خدمت «%s» برای این محصول معتبر نیست.', $service_key ) );
			}
		}

		if ( $errors->has_errors() ) {
			return $errors;
		}

		// ======================================================== محاسبه مبلغ
		$unit_price += $unit_adds;

		// مبلغ پایه = قیمت واحد × واحدهای تعداد × ضریب ابعاد (متراژ).
		$base_amount = $unit_price * $qty_units * $dim_factor;

		// ضرایب ضربدری.
		$factor_product = array_product( $factors );
		$factor_delta   = $base_amount * ( $factor_product - 1.0 );
		$subtotal       = $base_amount * $factor_product;

		// خدمات تکمیلی.
		$services_total = 0.0;
		$service_lines  = array();
		$service_area   = $qty_units * $dim_factor; // متراژ کل برای خدمات per_sqm.
		foreach ( $selected_services as $service_key ) {
			$service = $card['services'][ $service_key ];
			switch ( $service['type'] ) {
				case 'per_unit':
					$amount = $service['price'] * $qty_units;
					break;
				case 'per_sqm':
					$amount = $service['price'] * $service_area;
					break;
				case 'percent':
					$amount = $subtotal * ( $service['price'] / 100.0 );
					break;
				case 'fixed':
				default:
					$amount = $service['price'];
					break;
			}
			$amount          = (float) round( $amount );
			$services_total += $amount;
			$service_lines[] = array(
				'key'    => 'service_' . $service_key,
				'label'  => $service['label'],
				'amount' => (int) $amount,
			);
		}

		// تخفیف — بهترین قانون مجاز به‌صورت خودکار سمت سرور انتخاب می‌شود.
		$base_for_discount = $subtotal + $services_total;
		$best_discount     = array(
			'amount' => 0.0,
			'label'  => '',
		);
		foreach ( $card['discounts'] as $discount ) {
			if ( $discount['min_qty'] > 0 && $qty < $discount['min_qty'] ) {
				continue;
			}
			$amount = 'percent' === $discount['type']
				? $base_for_discount * ( $discount['value'] / 100.0 )
				: $discount['value'];
			$amount = min( $amount, $base_for_discount );
			if ( $amount > $best_discount['amount'] ) {
				$best_discount = array(
					'amount' => $amount,
					'label'  => $discount['label'],
				);
			}
		}

		// ---------------------------------------------------- رند کردن نهایی
		$globals    = IRZ_Pricing_Rules::get_globals();
		$round_step = max( 1, (int) ( $globals['round_step'] ?? 100 ) );
		$total_raw  = $base_for_discount - $best_discount['amount'];
		$total      = max( 0.0, round( $total_raw / $round_step ) * $round_step );

		// ---------------------------------------------------------- خروجی
		$qty_label = sprintf( '%s %s', number_format_i18n( $qty ), $card['unit_label'] );
		$lines     = array(
			array(
				'key'    => 'base',
				'label'  => 'چاپ پایه (' . $qty_label . ')',
				'amount' => (int) round( $base_amount ),
			),
		);
		if ( abs( $factor_delta ) >= 1 ) {
			$lines[] = array(
				'key'    => 'factors',
				'label'  => 'ضرایب انتخابی',
				'amount' => (int) round( $factor_delta ),
			);
		}
		foreach ( $service_lines as $line ) {
			$lines[] = $line;
		}
		if ( $best_discount['amount'] > 0 ) {
			$lines[] = array(
				'key'    => 'discount',
				'label'  => 'تخفیف — ' . $best_discount['label'],
				'amount' => - (int) round( $best_discount['amount'] ),
			);
		}

		$result = array(
			'ok'               => true,
			'product_id'       => $product_id,
			'product_name'     => $card['name'],
			'currency'         => (string) ( $globals['currency'] ?? 'تومان' ),
			'rules_version'    => IRZ_Pricing_Rules::current_version(),
			'quantity'         => $qty,
			'quantity_units'   => $qty_units,
			'unit'             => $card['unit'],
			'unit_label'       => $card['unit_label'],
			'unit_price'       => (int) round( $unit_price ),
			'area_sqm'         => round( $area_sqm, 4 ),
			'dimension_factor' => round( $dim_factor, 4 ),
			'factor_product'   => round( (float) $factor_product, 4 ),
			'subtotal'         => (int) round( $subtotal ),
			'services_total'   => (int) round( $services_total ),
			'discount'         => (int) round( $best_discount['amount'] ),
			'total'            => (int) round( $total ),
			'lines'            => $lines,
			'notes'            => $notes,
			// هزینه ارسال عمداً در اینجا نیست؛ WooCommerce آن را در فاز ۴ اضافه می‌کند.
		);

		/**
		 * فیلتر نتیجه قیمت — نقطه توسعه برای شرایط خاص (مثلاً ضریب سفارش فوری
		 * در آینده) بدون تغییر موتور.
		 *
		 * @param array $result    نتیجه محاسبه.
		 * @param array $selection انتخاب‌های پاک‌سازی‌شده.
		 * @param array $card      کارت نرخ محصول.
		 */
		return apply_filters( 'irz_pricing_result', $result, $selection, $card );
	}
}
