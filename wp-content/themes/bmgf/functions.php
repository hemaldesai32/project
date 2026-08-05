<?php
/**
 * bmgf HTML functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package bmgf_HTML
 */

if ( ! defined( '_S_VERSION' ) ) {
	// Replace the version number of the theme on each release.
	define( '_S_VERSION', '1.0.0' );
}

/**
 * Sets up theme defaults and registers support for various WordPress features.
 *
 * Note that this function is hooked into the after_setup_theme hook, which
 * runs before the init hook. The init hook is too late for some features, such
 * as indicating support for post thumbnails.
 */
function bmgf_html_setup() {
	/*
		* Make theme available for translation.
		* Translations can be filed in the /languages/ directory.
		* If you're building a theme based on bmgf HTML, use a find and replace
		* to change 'bmgf-html' to the name of your theme in all the template files.
		*/
	load_theme_textdomain( 'bmgf-html', get_template_directory() . '/languages' );

	// Add default posts and comments RSS feed links to head.
	add_theme_support( 'automatic-feed-links' );

	/*
		* Let WordPress manage the document title.
		* By adding theme support, we declare that this theme does not use a
		* hard-coded <title> tag in the document head, and expect WordPress to
		* provide it for us.
		*/
	add_theme_support( 'title-tag' );

	/*
		* Enable support for Post Thumbnails on posts and pages.
		*
		* @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
		*/
	add_theme_support( 'post-thumbnails' );

	// This theme uses wp_nav_menu() in one location.
	register_nav_menus(
		array(
			'menu-1' => esc_html__( 'Primary Menu', 'bmgf-html' ),
			'event' => esc_html__( 'Events Menu', 'bmgf-html' ),
		)
	);

	/*
		* Switch default core markup for search form, comment form, and comments
		* to output valid HTML5.
		*/
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	// Set up the WordPress core custom background feature.
	add_theme_support(
		'custom-background',
		apply_filters(
			'bmgf_html_custom_background_args',
			array(
				'default-color' => 'ffffff',
				'default-image' => '',
			)
		)
	);

	// Add theme support for selective refresh for widgets.
	add_theme_support( 'customize-selective-refresh-widgets' );

	/**
	 * Add support for core custom logo.
	 *
	 * @link https://codex.wordpress.org/Theme_Logo
	 */
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 250,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
}
add_action( 'after_setup_theme', 'bmgf_html_setup' );

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 *
 * Priority 0 to make it available to lower priority callbacks.
 *
 * @global int $content_width
 */
function bmgf_html_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'bmgf_html_content_width', 640 );
}
add_action( 'after_setup_theme', 'bmgf_html_content_width', 0 );

/**
 * Register widget area.
 *
 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
 */
function bmgf_html_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar', 'bmgf-html' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Add widgets here.', 'bmgf-html' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'bmgf_html_widgets_init' );

/**
 * Enqueue scripts and styles.
 */
function bmgf_html_scripts() {

	wp_enqueue_style( 'animate', get_template_directory_uri().'/css/animate.css', array(), _S_VERSION );
	wp_enqueue_style( 'owl.carousel.min', get_template_directory_uri(). '/css/owl.carousel.min.css', array(), _S_VERSION );
	wp_enqueue_style( 'owl.theme.default.min', get_template_directory_uri(). '/css/owl.theme.default.min.css', array(), _S_VERSION );
	wp_enqueue_style( 'bootstrap-css', 'https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css', array(), _S_VERSION );
	wp_enqueue_style( 'easy-responsive', get_template_directory_uri(). '/css/easy-responsive-tabs.css', array(), _S_VERSION );
	wp_enqueue_style( 'pixie-main', get_template_directory_uri(). '/css/pixie-main.css', array(), _S_VERSION );
	wp_enqueue_style( 'pixie-media', get_template_directory_uri(). '/css/pixie-media.css', array(), _S_VERSION );

	//wp_style_add_data( 'bmgf-style', 'rtl', 'replace' );

	wp_enqueue_script( 'jquery-main-js', 'https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js', array(), _S_VERSION, true );
	wp_enqueue_script( 'popper-js', 'https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js', array(), _S_VERSION, true );
	wp_enqueue_script( 'cssmap-js', 'https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js', array(), _S_VERSION, true );
	wp_enqueue_script( 'owl.carousel.min',  get_template_directory_uri().'/js/owl.carousel.min.js', array(), _S_VERSION, true );
	wp_enqueue_script( 'easyResponsiveTabs-js', get_template_directory_uri() . '/js/easyResponsiveTabs.js', array(), _S_VERSION, true );
	wp_enqueue_script( 'pixie-js', get_template_directory_uri() . '/js/pixicustom.js', array(), _S_VERSION, true );
	
	wp_enqueue_script( 'theme-dark-mode-js', get_template_directory_uri() . '/js/theme-dark-mode.js', array(), _S_VERSION, true );
	
	// Localize script with AJAX URL
    wp_localize_script('pixie-js', 'ajax_object', array(
        'ajax_url' => admin_url('admin-ajax.php'),
    ));

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'bmgf_html_scripts' );

function add_defer_async_attributes($tag, $handle, $src) {
    // List of script handles to defer
    $scripts_to_defer = array(
        'easyResponsiveTabs-js',
        'pixie-js',
        'cssmap-js',
        'popper-js',
        'theme-dark-mode-js'
    );

    // List of script handles to async
    $scripts_to_async = array(
        'jquery-js'  // Example: only async if not required by other scripts
    );

    if (in_array($handle, $scripts_to_defer)) {
        return str_replace('<script ', '<script defer ', $tag);
    }

    if (in_array($handle, $scripts_to_async)) {
        return str_replace('<script ', '<script async ', $tag);
    }

    return $tag;
}
add_filter('script_loader_tag', 'add_defer_async_attributes', 10, 3);


function pagination_link() {
	global $wp_query;

	$total_pages = $wp_query->max_num_pages;
	print_r($post);
	if ($total_pages > 1){
		$current_page = max(1, get_query_var('paged'));

		echo paginate_links(array(
			'base' => get_pagenum_link(1) . '%_%',
			'format' => '/page/%#%',
			'current' => $current_page,
			'total' => $total_pages,
		));
	}
}

/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . '/inc/custom-header.php';

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . '/inc/template-tags.php';

/**
 * Functions which enhance the theme by hooking into WordPress.
 */
require get_template_directory() . '/inc/template-functions.php';

/**
 * Customizer additions.
 */
require get_template_directory() . '/inc/customizer.php';

/**
 * Load Jetpack compatibility file.
 */
if ( defined( 'JETPACK__VERSION' ) ) {
	require get_template_directory() . '/inc/jetpack.php';
}



function load_resources() {
    $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : 'all';
    $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
    
    $args = [
        'post_type' => 'resource',
		'post_status' => 'publish',
        'posts_per_page' => 9,
        'paged' => $page,
    ];

    if ($category !== 'all') {
        $args['tax_query'] = [
            [
                'taxonomy' => 'resource_category',
                'field' => 'slug',
                'terms' => $category,
            ],
        ];
    }

    $query = new WP_Query($args);

    if ($query->have_posts()) {
        echo '<div class="row">';
        while ($query->have_posts()) : $query->the_post(); 
		 // Get the categories associated with the current post
            $categories = get_the_terms(get_the_ID(), 'resource_category');
            $term_slug = $categories && !is_wp_error($categories) ? $categories[0]->slug : '';
		?>
		<div class="col-md-4">
			<div class="resource-box">
				<div class="img-box">
					<?php if (!empty($categories)) : ?>
					<span class="category-overlay"><?php echo esc_html($categories[0]->name); ?></span>
					<?php endif; ?>

					<?php if ($term_slug == "events") : ?>
					<a href="<?php the_permalink(); ?>">
						<?php elseif (get_field("video_icon") != "") : ?>
						<a href="" class="title-name" data-toggle="modal" data-target="#video-<?php echo get_the_ID(); ?>">
							<div class="modal fade" id="video-<?php echo get_the_ID(); ?>" tabindex="-1" role="dialog" aria-hidden="true">
								<div class="modal-dialog modal-dialog-centered" role="document">
									<div class="modal-content">
										<button type="button" class="close" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true">&times;</span>
										</button>
										<iframe width="700" height="400" src="<?php echo esc_url(get_field("youtube_video_link")); ?>" frameborder="0" allowfullscreen></iframe>
									</div>
								</div>
							</div>
							<?php else : ?>
							<a href="<?php echo esc_url(get_field("link")); ?>" target="_blank">
								<?php endif; ?>

								<img src="<?php echo esc_url(get_field("resource_image")); ?>" alt="resource-image" loading="lazy">
							</a>

							<?php if ($term_slug == "videos-and-podcasts") :
				if (get_field("video_icon") != "") : ?>
							<a href="<?php echo esc_url(get_field("youtube_video_link")); ?>" data-toggle="modal" data-target="#video-<?php echo get_the_ID(); ?>" target="_blank">
								<img class="video-icon" src="<?php echo esc_url(get_field("video_icon")); ?>" alt="video-icon" loading="lazy">
							</a>
							<?php else : ?>
							<img class="video-icon" src="<?php echo esc_url(get_field("podcasts_icon")); ?>" alt="video-icon" loading="lazy">
							<?php endif;
				endif; ?>
							</div>

						<a href="<?php echo ($term_slug == 'events') ? get_permalink() : (get_field("video_icon") ? '' : esc_url(get_field("link"))); ?>" 
						   <?php if($term_slug != 'events' || get_field("podcasts_icon")) { 
								echo "target='_blank'"; 
							}
							if(get_field("video_icon") ) { 
								echo 'data-toggle="modal" data-target="#video-'.get_the_ID().'"'; 
							}  ?> >
							<h3><?php the_title(); ?></h3>
						</a>

						<div class="btn-box">
							<a href="<?php echo ($term_slug == 'events') ? get_permalink() : (get_field("video_icon") ? '' : esc_url(get_field("link"))); ?>" class="read-more-btn" title="Read more" <?php echo (get_field("video_icon")) ? 'data-toggle="modal" data-target="#video-' . get_the_ID() . '"' : ''; ?> 
							   <?php if($term_slug != 'events') { 
								echo "target='_blank'"; 
							} ?> 
							   >
								Read more
								<svg class="arrow" width="27" height="27" viewBox="0 0 27 27" fill="none">
									<path fill-rule="evenodd" clip-rule="evenodd" d="M5.09846 19.2357C5.45043 19.7384 6.14327 19.8605 6.64594 19.5086L19.0113 10.8502L17.567 19.0408C17.4605 19.6452 17.864 20.2215 18.4684 20.3281C19.0727 20.4346 19.6489 20.0311 19.7556 19.4268L21.6656 8.59436C21.7721 7.99011 21.3686 7.41383 20.7644 7.3072L9.93194 5.39723C9.32761 5.29065 8.75133 5.69417 8.64478 6.29851C8.5382 6.90284 8.94172 7.47912 9.54606 7.58567L17.7367 9.0299L5.37132 17.6882C4.86865 18.0402 4.74649 18.733 5.09846 19.2357Z"></path>
								</svg>
							</a>
						</div>
					</div>
				</div>
        <?php endwhile;
        echo '</div>';
	
		// Pagination
		if ($query->max_num_pages > 1) {
			echo '<div class="resource-pagination">';
			if ($page > 1) {
				echo '<a href="#" class="page-numbers prev" data-page="' . ($page - 1) . '"><</a>';
			} else {
				echo '<span class="page-numbers prev disabled"><</span>'; // Disable if on the first page
			}
			for ($i = 1; $i <= $query->max_num_pages; $i++) {
				$current_class = ($i == $page) ? ' current' : ''; // Add 'current' class to the current page
				echo '<a href="#" class="page-numbers' . $current_class . '" data-page="' . $i . '">' . $i . '</a>';
			}
			if ($page < $query->max_num_pages) {
				echo '<a href="#" class="page-numbers next" data-page="' . ($page + 1) . '">></a>';
			} else {
				echo '<span class="page-numbers next disabled">></span>'; // Disable if on the last page
			}

			echo '</div>';
		}


    } else {
        echo '<p>No resources found.</p>';
    }

    wp_reset_postdata();
    wp_die();
}
add_action('wp_ajax_load_resources', 'load_resources');
add_action('wp_ajax_nopriv_load_resources', 'load_resources');

//Disable XML-RPC
add_filter('xmlrpc_enabled', '__return_false');

//Disable ClickJacking
function add_security_headers() {
	header("X-Frame-Options: SAMEORIGIN");
	header("Content-Security-Policy: frame-ancestors 'self'");
}
add_action('send_headers', 'add_security_headers');
// Limit Revisions to 10 for pages only
Function limit_page_revisions( $num, $post ) {
if ( 'page' === $post->post_type ) {
return 10; 
}
return $num; 
}
add_filter( 'wp_revisions_to_keep', 'limit_page_revisions', 10, 2 );