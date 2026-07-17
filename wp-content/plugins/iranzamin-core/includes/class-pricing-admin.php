<?php
/**
 * پیشخوان قیمت‌گذاری — کارت نرخ محصول، ثبت کتابخانه نرخ‌ها، محصولات نمونه.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * - متاباکس «کارت نرخ محصول» روی CPT محصول چاپی (واحد، قیمت پایه، پله‌های تعداد،
 *   ابعاد/متراژ، صفحات، یک‌رو/دورو، ویژگی‌ها، خدمات، تخفیف‌ها، قواعد شرطی)
 * - ثبت گزینه کتابخانه نرخ‌ها (تب «قیمت‌گذاری و نرخ‌ها» در تنظیمات هسته)
 * - ستون‌های لیست محصولات
 * - ساخت محصولات نمونه برای تست سریع (admin-post با nonce + capability)
 */
final class IRZ_Pricing_Admin {

	public function register(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'add_meta_boxes', array( $this, 'metaboxes' ) );
		add_action( 'save_post_' . IRZ_Post_Types::PRODUCT, array( $this, 'save_product' ) );
		add_filter( 'manage_' . IRZ_Post_Types::PRODUCT . '_posts_columns', array( $this, 'product_columns' ) );
		add_action( 'manage_' . IRZ_Post_Types::PRODUCT . '_posts_custom_column', array( $this, 'product_column_content' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_irz_seed_demo_products', array( $this, 'seed_demo_products' ) );
		add_action( 'admin_notices', array( $this, 'seed_notice' ) );
	}

	// -------------------------------------------------------------- تنظیمات

	/**
	 * ثبت گزینه کتابخانه نرخ‌ها (فرم تب قیمت‌گذاری در تنظیمات هسته).
	 */
	public function register_settings(): void {
		register_setting(
			'irz_pricing',
			'irz_pricing_library',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'IRZ_Pricing_Rules', 'sanitize_library' ),
				'default'           => IRZ_Pricing_Rules::default_library(),
			)
		);
	}

	// --------------------------------------------- متاباکس کارت نرخ محصول

	public function metaboxes(): void {
		add_meta_box(
			'irz-product-rates',
			'کارت نرخ محصول',
			array( $this, 'render_rates_metabox' ),
			IRZ_Post_Types::PRODUCT,
			'normal',
			'high'
		);
	}

	/**
	 * رندر متاباکس کارت نرخ.
	 *
	 * @param WP_Post $post محصول.
	 */
	public function render_rates_metabox( WP_Post $post ): void {
		wp_nonce_field( 'irz_product_rates_save', 'irz_product_rates_nonce' );

		$P = array(
			'unit'              => (string) get_post_meta( $post->ID, IRZ_Product::META_UNIT, true ) ?: 'item',
			'base_price'        => get_post_meta( $post->ID, IRZ_Product::META_BASE_PRICE, true ),
			'min_qty'           => get_post_meta( $post->ID, IRZ_Product::META_MIN_QTY, true ) ?: 1,
			'max_qty'           => get_post_meta( $post->ID, IRZ_Product::META_MAX_QTY, true ),
			'qty_step'          => get_post_meta( $post->ID, IRZ_Product::META_QTY_STEP, true ) ?: 1,
			'tiers'             => (array) get_post_meta( $post->ID, IRZ_Product::META_TIERS, true ),
			'pages'             => wp_parse_args( (array) get_post_meta( $post->ID, IRZ_Product::META_PAGES, true ), array( 'enabled' => 0, 'min' => 1, 'max' => 0 ) ),
			'sides'             => wp_parse_args( (array) get_post_meta( $post->ID, IRZ_Product::META_SIDES, true ), array( 'enabled' => 0, 'double_factor' => 1.8 ) ),
			'size'              => wp_parse_args( (array) get_post_meta( $post->ID, IRZ_Product::META_SIZE, true ), array( 'mode' => 'none', 'sizes' => array(), 'custom' => array() ) ),
			'attr_groups'       => (array) get_post_meta( $post->ID, IRZ_Product::META_ATTR_GROUPS, true ),
			'attr_overrides'    => (array) get_post_meta( $post->ID, IRZ_Product::META_ATTR_OVERRIDES, true ),
			'services'          => (array) get_post_meta( $post->ID, IRZ_Product::META_SERVICES, true ),
			'service_overrides' => (array) get_post_meta( $post->ID, IRZ_Product::META_SERVICE_OVERRIDES, true ),
			'discounts'         => (array) get_post_meta( $post->ID, IRZ_Product::META_DISCOUNTS, true ),
			'rules'             => (array) get_post_meta( $post->ID, IRZ_Product::META_RULES, true ),
		);

		$library        = IRZ_Pricing_Rules::get_library();
		$units          = IRZ_Product::units();
		$size_modes     = IRZ_Product::size_modes();
		$service_types  = IRZ_Product::service_types();
		$discount_types = IRZ_Product::discount_types();

		include IRZ_PLUGIN_PATH . 'admin/views/metabox-product-rates.php';
	}

	/**
	 * ذخیره کارت نرخ محصول — با nonce، capability و sanitize کامل.
	 * در صورت تغییر واقعی نرخ‌ها، نسخه قوانین bump می‌شود.
	 */
	public function save_product( int $post_id ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['irz_product_rates_nonce'] )
			|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['irz_product_rates_nonce'] ) ), 'irz_product_rates_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'irz_manage_pricing' ) ) {
			return;
		}
		if ( empty( $_POST['irz_product'] ) || ! is_array( $_POST['irz_product'] ) ) {
			return;
		}
		$in = wp_unslash( $_POST['irz_product'] );
		if ( ! is_array( $in ) ) {
			return;
		}

		$library = IRZ_Pricing_Rules::get_library();

		// واحد و قیمت پایه و محدودیت تعداد.
		$unit = sanitize_key( (string) ( $in['unit'] ?? 'item' ) );
		if ( ! isset( IRZ_Product::units()[ $unit ] ) ) {
			$unit = 'item';
		}
		update_post_meta( $post_id, IRZ_Product::META_UNIT, $unit );
		update_post_meta( $post_id, IRZ_Product::META_BASE_PRICE, IRZ_Product::num( $in['base_price'] ?? 0 ) );
		update_post_meta( $post_id, IRZ_Product::META_MIN_QTY, max( 1, absint( $in['min_qty'] ?? 1 ) ) );
		update_post_meta( $post_id, IRZ_Product::META_MAX_QTY, max( 0, absint( $in['max_qty'] ?? 0 ) ) );
		update_post_meta( $post_id, IRZ_Product::META_QTY_STEP, max( 1, absint( $in['qty_step'] ?? 1 ) ) );

		// نرخ پلکانی تعداد (آرایه‌های موازی qty[] / price[]).
		$tiers     = array();
		$tier_qtys = array_map( 'absint', (array) ( $in['tiers']['qty'] ?? array() ) );
		$tier_prices = (array) ( $in['tiers']['price'] ?? array() );
		foreach ( $tier_qtys as $i => $tier_qty ) {
			$tier_price = IRZ_Product::num( $tier_prices[ $i ] ?? 0 );
			if ( $tier_qty > 0 && $tier_price > 0 ) {
				$tiers[] = array( 'qty' => $tier_qty, 'price' => $tier_price );
			}
		}
		update_post_meta( $post_id, IRZ_Product::META_TIERS, $tiers );

		// صفحات.
		update_post_meta(
			$post_id,
			IRZ_Product::META_PAGES,
			array(
				'enabled' => ! empty( $in['pages_enabled'] ) ? 1 : 0,
				'min'     => max( 1, absint( $in['pages_min'] ?? 1 ) ),
				'max'     => max( 0, absint( $in['pages_max'] ?? 0 ) ),
			)
		);

		// یک‌رو / دورو.
		update_post_meta(
			$post_id,
			IRZ_Product::META_SIDES,
			array(
				'enabled'       => ! empty( $in['sides_enabled'] ) ? 1 : 0,
				'double_factor' => max( 1.0, IRZ_Product::num( $in['double_factor'] ?? 1.8, 1.8 ) ),
			)
		);

		// ابعاد.
		$size_mode = sanitize_key( (string) ( $in['size_mode'] ?? 'none' ) );
		if ( ! isset( IRZ_Product::size_modes()[ $size_mode ] ) ) {
			$size_mode = 'none';
		}
		$sizes       = array();
		$size_keys   = array_map( 'sanitize_key', (array) ( $in['sizes']['key'] ?? array() ) );
		$size_labels = (array) ( $in['sizes']['label'] ?? array() );
		$size_ws     = (array) ( $in['sizes']['width'] ?? array() );
		$size_hs     = (array) ( $in['sizes']['height'] ?? array() );
		$size_fs     = (array) ( $in['sizes']['factor'] ?? array() );
		$size_ps     = (array) ( $in['sizes']['price_add'] ?? array() );
		foreach ( $size_labels as $i => $label ) {
			$label = sanitize_text_field( (string) $label );
			if ( '' === $label ) {
				continue;
			}
			$sizes[] = array(
				'key'       => '' !== ( $size_keys[ $i ] ?? '' ) ? $size_keys[ $i ] : 'size_' . ( (int) $i + 1 ),
				'label'     => $label,
				'width'     => IRZ_Product::num( $size_ws[ $i ] ?? 0 ),
				'height'    => IRZ_Product::num( $size_hs[ $i ] ?? 0 ),
				'factor'    => IRZ_Product::num( $size_fs[ $i ] ?? 1, 1 ),
				'price_add' => IRZ_Product::num( $size_ps[ $i ] ?? 0 ),
			);
		}
		update_post_meta(
			$post_id,
			IRZ_Product::META_SIZE,
			array(
				'mode'   => $size_mode,
				'sizes'  => $sizes,
				'custom' => array(
					'min_w'   => IRZ_Product::num( $in['custom_min_w'] ?? 0 ),
					'max_w'   => IRZ_Product::num( $in['custom_max_w'] ?? 0 ),
					'min_h'   => IRZ_Product::num( $in['custom_min_h'] ?? 0 ),
					'max_h'   => IRZ_Product::num( $in['custom_max_h'] ?? 0 ),
					'min_sqm' => IRZ_Product::num( $in['custom_min_sqm'] ?? 0 ),
				),
			)
		);

		// گروه‌های ویژگی فعال — فقط گروه‌های موجود در کتابخانه.
		$valid_groups = array_keys( (array) $library['attribute_groups'] );
		$attr_groups  = array_values(
			array_intersect(
				array_map( 'sanitize_key', (array) ( $in['attr_groups'] ?? array() ) ),
				$valid_groups
			)
		);
		update_post_meta( $post_id, IRZ_Product::META_ATTR_GROUPS, $attr_groups );

		// overrideهای ویژگی — فقط مقادیر غیرخالی نگه داشته می‌شوند (خالی = ارث از کتابخانه).
		$attr_overrides = array();
		foreach ( (array) ( $in['attr_overrides'] ?? array() ) as $group_key => $options ) {
			$group_key = sanitize_key( (string) $group_key );
			if ( ! in_array( $group_key, $attr_groups, true ) || ! is_array( $options ) ) {
				continue;
			}
			foreach ( $options as $option_key => $fields ) {
				$option_key = sanitize_key( (string) $option_key );
				if ( ! isset( $library['attribute_groups'][ $group_key ]['options'][ $option_key ] ) || ! is_array( $fields ) ) {
					continue;
				}
				$entry = array();
				if ( isset( $fields['price_add'] ) && '' !== trim( (string) $fields['price_add'] ) ) {
					$entry['price_add'] = IRZ_Product::num( $fields['price_add'] );
				}
				if ( isset( $fields['factor'] ) && '' !== trim( (string) $fields['factor'] ) ) {
					$entry['factor'] = IRZ_Product::num( $fields['factor'], 1 );
				}
				if ( ! empty( $entry ) ) {
					$attr_overrides[ $group_key ][ $option_key ] = $entry;
				}
			}
		}
		update_post_meta( $post_id, IRZ_Product::META_ATTR_OVERRIDES, $attr_overrides );

		// خدمات فعال + overrideها.
		$valid_services   = array_keys( (array) $library['services'] );
		$services_enabled = array_values(
			array_intersect(
				array_map( 'sanitize_key', (array) ( $in['services'] ?? array() ) ),
				$valid_services
			)
		);
		update_post_meta( $post_id, IRZ_Product::META_SERVICES, $services_enabled );

		$service_overrides = array();
		$valid_types       = array_keys( IRZ_Product::service_types() );
		foreach ( (array) ( $in['service_overrides'] ?? array() ) as $service_key => $fields ) {
			$service_key = sanitize_key( (string) $service_key );
			if ( ! in_array( $service_key, $services_enabled, true ) || ! is_array( $fields ) ) {
				continue;
			}
			$entry = array();
			if ( isset( $fields['price'] ) && '' !== trim( (string) $fields['price'] ) ) {
				$entry['price'] = IRZ_Product::num( $fields['price'] );
			}
			if ( ! empty( $fields['type'] ) && in_array( sanitize_key( (string) $fields['type'] ), $valid_types, true ) ) {
				$entry['type'] = sanitize_key( (string) $fields['type'] );
			}
			if ( ! empty( $entry ) ) {
				$service_overrides[ $service_key ] = $entry;
			}
		}
		update_post_meta( $post_id, IRZ_Product::META_SERVICE_OVERRIDES, $service_overrides );

		// تخفیف‌ها (آرایه‌های موازی).
		$discounts    = array();
		$d_labels     = (array) ( $in['discounts']['label'] ?? array() );
		$d_types      = (array) ( $in['discounts']['type'] ?? array() );
		$d_values     = (array) ( $in['discounts']['value'] ?? array() );
		$d_min_qtys   = (array) ( $in['discounts']['min_qty'] ?? array() );
		$valid_dtypes = array_keys( IRZ_Product::discount_types() );
		foreach ( $d_labels as $i => $label ) {
			$label = sanitize_text_field( (string) $label );
			$value = IRZ_Product::num( $d_values[ $i ] ?? 0 );
			if ( '' === $label || $value <= 0 ) {
				continue;
			}
			$type = sanitize_key( (string) ( $d_types[ $i ] ?? 'percent' ) );
			if ( ! in_array( $type, $valid_dtypes, true ) ) {
				$type = 'percent';
			}
			$discounts[] = array(
				'label'   => $label,
				'type'    => $type,
				'value'   => $value,
				'min_qty' => absint( $d_min_qtys[ $i ] ?? 0 ),
			);
		}
		update_post_meta( $post_id, IRZ_Product::META_DISCOUNTS, $discounts );

		// قواعد شرطی: pair «group:option» + factor.
		$rules       = array();
		$rule_pairs  = (array) ( $in['rules']['pair'] ?? array() );
		$rule_factors = (array) ( $in['rules']['factor'] ?? array() );
		foreach ( $rule_pairs as $i => $pair ) {
			$pair = sanitize_text_field( (string) $pair );
			if ( false === strpos( $pair, ':' ) ) {
				continue;
			}
			list( $rule_attr, $rule_option ) = array_map( 'sanitize_key', explode( ':', $pair, 2 ) );
			$rule_factor = IRZ_Product::num( $rule_factors[ $i ] ?? 1, 1 );
			if ( '' !== $rule_attr && '' !== $rule_option && $rule_factor > 0 && 1.0 !== $rule_factor ) {
				$rules[] = array(
					'attr'   => $rule_attr,
					'option' => $rule_option,
					'factor' => $rule_factor,
				);
			}
		}
		update_post_meta( $post_id, IRZ_Product::META_RULES, $rules );

		// هش کارت نرخ — اگر نرخ‌ها تغییر کرده‌اند، نسخه قوانین bump می‌شود.
		$new_hash = md5( wp_json_encode( array( $in, $library ) ) );
		$old_hash = (string) get_post_meta( $post_id, IRZ_Product::META_CARD_HASH, true );
		if ( $new_hash !== $old_hash ) {
			update_post_meta( $post_id, IRZ_Product::META_CARD_HASH, $new_hash );
			IRZ_Pricing_Rules::bump_version();
		}
	}

	// ------------------------------------------------- ستون‌های لیست محصولات

	public function product_columns( array $columns ): array {
		$date = $columns['date'] ?? null;
		unset( $columns['date'] );

		$columns['irz_base_price'] = 'قیمت پایه';
		$columns['irz_unit']       = 'واحد';
		$columns['irz_min_qty']    = 'حداقل تعداد';
		$columns['irz_tiers']      = 'پله‌های نرخ';

		if ( null !== $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	public function product_column_content( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'irz_base_price':
				$price = IRZ_Product::num( get_post_meta( $post_id, IRZ_Product::META_BASE_PRICE, true ) );
				echo esc_html( $price > 0 ? number_format_i18n( $price ) : '—' );
				break;
			case 'irz_unit':
				$unit = (string) get_post_meta( $post_id, IRZ_Product::META_UNIT, true );
				echo esc_html( IRZ_Product::units()[ $unit ] ?? $unit );
				break;
			case 'irz_min_qty':
				echo esc_html( number_format_i18n( max( 1, absint( get_post_meta( $post_id, IRZ_Product::META_MIN_QTY, true ) ) ) ) );
				break;
			case 'irz_tiers':
				echo esc_html( (string) count( (array) get_post_meta( $post_id, IRZ_Product::META_TIERS, true ) ) );
				break;
		}
	}

	// -------------------------------------------------------- JS/CSS پیشخوان

	/**
	 * لود اسکریپت تکرارشونده‌ها فقط در صفحات مربوط.
	 *
	 * @param string $hook هوک صفحه پیشخوان.
	 */
	public function enqueue( string $hook ): void {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		$is_product_screen = IRZ_Post_Types::PRODUCT === (string) $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true );
		$is_pricing_tab    = 'toplevel_page_iranzamin' === (string) $screen->id
			&& isset( $_GET['tab'] )
			&& 'pricing' === sanitize_key( wp_unslash( $_GET['tab'] ) );

		if ( ! $is_product_screen && ! $is_pricing_tab ) {
			return;
		}

		wp_enqueue_script(
			'irz-admin-rates',
			IRZ_PLUGIN_URL . 'assets/admin/rates.js',
			array(),
			IRZ_VERSION,
			true
		);
	}

	// ----------------------------------------------------- محصولات نمونه

	/**
	 * تعریف محصولات نمونه برای تست سریع موتور قیمت‌گذاری.
	 * قیمت‌ها کاملاً فرضی‌اند و باید با نرخ مصوب واقعی جایگزین شوند.
	 */
	public static function demo_definitions(): array {
		return array(
			array(
				'title' => '[نمونه] کارت ویزیت',
				'meta'  => array(
					IRZ_Product::META_UNIT       => 'item',
					IRZ_Product::META_BASE_PRICE => 400,
					IRZ_Product::META_MIN_QTY    => 1000,
					IRZ_Product::META_MAX_QTY    => 0,
					IRZ_Product::META_QTY_STEP   => 500,
					IRZ_Product::META_TIERS      => array(
						array( 'qty' => 1000, 'price' => 350 ),
						array( 'qty' => 2000, 'price' => 300 ),
						array( 'qty' => 5000, 'price' => 250 ),
					),
					IRZ_Product::META_PAGES      => array( 'enabled' => 0, 'min' => 1, 'max' => 0 ),
					IRZ_Product::META_SIDES      => array( 'enabled' => 1, 'double_factor' => 1.8 ),
					IRZ_Product::META_SIZE       => array(
						'mode'   => 'fixed',
						'sizes'  => array(
							array( 'key' => 'standard', 'label' => 'استاندارد ۹×۵٫۵ سانتی‌متر', 'width' => 9, 'height' => 5.5, 'factor' => 1, 'price_add' => 0 ),
						),
						'custom' => array(),
					),
					IRZ_Product::META_ATTR_GROUPS => array( 'paper', 'grammage' ),
					IRZ_Product::META_SERVICES    => array( 'lamination_matte', 'lamination_gloss', 'uv_spot' ),
					IRZ_Product::META_DISCOUNTS   => array(
						array( 'label' => 'تخفیف تیراژ بالا', 'type' => 'percent', 'value' => 5, 'min_qty' => 5000 ),
					),
					IRZ_Product::META_RULES       => array(),
				),
			),
			array(
				'title' => '[نمونه] تراکت',
				'meta'  => array(
					IRZ_Product::META_UNIT        => 'item',
					IRZ_Product::META_BASE_PRICE  => 900,
					IRZ_Product::META_MIN_QTY     => 1000,
					IRZ_Product::META_QTY_STEP    => 500,
					IRZ_Product::META_TIERS       => array(
						array( 'qty' => 1000, 'price' => 900 ),
						array( 'qty' => 5000, 'price' => 700 ),
					),
					IRZ_Product::META_SIDES       => array( 'enabled' => 1, 'double_factor' => 1.7 ),
					IRZ_Product::META_SIZE        => array(
						'mode'   => 'fixed',
						'sizes'  => array(
							array( 'key' => 'a5', 'label' => 'A5', 'width' => 14.8, 'height' => 21, 'factor' => 1, 'price_add' => 0 ),
							array( 'key' => 'a4', 'label' => 'A4', 'width' => 21, 'height' => 29.7, 'factor' => 2, 'price_add' => 0 ),
						),
						'custom' => array(),
					),
					IRZ_Product::META_ATTR_GROUPS => array( 'paper', 'grammage', 'colors' ),
					IRZ_Product::META_SERVICES    => array( 'cutting' ),
					IRZ_Product::META_DISCOUNTS   => array(),
					IRZ_Product::META_RULES       => array(),
				),
			),
			array(
				'title' => '[نمونه] بنر فلکس',
				'meta'  => array(
					IRZ_Product::META_UNIT        => 'sqm',
					IRZ_Product::META_BASE_PRICE  => 150000,
					IRZ_Product::META_MIN_QTY     => 1,
					IRZ_Product::META_QTY_STEP    => 1,
					IRZ_Product::META_SIZE        => array(
						'mode'   => 'custom',
						'sizes'  => array(),
						'custom' => array(
							'min_w'   => 50,
							'max_w'   => 500,
							'min_h'   => 50,
							'max_h'   => 2000,
							'min_sqm' => 1,
						),
					),
					IRZ_Product::META_ATTR_GROUPS => array( 'print_type' ),
					IRZ_Product::META_SERVICES    => array( 'punch', 'laminate' ),
					IRZ_Product::META_DISCOUNTS   => array(),
					IRZ_Product::META_RULES       => array(),
				),
			),
		);
	}

	/**
	 * اکشن admin-post: ساخت محصولات نمونه — nonce + capability.
	 */
	public function seed_demo_products(): void {
		if ( ! current_user_can( 'irz_manage_pricing' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'iranzamin-core' ) );
		}
		check_admin_referer( 'irz_seed_demo' );

		$created = 0;
		foreach ( self::demo_definitions() as $definition ) {
			$exists = get_page_by_title( $definition['title'], OBJECT, IRZ_Post_Types::PRODUCT );
			if ( $exists ) {
				continue;
			}
			$post_id = wp_insert_post(
				array(
					'post_type'   => IRZ_Post_Types::PRODUCT,
					'post_status' => 'publish',
					'post_title'  => $definition['title'],
				),
				true
			);
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				continue;
			}
			foreach ( $definition['meta'] as $meta_key => $meta_value ) {
				update_post_meta( $post_id, $meta_key, $meta_value );
			}
			$created++;
		}

		if ( $created > 0 ) {
			IRZ_Pricing_Rules::bump_version();
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'        => 'iranzamin',
					'tab'         => 'pricing',
					'irz_seeded'  => $created,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * اعلان نتیجه ساخت محصولات نمونه.
	 */
	public function seed_notice(): void {
		if ( ! isset( $_GET['irz_seeded'] ) || ! current_user_can( 'irz_manage_pricing' ) ) {
			return;
		}
		$created = absint( $_GET['irz_seeded'] );
		echo '<div class="notice notice-success is-dismissible"><p>';
		echo esc_html( sprintf( '%d محصول نمونه ساخته شد. قیمت‌های آن‌ها فرضی است و باید با نرخ مصوب واقعی جایگزین شود.', $created ) );
		echo '</p></div>';
	}
}
