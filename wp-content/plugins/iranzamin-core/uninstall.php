<?php
/**
 * حذف افزونه Iranzamin Core.
 *
 * داده‌های کسب‌وکار (سازمان‌ها، درخواست‌ها، سفارش‌های ووکامرس) عمداً حفظ می‌شوند
 * تا سوابق مشتریان از بین نروند؛ فقط نقش‌ها، دسترسی‌ها و گزینه‌ها پاک می‌شوند.
 *
 * @package Iranzamin_Core
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once dirname( __FILE__ ) . '/includes/class-roles.php';

// حذف نقش‌ها و دسترسی‌های سفارشی.
IRZ_Roles::remove_roles();

// حذف گزینه‌های افزونه.
delete_option( 'irz_settings' );
delete_option( 'irz_version' );
delete_option( 'irz_sms_log' );
delete_option( 'irz_pricing_library' );
delete_option( 'irz_pricing_rules_version' );

// توجه: پست‌های irz_organization و irz_request و متاهای مربوط به سفارش‌ها
// آگاهانه نگه داشته می‌شوند. در صورت نیاز به پاک‌سازی کامل، یک ابزار جداگانه
// (با تأیید صریح مدیر) باید نوشته شود.
