<?php
/**
 * آداپتور پیامک — ارسال پیامک‌های عملیاتی سفارش (جدا از OTP داخلی Digits).
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * قرارداد درایور پیامک. برای افزودن پنل پیامکی جدید فقط کافی است کلاسی با این
 * اینترفیس ساخته و با فیلتر `irz_sms_drivers` ثبت شود؛ منطق سفارش تغییر نمی‌کند.
 */
interface IRZ_SMS_Driver {

	/** شناسه یکتای درایور (مثل log یا kavenegar). */
	public function id(): string;

	/** برچسب نمایشی در تنظیمات. */
	public function label(): string;

	/**
	 * ارسال پیامک.
	 *
	 * @param string $to      موبایل نرمال 09xxxxxxxxx
	 * @param string $message متن پیام.
	 * @param array  $context زمینه (مثل order_id و trigger).
	 * @return true|WP_Error
	 */
	public function send( string $to, string $message, array $context = array() );
}

/**
 * درایور غیرفعال — هیچ‌کاری نمی‌کند و موفق برمی‌گردد.
 */
final class IRZ_SMS_None_Driver implements IRZ_SMS_Driver {

	public function id(): string {
		return 'none';
	}

	public function label(): string {
		return 'غیرفعال';
	}

	public function send( string $to, string $message, array $context = array() ) {
		return true;
	}
}

/**
 * درایور توسعه — پیام‌ها در error_log و یک بافر داخلی (۵۰ پیام آخر) ذخیره می‌شود.
 */
final class IRZ_SMS_Log_Driver implements IRZ_SMS_Driver {

	private const LOG_OPTION = 'irz_sms_log';
	private const LOG_LIMIT  = 50;

	public function id(): string {
		return 'log';
	}

	public function label(): string {
		return 'ثبت در لاگ (توسعه)';
	}

	public function send( string $to, string $message, array $context = array() ) {
		error_log( sprintf( '[IRZ SMS] to=%s | %s', $to, $message ) );

		$log   = (array) get_option( self::LOG_OPTION, array() );
		$log[] = array(
			'time'    => current_time( 'mysql' ),
			'to'      => $to,
			'message' => $message,
			'context' => $context,
		);
		if ( count( $log ) > self::LOG_LIMIT ) {
			$log = array_slice( $log, - self::LOG_LIMIT );
		}
		update_option( self::LOG_OPTION, $log, false );

		return true;
	}
}

/**
 * نقطه واحد ارسال پیامک در سیستم.
 *
 * جریان: رویداد WooCommerce/گردش کار → اکشن `irz_send_sms` → درایور تنظیم‌شده → پنل پیامکی.
 *
 * امنیت اعتبارنامه: API Key و اطلاعات حساس درایورهای واقعی (فاز ۵) فقط از
 * ثابت‌های wp-config.php (مثل IRZ_SMS_API_KEY) یا env خوانده می‌شوند و هرگز در
 * دیتابیس، کد یا Git ذخیره نمی‌شوند.
 */
final class IRZ_SMS_Adapter {

	/** @var array<string,IRZ_SMS_Driver> */
	private $drivers = array();

	public function register(): void {
		/**
		 * ثبت درایورهای پیامک. پنل‌های ایرانی (کاوه‌نگار، فراز، …) در فاز ۵ از
		 * همین فیلتر اضافه می‌شوند.
		 *
		 * @param array<string,IRZ_SMS_Driver> $drivers نگاشت id → درایور.
		 */
		$this->drivers = apply_filters(
			'irz_sms_drivers',
			array(
				'none' => new IRZ_SMS_None_Driver(),
				'log'  => new IRZ_SMS_Log_Driver(),
			)
		);

		add_action( 'irz_send_sms', array( $this, 'send' ), 10, 3 );
	}

	/**
	 * لیست درایورهای ثبت‌شده.
	 *
	 * @return array<string,IRZ_SMS_Driver>
	 */
	public function drivers(): array {
		return $this->drivers;
	}

	/**
	 * ارسال پیامک عملیاتی.
	 *
	 * @param string $to      موبایل گیرنده (هر قالبی؛ نرمال می‌شود).
	 * @param string $message متن پیام (HTML/tg پاک می‌شود).
	 * @param array  $context زمینه مثل ['order_id' => ۱۲۳, 'trigger' => 'order_created'].
	 * @return true|WP_Error
	 */
	public function send( string $to, string $message, array $context = array() ) {
		$to = IRZ_Utils::normalize_mobile( $to );
		if ( ! IRZ_Utils::is_valid_mobile( $to ) ) {
			return new WP_Error( 'irz_sms_invalid_mobile', 'شماره موبایل گیرنده معتبر نیست.', array( 'to' => $to ) );
		}

		$message = trim( wp_strip_all_tags( $message ) );
		if ( '' === $message ) {
			return new WP_Error( 'irz_sms_empty_message', 'متن پیامک خالی است.' );
		}

		$driver_id = (string) IRZ_Utils::setting( 'sms_driver', 'none' );
		$driver    = $this->drivers[ $driver_id ] ?? ( $this->drivers['none'] ?? null );
		if ( ! $driver instanceof IRZ_SMS_Driver ) {
			return new WP_Error( 'irz_sms_no_driver', 'درایور پیامک معتبر یافت نشد.' );
		}

		$result = $driver->send( $to, $message, $context );

		/**
		 * پس از ارسال (یا تلاش برای ارسال) پیامک.
		 *
		 * @param string         $to      گیرنده.
		 * @param string         $message متن.
		 * @param array          $context زمینه.
		 * @param true|WP_Error  $result  نتیجه.
		 */
		do_action( 'irz_sms_dispatched', $to, $message, $context, $result );

		return $result;
	}
}
