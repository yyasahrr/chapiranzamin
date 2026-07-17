<?php
/**
 * اتصال Gravity Forms — فرم سازمانی.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * فرم سازمانی صرفاً جمع‌آوری اطلاعات است و هیچ قیمت‌گذاری/مبلغی ندارد.
 *
 * شناسه فرم و نگاشت فیلدها از تنظیمات افزونه خوانده می‌شود (پیشخوان → چاپ
 * ایران‌زمین → فرم سازمانی) تا بدون تغییر کد قابل پیکربندی باشد.
 * احراز هویت بر عهده Digits است و این افزونه هیچ سیستم ورود موازی نمی‌سازد.
 */
final class IRZ_Gravity_Forms {

	public function register(): void {
		// این هوک‌ها فقط زمانی اجرا می‌شوند که Gravity Forms فعال باشد؛ ثبت آن‌ها بی‌خطر است.
		add_filter( 'gform_validation', array( $this, 'validate_org_form' ), 20 );
		add_action( 'gform_after_submission', array( $this, 'handle_org_submission' ), 20, 2 );
	}

	private function org_form_id(): int {
		return absint( IRZ_Utils::setting( 'org_form_id', 0 ) );
	}

	/**
	 * آیا فرم جاری همان «فرم سازمانی» تنظیم‌شده است؟
	 */
	private function is_org_form( array $form ): bool {
		$configured = $this->org_form_id();
		return $configured > 0 && $configured === (int) rgar( $form, 'id' );
	}

	private function mapped_field_id( string $key ): int {
		$map = (array) IRZ_Utils::setting( 'org_field_map', array() );
		return absint( $map[ $key ] ?? 0 );
	}

	/**
	 * مقدار ارسالی یک فیلد در زمان اعتبارسنجی.
	 */
	private function submitted_value( string $key ): string {
		$field_id = $this->mapped_field_id( $key );
		if ( ! $field_id ) {
			return '';
		}
		return trim( (string) rgpost( 'input_' . $field_id ) );
	}

	/**
	 * مقدار یک فیلد از Entry ذخیره‌شده.
	 */
	private function entry_value( array $entry, string $key ): string {
		$field_id = $this->mapped_field_id( $key );
		if ( ! $field_id ) {
			return '';
		}
		return trim( (string) rgar( $entry, (string) $field_id ) );
	}

	/**
	 * اعتبارسنجی فرمت و یکتایی شناسه ملی در فرم سازمانی.
	 *
	 * @param array $validation_result نتیجه اعتبارسنجی گرویتی فرمز.
	 * @return array
	 */
	public function validate_org_form( $validation_result ) {
		$form = $validation_result['form'] ?? array();
		if ( ! is_array( $form ) || ! $this->is_org_form( $form ) ) {
			return $validation_result;
		}

		$raw = $this->submitted_value( 'national_id' );
		if ( '' === $raw ) {
			return $validation_result; // شناسه ملی اختیاری است.
		}

		$message = '';
		if ( ! IRZ_Utils::is_valid_national_id( $raw ) ) {
			$message = 'شناسه ملی باید یک عدد ۱۱ رقمی باشد.';
		} elseif ( IRZ_Organization::exists_by_national_id( $raw ) ) {
			$message = 'سازمانی با این شناسه ملی قبلاً ثبت شده است.';
		}

		if ( '' !== $message ) {
			$validation_result['is_valid'] = false;
			$field_id                      = $this->mapped_field_id( 'national_id' );
			foreach ( $form['fields'] as &$field ) {
				if ( (int) $field->id === $field_id ) {
					$field->failed_validation  = true;
					$field->validation_message = $message;
					break;
				}
			}
			unset( $field );
			$validation_result['form'] = $form;
		}

		return $validation_result;
	}

	/**
	 * ساخت رکورد سازمان پس از ثبت فرم و اتصال کاربر (Digits) به آن.
	 *
	 * @param array $entry Entry گرویتی فرمز.
	 * @param array $form  فرم گرویتی فرمز.
	 */
	public function handle_org_submission( $entry, $form ): void {
		if ( ! is_array( $form ) || ! is_array( $entry ) || ! $this->is_org_form( $form ) ) {
			return;
		}

		$data = array();
		foreach ( array_keys( IRZ_Organization::field_keys() ) as $key ) {
			$data[ $key ] = $this->entry_value( $entry, $key );
		}

		// Digits مسئول ورود است؛ اینجا فقط کاربر جاری خوانده می‌شود.
		$user_id = get_current_user_id();

		$org_id = IRZ_Organization::create_from_form(
			$data,
			(int) $user_id,
			array(
				'entry_id' => rgar( $entry, 'id' ),
				'form_id'  => rgar( $form, 'id' ),
			)
		);

		if ( is_wp_error( $org_id ) ) {
			error_log( '[IRZ] ساخت سازمان از فرم سازمانی ناموفق بود: ' . $org_id->get_error_message() );
			return;
		}

		if ( function_exists( 'gform_add_meta' ) ) {
			gform_add_meta( (int) rgar( $entry, 'id' ), 'irz_organization_id', $org_id );
		}

		if ( ! $user_id && '' !== $data['phone'] ) {
			// اگر مهمان فرم را پر کرده باشد، سازمان با شماره تماس علامت می‌خورد تا
			// پس از اولین ورود Digits با همان شماره به‌صورت خودکار به کاربر متصل شود.
			update_post_meta( $org_id, IRZ_Organization::META_PENDING_PHONE, IRZ_Utils::normalize_mobile( $data['phone'] ) );
		}

		/**
		 * پس از ساخت سازمان از فرم سازمانی.
		 *
		 * @param int   $org_id شناسه سازمان.
		 * @param array $entry  Entry گرویتی فرمز.
		 * @param array $form   فرم گرویتی فرمز.
		 */
		do_action( 'irz_organization_created', $org_id, $entry, $form );
	}
}
