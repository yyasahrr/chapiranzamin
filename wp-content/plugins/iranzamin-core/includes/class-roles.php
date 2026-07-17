<?php
/**
 * نقش‌ها و دسترسی‌های سفارشی چاپ ایران‌زمین.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * نقش‌های سیستم.
 *
 * - «مدیر کل» همان administrator وردپرس است و همه دسترسی‌های irz_* را می‌گیرد.
 * - نقش‌های سازمانی/کارشناسی به‌صورت افزودنی (WP_User::add_role) به کاربر داده
 *   می‌شوند تا نقش پیش‌فرض ووکامرس (customer) حفظ شود.
 * - اعضای سازمان فقط اطلاعات سازمان و سفارش‌های مجاز خودشان را می‌بینند و
 *   کارشناس‌ها فقط موارد ارجاع‌شده (اعمال این محدودیت‌ها در فازهای ۳ تا ۶).
 */
final class IRZ_Roles {

	public const ORG_MANAGER    = 'irz_org_manager';
	public const ORG_USER       = 'irz_org_user';
	public const SUPPORT        = 'irz_support';
	public const DESIGNER       = 'irz_designer';
	public const PRINT_OPERATOR = 'irz_print_operator';
	public const FINANCE        = 'irz_finance';

	/**
	 * همه دسترسی‌های سفارشی سیستم (به مدیر کل داده می‌شود).
	 */
	public static function caps(): array {
		return array(
			'irz_manage_settings',         // مدیریت تنظیمات هسته.
			'irz_manage_pricing',          // مدیریت نرخ‌های مصوب (فاز ۲).
			'irz_view_all_requests',       // مشاهده همه درخواست‌ها.
			'irz_assign_requests',         // ارجاع درخواست به کارشناس (فاز ۵).
			'irz_view_org',                // مشاهده اطلاعات سازمان خود.
			'irz_edit_org',                // ویرایش اطلاعات سازمان خود.
			'irz_manage_org_members',      // مدیریت اعضای سازمان.
			'irz_view_org_orders',         // مشاهده سفارش‌های مجاز سازمان/خود.
			'irz_view_assigned_requests',  // مشاهده درخواست‌های ارجاع‌شده به کارشناس.
			'irz_update_request_status',   // تغییر وضعیت درخواست در گردش کار.
			'irz_view_assigned_files',     // مشاهده/دانلود فایل‌های سفارش‌های ارجاع‌شده.
			'irz_view_print_queue',        // مشاهده صف چاپ.
			'irz_view_financials',         // مشاهده اطلاعات مالی سفارش‌ها.
		);
	}

	/**
	 * تعریف نقش‌ها: کلید نقش → برچسب و دسترسی‌ها.
	 */
	public static function role_definitions(): array {
		return array(
			self::ORG_MANAGER    => array(
				'label' => 'مدیر سازمان',
				'caps'  => array(
					'read'                   => true,
					'upload_files'           => true,
					'irz_view_org'           => true,
					'irz_edit_org'           => true,
					'irz_manage_org_members' => true,
					'irz_view_org_orders'    => true,
				),
			),
			self::ORG_USER       => array(
				'label' => 'کاربر سازمان',
				'caps'  => array(
					'read'                => true,
					'irz_view_org'        => true,
					'irz_view_org_orders' => true,
				),
			),
			self::SUPPORT        => array(
				'label' => 'کارشناس پشتیبانی',
				'caps'  => array(
					'read'                       => true,
					'upload_files'               => true,
					'irz_view_assigned_requests' => true,
					'irz_update_request_status'  => true,
					'irz_view_assigned_files'    => true,
				),
			),
			self::DESIGNER       => array(
				'label' => 'کارشناس طراحی',
				'caps'  => array(
					'read'                       => true,
					'upload_files'               => true,
					'irz_view_assigned_requests' => true,
					'irz_view_assigned_files'    => true,
				),
			),
			self::PRINT_OPERATOR => array(
				'label' => 'کارشناس چاپ',
				'caps'  => array(
					'read'                       => true,
					'irz_view_print_queue'       => true,
					'irz_view_assigned_requests' => true,
				),
			),
			self::FINANCE        => array(
				'label' => 'مدیر مالی',
				'caps'  => array(
					'read'                   => true,
					'irz_view_financials'    => true,
					'irz_view_all_requests'  => true,
				),
			),
		);
	}

	/**
	 * ساخت نقش‌ها و تزریق همه دسترسی‌های سفارشی به administrator.
	 * فقط هنگام فعال‌سازی افزونه فراخوانی می‌شود.
	 */
	public static function add_roles(): void {
		foreach ( self::role_definitions() as $role => $def ) {
			add_role( $role, $def['label'], $def['caps'] );
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::caps() as $cap ) {
				$admin->add_cap( $cap );
			}
		}
	}

	/**
	 * حذف نقش‌ها — فقط در uninstall فراخوانی می‌شود.
	 */
	public static function remove_roles(): void {
		foreach ( array_keys( self::role_definitions() ) as $role ) {
			remove_role( $role );
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::caps() as $cap ) {
				$admin->remove_cap( $cap );
			}
		}
	}

	/**
	 * نقش‌های سازمانی قابل انتساب از طریق فرم سازمانی/پنل سازمان.
	 */
	public static function org_roles(): array {
		return array(
			self::ORG_MANAGER => 'مدیر سازمان',
			self::ORG_USER    => 'کاربر سازمان',
		);
	}

	/**
	 * این ماژول هوک زمان‌اجرا ندارد (نقش‌ها هنگام فعال‌سازی ساخته می‌شوند).
	 */
	public function register(): void {}
}
