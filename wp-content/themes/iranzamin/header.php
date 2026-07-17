<?php
/**
 * هدر قالب — تا جایگزینی با Elementor Theme Builder.
 *
 * @package Iranzamin
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e( 'رفتن به محتوا', 'iranzamin' ); ?></a>
<header class="site-header">
	<div class="irz-container site-header-inner">
		<?php
		if ( has_custom_logo() ) {
			the_custom_logo();
		} else {
			?>
			<a class="site-title" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
			<?php
		}
		?>
		<nav class="site-nav" aria-label="<?php esc_attr_e( 'منوی اصلی', 'iranzamin' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'fallback_cb'    => false,
					'depth'          => 2,
				)
			);
			?>
		</nav>
	</div>
</header>
