<?php
/**
 * ویوی متاباکس «اعضای سازمان».
 *
 * @var array $members   اعضای سازمان (از IRZ_Organization::members).
 * @var array $org_roles نقش‌های سازمانی قابل انتساب (از IRZ_Roles::org_roles).
 *
 * @package Iranzamin_Core
 */

defined( 'ABSPATH' ) || exit;
?>
<?php if ( empty( $members ) ) : ?>
	<p><?php echo esc_html__( 'هنوز عضوی به این سازمان متصل نشده است.', 'iranzamin-core' ); ?></p>
<?php else : ?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php echo esc_html__( 'کاربر', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'موبایل', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'نقش', 'iranzamin-core' ); ?></th>
				<th><?php echo esc_html__( 'حذف', 'iranzamin-core' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $members as $member ) : ?>
				<tr>
					<td>
						<strong><?php echo esc_html( $member['name'] ); ?></strong><br />
						<code><?php echo esc_html( $member['login'] ); ?></code>
					</td>
					<td dir="ltr"><?php echo esc_html( (string) $member['mobile'] ); ?></td>
					<td><?php echo esc_html( $org_roles[ $member['role'] ] ?? (string) $member['role'] ); ?></td>
					<td>
						<label>
							<input type="checkbox" name="irz_remove_members[]" value="<?php echo esc_attr( (string) $member['id'] ); ?>" />
							<?php echo esc_html__( 'حذف', 'iranzamin-core' ); ?>
						</label>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>

<hr />

<p>
	<label for="irz-add-member-login"><strong><?php echo esc_html__( 'افزودن عضو', 'iranzamin-core' ); ?></strong></label>
	<input type="text" id="irz-add-member-login" name="irz_add_member_login" class="widefat"
		   placeholder="<?php echo esc_attr__( 'شناسه کاربر، ایمیل یا نام کاربری', 'iranzamin-core' ); ?>" />
</p>
<p>
	<label for="irz-add-member-role"><?php echo esc_html__( 'نقش:', 'iranzamin-core' ); ?></label>
	<select id="irz-add-member-role" name="irz_add_member_role">
		<?php foreach ( $org_roles as $role => $label ) : ?>
			<option value="<?php echo esc_attr( $role ); ?>"><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
</p>
<p class="description">
	<?php echo esc_html__( 'برای اعمال تغییرات اعضا، روی «به‌روزرسانی» کلیک کنید. موبایل از اطلاعات Digits خوانده می‌شود.', 'iranzamin-core' ); ?>
</p>
