<?php
/**
 * پیشخوان وردپرس — منو، تنظیمات، ستون‌ها و متاباکس‌های سازمان.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * پنل مدیریت هسته.
 *
 * - منوی «چاپ ایران‌زمین» + صفحه تنظیمات چندتب (عمومی، فرم سازمانی، پیامک، وضعیت اتصالات)
 * - ستون‌های لیست سازمان‌ها + متاباکس اطلاعات و اعضای سازمان
 * - محدودسازی پیشخوان برای نقش‌های غیرمدیر
 */
final class IRZ_Admin {

	/** اسلاگ منوی اصلی. */
	public const MENU_SLUG = 'iranzamin';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( IRZ_PLUGIN_FILE ), array( $this, 'action_links' ) );

		add_filter( 'manage_' . IRZ_Post_Types::ORG . '_posts_columns', array( $this, 'org_columns' ) );
		add_action( 'manage_' . IRZ_Post_Types::ORG . '_posts_custom_column', array( $this, 'org_column_content' ), 10, 2 );

		add_action( 'add_meta_boxes', array( $this, 'metaboxes' ) );
		add_action( 'save_post_' . IRZ_Post_Types::ORG, array( $this, 'save_org' ) );

		add_action( 'pre_get_posts', array( $this, 'restrict_listing' ) );
		add_action( 'admin_notices', array( $this, 'dependency_notices' ) );
	}

	// ------------------------------------------------------------------ منو

	public function menu(): void {
		add_menu_page(
			'چاپ ایران‌زمین',
			'چاپ ایران‌زمین',
			'irz_manage_settings',
			self::MENU_SLUG,
			array( $this, 'render_settings' ),
			'dashicons-printer',
			56
		);
		add_submenu_page(
			self::MENU_SLUG,
			'تنظیمات هسته',
			'تنظیمات',
			'irz_manage_settings',
			self::MENU_SLUG,
			array( $this, 'render_settings' )
		);
		// زیرمنوهای «سازمان‌ها» و «درخواست‌ها» به‌صورت خودکار از CPTها اضافه می‌شوند.
	}

	/**
	 * لینک «تنظیمات» در صفحه افزونه‌ها.
	 *
	 * @param array $links لینک‌های فعلی.
	 * @return array
	 */
	public function action_links( array $links ): array {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ),
			'تنظیمات'
		);
		array_unshift( $links, $settings_link );
		return $links;
	}

	// -------------------------------------------------------------- تنظیمات

	public function register_settings(): void {
		register_setting(
			'irz_settings',
			'irz_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => IRZ_Utils::default_settings(),
			)
		);
	}

	/**
	 * پاک‌سازی ورودی‌های تنظیمات — لایه دفاع اصلی ذخیره‌سازی.
	 *
	 * @param mixed $input ورودی خام.
	 * @return array
	 */
	public function sanitize_settings( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$clean = IRZ_Utils::default_settings();

		$clean['org_form_id'] = absint( $input['org_form_id'] ?? 0 );

		$map = array();
		foreach ( array_keys( IRZ_Organization::field_keys() ) as $key ) {
			if ( isset( $input['org_field_map'][ $key ] ) ) {
				$map[ $key ] = absint( $input['org_field_map'][ $key ] );
			}
		}
		$clean['org_field_map'] = $map;

		$prefix                  = sanitize_text_field( (string) ( $input['request_prefix'] ?? 'IRZ-' ) );
		$clean['request_prefix'] = '' === $prefix ? 'IRZ-' : $prefix;

		$driver      = sanitize_key( (string) ( $input['sms_driver'] ?? 'none' ) );
		$adapter     = irz()->get( 'sms' );
		$valid       = $adapter instanceof IRZ_SMS_Adapter ? array_keys( $adapter->drivers() ) : array( 'none', 'log' );
		$clean['sms_driver'] = in_array( $driver, (array) $valid, true ) ? $driver : 'none';

		return $clean;
	}

	/**
	 * رندر صفحه تنظیمات چندتب.
	 */
	public function render_settings(): void {
		if ( ! current_user_can( 'irz_manage_settings' ) ) {
			wp_die( esc_html__( 'شما دسترسی به این صفحه ندارید.', 'iranzamin-core' ) );
		}

		$tabs = array(
			'general'      => 'عمومی',
			'org-form'     => 'فرم سازمانی',
			'pricing'      => 'قیمت‌گذاری و نرخ‌ها',
			'sms'          => 'پیامک',
			'integrations' => 'وضعیت اتصالات',
		);

		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		if ( ! isset( $tabs[ $current_tab ] ) ) {
			$current_tab = 'general';
		}

		$settings   = IRZ_Utils::settings();
		$field_keys = IRZ_Organization::field_keys();

		$gf_forms = null;
		if ( class_exists( 'GFAPI' ) ) {
			$gf_forms = array();
			foreach ( (array) GFAPI::get_forms() as $form ) {
				$gf_forms[ (int) $form['id'] ] = (string) $form['title'];
			}
		}

		$sms_drivers = array();
		$adapter     = irz()->get( 'sms' );
		if ( $adapter instanceof IRZ_SMS_Adapter ) {
			foreach ( $adapter->drivers() as $driver_id => $driver ) {
				$sms_drivers[ $driver_id ] = $driver->label();
			}
		}

		$checks = $this->integration_checks();

		// تب قیمت‌گذاری فرم جداگانه‌ای با گروه گزینه مخصوص خود دارد.
		$settings_group = 'pricing' === $current_tab ? 'irz_pricing' : 'irz_settings';
		$library        = 'pricing' === $current_tab ? IRZ_Pricing_Rules::get_library() : null;

		include IRZ_PLUGIN_PATH . 'admin/views/settings-page.php';
	}

	/**
	 * وضعیت اتصال به افزونه‌های موردنیاز (برای تب «وضعیت اتصالات»).
	 * شناسه دقیق Digits/Gravity Flow پس از بررسی ZIP نسخه نصب‌شده دقیق‌سازی می‌شود.
	 */
	private function integration_checks(): array {
		$digits_found = defined( 'DIGITS_VERSION' )
			|| class_exists( 'Digits' )
			|| class_exists( 'Digits_Plugin' )
			|| class_exists( 'digits' );

		return array(
			array(
				'label' => 'WordPress (حداقل ' . IRZ_MIN_WP . ')',
				'ok'    => version_compare( get_bloginfo( 'version' ), IRZ_MIN_WP, '>=' ),
				'note'  => get_bloginfo( 'version' ),
			),
			array(
				'label' => 'WooCommerce',
				'ok'    => class_exists( 'WooCommerce' ),
				'note'  => class_exists( 'WooCommerce' ) ? '' : 'باید نصب و فعال شود.',
			),
			array(
				'label' => 'Gravity Forms',
				'ok'    => class_exists( 'GFForms' ),
				'note'  => class_exists( 'GFForms' ) ? '' : 'برای فرم سازمانی لازم است.',
			),
			array(
				'label' => 'Gravity Flow',
				'ok'    => class_exists( 'Gravity_Flow_API' ) || function_exists( 'gravity_flow' ),
				'note'  => 'برای گردش کار (فاز ۵).',
			),
			array(
				'label' => 'Digits',
				'ok'    => $digits_found,
				'note'  => 'تشخیص دقیق پس از بررسی ZIP افزونه نهایی می‌شود.',
			),
			array(
				'label' => 'Elementor',
				'ok'    => (bool) did_action( 'elementor/loaded' ),
				'note'  => '',
			),
			array(
				'label' => 'Elementor Pro',
				'ok'    => defined( 'ELEMENTOR_PRO_VERSION' ),
				'note'  => '',
			),
		);
	}

	// ---------------------------------------------------- لیست سازمان‌ها (CPT)

	/**
	 * ستون‌های لیست سازمان‌ها.
	 */
	public function org_columns( array $columns ): array {
		$date = $columns['date'] ?? null;
		unset( $columns['date'] );

		$columns['irz_national_id']   = 'شناسه ملی';
		$columns['irz_representative'] = 'نام نماینده';
		$columns['irz_phone']          = 'شماره تماس';
		$columns['irz_members']        = 'اعضا';

		if ( null !== $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/**
	 * محتوای ستون‌های سفارشی لیست سازمان‌ها.
	 */
	public function org_column_content( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'irz_national_id':
				echo esc_html( (string) get_post_meta( $post_id, IRZ_Organization::META_NATIONAL_ID, true ) );
				break;
			case 'irz_representative':
				echo esc_html( (string) get_post_meta( $post_id, IRZ_Organization::META_REPRESENTATIVE, true ) );
				break;
			case 'irz_phone':
				echo esc_html( (string) get_post_meta( $post_id, IRZ_Organization::META_PHONE, true ) );
				break;
			case 'irz_members':
				echo esc_html( (string) count( IRZ_Organization::members( $post_id ) ) );
				break;
		}
	}

	// ------------------------------------------------------- متاباکس سازمان

	public function metaboxes(): void {
		add_meta_box(
			'irz-org-details',
			'اطلاعات سازمان',
			array( $this, 'render_org_details' ),
			IRZ_Post_Types::ORG,
			'normal',
			'high'
		);
		add_meta_box(
			'irz-org-members',
			'اعضای سازمان',
			array( $this, 'render_org_members' ),
			IRZ_Post_Types::ORG,
			'side',
			'default'
		);
	}

	/**
	 * رندر متاباکس اطلاعات سازمان (قابل ویرایش برای مدیر).
	 *
	 * @param WP_Post $post پست سازمان.
	 */
	public function render_org_details( WP_Post $post ): void {
		wp_nonce_field( 'irz_org_save', 'irz_org_nonce' );

		$org_fields = array();
		foreach ( IRZ_Organization::field_keys() as $key => $label ) {
			$value = '';
			if ( 'organization_name' === $key ) {
				$value = $post->post_title;
			} else {
				$methods = array(
					'national_id'         => IRZ_Organization::META_NATIONAL_ID,
					'representative_name' => IRZ_Organization::META_REPRESENTATIVE,
					'phone'               => IRZ_Organization::META_PHONE,
					'email'               => IRZ_Organization::META_EMAIL,
					'address'             => IRZ_Organization::META_ADDRESS,
					'activity_type'       => IRZ_Organization::META_ACTIVITY,
					'description'         => IRZ_Organization::META_DESCRIPTION,
				);
				$value = isset( $methods[ $key ] ) ? get_post_meta( $post->ID, $methods[ $key ], true ) : '';
			}
			$org_fields[ $key ] = array(
				'label'    => $label,
				'type'     => in_array( $key, array( 'address', 'description' ), true ) ? 'textarea' : 'text',
				'value'    => is_scalar( $value ) ? (string) $value : '',
				'readonly' => 'organization_name' === $key,
			);
		}

		include IRZ_PLUGIN_PATH . 'admin/views/metabox-org-details.php';
	}

	/**
	 * رندر متاباکس اعضای سازمان.
	 *
	 * @param WP_Post $post پست سازمان.
	 */
	public function render_org_members( WP_Post $post ): void {
		$members   = IRZ_Organization::members( $post->ID );
		$org_roles = IRZ_Roles::org_roles();

		include IRZ_PLUGIN_PATH . 'admin/views/metabox-org-members.php';
	}

	/**
	 * ذخیره متاباکس‌های سازمان: فیلدها + افزودن/حذف اعضا.
	 * امنیت: بررسی autosave، nonce و capability.
	 */
	public function save_org( int $post_id ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['irz_org_nonce'] )
			|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['irz_org_nonce'] ) ), 'irz_org_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// ذخیره فیلدهای سازمان.
		if ( isset( $_POST['irz_org_fields'] ) && is_array( $_POST['irz_org_fields'] ) ) {
			$fields = wp_unslash( $_POST['irz_org_fields'] );
			if ( is_array( $fields ) ) {
				IRZ_Organization::update_fields( $post_id, $fields );
			}
		}

		// افزودن عضو جدید (شناسه، ایمیل یا نام کاربری).
		$add = isset( $_POST['irz_add_member_login'] )
			? trim( sanitize_text_field( wp_unslash( $_POST['irz_add_member_login'] ) ) )
			: '';
		if ( '' !== $add ) {
			$role = isset( $_POST['irz_add_member_role'] )
				? sanitize_key( wp_unslash( $_POST['irz_add_member_role'] ) )
				: IRZ_Roles::ORG_USER;

			$user = null;
			if ( is_numeric( $add ) ) {
				$user = get_userdata( (int) $add );
			} elseif ( is_email( $add ) ) {
				$user = get_user_by( 'email', $add );
			}
			if ( ! $user ) {
				$user = get_user_by( 'login', $add );
			}
			if ( $user ) {
				IRZ_Organization::link_user( $post_id, (int) $user->ID, $role );
			}
		}

		// حذف اعضای انتخاب‌شده.
		if ( ! empty( $_POST['irz_remove_members'] ) && is_array( $_POST['irz_remove_members'] ) ) {
			foreach ( array_map( 'absint', (array) wp_unslash( $_POST['irz_remove_members'] ) ) as $remove_id ) {
				if ( $remove_id ) {
					IRZ_Organization::unlink_user( $post_id, $remove_id );
				}
			}
		}
	}

	// ------------------------------------------- محدودسازی پیشخوان برای نقش‌ها

	/**
	 * محدودسازی لیست سازمان‌ها/درخواست‌ها برای کاربران غیر مدیرکل.
	 *
	 * @param WP_Query $query کوئری.
	 */
	public function restrict_listing( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		$post_type = $query->get( 'post_type' );

		if ( IRZ_Post_Types::ORG === $post_type && ! current_user_can( 'manage_options' ) ) {
			$org_id = IRZ_Organization::get_user_organization_id( get_current_user_id() );
			$query->set( 'post__in', $org_id ? array( $org_id ) : array( 0 ) );
		}

		if ( IRZ_Post_Types::REQUEST === $post_type && ! current_user_can( 'irz_view_all_requests' ) ) {
			// فاز ۵: لیست «ارجاع‌شده به من» برای کارشناس‌ها — فعلاً فقط موارد خود کاربر.
			$query->set( 'author', get_current_user_id() );
		}
	}

	// ------------------------------------------------------------- هشدارها

	/**
	 * هشدار افزونه‌های لازمِ غایب — فقط در صفحات خود افزونه و فقط برای مدیر.
	 */
	public function dependency_notices(): void {
		if ( ! current_user_can( 'irz_manage_settings' ) || ! function_exists( 'get_current_screen' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$our_page = ( false !== strpos( (string) $screen->id, self::MENU_SLUG ) )
			|| ( false !== strpos( (string) $screen->id, IRZ_Post_Types::ORG ) )
			|| ( false !== strpos( (string) $screen->id, IRZ_Post_Types::REQUEST ) );
		if ( ! $our_page ) {
			return;
		}

		if ( ! class_exists( 'GFForms' ) ) {
			echo '<div class="notice notice-warning"><p>«Gravity Forms» فعال نیست؛ فرم سازمانی تا فعال‌سازی آن کار نمی‌کند.</p></div>';
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			echo '<div class="notice notice-warning"><p>«WooCommerce» فعال نیست؛ ساخت سفارش و پرداخت (فاز ۳) به آن نیاز دارد.</p></div>';
		}
	}
}
