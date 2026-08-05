<?php

/**

 * The main template file

 *

 * This is the most generic template file in a WordPress theme

 * and one of the two required files for a theme (the other being style.css).

 * It is used to display a page when nothing more specific matches a query.

 * E.g., it puts together the home page when no home.php file exists.

 *

 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/

 *

 * @package bgmf HTML

 */



get_header();

?>



<section class="banner-section bmgf-banner-section" style="background: url('<?php echo get_field('banner_background'); ?>');"

    >

    <div class="banner-main-box">

        <h1><?php echo get_field('banner_text'); ?></h1>

    </div>

</section>

<section class="about-project-section common-section" id="about-us">

    <div class="custom-container ">

        <div class="about-project-left">

            <img src="<?php echo get_field('image_left'); ?>" alt="abt-project-right-img" loading="lazy">

        </div>

        <div class="about-project-right">

            <div class="title-box">

                <h2><?php echo get_field('title_right'); ?></h2>

            </div>

            <?php echo get_field('content_right'); ?>

        </div>

    </div>

</section>

<section class="desired-outcomes-project-section common-section">

    <div class="custom-container ">

        <div class="title-box">

            <h2><?php echo get_field('heading'); ?></h2>

        </div>

        <p class="text-box"><?php echo get_field('heading_title'); ?></p>

        <div class="row">

            <div class="col-md-3">

                <div class="common-project-box">

                    <!-- <div class="top-count"> <span>01</span></div> -->

                    <h3><?php echo get_field('bundled_title'); ?></h3>

                    <p><?php echo get_field('bundled_content'); ?></p>

                </div>

            </div>

            <div class="col-md-3">

                <div class="common-project-box">

                    <!-- <div class="top-count"> <span>02</span></div> -->

                    <h3><?php echo get_field('gendered_title'); ?></h3>

                    <p><?php echo get_field('gendered_content'); ?></p>

                </div>

            </div>

            <div class="col-md-3">

                <div class="common-project-box">

                    <!-- <div class="top-count"> <span>03</span></div> -->

                    <h3><?php echo get_field('serving_title'); ?></h3>

                    <p><?php echo get_field('serving_content'); ?></p>

                </div>

            </div>

            <div class="col-md-3">

                <div class="common-project-box">

                    <!-- <div class="top-count"> <span>04</span></div> -->

                    <h3><?php echo get_field('upskilling_title'); ?></h3>

                    <p><?php echo get_field('upskilling_content'); ?></p>

                </div>

            </div>

        </div>

    </div>

</section>

<section id="methodology" class="methodology-approach-section common-section">

    <div class="custom-container">

        <div class="title-box">

            <a href="<?php echo get_field('heading_link'); ?>"><h2><?php echo get_field('main_heading'); ?></h2></a>

            <p class="text-box"><?php echo get_field('description'); ?></p>

        </div>

        <!-- <img src="images/MSC-infographic.png" alt="MSC-infographic"> -->

        <div id="agent-section" class="agent-life-cycle-box clearfix">

            <div class="main-box clearfix">



                <div class="common-box bottom-title">

                    <a href="javascript:void(0);" title="Identification of program support partners">

                        <img src="<?php echo get_field('identification_image'); ?>" class="Section-1" alt="identification_image" loading="lazy">

                        <div class="hover-box">

                            <!-- <span>View</span> -->

                        </div>

                        <div class="round"></div>

                        <h3><?php echo get_field('identification_title'); ?> </h3>

                    </a>

                </div>

                <div class="common-box top-title">

                    <a href="javascript:void(0);" title="Demand and supply-side research">

                        <h3 class="desktop-text"><?php echo get_field('demand_title'); ?></h3>

                        <!-- <div class="round"></div> -->

                        <img class="normal-img desktop-img" src="<?php echo get_field('demand_image'); ?>" alt="Section-1.png" loading="lazy">

                        <img src="<?php echo get_field('demand_mobile_image'); ?>" alt="mobile-2.png" class="mobile-img" loading="lazy">

                        <h3 class="mobile-text"><?php echo get_field('demand_title'); ?></h3>

                    </a>

                </div>

                <div class="common-box bottom-title">

                    <a href="javascript:void(0);" title="Product design" class="normal-img">

                        <img src="<?php echo get_field('product_image'); ?>" alt="Section-2.png" loading="lazy">

                        <div class="hover-box">

                        </div>

                        <!-- <div class="round"></div> -->

                        <h3><?php echo get_field('product_title'); ?></h3>

                    </a>

                </div>

                <div class="common-box top-title">

                    <a href="javascript:void(0);" title="Float Management">

                        <h3 class="desktop-text"><?php echo get_field('float_title'); ?></h3>



                        <img src="<?php echo get_field('float_image'); ?>" class="normal-img desktop-img" alt="float_image" loading="lazy">

                        <img src="<?php echo get_field('float_mobile_image'); ?>" alt="Section-1.png" class="mobile-img" loading="lazy">

                        <h3 class="mobile-text"><?php echo get_field('float_title'); ?></h3>

                    </a>

                </div>

                <div class="common-box bottom-title">

                    <a href="javascript:void(0);" title="Grievance and Risk Management">

                        <img src="<?php echo get_field('grievance_image'); ?>" alt="grievance_image" class="normal-img" loading="lazy">

                        <div class="round"></div>

                        <h3><?php echo get_field('grievance_title'); ?></h3>

                    </a>

                </div>

            </div>

        </div>

    </div>

</section>

<section id="resource-center" class="tabs-section common-section">

    <div class="custom-container ">

        <div class="title-box">

            <h2><?php echo get_field('resource_title'); ?></h2>

        </div>

        <div class="common-tabs-box">

            <ul class="resp-tabs-list hor_1" id="myTab">

                <?php 

                $term = get_term_by( 'slug', get_query_var( 'term' ), get_query_var( 'taxonomy' ) );

                $termres = get_terms(

                    array(

                        'taxonomy'   => 'resource_category',

                        'hide_empty' => true,

                                // 'orderby' => 'tag_ID',

                    )

                ); 

                if ( ! empty( $termres ) && is_array( $termres ) ) {

                    foreach ( $termres as $termr )  { 

                        ?>

                        <li>

                            <span><img src="<?php echo get_field('image', $termr); ?>" alt="resource-image" loading="lazy"></span> <?php echo $termr->name; ?>

                        </li>

                        <?php

                    }

                }

                ?>

            </ul>

            <div class="resp-tabs-container hor_1">

                <?php 

                        //echo $cat->slug;

                if ( ! empty( $termres ) && is_array( $termres ) ) {

                    if ( get_query_var( 'paged' ) ) {
                        $paged = get_query_var( 'paged' );
                    } elseif ( get_query_var( 'page' ) ) {
                        $paged = get_query_var( 'page' );
                    }
                    else {
                        $paged = 1;
                    }

                    foreach ( $termres as $termr )  {  

                     $args = array('post_type' => 'resource',

                        'posts_per_page' => 3,

                        'paged' => $paged,

                        'tax_query' => array(

                            array(

                                'taxonomy' => 'resource_category',

                                'field' => 'term_id',

                                'terms' => $termr->term_id

                            ),

                        ),

                    );

                     $loop = new WP_Query($args); 
//                      print_r($tags);
						// if($termr->term_id != 57):

                     ?>

                     <div class="" id="category_<?php echo $termr ->slug; ?>">

                        <div class="row">

                           <?php 
                           $i= 0;
                           if($loop -> have_posts()): 

                            while($loop -> have_posts()): $loop -> the_post();

                                    // $term = get_field('resource_category');

                                    // print_r($term);

                                    //  if ($termr ->slug == $term->slug) {
                                ?>

                                <div class="col-md-4">

                                    <div class="resource-box">

                                        <div class="img-box">
				
                                          <?php if($termr ->slug == 'events') {?>
                                            	<a href="<?php the_permalink(); ?>" >
                                          <?php }else if (get_field('video_icon') != '') {  ?>
                                                <a href="" class="title-name" data-toggle="modal" data-target="#video-<?php echo $i;?>">
                                                <!-- Modal -->
                                                <div class="modal fade" id="video-<?php echo $i;?>" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true"style=" ">
                                                  <div class="modal-dialog modal-dialog-centered" role="document" >
                                                    <div class="modal-content">
                                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                          <span aria-hidden="true">&times;</span>
                                                        </button>
                                                        <iframe width="700" height="400" id="youtubelink" src="<?php echo get_field('youtube_video_link') ; ?>" frameborder="0" allowfullscreen></iframe>
                                                    </div>
                                                  </div>
                                                </div>
                                          <?php }else{ ?>
												<a href="<?php echo get_field('link'); ?>" target="_blank">
										  <?php } ?>

                                                    <img src="<?php echo get_field('resource_image'); ?>" alt="resource-1" loading="lazy">
                                                </a> 

                                            <?php if($termr ->slug == 'videos-and-podcasts') {
													
													if (get_field('video_icon') != '') { 
												?>
													<a href="<?php echo get_field('youtube_video_link') ; ?>" data-toggle="modal" data-target="#video-<?php echo $i;?>">
                                                        <img class="video-icon" src="<?php echo get_field('video_icon'); ?>" alt="video-icon" loading="lazy">
                                                     </a>

													<?php }else{?>
                                                        <img class="video-icon" src="<?php echo get_field('podcasts_icon'); ?>" alt="podcats-icon" loading="lazy">
                                                <?php 
                                                    }
                                                } ?>	
											</a>
                                        </div>
                                        <?php if($termr ->slug == 'events') {?>
                                            <a href="<?php the_permalink(); ?>"><h3><?php the_title(); ?></h3></a>
                                        <?php }else if (get_field('video_icon') != '') {  ?>
                                            <a href="" data-toggle="modal" data-target=#video-<?php echo $i;?>><h3><?php the_title(); ?></h3></a>
                                        <?php }else{ ?> 
                                            <a href="<?php echo get_field('link'); ?>" target="_blank"><h3><?php the_title(); ?></h3></a>
                                        <?php } ?>

                                        <div class="btn-box">

                                            <?php if($termr ->slug == 'events') {?>
                                            <a href="<?php the_permalink(); ?>" class="common-btn aos-init aos-animate" data-aos="zoom-in" title="Read more">
                                                Read more <svg class="arrow" width="27" height="27" viewBox="0 0 27 27" fill="none" xmlns="http://www.w3.org/2000/svg">

                                                <path fill-rule="evenodd" clip-rule="evenodd" d="M5.09846 19.2357C5.45043 19.7384 6.14327 19.8605 6.64594 19.5086L19.0113 10.8502L17.567 19.0408C17.4605 19.6452 17.864 20.2215 18.4684 20.3281C19.0727 20.4346 19.6489 20.0311 19.7556 19.4268L21.6656 8.59436C21.7721 7.99011 21.3686 7.41383 20.7644 7.3072L9.93194 5.39723C9.32761 5.29065 8.75133 5.69417 8.64478 6.29851C8.5382 6.90284 8.94172 7.47912 9.54606 7.58567L17.7367 9.0299L5.37132 17.6882C4.86865 18.0402 4.74649 18.733 5.09846 19.2357Z"></path>
                                                </svg>

                                            </a>
                                            <?php }else{ 
                                                    if (get_field('video_icon') != '') { 
                                            ?>
                                                <a href="" class="common-btn aos-init aos-animate" target="_blank" data-aos="zoom-in" title="Read more" data-toggle="modal" data-target="#video-<?php echo $i;?>">
                                                Read more <svg class="arrow" width="27" height="27" viewBox="0 0 27 27" fill="none" xmlns="http://www.w3.org/2000/svg">

                                                <path fill-rule="evenodd" clip-rule="evenodd" d="M5.09846 19.2357C5.45043 19.7384 6.14327 19.8605 6.64594 19.5086L19.0113 10.8502L17.567 19.0408C17.4605 19.6452 17.864 20.2215 18.4684 20.3281C19.0727 20.4346 19.6489 20.0311 19.7556 19.4268L21.6656 8.59436C21.7721 7.99011 21.3686 7.41383 20.7644 7.3072L9.93194 5.39723C9.32761 5.29065 8.75133 5.69417 8.64478 6.29851C8.5382 6.90284 8.94172 7.47912 9.54606 7.58567L17.7367 9.0299L5.37132 17.6882C4.86865 18.0402 4.74649 18.733 5.09846 19.2357Z"></path>
                                                </svg>
                                            </a>
                                            <?php }else{ ?>
                                                <a href="<?php echo get_field('link'); ?>" class="common-btn aos-init aos-animate" target="_blank" data-aos="zoom-in" title="Read more">
                                                Read more <svg class="arrow" width="27" height="27" viewBox="0 0 27 27" fill="none" xmlns="http://www.w3.org/2000/svg">

                                                <path fill-rule="evenodd" clip-rule="evenodd" d="M5.09846 19.2357C5.45043 19.7384 6.14327 19.8605 6.64594 19.5086L19.0113 10.8502L17.567 19.0408C17.4605 19.6452 17.864 20.2215 18.4684 20.3281C19.0727 20.4346 19.6489 20.0311 19.7556 19.4268L21.6656 8.59436C21.7721 7.99011 21.3686 7.41383 20.7644 7.3072L9.93194 5.39723C9.32761 5.29065 8.75133 5.69417 8.64478 6.29851C8.5382 6.90284 8.94172 7.47912 9.54606 7.58567L17.7367 9.0299L5.37132 17.6882C4.86865 18.0402 4.74649 18.733 5.09846 19.2357Z"></path>
                                                </svg>
                                            </a>
                                             <?php }
                                              } ?>

                                        </div>

                                    </div>

                                </div>

                            <?php 
                            $i++;
                                    // }

                        endwhile;

                    endif;

                    ?>

                </div>

                <div class="pagination">

                            <?php 
                            // $i=1;

                            $big = 999999999; // need an unlikely integer
                            echo paginate_links( array(

                                'base' => str_replace( $big, '%#%', esc_url(get_pagenum_link( $big ) ) ),

                                'format' => '?paged=%#%', 

                                'current' => max( 1, $paged ),

                                'total' => $loop->max_num_pages,  

                                'prev_text' => __( '<<'),

                                'next_text' => __( '>>'),     

                            ) );

                            wp_reset_postdata();

                            ?>

                        </div>

                    </div>

                <?php // endif;

                // $i++;
            }

        }

        ?>   

    </div>

</div>

</div>

</section>


<?php get_footer(); ?>