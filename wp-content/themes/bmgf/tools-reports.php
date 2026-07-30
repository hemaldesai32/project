<?php
/*Template Name: Tools & Reports*/

get_header();

?>
<!-- <section class="inner-banner-section" style="background-image: url(<?php //echo get_field('banner_image'); ?>);">
</section>
 -->
<div class="tab-box">
    <ul class="center-box animated-box">
        <li><a href="#tools" title="Tools">Tools</a></li>
        <li><a href="#reports" title="Reports">Reports</a></li>
    </ul>
</div>

<section id="" class="project-list-section common-section">
    <div class="custom-container">
		 <div class="back-box">
		    <a href="/bmgf/"><i class="fa fa-long-arrow-left" aria-hidden="true"></i>Back to Home</a>
		</div>
	</div>
</section>

<?php

	$terms = get_terms('tool_report',array('order' => 'DESC')); 
	
	if ( ! empty( $terms ) && is_array( $terms ) ) {

		$paged = get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1;

	    foreach ( $terms as $term )  {  
	       $args = array(
	       	'post_type' => 'tools_reports',
	        'posts_per_page' => 3,
			'paged' => $paged,
			'order' => 'ASC',

	        'tax_query' => array(
	            array(
	                'taxonomy' => 'tool_report',
	                'field' => 'slug',
	                'terms' => $term->slug,
	            ),
	        ),
	    );
	       $loop = new WP_Query($args);  
           		if($loop -> have_posts()): 
?>

<section id="<?php echo $term ->slug; ?>" class="project-list-section common-section">
    <div class="custom-container">
       <!--  <div class="back-box">
            <a href="/"><i class="fa fa-long-arrow-left" aria-hidden="true"></i>Back to Home</a>
        </div> -->
        <div class="title-box">
            <h2><?php echo $term->name; ?> </h2>
        </div>
        <div class="row">
            <?php
            	while($loop -> have_posts()): $loop -> the_post();
			?>
                <div class="col-md-4">
                    <div class="common-box">
                        <img src="<?php echo get_field('image'); ?>" alt="project-1" loading="lazy">
                        <a target="_blank" href="<?php echo get_field('download_button_link'); ?>" title="<?php the_title(); ?>">
                            <h3><?php the_title(); ?></h3>
                        </a>
                        <!-- <p><?php //echo get_field('description'); ?></p> -->
                         <a target="_blank" href="<?php echo get_field('download_button_link'); ?>" class="common-btn aos-init aos-animate" data-aos="zoom-in" title="<?php echo get_field('download_button_title'); ?>">
                            <?php echo get_field('download_button_title'); ?>

                        </a>
                    </div>
                </div>
          <?php endwhile; ?>
        </div>
	    <div class="pagination">
		    <?php 
		    global $loop;

			$big = 999999999;
			   echo paginate_links( array(
				'base' => str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) ),
				'format' => '?paged=%#%',
				'current' => max( 1, get_query_var('paged') ),
				'total' => $loop->max_num_pages,
				'next_text' => __('Next »'),
				));		    
			    wp_reset_postdata();
		    ?>
	    </div>
    </div>
</section>
<?php   endif; 
		} 
	}
?>

<?php get_footer(); ?>