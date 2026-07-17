<?php
/**
 * ارکستراتور اصلی افزونه — لود و راه‌اندازی ماژول‌ها.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * کلاس اصلی افزونه Iranzamin Core.
 *
 * تمام منطق سیستم (قیمت‌گذاری، سفارش، سازمان، گردش کار، پیامک) در این افزونه
 * نگهداری می‌شود تا با تعویض قالب یا صفحه‌ساز چیزی از بین نرود.
 */
final class IRZ_Plugin {

	/** @var IRZ_Plugin|null */
	private static $instance = null;

	/** @var array<string,object> ماژول‌های راه‌اندازی‌شده */
	private $modules = array();

	/**
	 * کلاس‌های ماژول به ترتیب وابستگی.
	 * ماژول‌های فازهای آینده از همین حالا به‌صورت اسکلت مستند لود می‌شوند.
	 */
	private const MODULES = array(
		'post_types'     => 'IRZ_Post_Types',
		'roles'          => 'IRZ_Roles',
		'organization'   => 'IRZ_Organization',
		'request'        => 'IRZ_Request',
		'product'        => 'IRZ_Product',
		'digits'         => 'IRZ_Digits_Integration',
		'gravity_forms'  => 'IRZ_Gravity_Forms',
		'gravity_flow'   => 'IRZ_Gravity_Flow',
		'pricing_rules'  => 'IRZ_Pricing_Rules',
		'pricing_engine' => 'IRZ_Pricing_Engine',
		'pricing_admin'  => 'IRZ_Pricing_Admin',
		'order_builder'  => 'IRZ_Order_Builder',
		'woocommerce'    => 'IRZ_WooCommerce',
		'shipping'       => 'IRZ_Shipping',
		'sms'            => 'IRZ_SMS_Adapter',
		'rest_api'       => 'IRZ_REST_API',
		'elementor'      => 'IRZ_Elementor',
		'admin'          => 'IRZ_Admin',
	);

	/**
	 * نمونه واحد افزونه.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * راه‌اندازی ماژول‌ها — هر ماژول هوک‌های خودش را در register() ثبت می‌کند.
	 */
	public function boot(): void {
		foreach ( self::MODULES as $key => $class ) {
			if ( ! class_exists( $class ) ) {
				continue;
			}
			$module = new $class();
			if ( method_exists( $module, 'register' ) ) {
				$module->register();
			}
			$this->modules[ $key ] = $module;
		}

		/**
		 * پس از راه‌اندازی کامل هسته اجرا می‌شود.
		 *
		 * @param IRZ_Plugin $plugin نمونه افزونه.
		 */
		do_action( 'irz_core_booted', $this );
	}

	/**
	 * دریافت یک ماژول.
	 *
	 * @param string $key کلید ماژول (مثلاً organization یا sms).
	 * @return object|null
	 */
	public function get( string $key ) {
		return $this->modules[ $key ] ?? null;
	}

	private function __construct() {}
}
