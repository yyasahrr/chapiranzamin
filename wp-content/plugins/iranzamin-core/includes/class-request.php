<?php
/**
 * مدل «درخواست» — سفارش ویزاردی/درخواست چاپ، پیش و پس از ساخت سفارش ووکامرس.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * فاز ۱: ثبت CPT و وضعیت‌های درخواست.
 * فاز ۳: اتصال به ویزارد، آپلود فایل و ساخت سفارش WooCommerce.
 * فاز ۵: گردش کار و تغییر وضعیت‌ها (جدا از وضعیت‌های سفارش ووکامرس).
 */
final class IRZ_Request {

	// وضعیت‌های درخواست — جدا از وضعیت‌های سفارش ووکامرس (wc-irz-*) در فاز ۵.
	public const STATUS_NEW      = 'irz-new';
	public const STATUS_REVIEW   = 'irz-review';
	public const STATUS_APPROVED = 'irz-approved';
	public const STATUS_REJECTED = 'irz-rejected';

	public const META_ORG_ID      = '_irz_org_id';
	public const META_ORDER_ID    = '_irz_order_id';
	public const META_PAYLOAD     = '_irz_payload';
	public const META_PRODUCT_KEY = '_irz_product_key';

	public function register(): void {
		add_action( 'init', array( $this, 'register_statuses' ) );
	}

	/**
	 * وضعیت‌های درخواست.
	 */
	public static function statuses(): array {
		return array(
			self::STATUS_NEW      => 'ثبت‌شده',
			self::STATUS_REVIEW   => 'در حال بررسی',
			self::STATUS_APPROVED => 'تأییدشده',
			self::STATUS_REJECTED => 'ردشده',
		);
	}

	/**
	 * ثبت وضعیت‌های سفارشی درخواست.
	 */
	public function register_statuses(): void {
		foreach ( self::statuses() as $status => $label ) {
			register_post_status(
				$status,
				array(
					'label'                     => $label,
					'public'                    => false,
					'internal'                  => true,
					'exclude_from_search'       => true,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					/* translators: %s: تعداد */
					'label_count'               => _n_noop( $label . ' <span class="count">(%s)</span>', $label . ' <span class="count">(%s)</span>', 'iranzamin-core' ),
				)
			);
		}
	}

	/**
	 * ساخت درخواست جدید.
	 *
	 * @param array $args {
	 *     @type int    $user_id     شناسه کاربر ثبت‌کننده (الزامی).
	 *     @type int    $org_id      شناسه سازمان مرتبط.
	 *     @type string $title       عنوان درخواست (خالی = تولید خودکار).
	 *     @type string $product_key کلید محصول/خدمت.
	 *     @type array  $payload     مشخصات انتخاب‌شده در ویزارد.
	 * }
	 * @return int|WP_Error
	 */
	public static function create( array $args ) {
		$user_id = absint( $args['user_id'] ?? 0 );
		if ( ! $user_id ) {
			return new WP_Error( 'irz_request_no_user', 'برای ثبت درخواست باید وارد حساب خود شوید.' );
		}

		$title = isset( $args['title'] ) ? sanitize_text_field( (string) $args['title'] ) : '';
		if ( '' === $title ) {
			// فاز ۳: شماره‌گذاری ترتیبی اتمیک — فعلاً شناسه یکتای موقت.
			$title = IRZ_Utils::setting( 'request_prefix', 'IRZ-' ) . wp_generate_password( 6, false, false );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => IRZ_Post_Types::REQUEST,
				'post_status' => self::STATUS_NEW,
				'post_title'  => $title,
				'post_author' => $user_id,
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		update_post_meta( $post_id, self::META_ORG_ID, absint( $args['org_id'] ?? 0 ) );
		if ( isset( $args['payload'] ) && is_array( $args['payload'] ) ) {
			update_post_meta( $post_id, self::META_PAYLOAD, $args['payload'] );
		}
		if ( ! empty( $args['product_key'] ) ) {
			update_post_meta( $post_id, self::META_PRODUCT_KEY, sanitize_key( (string) $args['product_key'] ) );
		}

		/**
		 * پس از ساخت درخواست جدید.
		 *
		 * @param int   $post_id شناسه درخواست.
		 * @param array $args    آرگومان‌های ورودی.
		 */
		do_action( 'irz_request_created', $post_id, $args );

		return $post_id;
	}

	/**
	 * درخواست‌های یک کاربر (برای REST و پنل کاربر).
	 *
	 * @return WP_Post[]
	 */
	public static function get_user_requests( int $user_id, int $limit = 20 ): array {
		return get_posts(
			array(
				'post_type'      => IRZ_Post_Types::REQUEST,
				'author'         => $user_id,
				'posts_per_page' => min( $limit, 100 ),
				'post_status'    => array_keys( self::statuses() ),
			)
		);
	}
}
