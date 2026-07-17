<?php
/**
 * ثبت Custom Post Typeهای هسته.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * CPTهای سیستم:
 * - irz_organization: سازمان‌های درخواست‌کننده (فیلدها در متا — class-organization).
 * - irz_request: درخواست‌ها/سفارش‌های ویزاردی (وضعیت‌ها در class-request).
 *
 * CPTهای مربوط به قیمت‌گذاری (irz_pricing_rule و …) در فاز ۲ اضافه می‌شوند.
 */
final class IRZ_Post_Types {

	public const ORG     = 'irz_organization';
	public const REQUEST = 'irz_request';
	public const PRODUCT = 'irz_print_product';

	public function register(): void {
		add_action( 'init', array( $this, 'register_types' ) );
	}

	/**
	 * ثبت CPTها (در init و همچنین هنگام فعال‌سازی فراخوانی می‌شود).
	 */
	public function register_types(): void {
		register_post_type(
			self::ORG,
			array(
				'labels'              => array(
					'name'               => 'سازمان‌ها',
					'singular_name'      => 'سازمان',
					'add_new_item'       => 'افزودن سازمان',
					'edit_item'          => 'ویرایش سازمان',
					'all_items'          => 'سازمان‌ها',
					'search_items'       => 'جستجوی سازمان‌ها',
					'not_found'          => 'سازمانی یافت نشد.',
					'not_found_in_trash' => 'سازمانی در زباله‌دان یافت نشد.',
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'iranzamin',
				'supports'            => array( 'title' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'rewrite'             => false,
				'query_var'           => false,
				'show_in_rest'        => false,
			)
		);

		register_post_type(
			self::REQUEST,
			array(
				'labels'              => array(
					'name'               => 'درخواست‌ها',
					'singular_name'      => 'درخواست',
					'add_new_item'       => 'افزودن درخواست',
					'edit_item'          => 'ویرایش درخواست',
					'all_items'          => 'درخواست‌ها',
					'search_items'       => 'جستجوی درخواست‌ها',
					'not_found'          => 'درخواستی یافت نشد.',
					'not_found_in_trash' => 'درخواستی در زباله‌دان یافت نشد.',
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'iranzamin',
				'supports'            => array( 'title', 'author' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'rewrite'             => false,
				'query_var'           => false,
				'show_in_rest'        => false,
			)
		);

		register_post_type(
			self::PRODUCT,
			array(
				'labels'              => array(
					'name'               => 'محصولات چاپی',
					'singular_name'      => 'محصول چاپی',
					'add_new_item'       => 'افزودن محصول چاپی',
					'edit_item'          => 'ویرایش محصول چاپی',
					'all_items'          => 'محصولات چاپی',
					'search_items'       => 'جستجوی محصولات',
					'not_found'          => 'محصولی یافت نشد.',
					'not_found_in_trash' => 'محصولی در زباله‌دان یافت نشد.',
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'iranzamin',
				'supports'            => array( 'title', 'editor', 'thumbnail' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'rewrite'             => false,
				'query_var'           => false,
				'show_in_rest'        => false,
			)
		);
	}
}
