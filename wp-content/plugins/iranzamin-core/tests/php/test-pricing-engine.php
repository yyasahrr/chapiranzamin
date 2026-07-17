<?php
/**
 * تست‌های موتور قیمت‌گذاری — اجرا در محیط تست وردپرس (WP PHPUnit suite).
 *
 * راه‌اندازی (روی لوکال/استیجینگ با PHP):
 *   1) نصب وردپرس + WP test suite (WP_TESTS_DIR)
 *   2) فعال‌سازی افزونه Iranzamin Core
 *   3) اجرا: phpunit --bootstrap tests/php/bootstrap.php tests/php/
 *
 * این تست‌ها همچنین «قرارداد رفتاری» موتور را مستند می‌کنند.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * @group pricing
 */
class IRZ_Pricing_Engine_Test extends WP_UnitTestCase {

	/** @var IRZ_Pricing_Engine */
	private $engine;

	/** @var int شناسه محصول تستی */
	private $product_id;

	public function set_up() {
		parent::set_up();
		$this->engine = new IRZ_Pricing_Engine();

		$this->product_id = self::factory()->post->create(
			array(
				'post_type'   => IRZ_Post_Types::PRODUCT,
				'post_status' => 'publish',
				'post_title'  => 'محصول تست',
			)
		);

		update_post_meta( $this->product_id, IRZ_Product::META_UNIT, 'item' );
		update_post_meta( $this->product_id, IRZ_Product::META_BASE_PRICE, 400 );
		update_post_meta( $this->product_id, IRZ_Product::META_MIN_QTY, 1000 );
		update_post_meta( $this->product_id, IRZ_Product::META_MAX_QTY, 0 );
		update_post_meta( $this->product_id, IRZ_Product::META_QTY_STEP, 500 );
		update_post_meta(
			$this->product_id,
			IRZ_Product::META_TIERS,
			array(
				array( 'qty' => 1000, 'price' => 350 ),
				array( 'qty' => 2000, 'price' => 300 ),
			)
		);
		update_post_meta( $this->product_id, IRZ_Product::META_SIDES, array( 'enabled' => 1, 'double_factor' => 2 ) );
		update_post_meta( $this->product_id, IRZ_Product::META_ATTR_GROUPS, array( 'paper' ) );
		update_post_meta( $this->product_id, IRZ_Product::META_SERVICES, array( 'lamination_matte' ) );
		update_post_meta(
			$this->product_id,
			IRZ_Product::META_DISCOUNTS,
			array(
				array( 'label' => 'تیراژ بالا', 'type' => 'percent', 'value' => 10, 'min_qty' => 5000 ),
			)
		);

		// گام رند ۱ تا اعداد دقیق قابل ادعا باشند.
		$library                  = IRZ_Pricing_Rules::default_library();
		$library['globals']['round_step'] = 1;
		$library['services']['lamination_matte']['price'] = 50; // به ازای هر واحد
		$library['attribute_groups']['paper']['options']['glossy']['price_add'] = 100;
		update_option( 'irz_pricing_library', $library );
	}

	private function selection( array $overrides = array() ): array {
		return array_merge(
			array(
				'product_id' => $this->product_id,
				'quantity'   => 1000,
				'attributes' => array( 'paper' => 'glossy' ),
			),
			$overrides
		);
	}

	public function test_tier_pricing_and_attribute_add() {
		$result = $this->engine->calculate( $this->selection() );

		$this->assertNotWPError( $result );
		// پله ۱۰۰۰ → ۳۵۰ + افزایه گلاسه ۱۰۰ = ۴۵۰ × ۱۰۰۰ = ۴۵۰٬۰۰۰
		$this->assertSame( 450, $result['unit_price'] );
		$this->assertSame( 450000, $result['total'] );
		$this->assertSame( IRZ_Pricing_Rules::current_version(), $result['rules_version'] );
	}

	public function test_higher_tier_applies() {
		$result = $this->engine->calculate( $this->selection( array( 'quantity' => 2000 ) ) );
		$this->assertNotWPError( $result );
		// پله ۲۰۰۰ → ۳۰۰ + ۱۰۰ = ۴۰۰ × ۲۰۰۰ = ۸۰۰٬۰۰۰
		$this->assertSame( 400, $result['unit_price'] );
		$this->assertSame( 800000, $result['total'] );
	}

	public function test_quantity_step_validation() {
		$result = $this->engine->calculate( $this->selection( array( 'quantity' => 1200 ) ) );
		$this->assertWPError( $result );
		$this->assertContains( 'irz_qty_step', $result->get_error_codes() );
	}

	public function test_double_sided_factor() {
		$result = $this->engine->calculate( $this->selection( array( 'double_sided' => true ) ) );
		$this->assertNotWPError( $result );
		// (۳۵۰+۱۰۰) × ۱۰۰۰ × ۲ = ۹۰۰٬۰۰۰
		$this->assertSame( 900000, $result['total'] );
	}

	public function test_per_unit_service() {
		$result = $this->engine->calculate( $this->selection( array( 'services' => array( 'lamination_matte' ) ) ) );
		$this->assertNotWPError( $result );
		// چاپ ۴۵۰٬۰۰۰ + سلفون ۵۰×۱۰۰۰ = ۵۰۰٬۰۰۰
		$this->assertSame( 50000, $result['services_total'] );
		$this->assertSame( 500000, $result['total'] );
		foreach ( $result['lines'] as $line ) {
			if ( 'service_lamination_matte' === $line['key'] ) {
				$this->assertSame( 50000, $line['amount'] );
			}
		}
	}

	public function test_best_discount_applies_above_min_qty() {
		$result = $this->engine->calculate( $this->selection( array( 'quantity' => 5000 ) ) );
		$this->assertNotWPError( $result );
		// پله ۲۰۰۰ (بالاترِ ≤۵۰۰۰) → (۳۰۰+۱۰۰) × ۵۰۰۰ = ۲٬۰۰۰٬۰۰۰ − ۱۰٪ = ۱٬۸۰۰٬۰۰۰
		$this->assertSame( 200000, $result['discount'] );
		$this->assertSame( 1800000, $result['total'] );
	}

	public function test_invalid_service_rejected() {
		$result = $this->engine->calculate( $this->selection( array( 'services' => array( 'fake_service' ) ) ) );
		$this->assertWPError( $result );
		$this->assertContains( 'irz_service_invalid', $result->get_error_codes() );
	}

	public function test_missing_required_attribute_rejected() {
		$result = $this->engine->calculate( $this->selection( array( 'attributes' => array() ) ) );
		$this->assertWPError( $result );
		$this->assertContains( 'irz_attr_required', $result->get_error_codes() );
	}

	public function test_custom_area_pricing() {
		// محصول متری: نرخ هر متر مربع ۱۵۰٬۰۰۰؛ ابعاد ۲۰۰×۱۰۰ سانتی‌متر = ۲ متر مربع.
		$banner = self::factory()->post->create(
			array(
				'post_type'   => IRZ_Post_Types::PRODUCT,
				'post_status' => 'publish',
				'post_title'  => 'بنر تست',
			)
		);
		update_post_meta( $banner, IRZ_Product::META_UNIT, 'sqm' );
		update_post_meta( $banner, IRZ_Product::META_BASE_PRICE, 150000 );
		update_post_meta( $banner, IRZ_Product::META_MIN_QTY, 1 );
		update_post_meta(
			$banner,
			IRZ_Product::META_SIZE,
			array(
				'mode'   => 'custom',
				'sizes'  => array(),
				'custom' => array( 'min_w' => 50, 'max_w' => 500, 'min_h' => 50, 'max_h' => 2000, 'min_sqm' => 1 ),
			)
		);

		$result = $this->engine->calculate(
			array(
				'product_id' => $banner,
				'quantity'   => 2,
				'width'      => 200,
				'height'     => 100,
			)
		);

		$this->assertNotWPError( $result );
		// ۱۵۰٬۰۰۰ × ۲ عدد × ۲ متر مربع = ۶۰۰٬۰۰۰
		$this->assertSame( 600000, $result['total'] );
		$this->assertSame( 2.0, $result['area_sqm'] );
	}
}
