<?php
/*
 * Template Name: Resource Center Page Template
 */
get_header(); ?>

<!-- Banner Section -->
<section class="banner-section bmgf-banner-section resource-center-banner-section" style="background: url('<?php echo esc_url(get_field("banner_background")); ?>');">
    <div class="banner-main-box">
        <h1><?php echo esc_html(get_field("banner_text")); ?></h1>
    </div>
</section>

<!-- Tabs Section -->
<section class="resource-center-tabs-section common-section">
    <div class="custom-container">
        <div class="common-tabs-box">
            <ul class="resp-tabs-list hor_1" id="myTab1">
                <?php
                $term = get_term_by( 'slug', get_query_var( 'term' ), get_query_var( 'taxonomy' ) );
                $termres = get_terms(
                    array(
                        'taxonomy'   => 'resource_category',
                        'hide_empty' => true,
                         // 'orderby' => 'tag_ID',
                    )
                ); 
				?>
				<li data-category="all" class="active-tab">All</li> <!-- First tab for all resources -->
				<?php foreach ($termres as $termr) { ?>
					<li data-category="<?php echo esc_attr($termr->slug); ?>"><?php echo esc_html($termr->name); ?></li>
				<?php } ?>
			</ul>

			<div class="spinner" style="display: none;">
				<div class="rect1" style="background-color:#465ca0;"></div>
				<div class="rect2" style="background-color:#465ca0;"></div>
				<div class="rect3" style="background-color:#465ca0;"></div>
				<div class="rect4" style="background-color:#465ca0;"></div>
				<div class="rect5" style="background-color:#465ca0;"></div>
        	</div>
			<!-- The container where posts will be dynamically loaded -->
			<div class="resp-tabs-container hor_1" id="resource-posts-container">
				<!-- Initial content for All tab here -->
			</div>
		</div>
    </div>
</section>

<?php get_footer(); ?>
