<?php
/**
 * فوتر قالب — تا جایگزینی با Elementor Theme Builder.
 *
 * @package Iranzamin
 */

defined( 'ABSPATH' ) || exit;
?>
<footer class="site-footer">
	<div class="irz-container">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'footer',
				'container'      => false,
				'fallback_cb'    => false,
				'depth'          => 1,
			)
		);
		?>
		<p class="site-copy">&copy; <?php echo esc_html( date_i18n( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
