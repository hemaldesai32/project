<?php
/**
 * Front page — every section is driven by ACF fields on the Home page.
 *
 * Repeating content lives in its own post types:
 *   Focus Areas   -> the pills in the Journey section
 *   Alumni Stories -> the profile cards in the Spotlight section
 *   Alumni Events  -> the featured event in the Engaged section
 *
 * The arrow icon repeats on every button, so it is defined once here.
 *
 * @package AlumniPortal
 */

get_header();

$ap_arrow = '<svg class="arrow" width="27" height="27" viewBox="0 0 27 27" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M5.09846 19.2357C5.45043 19.7384 6.14327 19.8605 6.64594 19.5086L19.0113 10.8502L17.567 19.0408C17.4605 19.6452 17.864 20.2215 18.4684 20.3281C19.0727 20.4346 19.6489 20.0311 19.7556 19.4268L21.6656 8.59436C21.7721 7.99011 21.3686 7.41383 20.7644 7.3072L9.93194 5.39723C9.32761 5.29065 8.75133 5.69417 8.64478 6.29851C8.5382 6.90284 8.94172 7.47912 9.54606 7.58567L17.7367 9.0299L5.37132 17.6882C4.86865 18.0402 4.74649 18.733 5.09846 19.2357Z"></path></svg>';

$ap_link_arrow = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4.1665 9.99984H15.8332M9.99984 15.8332L15.8332 9.99984L9.99984 4.1665" stroke="#F79433" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>

	<!-- ============ 1. HERO SECTION ============ -->
	<?php
	$hero_image  = get_field( 'hero_image' );
	$hero_button = get_field( 'hero_button' ) ?: array();

	// With no button set, the hero still offers a way in: the WordPress login.
	$hero_url    = ! empty( $hero_button['url'] ) ? $hero_button['url'] : wp_login_url();
	$hero_label  = ! empty( $hero_button['title'] ) ? $hero_button['title'] : __( 'Alumni login', 'alumniportal' );
	$hero_target = ! empty( $hero_button['target'] ) ? $hero_button['target'] : '_self';
	$hero_style  = $hero_image ? ' style="background-image: url(' . esc_url( $hero_image['url'] ) . ');"' : '';
	?>
	<section id="home" class="alumni-hero"<?php echo $hero_style; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>>
		<div class="custom-container">
			<div class="alumni-hero-content" data-aos="fade-up">
				<?php if ( get_field( 'hero_badge' ) ) : ?>
					<span class="alumni-badge"><?php the_field( 'hero_badge' ); ?></span>
				<?php endif; ?>

				<h1><?php alumniportal_heading( get_field( 'hero_heading' ) ); ?></h1>
				<p><?php the_field( 'hero_text' ); ?></p>

				<div class="alumni-hero-buttons">
					<a href="<?php echo esc_url( $hero_url ); ?>" target="<?php echo esc_attr( $hero_target ); ?>" class="common-btn" data-aos="zoom-in" title="<?php echo esc_attr( $hero_label ); ?>">
						<?php echo esc_html( $hero_label ); ?>
						<?php alumniportal_svg( $ap_arrow ); ?>
					</a>
				</div>
			</div>
		</div>
	</section>

	<!-- ============ 2. JOURNEY SECTION ============ -->
	<?php $journey_image = get_field( 'journey_image' ); ?>
	<section id="about" class="alumni-journey-section common-section">
		<div class="custom-container">
			<div class="alumni-split alumni-journey-grid">

				<div class="left-box" data-aos="fade-right">
					<div class="alumni-image-card">
						<?php if ( $journey_image ) : ?>
							<img class="br-30" src="<?php echo esc_url( $journey_image['url'] ); ?>" alt="<?php echo esc_attr( $journey_image['alt'] ); ?>">
						<?php endif; ?>
						<div class="alumni-image-overlay">
							<h5><?php the_field( 'journey_overlay_title' ); ?></h5>
							<p><?php the_field( 'journey_overlay_text' ); ?></p>
						</div>
					</div>
				</div>

				<div class="right-box" data-aos="fade-left">
					<div class="alumni-journey-info">
						<div class="title-box">
							<h2><?php alumniportal_heading( get_field( 'journey_heading' ) ); ?></h2>
						</div>
						<p class="alumni-desc-lead"><?php the_field( 'journey_lead' ); ?></p>

						<?php
						// The design gives every body paragraph the alumni-desc-sub class,
						// so add it to each <p> the WYSIWYG produces instead of wrapping them.
						$journey_body = get_field( 'journey_body' );
						if ( $journey_body ) {
							echo wp_kses_post( str_replace( '<p>', '<p class="alumni-desc-sub">', $journey_body ) );
						}
						?>

						<?php
						$focus_areas = get_posts(
							array(
								'post_type'      => 'focus_area',
								'posts_per_page' => -1,
								'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
							)
						);
						if ( $focus_areas ) :
							?>
							<div class="alumni-pill-container">
								<?php
								foreach ( $focus_areas as $area ) :
									$focus_link = get_field( 'focus_link', $area->ID ) ?: array();
									?>
									<a href="<?php echo esc_url( ! empty( $focus_link['url'] ) ? $focus_link['url'] : '#' ); ?>" target="<?php echo esc_attr( ! empty( $focus_link['target'] ) ? $focus_link['target'] : '_self' ); ?>" class="alumni-pill"><?php echo esc_html( $area->post_title ); ?></a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>

			</div>

			
		</div>
	</section>

	<!-- ============ 3. COMMUNITY SECTION ============ -->
	<section id="community" class="alumni-community-section alumni-bg-light common-section">
		<div class="custom-container">
			<div class="title-box primary-color" data-aos="fade-up">
				<h2><?php alumniportal_heading( get_field( 'community_heading' ) ); ?></h2>
			</div>

			<div class="alumni-card-grid">
				<?php
				for ( $i = 1; $i <= 6; $i++ ) :
					$card_title = get_field( "card_{$i}_title" );
					if ( ! $card_title ) {
						continue; // An empty title hides the card.
					}
					?>
					<div class="alumni-grid-item" data-aos="fade-up" data-aos-delay="<?php echo esc_attr( $i * 50 ); ?>">
						<div class="alumni-card">
							<div class="common-flex">
								<div class="alumni-card-icon-wrapper">
									<?php alumniportal_svg( get_field( "card_{$i}_icon" ) ); ?>
								</div>
								<h4><?php echo esc_html( $card_title ); ?></h4>
							</div>
							<p><?php echo esc_html( get_field( "card_{$i}_text" ) ); ?></p>
						</div>
					</div>
				<?php endfor; ?>
			</div>

			<?php $community_button = get_field( 'community_button' ); ?>
			<?php if ( ! empty( $community_button['url'] ) ) : ?>
				<div class="alumni-button-row" data-aos="fade-up">
					<a href="<?php echo esc_url( $community_button['url'] ); ?>" target="<?php echo esc_attr( $community_button['target'] ?: '_self' ); ?>" class="common-btn" data-aos="zoom-in" title="<?php echo esc_attr( $community_button['title'] ); ?>">
						<?php echo esc_html( $community_button['title'] ); ?>
						<?php alumniportal_svg( $ap_arrow ); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<!-- ============ 4. IMPACT SECTION ============ -->
	<section id="impact" class="alumni-impact-section common-section">
		<div class="custom-container">
			<div class="title-box" data-aos="fade-up">
				<h2><?php alumniportal_heading( get_field( 'impact_heading' ) ); ?></h2>
			</div>

			<div class="alumni-stat-grid">
				<?php
				for ( $i = 1; $i <= 6; $i++ ) :
					$stat_label = get_field( "stat_{$i}_label" );
					if ( ! $stat_label ) {
						continue; // An empty label hides the tile.
					}
					$stat_suffix = get_field( "stat_{$i}_suffix" );
					?>
					<div class="alumni-grid-item" data-aos="fade-up" data-aos-delay="<?php echo esc_attr( $i * 50 ); ?>">
						<div class="alumni-stat-card">
							<div class="alumni-stat-top">
								<h3 class="alumni-stat-number">
									<?php echo esc_html( get_field( "stat_{$i}_number" ) ); ?>
									<?php if ( $stat_suffix ) : ?>
										<span class="color-orange"><?php echo esc_html( $stat_suffix ); ?></span>
									<?php endif; ?>
								</h3>
								<div class="alumni-stat-icon">
									<?php alumniportal_svg( get_field( "stat_{$i}_icon" ) ); ?>
								</div>
							</div>
							<p class="alumni-stat-label"><?php echo esc_html( $stat_label ); ?></p>
						</div>
					</div>
				<?php endfor; ?>
			</div>
		</div>
	</section>

	<!-- ============ 5. SPOTLIGHT / STORIES SECTION ============ -->
	<?php
	// Hand-picked stories win; otherwise fall back to the most recent ones.
	$selected_stories = get_field( 'select_alumni_stories' );
	if ( $selected_stories ) {
		$story_posts = get_posts(
			array(
				'post_type'      => 'alumni_story',
				'post__in'       => $selected_stories,
				'orderby'        => 'post__in',
				'posts_per_page' => -1,
			)
		);
	} else {
		$story_posts = get_posts(
			array(
				'post_type'      => 'alumni_story',
				'posts_per_page' => (int) ( get_field( 'stories_count' ) ?: 3 ),
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			)
		);
	}

	$stories_link = get_field( 'stories_link' );
	?>
	<?php if ( $story_posts ) : ?>
	<section id="stories" class="alumni-spotlight-section common-section">
		<div class="custom-container">
			<div class="alumni-section-top" data-aos="fade-up">
				<div class="title-box">
					<h2><?php alumniportal_heading( get_field( 'stories_heading' ) ); ?></h2>
				</div>
				<?php if ( ! empty( $stories_link['url'] ) ) : ?>
					<a href="<?php echo esc_url( $stories_link['url'] ); ?>" target="<?php echo esc_attr( $stories_link['target'] ?: '_self' ); ?>" class="alumni-link-orange stories-btn" title="<?php echo esc_attr( $stories_link['title'] ); ?>">
						<span><?php echo esc_html( $stories_link['title'] ); ?></span>
						<?php alumniportal_svg( $ap_link_arrow ); ?>
					</a>
				<?php endif; ?>
			</div>

			<div class="alumni-story-grid">
				<?php
				$delay = 50;
				foreach ( $story_posts as $story ) :
					$story_photo = get_field( 'story_photo', $story->ID );
					$story_link  = get_field( 'story_link', $story->ID ) ?: array();
					$story_label = ! empty( $story_link['title'] ) ? $story_link['title'] : __( 'Read story', 'alumniportal' );
					?>
					<div class="alumni-grid-item" data-aos="fade-up" data-aos-delay="<?php echo esc_attr( $delay ); ?>">
						<div class="alumni-profile-card">
							<div class="alumni-profile-img-container">
								<?php if ( $story_photo ) : ?>
									<img src="<?php echo esc_url( $story_photo['url'] ); ?>" alt="<?php echo esc_attr( $story_photo['alt'] ?: $story->post_title ); ?>" class="alumni-profile-img">
								<?php endif; ?>
								<div class="alumni-profile-overlay">
									<h5><?php echo esc_html( $story->post_title ); ?></h5>
									<p class="alumni-profile-meta"><?php echo esc_html( get_field( 'story_meta', $story->ID ) ); ?></p>
								</div>
							</div>
							<div class="alumni-profile-body">
								<p class="alumni-profile-text"><?php echo esc_html( get_field( 'story_text', $story->ID ) ); ?></p>
								<?php if ( ! empty( $story_link['url'] ) ) : ?>
									<a href="<?php echo esc_url( $story_link['url'] ); ?>" target="<?php echo esc_attr( $story_link['target'] ?: '_self' ); ?>" class="alumni-link-orange" title="<?php echo esc_attr( $story_label ); ?>">
										<span><?php echo esc_html( $story_label ); ?></span>
										<?php alumniportal_svg( $ap_link_arrow ); ?>
									</a>
								<?php endif; ?>
							</div>
						</div>
					</div>
					<?php
					$delay += 50;
				endforeach;
				?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- ============ 6. ENGAGED / EVENT SECTION ============ -->
	<?php
	// The single most recent approved (published) event.
	$latest   = get_posts( array( 'post_type' => 'alumni_event', 'posts_per_page' => 1, 'post_status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ) );
	$event_id = $latest ? $latest[0]->ID : 0;
	?>
	<?php if ( $event_id ) : ?>
	<section id="events" class="alumni-engaged-section alumni-bg-light common-section">
		<div class="custom-container">
			<div class="title-box primary-color" data-aos="fade-up">
				<h2><?php alumniportal_heading( get_field( 'engaged_heading' ) ); ?></h2>
			</div>

			<div class="alumni-engaged-box" data-aos="fade-up">
				<div class="alumni-split alumni-engaged-grid">

					<?php $event_image = get_field( 'event_image', $event_id ); ?>
					<div class="left-box">
						<div class="alumni-engaged-img-wrapper">
							<?php if ( $event_image ) : ?>
								<img class="br-30 alumni-engaged-img" src="<?php echo esc_url( $event_image['url'] ); ?>" alt="<?php echo esc_attr( $event_image['alt'] ?: get_the_title( $event_id ) ); ?>">
							<?php endif; ?>
						</div>
					</div>

					<div class="right-box">
						<div class="alumni-engaged-card">
							<?php if ( get_field( 'event_badge', $event_id ) ) : ?>
								<span class="alumni-engaged-badge"><?php the_field( 'event_badge', $event_id ); ?></span>
							<?php endif; ?>

							<h3><?php echo esc_html( get_the_title( $event_id ) ); ?></h3>
							<p><?php echo esc_html( get_field( 'event_text', $event_id ) ); ?></p>

							<div class="alumni-event-meta">
								<?php if ( get_field( 'event_date', $event_id ) ) : ?>
									<div class="alumni-meta-item">
										<svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg">
											<path d="M23.75 5H6.25C4.86929 5 3.75 6.11929 3.75 7.5V25C3.75 26.3807 4.86929 27.5 6.25 27.5H23.75C25.1307 27.5 26.25 26.3807 26.25 25V7.5C26.25 6.11929 25.1307 5 23.75 5Z" stroke="#284181" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round" />
											<path d="M20 2.5V7.5" stroke="#284181" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round" />
											<path d="M10 2.5V7.5" stroke="#284181" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round" />
											<path d="M3.75 12.5H26.25" stroke="#284181" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round" />
										</svg>
										<span><?php the_field( 'event_date', $event_id ); ?></span>
									</div>
								<?php endif; ?>

								<?php if ( get_field( 'event_time', $event_id ) ) : ?>
									<div class="alumni-meta-item">
										<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
											<path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="#284181" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round" />
											<path d="M12 6V12L16 14" stroke="#284181" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round" />
										</svg>
										<span><?php the_field( 'event_time', $event_id ); ?></span>
									</div>
								<?php endif; ?>

								<?php if ( get_field( 'event_location', $event_id ) ) : ?>
									<div class="alumni-meta-item">
										<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
											<path d="M21 10C21 17 12 23 12 23C12 23 3 17 3 10C3 7.61305 3.94821 5.32387 5.63604 3.63604C7.32387 1.94821 9.61305 1 12 1C14.3869 1 16.6761 1.94821 18.364 3.63604C20.0518 5.32387 21 7.61305 21 10Z" stroke="#284181" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round" />
											<path d="M12 13C13.6569 13 15 11.6569 15 10C15 8.34315 13.6569 7 12 7C10.3431 7 9 8.34315 9 10C9 11.6569 10.3431 13 12 13Z" stroke="#284181" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round" />
										</svg>
										<span><?php the_field( 'event_location', $event_id ); ?></span>
									</div>
								<?php endif; ?>
							</div>

							<?php
							$event_button = get_field( 'event_button', $event_id ) ?: array();
							$event_label  = ! empty( $event_button['title'] ) ? $event_button['title'] : __( 'Register now', 'alumniportal' );
							?>
							<?php if ( ! empty( $event_button['url'] ) ) : ?>
								<div class="alumni-button-row">
									<a href="<?php echo esc_url( $event_button['url'] ); ?>" target="<?php echo esc_attr( $event_button['target'] ?: '_self' ); ?>" class="common-btn" data-aos="zoom-in" title="<?php echo esc_attr( $event_label ); ?>">
										<?php echo esc_html( $event_label ); ?>
										<?php alumniportal_svg( $ap_arrow ); ?>
									</a>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- ============ 7. CAREERS SECTION ============ -->
	<?php
	// The whole section is switched on and off from the Home page (Careers tab).
	// Off means it is not rendered at all; the jobs stay saved either way.
	$show_careers = get_field( 'careers_show' );

	if ( $show_careers ) :
		// Hand-picked jobs win; otherwise fall back to the most recent ones.
		$selected_careers = get_field( 'select_alumni_careers' );

		if ( $selected_careers ) {
			$career_posts = get_posts(
				array(
					'post_type'      => 'alumni_career',
					'post__in'       => $selected_careers,
					'orderby'        => 'post__in',
					'posts_per_page' => -1,
				)
			);
		} else {
			$career_posts = get_posts(
				array(
					'post_type'      => 'alumni_career',
					'posts_per_page' => (int) ( get_field( 'careers_count' ) ?: 3 ),
					'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
				)
			);
		}

		$careers_button = get_field( 'careers_button' );
		?>
		<?php if ( $career_posts ) : ?>
		<section id="careers" class="alumni-careers-section alumni-bg-light common-section">
			<div class="custom-container">
				<div class="title-box primary-color" data-aos="fade-up">
					<h2><?php alumniportal_heading( get_field( 'careers_heading' ) ); ?></h2>
				</div>

				<div class="alumni-job-grid">
					<?php
					$delay = 50;
					foreach ( $career_posts as $career ) :
						$apply = get_field( 'career_apply', $career->ID ) ?: array();
						$refer = get_field( 'career_refer', $career->ID ) ?: array();
						?>
						<div class="alumni-grid-item" data-aos="fade-up" data-aos-delay="<?php echo esc_attr( $delay ); ?>">
							<div class="alumni-job-card">
								<h4><?php echo esc_html( $career->post_title ); ?></h4>

								<div class="alumni-job-meta">
									<?php if ( get_field( 'career_location', $career->ID ) ) : ?>
										<div class="alumni-job-meta-item">
											<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
												<path d="M21 10C21 17 12 23 12 23C12 23 3 17 3 10C3 7.61305 3.94821 5.32387 5.63604 3.63604C7.32387 1.94821 9.61305 1 12 1C14.3869 1 16.6761 1.94821 18.364 3.63604C20.0518 5.32387 21 7.61305 21 10Z" stroke="#284181" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round" />
												<path d="M12 13C13.6569 13 15 11.6569 15 10C15 8.34315 13.6569 7 12 7C10.3431 7 9 8.34315 9 10C9 11.6569 10.3431 13 12 13Z" stroke="#284181" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round" />
											</svg>
											<?php echo esc_html( get_field( 'career_location', $career->ID ) ); ?>
										</div>
									<?php endif; ?>

									<?php if ( get_field( 'career_type', $career->ID ) ) : ?>
										<div class="alumni-job-meta-item">
											<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
												<path d="M16 20V4C16 3.46957 15.7893 2.96086 15.4142 2.58579C15.0391 2.21071 14.5304 2 14 2H10C9.46957 2 8.96086 2.21071 8.58579 2.58579C8.21071 2.96086 8 3.46957 8 4V20" stroke="#284181" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" />
												<path d="M20 6H4C2.89543 6 2 6.89543 2 8V18C2 19.1046 2.89543 20 4 20H20C21.1046 20 22 19.1046 22 18V8C22 6.89543 21.1046 6 20 6Z" stroke="#284181" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" />
											</svg>
											<?php echo esc_html( get_field( 'career_type', $career->ID ) ); ?>
										</div>
									<?php endif; ?>

									<?php if ( get_field( 'career_experience', $career->ID ) ) : ?>
										<div class="alumni-job-meta-item">
											<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
												<path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="#284181" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round" />
												<path d="M12 6V12L16 14" stroke="#284181" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round" />
											</svg>
											<?php echo esc_html( get_field( 'career_experience', $career->ID ) ); ?>
										</div>
									<?php endif; ?>
								</div>

								<div class="alumni-job-actions">
									<?php if ( ! empty( $apply['url'] ) ) : ?>
										<a href="<?php echo esc_url( $apply['url'] ); ?>" target="<?php echo esc_attr( $apply['target'] ? $apply['target'] : '_self' ); ?>" class="alumni-common-btn common-btn">
											<?php echo esc_html( $apply['title'] ? $apply['title'] : __( 'Apply now', 'alumniportal' ) ); ?>
											<?php alumniportal_svg( $ap_arrow ); ?>
										</a>
									<?php endif; ?>

									<?php if ( ! empty( $refer['url'] ) ) : ?>
										<a href="<?php echo esc_url( $refer['url'] ); ?>" target="<?php echo esc_attr( $refer['target'] ? $refer['target'] : '_self' ); ?>" class="alumni-btn-outline">
											<?php echo esc_html( $refer['title'] ? $refer['title'] : __( 'Refer Now', 'alumniportal' ) ); ?>
											<?php alumniportal_svg( $ap_link_arrow ); ?>
										</a>
									<?php endif; ?>
								</div>
							</div>
						</div>
						<?php
						$delay += 50;
					endforeach;
					?>
				</div>

				<?php if ( ! empty( $careers_button['url'] ) ) : ?>
					<div class="alumni-button-row is-center" data-aos="fade-up">
						<a href="<?php echo esc_url( $careers_button['url'] ); ?>" target="<?php echo esc_attr( $careers_button['target'] ? $careers_button['target'] : '_self' ); ?>" class="common-btn" data-aos="zoom-in" title="<?php echo esc_attr( $careers_button['title'] ); ?>">
							<?php echo esc_html( $careers_button['title'] ); ?>
							<?php alumniportal_svg( $ap_arrow ); ?>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</section>
		<?php endif; ?>
	<?php endif; ?>

	<!-- ============ 8. BOTTOM CTA SECTION ============ -->
	<section id="join" class="alumni-bottom-cta-section common-section">
		<div class="custom-container">
			<div class="alumni-bottom-cta-content" data-aos="zoom-in">
				<div class="title-box">
					<h2><?php alumniportal_heading( get_field( 'cta_heading' ) ); ?></h2>
				</div>
				<p><?php the_field( 'cta_text' ); ?></p>

				<?php $cta_button = get_field( 'cta_button' ); ?>
				<?php if ( ! empty( $cta_button['url'] ) ) : ?>
					<div class="alumni-button-row is-center">
						<a href="<?php echo esc_url( $cta_button['url'] ); ?>" target="<?php echo esc_attr( $cta_button['target'] ?: '_self' ); ?>" class="common-btn" data-aos="zoom-in" title="<?php echo esc_attr( $cta_button['title'] ); ?>">
							<?php echo esc_html( $cta_button['title'] ); ?>
							<?php alumniportal_svg( $ap_arrow ); ?>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>

<?php
get_footer();