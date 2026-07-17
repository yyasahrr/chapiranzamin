<?php
/**
 * ویوی متاباکس «اطلاعات سازمان».
 *
 * @var array $org_fields نگاشت key → [label, type, value, readonly] (از IRZ_Admin).
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;
?>
<table class="form-table" role="presentation">
	<tbody>
		<?php foreach ( $org_fields as $key => $field ) : ?>
			<tr>
				<th scope="row">
					<label for="irz-field-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
				</th>
				<td>
					<?php if ( 'textarea' === $field['type'] ) : ?>
						<textarea id="irz-field-<?php echo esc_attr( $key ); ?>"
								  name="irz_org_fields[<?php echo esc_attr( $key ); ?>]"
								  rows="3" class="large-text"><?php echo esc_textarea( (string) $field['value'] ); ?></textarea>
					<?php else : ?>
						<input type="text" id="irz-field-<?php echo esc_attr( $key ); ?>"
							   name="irz_org_fields[<?php echo esc_attr( $key ); ?>]"
							   value="<?php echo esc_attr( (string) $field['value'] ); ?>"
							   class="regular-text"
							   <?php echo ! empty( $field['readonly'] ) ? 'readonly' : ''; ?> />
						<?php if ( ! empty( $field['readonly'] ) ) : ?>
							<p class="description"><?php echo esc_html__( 'برای تغییر نام سازمان، عنوان همین صفحه را ویرایش کنید.', 'iranzamin-core' ); ?></p>
						<?php endif; ?>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
