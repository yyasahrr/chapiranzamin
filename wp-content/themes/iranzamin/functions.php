<?php
/**
 * قالب پایه ایران‌زمین — سبک و سازگار با Elementor Pro و WooCommerce.
 *
 * این قالب عمداً مینیمال است: فقط چارچوب نمایش و پشتیبانی‌های لازم را فراهم
 * می‌کند. تمام منطق سیستم در افزونه Iranzamin Core قرار دارد.
 *
 * @package Iranzamin
 */

defined( 'ABSPATH' ) || exit;

define( 'IRANZAMIN_THEME_VERSION', '0.1.0' );

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'iranzamin', get_template_directory() . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 80,
				'width'       => 220,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'align-wide' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'customize-selective-refresh-widgets' );

		// پشتیبانی از ووکامرس و گالری محصول.
		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );

		register_nav_menus(
			array(
				'primary' => 'منوی اصلی',
				'footer'  => 'منوی فوتر',
			)
		);

		$GLOBALS['content_width'] = 1200;
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'iranzamin', get_stylesheet_uri(), array(), IRANZAMIN_THEME_VERSION );
	}
);
