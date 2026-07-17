<?php
/**
 * قالب اصلی (fallback برای همه صفحات — المنتور/قالب‌های اختصاصی آن را بازنویسی می‌کنند).
 *
 * @package Iranzamin
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main irz-container">
	<?php
	if ( have_posts() ) :
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
				<?php
				if ( ! is_singular() ) :
					?>
					<h2 class="entry-title">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h2>
					<?php
				endif;
				the_content();
				?>
			</article>
			<?php
		endwhile;

		the_posts_pagination(
			array(
				'prev_text' => 'قبلی',
				'next_text' => 'بعدی',
			)
		);
	else :
		?>
		<p><?php esc_html_e( 'چیزی یافت نشد.', 'iranzamin' ); ?></p>
		<?php
	endif;
	?>
</main>
<?php
get_footer();
