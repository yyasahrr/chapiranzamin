<?php
/**
 * مدل سازمان — ساخت از فرم، مدیریت متا، اتصال/جداسازی کاربران.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * هر سازمان یک پست از CPT `irz_organization` است.
 *
 * قرارداد ذخیره‌سازی:
 * - فیلدهای فرم سازمانی → متاهای `_irz_*` روی پست.
 * - اعضا → متای `_irz_members` (نگاشت user_id → نقش/تاریخ).
 * - کاربر → متای `irz_organization_id` روی کاربر (هر کاربر یک سازمان).
 * - فرم مهمان → متای `_irz_pending_phone` تا اولین ورود Digits با همان شماره.
 */
final class IRZ_Organization {

	public const META_NATIONAL_ID    = '_irz_national_id';
	public const META_REPRESENTATIVE = '_irz_representative_name';
	public const META_PHONE          = '_irz_phone';
	public const META_EMAIL          = '_irz_email';
	public const META_ADDRESS        = '_irz_address';
	public const META_ACTIVITY       = '_irz_activity_type';
	public const META_DESCRIPTION    = '_irz_description';
	public const META_MEMBERS        = '_irz_members';
	public const META_PRIMARY_USER   = '_irz_primary_user';
	public const META_PENDING_PHONE  = '_irz_pending_phone';
	public const META_GF_ENTRY       = '_irz_gf_entry_id';
	public const META_GF_FORM        = '_irz_gf_form_id';
	public const USER_META_ORG       = 'irz_organization_id';

	/**
	 * این ماژول یک سرویس بدون هوک است؛ منطق اتصال GF/Digits در ماژول‌های خودشان.
	 */
	public function register(): void {}

	/**
	 * کلیدها و برچسب‌های فیلدهای فرم سازمانی (مبنای نگاشت فیلدهای گرویتی فرمز).
	 */
	public static function field_keys(): array {
		return array(
			'organization_name'   => 'نام سازمان',
			'national_id'         => 'شناسه ملی',
			'representative_name' => 'نام نماینده',
			'phone'               => 'شماره تماس',
			'email'               => 'ایمیل',
			'address'             => 'آدرس',
			'activity_type'       => 'نوع فعالیت',
			'description'         => 'توضیحات',
		);
	}

	/**
	 * نگاشت کلید فیلد فرم → کلید متای پست.
	 */
	private static function meta_key_for( string $field ): string {
		$map = array(
			'national_id'         => self::META_NATIONAL_ID,
			'representative_name' => self::META_REPRESENTATIVE,
			'phone'               => self::META_PHONE,
			'email'               => self::META_EMAIL,
			'address'             => self::META_ADDRESS,
			'activity_type'       => self::META_ACTIVITY,
			'description'         => self::META_DESCRIPTION,
		);
		return $map[ $field ] ?? '';
	}

	/**
	 * sanitize متناسب با نوع هر فیلد (لایه دفاع دوم — حتی اگر فرستنده فرم نباشد).
	 *
	 * @param mixed $value
	 * @return string
	 */
	public static function sanitize_field( string $field, $value ): string {
		$value = is_scalar( $value ) ? (string) $value : '';
		switch ( $field ) {
			case 'email':
				return sanitize_email( $value );
			case 'address':
			case 'description':
				return sanitize_textarea_field( $value );
			case 'national_id':
				return IRZ_Utils::digits_only( $value );
			case 'phone':
				return sanitize_text_field( IRZ_Utils::to_en_digits( $value ) );
			default:
				return sanitize_text_field( $value );
		}
	}

	/**
	 * ساخت سازمان از داده فرم سازمانی.
	 *
	 * @param array $data    داده خام با کلیدهای field_keys().
	 * @param int   $user_id کاربر مرتبط (۰ = مهمان). اگر لاگین باشد، به‌عنوان
	 *                       «مدیر سازمان» و عضو اصلی به آن متصل می‌شود.
	 * @param array $context زمینه (مثلاً entry_id و form_id گرویتی فرمز).
	 * @return int|WP_Error شناسه سازمان ساخته‌شده.
	 */
	public static function create_from_form( array $data, int $user_id = 0, array $context = array() ) {
		$title = isset( $data['organization_name'] ) ? sanitize_text_field( (string) $data['organization_name'] ) : '';
		if ( '' === $title ) {
			return new WP_Error( 'irz_org_missing_name', 'نام سازمان الزامی است.' );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => IRZ_Post_Types::ORG,
				'post_status' => 'publish',
				'post_title'  => $title,
				'post_author' => $user_id,
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		self::update_fields( $post_id, $data );

		if ( ! empty( $context['entry_id'] ) ) {
			update_post_meta( $post_id, self::META_GF_ENTRY, absint( $context['entry_id'] ) );
		}
		if ( ! empty( $context['form_id'] ) ) {
			update_post_meta( $post_id, self::META_GF_FORM, absint( $context['form_id'] ) );
		}

		if ( $user_id > 0 ) {
			self::link_user( $post_id, $user_id, IRZ_Roles::ORG_MANAGER, true );
		}

		return $post_id;
	}

	/**
	 * به‌روزرسانی فیلدهای متای سازمان (نام سازمان = عنوان پست است و اینجا نمی‌آید).
	 */
	public static function update_fields( int $post_id, array $data ): void {
		foreach ( array_keys( self::field_keys() ) as $field ) {
			if ( 'organization_name' === $field ) {
				continue;
			}
			$meta_key = self::meta_key_for( $field );
			if ( '' === $meta_key || ! isset( $data[ $field ] ) ) {
				continue;
			}
			update_post_meta( $post_id, $meta_key, self::sanitize_field( $field, $data[ $field ] ) );
		}
	}

	/**
	 * اتصال کاربر به سازمان.
	 *
	 * نقش سازمانی به‌صورت افزودنی داده می‌شود تا نقش customer ووکامرس حفظ شود.
	 *
	 * @return true|WP_Error
	 */
	public static function link_user( int $org_id, int $user_id, string $role = IRZ_Roles::ORG_USER, bool $primary = false ) {
		if ( IRZ_Post_Types::ORG !== get_post_type( $org_id ) ) {
			return new WP_Error( 'irz_org_invalid', 'سازمان معتبر نیست.' );
		}
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return new WP_Error( 'irz_user_invalid', 'کاربر معتبر نیست.' );
		}
		if ( ! in_array( $role, array_keys( IRZ_Roles::org_roles() ), true ) ) {
			$role = IRZ_Roles::ORG_USER;
		}

		$members = self::member_map( $org_id );

		$members[ $user_id ] = array(
			'role'  => $role,
			'since' => current_time( 'mysql' ),
		);
		update_post_meta( $org_id, self::META_MEMBERS, $members );
		if ( $primary ) {
			update_post_meta( $org_id, self::META_PRIMARY_USER, $user_id );
		}

		update_user_meta( $user_id, self::USER_META_ORG, $org_id );
		$user->add_role( $role );

		/**
		 * پس از اتصال کاربر به سازمان.
		 *
		 * @param int    $org_id  شناسه سازمان.
		 * @param int    $user_id شناسه کاربر.
		 * @param string $role    نقش سازمانی.
		 */
		do_action( 'irz_user_linked_to_organization', $org_id, $user_id, $role );

		return true;
	}

	/**
	 * جداسازی کاربر از سازمان.
	 */
	public static function unlink_user( int $org_id, int $user_id ): bool {
		$members = self::member_map( $org_id );
		if ( isset( $members[ $user_id ] ) ) {
			$role = $members[ $user_id ]['role'] ?? '';
			unset( $members[ $user_id ] );
			update_post_meta( $org_id, self::META_MEMBERS, $members );

			$user = get_userdata( $user_id );
			if ( $user && '' !== $role ) {
				$user->remove_role( $role );
			}
		}
		if ( (int) get_post_meta( $org_id, self::META_PRIMARY_USER, true ) === $user_id ) {
			delete_post_meta( $org_id, self::META_PRIMARY_USER );
		}
		delete_user_meta( $user_id, self::USER_META_ORG );

		do_action( 'irz_user_unlinked_from_organization', $org_id, $user_id );

		return true;
	}

	/**
	 * نگاشت خام اعضا (user_id → [role, since]).
	 */
	private static function member_map( int $org_id ): array {
		$members = get_post_meta( $org_id, self::META_MEMBERS, true );
		return is_array( $members ) ? $members : array();
	}

	/**
	 * اعضای سازمان به‌همراه اطلاعات کاربری.
	 */
	public static function members( int $org_id ): array {
		$out = array();
		foreach ( self::member_map( $org_id ) as $user_id => $info ) {
			$user = get_userdata( (int) $user_id );
			if ( ! $user ) {
				continue;
			}
			$out[] = array(
				'id'     => (int) $user_id,
				'name'   => $user->display_name,
				'login'  => $user->user_login,
				'mobile' => get_user_meta( (int) $user_id, IRZ_Digits_Integration::USER_META_MOBILE, true ),
				'role'   => $info['role'] ?? IRZ_Roles::ORG_USER,
				'since'  => $info['since'] ?? '',
			);
		}
		return $out;
	}

	/**
	 * شناسه سازمان کاربر (۰ یعنی بدون سازمان).
	 */
	public static function get_user_organization_id( int $user_id ): int {
		return absint( get_user_meta( $user_id, self::USER_META_ORG, true ) );
	}

	/**
	 * پست سازمان کاربر یا null.
	 *
	 * @return WP_Post|null
	 */
	public static function get_user_organization( int $user_id ) {
		$org_id = self::get_user_organization_id( $user_id );
		if ( ! $org_id || IRZ_Post_Types::ORG !== get_post_type( $org_id ) ) {
			return null;
		}
		return get_post( $org_id );
	}

	/**
	 * آیا کاربر می‌تواند اعضای این سازمان را مدیریت کند؟
	 */
	public static function user_can_manage( int $user_id, int $org_id ): bool {
		if ( user_can( $user_id, 'manage_options' ) ) {
			return true;
		}
		$members    = self::member_map( $org_id );
		$is_manager = isset( $members[ $user_id ] ) && IRZ_Roles::ORG_MANAGER === ( $members[ $user_id ]['role'] ?? '' );
		return $is_manager && user_can( $user_id, 'irz_manage_org_members' );
	}

	/**
	 * آیا سازمانی با این شناسه ملی وجود دارد؟ (برای جلوگیری از ثبت تکراری)
	 */
	public static function exists_by_national_id( string $national_id ): bool {
		$national_id = IRZ_Utils::digits_only( $national_id );
		if ( '' === $national_id ) {
			return false;
		}
		$found = get_posts(
			array(
				'post_type'      => IRZ_Post_Types::ORG,
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'   => self::META_NATIONAL_ID,
						'value' => $national_id,
					),
				),
			)
		);
		return ! empty( $found );
	}

	/**
	 * خروجی آرایه‌ای سازمان برای REST و پنل کاربر.
	 */
	public static function to_array( int $org_id ): array {
		return array(
			'id'                  => $org_id,
			'name'                => get_the_title( $org_id ),
			'national_id'         => get_post_meta( $org_id, self::META_NATIONAL_ID, true ),
			'representative_name' => get_post_meta( $org_id, self::META_REPRESENTATIVE, true ),
			'phone'               => get_post_meta( $org_id, self::META_PHONE, true ),
			'email'               => get_post_meta( $org_id, self::META_EMAIL, true ),
			'address'             => get_post_meta( $org_id, self::META_ADDRESS, true ),
			'activity_type'       => get_post_meta( $org_id, self::META_ACTIVITY, true ),
			'description'         => get_post_meta( $org_id, self::META_DESCRIPTION, true ),
		);
	}
}
