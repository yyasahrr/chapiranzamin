<?php
/**
 * ویوی تب «قیمت‌گذاری و نرخ‌ها» — کتابخانه نرخ‌های مصوب + تنظیمات سراسری.
 *
 * @var array $library کتابخانه نرخ‌ها (از IRZ_Admin::render_settings).
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

$groups  = (array) ( $library['attribute_groups'] ?? array() );
$services = (array) ( $library['services'] ?? array() );
$globals = wp_parse_args( (array) ( $library['globals'] ?? array() ), array( 'currency' => 'تومان', 'round_step' => 100 ) );
$service_types = IRZ_Product::service_types();
?>
<h2><?php echo esc_html__( 'تنظیمات سراسری قیمت‌گذاری', 'iranzamin-core' ); ?></h2>
<table class="form-table" role="presentation"><tbody>
	<tr>
		<th scope="row"><label for="irz-currency"><?php echo esc_html__( 'واحد پول نمایشی', 'iranzamin-core' ); ?></label></th>
		<td><input type="text" id="irz-currency" name="irz_pricing_library[globals][currency]" value="<?php echo esc_attr( (string) $globals['currency'] ); ?>" class="regular-text" /></td>
	</tr>
	<tr>
		<th scope="row"><label for="irz-round-step"><?php echo esc_html__( 'گام رند کردن مبلغ نهایی', 'iranzamin-core' ); ?></label></th>
		<td>
			<input type="number" min="1" id="irz-round-step" name="irz_pricing_library[globals][round_step]" value="<?php echo esc_attr( (string) $globals['round_step'] ); ?>" class="small-text" />
			<p class="description"><?php echo esc_html__( 'مثلاً ۱۰۰ یعنی مبلغ نهایی به نزدیک‌ترین ۱۰۰ تومان رند شود.', 'iranzamin-core' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php echo esc_html__( 'نسخه قوانین قیمت', 'iranzamin-core' ); ?></th>
		<td><code><?php echo esc_html( IRZ_Pricing_Rules::current_version() ); ?></code>
			<p class="description"><?php echo esc_html__( 'با هر تغییر کتابخانه یا کارت نرخ محصول به‌صورت خودکار افزایش می‌یابد و روی سفارش‌ها ذخیره می‌شود.', 'iranzamin-core' ); ?></p>
		</td>
	</tr>
</tbody></table>

<h2><?php echo esc_html__( 'گروه‌های ویژگی (جنس، گرماژ، نوع چاپ، رنگ و…)', 'iranzamin-core' ); ?></h2>
<p class="description">
	<?php echo esc_html__( 'برای هر گروه، «گزینه‌ها» را خط‌به‌خط در کادر متنی بنویسید؛ قالب هر خط:', 'iranzamin-core' ); ?>
	<code>key | عنوان | افزایش قیمت واحد | ضریب</code>
	<br />
	<?php echo esc_html__( 'مثال:', 'iranzamin-core' ); ?> <code dir="ltr">glossy | گلاسه | 0 | 1</code>
</p>
<div data-irz-repeater>
	<table class="widefat striped">
		<thead><tr>
			<th style="width:15%;"><?php echo esc_html__( 'کلید گروه (انگلیسی)', 'iranzamin-core' ); ?></th>
			<th style="width:20%;"><?php echo esc_html__( 'عنوان گروه', 'iranzamin-core' ); ?></th>
			<th><?php echo esc_html__( 'گزینه‌ها (خط‌به‌خط)', 'iranzamin-core' ); ?></th>
			<th style="width:5%;"></th>
		</tr></thead>
		<tbody data-irz-rows>
			<?php
			$group_rows = ! empty( $groups ) ? $groups : array( '' => array( 'label' => '', 'options' => array() ) );
			foreach ( $group_rows as $group_key => $group ) :
				$options_text = '';
				foreach ( (array) ( $group['options'] ?? array() ) as $option_key => $option ) {
					$options_text .= sprintf(
						"%s | %s | %s | %s\n",
						$option_key,
						$option['label'] ?? '',
						(string) ( $option['price_add'] ?? 0 ),
						(string) ( $option['factor'] ?? 1 )
					);
				}
				?>
				<tr>
					<td><input type="text" name="irz_pricing_library[groups][key][]" value="<?php echo esc_attr( (string) $group_key ); ?>" class="regular-text" dir="ltr" /></td>
					<td><input type="text" name="irz_pricing_library[groups][label][]" value="<?php echo esc_attr( (string) ( $group['label'] ?? '' ) ); ?>" class="regular-text" /></td>
					<td><textarea name="irz_pricing_library[groups][options][]" rows="6" class="large-text code"><?php echo esc_textarea( $options_text ); ?></textarea></td>
					<td><button type="button" class="button-link-delete" data-irz-remove><?php echo esc_html__( 'حذف', 'iranzamin-core' ); ?></button></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p><button type="button" class="button" data-irz-add><?php echo esc_html__( 'افزودن گروه ویژگی', 'iranzamin-core' ); ?></button></p>
</div>

<h2><?php echo esc_html__( 'خدمات تکمیلی (سلفون، لمینت، UV، برش، خط تا، صحافی، پرفراژ و…)', 'iranzamin-core' ); ?></h2>
<div data-irz-repeater>
	<table class="widefat striped" style="max-width:860px;">
		<thead><tr>
			<th><?php echo esc_html__( 'کلید (انگلیسی)', 'iranzamin-core' ); ?></th>
			<th><?php echo esc_html__( 'عنوان', 'iranzamin-core' ); ?></th>
			<th><?php echo esc_html__( 'قیمت', 'iranzamin-core' ); ?></th>
			<th><?php echo esc_html__( 'نوع قیمت', 'iranzamin-core' ); ?></th>
			<th></th>
		</tr></thead>
		<tbody data-irz-rows>
			<?php
			$service_rows = ! empty( $services ) ? $services : array( '' => array( 'label' => '', 'price' => '', 'type' => 'fixed' ) );
			foreach ( $service_rows as $service_key => $service ) :
				?>
				<tr>
					<td><input type="text" name="irz_pricing_library[services][key][]" value="<?php echo esc_attr( (string) $service_key ); ?>" class="regular-text" dir="ltr" /></td>
					<td><input type="text" name="irz_pricing_library[services][label][]" value="<?php echo esc_attr( (string) ( $service['label'] ?? '' ) ); ?>" class="regular-text" /></td>
					<td><input type="number" min="0" step="any" name="irz_pricing_library[services][price][]" value="<?php echo esc_attr( (string) ( $service['price'] ?? '' ) ); ?>" class="small-text" /></td>
					<td>
						<select name="irz_pricing_library[services][type][]">
							<?php foreach ( $service_types as $type_key => $type_label ) : ?>
								<option value="<?php echo esc_attr( $type_key ); ?>" <?php selected( (string) ( $service['type'] ?? 'fixed' ), $type_key ); ?>><?php echo esc_html( $type_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
					<td><button type="button" class="button-link-delete" data-irz-remove><?php echo esc_html__( 'حذف', 'iranzamin-core' ); ?></button></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p><button type="button" class="button" data-irz-add><?php echo esc_html__( 'افزودن خدمت', 'iranzamin-core' ); ?></button></p>
</div>

<hr />
<h2><?php echo esc_html__( 'محصولات نمونه', 'iranzamin-core' ); ?></h2>
<p class="description">
	<?php echo esc_html__( 'برای تست سریع موتور قیمت‌گذاری، سه محصول نمونه با کارت نرخ فرضی بسازید (کارت ویزیت، تراکت، بنر فلکس). قیمت‌ها فرضی‌اند و باید با نرخ مصوب واقعی جایگزین شوند.', 'iranzamin-core' ); ?>
</p>
<p>
	<a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=irz_seed_demo_products' ), 'irz_seed_demo' ) ); ?>">
		<?php echo esc_html__( 'ساخت محصولات نمونه', 'iranzamin-core' ); ?>
	</a>
</p>
<?php
// هشدار امنیتی ظریف: لینک بالا با نانس محافظت می‌شود و فقط برای مدیر مجاز اجرا می‌شود.
