<?php get_header(); ?>

<!-- banner start --><!--  -->
  <section class="banner-section inner-event-banner-section">
        <div class="banner-main-box">
            <h1><?php the_title(); ?></h1>
        </div>
    </section>
  <section class="event-inner-section common-section">
    <div class="custom-container">
        <div class="title-and-details image-title" >
           <?php echo get_field('resource_content') ;?>
        </div>
    </div>
  </section>

<?php get_footer(); ?>