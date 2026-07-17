<?php
/**
 * ویوی صفحه تنظیمات چندتب هسته.
 *
 * متغیرهای ورودی (از IRZ_Admin::render_settings):
 *
 * @var array      $tabs        تب‌ها (slug → برچسب).
 * @var string     $current_tab تب جاری.
 * @var array      $settings    تنظیمات فعلی.
 * @var array      $field_keys  فیلدهای فرم سازمانی (key → برچسب).
 * @var array|null $gf_forms    فرم‌های گرویتی (id → عنوان) یا null اگر GF فعال نباشد.
 * @var array      $sms_drivers درایورهای پیامک (id → برچسب).
 * @var array      $checks      وضعیت اتصالات.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap">
	<h1><?php echo esc_html__( 'چاپ ایران‌زمین — تنظیمات هسته', 'iranzamin-core' ); ?></h1>

	<h2 class="nav-tab-wrapper">
		<?php foreach ( $tabs as $slug => $label ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=iranzamin&tab=' . $slug ) ); ?>"
			   class="nav-tab <?php echo $slug === $current_tab ? 'nav-tab-active' : ''; ?>">
				<?php echo esc_html( $label ); ?>
			</a>
		<?php endforeach; ?>
	</h2>

	<?php if ( 'integrations' === $current_tab ) : ?>

		<table class="widefat striped" style="max-width:760px;margin-top:15px;">
			<thead>
				<tr>
					<th><?php echo esc_html__( 'سرویس / افزونه', 'iranzamin-core' ); ?></th>
					<th><?php echo esc_html__( 'وضعیت', 'iranzamin-core' ); ?></th>
					<th><?php echo esc_html__( 'یادداشت', 'iranzamin-core' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $checks as $check ) : ?>
					<tr>
						<td><?php echo esc_html( $check['label'] ); ?></td>
						<td>
							<?php if ( $check['ok'] ) : ?>
								<span style="color:#008a20;">&#10004; <?php echo esc_html__( 'فعال', 'iranzamin-core' ); ?></span>
							<?php else : ?>
								<span style="color:#d63638;">&#10008; <?php echo esc_html__( 'ناموجود', 'iranzamin-core' ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $check['note'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description">
			<?php echo esc_html__( 'افزونه‌های تجاری (Digits، Gravity Flow، Elementor Pro و…) پس از دریافت ZIP و بررسی هوک‌ها، تشخیص و اتصال دقیق‌تری می‌گیرند.', 'iranzamin-core' ); ?>
		</p>

	<?php else : ?>

	<form method="post" action="options.php">
		<?php settings_fields( $settings_group ); ?>

		<?php if ( 'general' === $current_tab ) : ?>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="irz-request-prefix"><?php echo esc_html__( 'پیشوند شماره درخواست', 'iranzamin-core' ); ?></label>
						</th>
						<td>
							<input type="text" id="irz-request-prefix" name="irz_settings[request_prefix]"
								   value="<?php echo esc_attr( (string) $settings['request_prefix'] ); ?>"
								   class="regular-text" dir="ltr" />
							<p class="description"><?php echo esc_html__( 'مثال: IRZ-000125', 'iranzamin-core' ); ?></p>
						</td>
					</tr>
				</tbody>
			</table>

		<?php elseif ( 'org-form' === $current_tab ) : ?>

			<?php if ( null === $gf_forms ) : ?>

				<div class="notice notice-warning inline">
					<p><?php echo esc_html__( 'Gravity Forms فعال نیست. پس از نصب و فعال‌سازی، فرم سازمانی را بسازید و به این صفحه برگردید.', 'iranzamin-core' ); ?></p>
				</div>
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="irz-org-form-id"><?php echo esc_html__( 'شناسه فرم سازمانی', 'iranzamin-core' ); ?></label>
							</th>
							<td>
								<input type="number" min="0" id="irz-org-form-id" name="irz_settings[org_form_id]"
									   value="<?php echo esc_attr( (string) $settings['org_form_id'] ); ?>" class="small-text" />
							</td>
						</tr>
					</tbody>
				</table>

			<?php else : ?>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="irz-org-form-id"><?php echo esc_html__( 'فرم سازمانی', 'iranzamin-core' ); ?></label>
							</th>
							<td>
								<select id="irz-org-form-id" name="irz_settings[org_form_id]">
									<option value="0"><?php echo esc_html__( '— انتخاب کنید —', 'iranzamin-core' ); ?></option>
									<?php foreach ( $gf_forms as $form_id => $form_title ) : ?>
										<option value="<?php echo esc_attr( (string) $form_id ); ?>" <?php selected( (int) $settings['org_form_id'], (int) $form_id ); ?>>
											<?php echo esc_html( $form_title . ' (#' . $form_id . ')' ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description">
									<?php echo esc_html__( 'فرم سازمانی فقط اطلاعات سازمان را جمع‌آوری می‌کند و نباید هیچ فیلد قیمت/محصولی داشته باشد.', 'iranzamin-core' ); ?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>

				<h2><?php echo esc_html__( 'نگاشت فیلدها', 'iranzamin-core' ); ?></h2>
				<p class="description">
					<?php echo esc_html__( 'برای هر فیلد سیستم، «شناسه فیلد» (Field ID) متناظر در گرویتی فرمز را وارد کنید.', 'iranzamin-core' ); ?>
				</p>
				<table class="widefat striped" style="max-width:560px;">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'فیلد سیستم', 'iranzamin-core' ); ?></th>
							<th><?php echo esc_html__( 'شناسه فیلد در فرم', 'iranzamin-core' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $field_keys as $key => $label ) : ?>
							<tr>
								<td>
									<?php echo esc_html( $label ); ?>
									<code><?php echo esc_html( $key ); ?></code>
								</td>
								<td>
									<input type="number" min="0" step="1" class="small-text"
										   name="irz_settings[org_field_map][<?php echo esc_attr( $key ); ?>]"
										   value="<?php echo esc_attr( (string) ( $settings['org_field_map'][ $key ] ?? '' ) ); ?>" />
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

			<?php endif; ?>

		<?php elseif ( 'pricing' === $current_tab ) : ?>

			<?php include IRZ_PLUGIN_PATH . 'admin/views/settings-pricing.php'; ?>

		<?php elseif ( 'sms' === $current_tab ) : ?>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="irz-sms-driver"><?php echo esc_html__( 'درایور پیامک', 'iranzamin-core' ); ?></label>
						</th>
						<td>
							<select id="irz-sms-driver" name="irz_settings[sms_driver]">
								<?php foreach ( $sms_drivers as $driver_id => $driver_label ) : ?>
									<option value="<?php echo esc_attr( $driver_id ); ?>" <?php selected( $settings['sms_driver'], $driver_id ); ?>>
										<?php echo esc_html( $driver_label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				</tbody>
			</table>
			<div class="notice notice-info inline">
				<p><?php echo esc_html__( 'پیامک‌های عملیاتی سفارش (ثبت، تغییر وضعیت، ارسال) از این درایور ارسال می‌شوند — جدا از OTP افزونه Digits.', 'iranzamin-core' ); ?></p>
				<p><?php echo esc_html__( 'درایورهای پنل‌های پیامکی ایرانی در فاز ۵ اضافه می‌شوند. کلید API فقط از ثابت‌های wp-config.php (مثل IRZ_SMS_API_KEY) خوانده می‌شود و هرگز در دیتابیس یا Git ذخیره نمی‌شود.', 'iranzamin-core' ); ?></p>
			</div>

		<?php endif; ?>

		<?php submit_button(); ?>
	</form>

	<?php endif; ?>
</div>
