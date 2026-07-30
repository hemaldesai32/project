<?php
/**
 * Single post template.
 *
 * @package AlumniPortal
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<section class="common-section">
		<div class="custom-container">
			<div class="title-box" data-aos="fade-up">
				<h2><?php the_title(); ?></h2>
			</div>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="alumni-image-card" data-aos="fade-up">
					<?php the_post_thumbnail( 'large', array( 'class' => 'br-30' ) ); ?>
				</div>
			<?php endif; ?>
			<div class="alumni-page-content" data-aos="fade-up">
				<?php
				the_content();
				wp_link_pages();
				?>
			</div>
		</div>
	</section>
	<?php
endwhile;

get_footer();
