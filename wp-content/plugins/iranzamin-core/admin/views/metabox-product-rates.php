<?php
/**
 * ویوی متاباکس «کارت نرخ محصول».
 *
 * @var array $P              مقادیر فعلی متاها (از IRZ_Pricing_Admin).
 * @var array $library        کتابخانه نرخ‌ها.
 * @var array $units          واحدهای محاسبه.
 * @var array $size_modes     حالت‌های ابعاد.
 * @var array $service_types  انواع قیمت خدمت.
 * @var array $discount_types انواع تخفیف.
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;

$custom_size = wp_parse_args(
	(array) ( $P['size']['custom'] ?? array() ),
	array(
		'min_w'   => '',
		'max_w'   => '',
		'min_h'   => '',
		'max_h'   => '',
		'min_sqm' => '',
	)
);
?>
<div class="irz-rates">

	<h3><?php echo esc_html__( '۱) واحد و قیمت پایه', 'iranzamin-core' ); ?></h3>
	<table class="form-table" role="presentation"><tbody>
		<tr>
			<th scope="row"><label for="irz-unit"><?php echo esc_html__( 'واحد محاسبه قیمت', 'iranzamin-core' ); ?></label></th>
			<td>
				<select id="irz-unit" name="irz_product[unit]">
					<?php foreach ( $units as $unit_key => $unit_label ) : ?>
						<option value="<?php echo esc_attr( $unit_key ); ?>" <?php selected( $P['unit'], $unit_key ); ?>><?php echo esc_html( $unit_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php echo esc_html__( 'قیمت پایه و نرخ پلکانی «به ازای هر واحد» است. برای محصولات متری (مثل بنر) واحد را «متر مربع» بگذارید و حالت ابعاد را روی «ابعاد سفارشی».', 'iranzamin-core' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="irz-base-price"><?php echo esc_html__( 'قیمت پایه (به ازای واحد)', 'iranzamin-core' ); ?></label></th>
			<td><input type="number" min="0" step="any" id="irz-base-price" name="irz_product[base_price]" value="<?php echo esc_attr( (string) $P['base_price'] ); ?>" class="regular-text" /></td>
		</tr>
		<tr>
			<th scope="row"><?php echo esc_html__( 'محدودیت تعداد', 'iranzamin-core' ); ?></th>
			<td>
				<label><?php echo esc_html__( 'حداقل:', 'iranzamin-core' ); ?>
					<input type="number" min="1" name="irz_product[min_qty]" value="<?php echo esc_attr( (string) $P['min_qty'] ); ?>" class="small-text" /></label>
				&nbsp;
				<label><?php echo esc_html__( 'حداکثر (۰ = نامحدود):', 'iranzamin-core' ); ?>
					<input type="number" min="0" name="irz_product[max_qty]" value="<?php echo esc_attr( (string) $P['max_qty'] ); ?>" class="small-text" /></label>
				&nbsp;
				<label><?php echo esc_html__( 'گام تعداد:', 'iranzamin-core' ); ?>
					<input type="number" min="1" name="irz_product[qty_step]" value="<?php echo esc_attr( (string) $P['qty_step'] ); ?>" class="small-text" /></label>
			</td>
		</tr>
	</tbody></table>

	<h3><?php echo esc_html__( '۲) نرخ پلکانی بر اساس تعداد', 'iranzamin-core' ); ?></h3>
	<p class="description"><?php echo esc_html__( 'قیمت «واحد» برای هر پله تعداد؛ بزرگ‌ترین پله‌ای که «از تعداد» آن کوچک‌تر/مساوی تعداد سفارش است اعمال می‌شود. اگر خالی باشد، قیمت پایه اعمال می‌شود.', 'iranzamin-core' ); ?></p>
	<div data-irz-repeater>
		<table class="widefat striped" style="max-width:520px;">
			<thead><tr>
				<th><?php echo esc_html__( 'از تعداد', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'قیمت واحد', 'iranzamin-core' ); ?></th>
				<th></th>
			</tr></thead>
			<tbody data-irz-rows>
				<?php
				$tiers = ! empty( $P['tiers'] ) ? $P['tiers'] : array( array( 'qty' => '', 'price' => '' ) );
				foreach ( $tiers as $tier ) :
					?>
					<tr>
						<td><input type="number" min="1" name="irz_product[tiers][qty][]" value="<?php echo esc_attr( (string) ( $tier['qty'] ?? '' ) ); ?>" class="small-text" /></td>
						<td><input type="number" min="0" step="any" name="irz_product[tiers][price][]" value="<?php echo esc_attr( (string) ( $tier['price'] ?? '' ) ); ?>" class="regular-text" /></td>
						<td><button type="button" class="button-link-delete" data-irz-remove><?php echo esc_html__( 'حذف', 'iranzamin-core' ); ?></button></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><button type="button" class="button" data-irz-add><?php echo esc_html__( 'افزودن پله', 'iranzamin-core' ); ?></button></p>
	</div>

	<h3><?php echo esc_html__( '۳) ابعاد و متراژ', 'iranzamin-core' ); ?></h3>
	<table class="form-table" role="presentation"><tbody>
		<tr>
			<th scope="row"><label for="irz-size-mode"><?php echo esc_html__( 'حالت ابعاد', 'iranzamin-core' ); ?></label></th>
			<td>
				<select id="irz-size-mode" name="irz_product[size_mode]">
					<?php foreach ( $size_modes as $mode_key => $mode_label ) : ?>
						<option value="<?php echo esc_attr( $mode_key ); ?>" <?php selected( (string) $P['size']['mode'], $mode_key ); ?>><?php echo esc_html( $mode_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
	</tbody></table>

	<h4><?php echo esc_html__( 'سایزهای ثابت', 'iranzamin-core' ); ?></h4>
	<p class="description"><?php echo esc_html__( 'برای هر سایز می‌توانید «ضریب» قیمت (مثلاً A4 دو برابر A5) یا «افزایش قیمت واحد» تعریف کنید؛ در غیر این صورت تأثیری ندارد.', 'iranzamin-core' ); ?></p>
	<div data-irz-repeater>
		<table class="widefat striped" style="max-width:860px;">
			<thead><tr>
				<th><?php echo esc_html__( 'کلید (انگلیسی)', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'عنوان', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'عرض (cm)', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'ارتفاع (cm)', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'ضریب', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'افزایش قیمت واحد', 'iranzamin-core' ); ?></th>
				<th></th>
			</tr></thead>
			<tbody data-irz-rows>
				<?php
				$sizes = ! empty( $P['size']['sizes'] ) ? $P['size']['sizes'] : array( array( 'key' => '', 'label' => '', 'width' => '', 'height' => '', 'factor' => '', 'price_add' => '' ) );
				foreach ( $sizes as $size ) :
					?>
					<tr>
						<td><input type="text" name="irz_product[sizes][key][]" value="<?php echo esc_attr( (string) ( $size['key'] ?? '' ) ); ?>" class="small-text" dir="ltr" /></td>
						<td><input type="text" name="irz_product[sizes][label][]" value="<?php echo esc_attr( (string) ( $size['label'] ?? '' ) ); ?>" class="regular-text" /></td>
						<td><input type="number" min="0" step="any" name="irz_product[sizes][width][]" value="<?php echo esc_attr( (string) ( $size['width'] ?? '' ) ); ?>" class="small-text" /></td>
						<td><input type="number" min="0" step="any" name="irz_product[sizes][height][]" value="<?php echo esc_attr( (string) ( $size['height'] ?? '' ) ); ?>" class="small-text" /></td>
						<td><input type="number" min="0" step="any" name="irz_product[sizes][factor][]" value="<?php echo esc_attr( (string) ( $size['factor'] ?? '' ) ); ?>" class="small-text" placeholder="1" /></td>
						<td><input type="number" min="0" step="any" name="irz_product[sizes][price_add][]" value="<?php echo esc_attr( (string) ( $size['price_add'] ?? '' ) ); ?>" class="small-text" placeholder="0" /></td>
						<td><button type="button" class="button-link-delete" data-irz-remove><?php echo esc_html__( 'حذف', 'iranzamin-core' ); ?></button></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><button type="button" class="button" data-irz-add><?php echo esc_html__( 'افزودن سایز', 'iranzamin-core' ); ?></button></p>
	</div>

	<h4><?php echo esc_html__( 'ابعاد سفارشی (متراژ)', 'iranzamin-core' ); ?></h4>
	<table class="form-table" role="presentation"><tbody>
		<tr>
			<th scope="row"><?php echo esc_html__( 'محدوده مجاز (سانتی‌متر)', 'iranzamin-core' ); ?></th>
			<td>
				<label><?php echo esc_html__( 'عرض از', 'iranzamin-core' ); ?> <input type="number" min="0" step="any" name="irz_product[custom_min_w]" value="<?php echo esc_attr( (string) $custom_size['min_w'] ); ?>" class="small-text" /></label>
				<label><?php echo esc_html__( 'تا', 'iranzamin-core' ); ?> <input type="number" min="0" step="any" name="irz_product[custom_max_w]" value="<?php echo esc_attr( (string) $custom_size['max_w'] ); ?>" class="small-text" /></label>
				&nbsp;
				<label><?php echo esc_html__( 'ارتفاع از', 'iranzamin-core' ); ?> <input type="number" min="0" step="any" name="irz_product[custom_min_h]" value="<?php echo esc_attr( (string) $custom_size['min_h'] ); ?>" class="small-text" /></label>
				<label><?php echo esc_html__( 'تا', 'iranzamin-core' ); ?> <input type="number" min="0" step="any" name="irz_product[custom_max_h]" value="<?php echo esc_attr( (string) $custom_size['max_h'] ); ?>" class="small-text" /></label>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="irz-custom-min-sqm"><?php echo esc_html__( 'حداقل متراژ محاسباتی (متر مربع)', 'iranzamin-core' ); ?></label></th>
			<td>
				<input type="number" min="0" step="any" id="irz-custom-min-sqm" name="irz_product[custom_min_sqm]" value="<?php echo esc_attr( (string) $custom_size['min_sqm'] ); ?>" class="small-text" />
				<p class="description"><?php echo esc_html__( 'اگر متراژ سفارش از این مقدار کمتر باشد، همین مقدار محاسبه می‌شود (۰ = غیرفعال). قیمت واحد را برای این حالت «نرخ هر متر مربع» وارد کنید.', 'iranzamin-core' ); ?></p>
			</td>
		</tr>
	</tbody></table>

	<h3><?php echo esc_html__( '۴) صفحات و یک‌رو/دورو', 'iranzamin-core' ); ?></h3>
	<table class="form-table" role="presentation"><tbody>
		<tr>
			<th scope="row"><?php echo esc_html__( 'تعداد صفحات', 'iranzamin-core' ); ?></th>
			<td>
				<label><input type="checkbox" name="irz_product[pages_enabled]" value="1" <?php checked( ! empty( $P['pages']['enabled'] ) ); ?> /> <?php echo esc_html__( 'این محصول صفحه دارد (مثل کاتالوگ و بروشور)', 'iranzamin-core' ); ?></label>
				&nbsp;
				<label><?php echo esc_html__( 'حداقل', 'iranzamin-core' ); ?> <input type="number" min="1" name="irz_product[pages_min]" value="<?php echo esc_attr( (string) $P['pages']['min'] ); ?>" class="small-text" /></label>
				<label><?php echo esc_html__( 'حداکثر (۰ = نامحدود)', 'iranzamin-core' ); ?> <input type="number" min="0" name="irz_product[pages_max]" value="<?php echo esc_attr( (string) $P['pages']['max'] ); ?>" class="small-text" /></label>
				<p class="description"><?php echo esc_html__( 'با فعال بودن، «قیمت واحد» به ازای هر صفحه در نظر گرفته می‌شود و در تعداد و صفحات ضرب می‌شود.', 'iranzamin-core' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php echo esc_html__( 'یک‌رو / دورو', 'iranzamin-core' ); ?></th>
			<td>
				<label><input type="checkbox" name="irz_product[sides_enabled]" value="1" <?php checked( ! empty( $P['sides']['enabled'] ) ); ?> /> <?php echo esc_html__( 'امکان انتخاب چاپ دورو', 'iranzamin-core' ); ?></label>
				&nbsp;
				<label><?php echo esc_html__( 'ضریب دورو:', 'iranzamin-core' ); ?> <input type="number" min="1" step="any" name="irz_product[double_factor]" value="<?php echo esc_attr( (string) $P['sides']['double_factor'] ); ?>" class="small-text" /></label>
			</td>
		</tr>
	</tbody></table>

	<h3><?php echo esc_html__( '۵) ویژگی‌ها (از کتابخانه نرخ‌ها)', 'iranzamin-core' ); ?></h3>
	<p class="description"><?php echo esc_html__( 'گروه‌های مرتبط با این محصول را فعال کنید. فیلدهای override را خالی بگذارید تا نرخ کتابخانه اعمال شود. کتابخانه در منوی «چاپ ایران‌زمین ← قیمت‌گذاری و نرخ‌ها» مدیریت می‌شود.', 'iranzamin-core' ); ?></p>
	<?php foreach ( (array) $library['attribute_groups'] as $group_key => $group ) : ?>
		<?php
		$is_enabled  = in_array( $group_key, (array) $P['attr_groups'], true );
		$override_id = 'irz-ov-' . sanitize_html_class( $group_key );
		?>
		<div class="irz-attr-group" style="border:1px solid #dcdcde;padding:10px;margin-bottom:10px;background:#fff;">
			<label>
				<input type="checkbox" name="irz_product[attr_groups][]" value="<?php echo esc_attr( $group_key ); ?>"
					<?php checked( $is_enabled ); ?> data-irz-toggle="#<?php echo esc_attr( $override_id ); ?>" />
				<strong><?php echo esc_html( $group['label'] ); ?></strong> <code><?php echo esc_html( $group_key ); ?></code>
			</label>
			<div id="<?php echo esc_attr( $override_id ); ?>" style="margin-top:8px;">
				<table class="widefat striped" style="max-width:640px;">
					<thead><tr>
						<th><?php echo esc_html__( 'گزینه', 'iranzamin-core' ); ?></th>
						<th><?php echo esc_html__( 'نرخ کتابخانه', 'iranzamin-core' ); ?></th>
						<th><?php echo esc_html__( 'override افزایش واحد', 'iranzamin-core' ); ?></th>
						<th><?php echo esc_html__( 'override ضریب', 'iranzamin-core' ); ?></th>
					</tr></thead>
					<tbody>
						<?php foreach ( (array) $group['options'] as $option_key => $option ) : ?>
							<tr>
								<td><?php echo esc_html( $option['label'] ); ?> <code><?php echo esc_html( $option_key ); ?></code></td>
								<td>
									<?php
									echo esc_html(
										sprintf(
											'+%s / ×%s',
											(string) ( $option['price_add'] ?? 0 ),
											(string) ( $option['factor'] ?? 1 )
										)
									);
									?>
								</td>
								<td><input type="number" min="0" step="any" class="small-text" placeholder="—"
									name="irz_product[attr_overrides][<?php echo esc_attr( $group_key ); ?>][<?php echo esc_attr( $option_key ); ?>][price_add]"
									value="<?php echo esc_attr( (string) ( $P['attr_overrides'][ $group_key ][ $option_key ]['price_add'] ?? '' ) ); ?>" /></td>
								<td><input type="number" min="0" step="any" class="small-text" placeholder="—"
									name="irz_product[attr_overrides][<?php echo esc_attr( $group_key ); ?>][<?php echo esc_attr( $option_key ); ?>][factor]"
									value="<?php echo esc_attr( (string) ( $P['attr_overrides'][ $group_key ][ $option_key ]['factor'] ?? '' ) ); ?>" /></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	<?php endforeach; ?>

	<h3><?php echo esc_html__( '۶) خدمات تکمیلی (از کتابخانه نرخ‌ها)', 'iranzamin-core' ); ?></h3>
	<table class="widefat striped" style="max-width:860px;">
		<thead><tr>
			<th><?php echo esc_html__( 'فعال', 'iranzamin-core' ); ?></th>
			<th><?php echo esc_html__( 'خدمت', 'iranzamin-core' ); ?></th>
			<th><?php echo esc_html__( 'نرخ کتابخانه', 'iranzamin-core' ); ?></th>
			<th><?php echo esc_html__( 'override قیمت', 'iranzamin-core' ); ?></th>
			<th><?php echo esc_html__( 'override نوع', 'iranzamin-core' ); ?></th>
		</tr></thead>
		<tbody>
			<?php foreach ( (array) $library['services'] as $service_key => $service ) : ?>
				<?php $service_enabled = in_array( $service_key, (array) $P['services'], true ); ?>
				<tr>
					<td><input type="checkbox" name="irz_product[services][]" value="<?php echo esc_attr( $service_key ); ?>" <?php checked( $service_enabled ); ?> /></td>
					<td><?php echo esc_html( $service['label'] ); ?> <code><?php echo esc_html( $service_key ); ?></code></td>
					<td><?php echo esc_html( sprintf( '%s (%s)', (string) ( $service['price'] ?? 0 ), $service_types[ $service['type'] ?? 'fixed' ] ?? '' ) ); ?></td>
					<td><input type="number" min="0" step="any" class="small-text" placeholder="—"
						name="irz_product[service_overrides][<?php echo esc_attr( $service_key ); ?>][price]"
						value="<?php echo esc_attr( (string) ( $P['service_overrides'][ $service_key ]['price'] ?? '' ) ); ?>" /></td>
					<td>
						<select name="irz_product[service_overrides][<?php echo esc_attr( $service_key ); ?>][type]">
							<option value=""><?php echo esc_html__( '— ارث —', 'iranzamin-core' ); ?></option>
							<?php foreach ( $service_types as $type_key => $type_label ) : ?>
								<option value="<?php echo esc_attr( $type_key ); ?>" <?php selected( (string) ( $P['service_overrides'][ $service_key ]['type'] ?? '' ), $type_key ); ?>><?php echo esc_html( $type_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<h3><?php echo esc_html__( '۷) تخفیف‌ها', 'iranzamin-core' ); ?></h3>
	<p class="description"><?php echo esc_html__( 'موتور قیمت‌گذاری به‌صورت خودکار «بهترین» تخفیف مجاز را سمت سرور اعمال می‌کند (درصدی یا مبلغ ثابت، با شرط حداقل تعداد اختیاری).', 'iranzamin-core' ); ?></p>
	<div data-irz-repeater>
		<table class="widefat striped" style="max-width:760px;">
			<thead><tr>
				<th><?php echo esc_html__( 'عنوان', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'نوع', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'مقدار', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'حداقل تعداد', 'iranzamin-core' ); ?></th>
				<th></th>
			</tr></thead>
			<tbody data-irz-rows>
				<?php
				$discounts = ! empty( $P['discounts'] ) ? $P['discounts'] : array( array( 'label' => '', 'type' => 'percent', 'value' => '', 'min_qty' => '' ) );
				foreach ( $discounts as $discount ) :
					?>
					<tr>
						<td><input type="text" name="irz_product[discounts][label][]" value="<?php echo esc_attr( (string) ( $discount['label'] ?? '' ) ); ?>" class="regular-text" /></td>
						<td>
							<select name="irz_product[discounts][type][]">
								<?php foreach ( $discount_types as $dtype_key => $dtype_label ) : ?>
									<option value="<?php echo esc_attr( $dtype_key ); ?>" <?php selected( (string) ( $discount['type'] ?? 'percent' ), $dtype_key ); ?>><?php echo esc_html( $dtype_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
						<td><input type="number" min="0" step="any" name="irz_product[discounts][value][]" value="<?php echo esc_attr( (string) ( $discount['value'] ?? '' ) ); ?>" class="small-text" /></td>
						<td><input type="number" min="0" name="irz_product[discounts][min_qty][]" value="<?php echo esc_attr( (string) ( $discount['min_qty'] ?? '' ) ); ?>" class="small-text" placeholder="0" /></td>
						<td><button type="button" class="button-link-delete" data-irz-remove><?php echo esc_html__( 'حذف', 'iranzamin-core' ); ?></button></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><button type="button" class="button" data-irz-add><?php echo esc_html__( 'افزودن تخفیف', 'iranzamin-core' ); ?></button></p>
	</div>

	<h3><?php echo esc_html__( '۸) قواعد شرطی (ضریب بر اساس انتخاب)', 'iranzamin-core' ); ?></h3>
	<p class="description"><?php echo esc_html__( 'اگر گزینه مشخصی انتخاب شود، ضریب روی مبلغ چاپ اعمال می‌شود. برای «سفارش فوری» در آینده از همین سازوکار یا فیلتر irz_pricing_result استفاده می‌شود.', 'iranzamin-core' ); ?></p>
	<div data-irz-repeater>
		<table class="widefat striped" style="max-width:640px;">
			<thead><tr>
				<th><?php echo esc_html__( 'اگر این گزینه انتخاب شود', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'ضریب', 'iranzamin-core' ); ?></th>
				<th></th>
			</tr></thead>
			<tbody data-irz-rows>
				<?php
				$rules = ! empty( $P['rules'] ) ? $P['rules'] : array( array( 'attr' => '', 'option' => '', 'factor' => '' ) );
				foreach ( $rules as $rule ) :
					$current_pair = ! empty( $rule['attr'] ) ? $rule['attr'] . ':' . $rule['option'] : '';
					?>
					<tr>
						<td>
							<select name="irz_product[rules][pair][]">
								<option value=""><?php echo esc_html__( '— انتخاب کنید —', 'iranzamin-core' ); ?></option>
								<?php foreach ( (array) $library['attribute_groups'] as $group_key => $group ) : ?>
									<optgroup label="<?php echo esc_attr( $group['label'] ); ?>">
										<?php foreach ( (array) $group['options'] as $option_key => $option ) : ?>
											<?php $pair_value = $group_key . ':' . $option_key; ?>
											<option value="<?php echo esc_attr( $pair_value ); ?>" <?php selected( $current_pair, $pair_value ); ?>>
												<?php echo esc_html( $option['label'] ); ?>
											</option>
										<?php endforeach; ?>
									</optgroup>
								<?php endforeach; ?>
							</select>
						</td>
						<td><input type="number" min="0" step="any" name="irz_product[rules][factor][]" value="<?php echo esc_attr( (string) ( $rule['factor'] ?? '' ) ); ?>" class="small-text" placeholder="1" /></td>
						<td><button type="button" class="button-link-delete" data-irz-remove><?php echo esc_html__( 'حذف', 'iranzamin-core' ); ?></button></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><button type="button" class="button" data-irz-add><?php echo esc_html__( 'افزودن قاعده', 'iranzamin-core' ); ?></button></p>
	</div>

	<hr />
	<p class="description">
		<?php echo esc_html__( 'هر تغییر در این کارت نرخ → نسخه قوانین قیمت‌گذاری افزایش می‌یابد و روی سفارش‌های آینده ثبت می‌شود؛ سفارش‌های قبلی تغییر نمی‌کنند. قیمت همیشه سمت سرور و بر اساس همین کارت محاسبه می‌شود.', 'iranzamin-core' ); ?>
	</p>
</div>
