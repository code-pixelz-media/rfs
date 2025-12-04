<?php
// Enqueue parent and child theme styles
function hello_elementor_child_enqueue_assets()
{
    // Enqueue parent theme's style.css
    wp_enqueue_style(
        'hello-elementor-parent',
        get_template_directory_uri() . '/style.css',
        array(),
        wp_get_theme()->parent()->get('Version')
    );

    // Enqueue child theme's style.css
    wp_enqueue_style(
        'hello-elementor-child',
        get_stylesheet_uri(),
        array('hello-elementor-parent'),
        wp_get_theme()->get('Version')
    );

    // Enqueue FontAwesome
    wp_enqueue_style(
        'child-fontawesome',
        get_stylesheet_directory_uri() . '/fonts/fontawesome/css/all.css',
        array(),
        '6.5.1'
    );

    // Enqueue custom rfs-style.css
    wp_enqueue_style(
        'rfs-style',
        get_stylesheet_directory_uri() . '/assets/css/rfs-style.css',
        array(),
        time()
    );

    // Enqueue custom org-style.css
    wp_enqueue_style(
        'organization-style',
        get_stylesheet_directory_uri() . '/assets/css/org-style.css',
        array(),
        wp_get_theme()->get('Version')
    );



    // Enqueue rfs.js (depends on jQuery)
    wp_enqueue_script(
        'rfs-custom-js',
        get_stylesheet_directory_uri() . '/assets/rfs.js',
        array('jquery'),
        time(),
        true
    );

    // Localize rfs-custom-js for AJAX
    wp_localize_script('rfs-custom-js', 'rfs_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('rfs_load_more_nonce')
    ));

    wp_enqueue_script(
        'rfs-asset-js',
        get_stylesheet_directory_uri() . '/assets/js/script.js',
        array('jquery'),
        time(),
        true
    );
}
add_action('wp_enqueue_scripts', 'hello_elementor_child_enqueue_assets');
// SLICK CAROUSEL   
function custom_enqueue_slick_slider_assets()
{
    wp_enqueue_style('slick-css', 'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css');
    wp_enqueue_style('slick-theme-css', 'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css');
    wp_enqueue_script('slick-js', 'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js', array('jquery'), null, true);
    wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', array('jquery'), null, true);
}
add_action('wp_enqueue_scripts', 'custom_enqueue_slick_slider_assets');


function mychildtheme_enqueue_swiper()
{
    // Swiper CSS
    wp_enqueue_style(
        'swiper-css',
        'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css',
        array(),
        '11.0.0',
    );

    // Swiper JS
    wp_enqueue_script(
        'swiper-js',
        'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js',
        array('jquery'),
        '11.0.0',
        true
    );

    // Optional: enqueue your custom swiper init file
    // wp_enqueue_script(
    //     'swiper-init',
    //     get_stylesheet_directory_uri() . '/assets/js/swiper-init.js',
    //     array('swiper-js'),
    //     '1.0.0',
    //     true
    // );
}
add_action('wp_enqueue_scripts', 'mychildtheme_enqueue_swiper');


//SHORTCODE FOR SINGLE COURSE META

add_shortcode('rfs_course_meta', 'rfs_course_meta_shortcode');
function rfs_course_meta_shortcode()
{
    // Only render on single LearnDash course pages
    $queried_id = get_queried_object_id();
    $course_id = $queried_id ? $queried_id : get_the_ID();
    if (!$course_id || get_post_type($course_id) !== 'sfwd-courses') {
        return '';
    }

    // Fetch meta values
    $level = get_post_meta($course_id, 'course_level', true);
    // Certificate: use selected LearnDash certificate name; fallback to custom meta text
    $certificate_name = '';
    if (function_exists('learndash_get_setting')) {
        $certificate_setting = learndash_get_setting($course_id, 'certificate');
        $certificate_id = absint($certificate_setting);
        if ($certificate_id) {
            $certificate_name = get_the_title($certificate_id);
        }
    }
    if (empty($certificate_name)) {
        $certificate_meta_text = get_post_meta($course_id, 'course_certificate', true);
        if (!empty($certificate_meta_text)) {
            $certificate_name = $certificate_meta_text;
        }
    }
    $accreditation = get_post_meta($course_id, 'course_accreditation', true);
    $updated_meta = get_post_meta($course_id, 'course_last_updated', true);
    $lesson_count = rfs_get_course_lesson_count($course_id);

    // Duration: prefer CPD hours text; fallback to LearnDash duration; final fallback empty
    $cpd_hours = get_post_meta($course_id, 'course_cpd_hours', true);
    $duration_text = '';
    if (!empty($cpd_hours)) {
        $duration_text = esc_html($cpd_hours) . ' CPD Hours';
    } else {
        $course_duration_seconds = get_post_meta($course_id, '_learndash_course_grid_duration', true);
        if (!empty($course_duration_seconds) && is_numeric($course_duration_seconds)) {
            $duration_minutes = round(((int) $course_duration_seconds) / 60);
            if ($duration_minutes < 60) {
                $duration_text = $duration_minutes . ' min' . ($duration_minutes != 1 ? 's' : '');
            } else {
                $hours = floor($duration_minutes / 60);
                $remaining_minutes = $duration_minutes % 60;
                $duration_text = $hours . ' hr' . ($hours != 1 ? 's' : '');
                if ($remaining_minutes > 0) {
                    $duration_text .= ' ' . $remaining_minutes . ' min' . ($remaining_minutes != 1 ? 's' : '');
                }
            }
        } else {
            $duration_meta_text = get_post_meta($course_id, 'course_duration_text', true);
            if (!empty($duration_meta_text)) {
                $duration_text = esc_html($duration_meta_text);
            }
        }
    }

    // Updated date: use meta if set; otherwise use modified date
    $updated_display = '';
    if (!empty($updated_meta)) {
        $updated_display = esc_html($updated_meta);
    } else {
        $updated_display = esc_html(date_i18n('jS F Y', get_post_modified_time('U', false, $course_id)));
    }

    ob_start(); ?>

    <div class="rfs-course-meta">
        <div class="rfs-meta-grid">
            <?php if (!empty($level)): ?>
                <div class="rfs-meta-item rfs-course-level">
                    <div class="rfs-meta-icon">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                    <div class="rfs-meta-text">
                        <span class="rfs-meta-label">Course Level:</span>
                        <span class="rfs-meta-value"> <?php echo esc_html($level); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($certificate_name)): ?>
                <div class="rfs-meta-item rfs-certificate">
                    <div class="rfs-meta-icon">
                        <i class="fa-solid fa-certificate"></i>
                    </div>
                    <div class="rfs-meta-text">
                        <span class="rfs-meta-label">Certificate:</span>
                        <span class="rfs-meta-value"><?php echo esc_html($certificate_name); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (($lesson_count > 0)): ?>
                <div class="rfs-meta-item rfs-modules">
                    <div class="rfs-meta-icon"><i class="fa-solid fa-cubes"></i></div>
                    <div class="rfs-meta-text">
                        <?php if ($lesson_count > 0): ?>
                            <span class="rfs-meta-label"> Modules: </span>
                            <span class="rfs-meta-value"><?php echo intval($lesson_count); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (!empty($duration_text)): ?>
                <div class="rfs-meta-item rfs-modules">
                    <div class="rfs-meta-icon"><i class="fa-solid fa-clock"></i></div>
                    <div class="rfs-meta-text">
                        <span class="rfs-meta-label"> Duration: </span>
                        <span class="rfs-meta-value"><?php echo esc_html($duration_text); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($updated_display)): ?>
                <div class="rfs-meta-item rfs-updated-date">
                    <div class="rfs-meta-icon"><i class="fa-solid fa-calendar-days"></i></div>
                    <div class="rfs-meta-text">
                        <span class="rfs-meta-label">Last Updated:</span>
                        <span class="rfs-meta-value"><?php echo $updated_display; ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($accreditation)): ?>
                <div class="rfs-meta-item rfs-accreditation">
                    <div class="rfs-meta-icon"><i class="fa-solid fa-award"></i></div>
                    <div class="rfs-meta-text">
                        <span class="rfs-meta-label">Accreditation:</span>
                        <span class="rfs-meta-value"><?php echo esc_html($accreditation); ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>


    <?php
    $output = ob_get_contents();
    ob_get_clean();
    return $output;
}

// Add company logo upload option

// Show Group Logo at the TOP of LearnDash Profile
add_filter('learndash_content_before_profile', 'simple_group_logo_before_profile');
function simple_group_logo_before_profile($content)
{
    if (!is_user_logged_in())
        return $content;

    $user_id = get_current_user_id();
    $groups = learndash_get_user_groups($user_id);

    if (empty($groups))
        return $content;

    $group_id = $groups[0];
    $logo_id = get_post_thumbnail_id($group_id);

    if ($logo_id) {
        $logo = wp_get_attachment_image($logo_id, 'medium', false, [
            'style' => 'max-width:150px; height:auto; display:block; margin:0 auto 15px;'
        ]);
        $content = '<div style="text-align:center;">' . $logo . '</div>' . $content;
    }

    return $content;
}

//Group image/ logo in profile page

add_shortcode('rfs_group_logo_img', 'rfs_group_logo_img_shortcode');
function rfs_group_logo_img_shortcode()
{
    ob_start();


    // get random group name and image 
    $user_id = get_current_user_id();


    if (!is_user_logged_in()) {
        $group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    } else {
        // Try to get administrator group IDs first
        $groups = learndash_get_administrators_group_ids($user_id);

        // If the user is not an admin/leader, check if they're a group member
        if (empty($groups)) {
            $groups = learndash_get_users_group_ids($user_id);
        }

        // Use the first group ID found
        $group_id = !empty($groups) ? $groups[0] : 0;
    }

    // var_dump($group_id);

    $group_name = get_the_title($group_id);
    $group_image = get_the_post_thumbnail_url($group_id);

    if (empty($group_image)) {
        $plugin_asset_path = WP_PLUGIN_DIR . '/ld-group-registration/assets/images/no_image.png';

        if (file_exists($plugin_asset_path)) {
            // Use plugin asset if plugin is present
            $group_image = plugins_url('ld-group-registration/assets/images/no_image.png');
        } elseif (file_exists(get_stylesheet_directory() . '/images/no_image.png')) {
            // Fallback to child-theme image
            $group_image = get_stylesheet_directory_uri() . '/images/no_image.png';
        } elseif (file_exists(get_template_directory() . '/images/no_image.png')) {
            // Fallback to parent theme image
            $group_image = get_template_directory_uri() . '/images/no_image.png';
        } else {
            // Final generic WP fallback
            $group_image = includes_url('images/media/default.png');
        }
    }
    if (!empty($group_name) && !empty($group_image)) {
    ?>
        <div class="rfs-group-logo-img">
            <div class="rfs-group-logo-avatar">
                <?php
                echo '<img src="' . esc_url($group_image) . '" alt="Group Image"/>';
                ?>
            </div>
            <div class="rfs-group-logo-name">
                <p><?php echo $group_name; ?></p>
            </div>
            <div class="rfs-team-name">
                <p><?php echo esc_html(get_user_meta($user_id, 'team', true)); ?></p>
            </div>

        </div>

    <?php
    } else {
    ?>
        <div class="rfs-group-logo-img">
            <div class="rfs-group-logo-avatar">
                <?php
                echo '<img src="' . esc_url($group_image) . '" alt="Group Image"/>';
                ?>
            </div>
            <div class="rfs-group-logo-name">
                <p>Group Name</p>
            </div>
        </div>
    <?php
    }
    $output = ob_get_contents();
    ob_get_clean();
    return $output;
}


/**
 * Get number of lessons associated with a LearnDash course.
 */
function rfs_get_course_lesson_count($course_id)
{
    $lesson_count = 0;

    if (function_exists('learndash_get_course_lessons_list')) {
        $lessons = learndash_get_course_lessons_list($course_id);
        if (is_array($lessons)) {
            $lesson_count = count($lessons);
        }
    } elseif (function_exists('learndash_get_lesson_list')) {
        $lessons = learndash_get_lesson_list($course_id);
        if (is_array($lessons)) {
            $lesson_count = count($lessons);
        }
    } else {
        $lesson_count = rfs_count_lessons_by_meta($course_id);
    }

    return (int) $lesson_count;
}

/**
 * Fallback: Count lessons by querying common meta keys linking lessons to a course.
 */
function rfs_count_lessons_by_meta($course_id)
{
    $meta_keys = array('ld_course_id', 'course_id');
    foreach ($meta_keys as $meta_key) {
        $query = new WP_Query(array(
            'post_type' => 'sfwd-lessons',
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'no_found_rows' => false,
            'meta_query' => array(
                array(
                    'key' => $meta_key,
                    'value' => $course_id,
                    'compare' => '=',
                ),
            ),
        ));

        $found = (int) $query->found_posts;
        wp_reset_postdata();
        if ($found > 0) {
            return $found;
        }
    }
    return 0;
}

//SHORTCODE FOR GALLERY SECTION

add_shortcode('rfs_single_course_gallery', 'rfs_single_course_gallery_shortcode');
function rfs_single_course_gallery_shortcode()
{
    global $post;
    // Get the current post ID
    $post_id = get_the_ID();
    if (!$post_id && isset($post)) {
        $post_id = $post->ID;
    }

    // Get gallery images from metabox
    $gallery_images = get_post_meta($post_id, 'course_gallery_images', true);

    // If no gallery images, return empty or fallback
    if (empty($gallery_images) || !is_array($gallery_images)) {
        // return '<p>No gallery images found. Please add images in the Course Gallery metabox.</p>';
        return '';
    }

    ob_start(); ?>
    <!-- Slider HTML -->
    <div class="rfs-single-course-gallery">
        <div class="rfs-main-slider">
            <?php foreach ($gallery_images as $image_id):
                $image_url = wp_get_attachment_image_url($image_id, 'full');
                $image_alt = get_post_meta($image_id, '_wp_attachment_image_alt', true);
                $image_title = get_the_title($image_id);

                if ($image_url): ?>
                    <div class="rfs-img-slide">
                        <img src="<?php echo esc_url($image_url); ?>"
                            alt="<?php echo esc_attr($image_alt ? $image_alt : $image_title); ?>">
                    </div>
            <?php endif;
            endforeach; ?>
        </div>

        <div class="rfs-thumb-slider">
            <?php foreach ($gallery_images as $image_id):
                $thumb_url = wp_get_attachment_image_url($image_id, 'full');
                $image_alt = get_post_meta($image_id, '_wp_attachment_image_alt', true);
                $image_title = get_the_title($image_id);

                if ($thumb_url): ?>
                    <div class="rfs-img-slide">
                        <img src="<?php echo esc_url($thumb_url); ?>"
                            alt="<?php echo esc_attr($image_alt ? $image_alt : $image_title); ?>">
                    </div>
            <?php endif;
            endforeach; ?>
        </div>
    </div>
<?php
    $output = ob_get_contents();
    ob_end_clean();
    return $output;
}
add_action('learndash-course-after-status', 'rfs_add_custom_course_meta', 15);

function rfs_add_custom_course_meta($course_id)
{
    // Fetch custom field values
    $level = get_post_meta($course_id, 'course_level', true);
    $modules = get_post_meta($course_id, 'course_modules', true);
    $accreditation = get_post_meta($course_id, 'course_accreditation', true);
    $certificate = get_post_meta($course_id, 'course_certificate', true);
    $updated = get_post_meta($course_id, 'course_last_updated', true);

    // Check if at least one field exists
    if ($level || $modules || $accreditation || $certificate || $updated) {
        echo '<div class="rfs-course-meta">';
        if ($level)
            echo '<div><strong>Course Level:</strong> ' . esc_html($level) . '</div>';
        if ($modules)
            echo '<div><strong>Modules:</strong> ' . esc_html($modules) . '</div>';
        if ($accreditation)
            echo '<div><strong>Accreditation:</strong> ' . esc_html($accreditation) . '</div>';
        if ($certificate)
            echo '<div><strong>Certificate:</strong> ' . esc_html($certificate) . '</div>';
        if ($updated)
            echo '<div><strong>Last Updated:</strong> ' . esc_html($updated) . '</div>';
        echo '</div>';
    }
}


//SHORTCODE FOR COURSE GRID SECTION

add_shortcode('rfs_course_list', 'rfs_course_list_shortcode');
function rfs_course_list_shortcode($atts)
{
    $atts = shortcode_atts(array(
        'post_type' => 'sfwd-courses',
        'posts_per_page' => 6,
        'orderby' => 'date',
        'order' => 'DESC',
        'pagination' => 'true',
        'load_more_text' => 'Load More Courses'
    ), $atts, 'rfs_course_list');

    $paged = (get_query_var('paged')) ? get_query_var('paged') : 1;

    // Query for LearnDash courses
    $args = array(
        'post_type' => $atts['post_type'],
        'posts_per_page' => intval($atts['posts_per_page']),
        'orderby' => $atts['orderby'],
        'order' => $atts['order'],
        'post_status' => 'publish',
        'paged' => $paged
    );

    $course_query = new WP_Query($args);

    ob_start();

    // Generate unique ID for this instance
    $instance_id = 'rfs-course-grid-' . uniqid();

?>

    <div class="rfs-course-container" data-instance="<?php echo esc_attr($instance_id); ?>">
        <div class="rfs-course-grid rfs-post-grid" id="<?php echo esc_attr($instance_id); ?>">
            <?php
            if ($course_query->have_posts()):
                while ($course_query->have_posts()):
                    $course_query->the_post();
                    $course_id = get_the_ID();
                    $course_title = get_the_title();
                    $course_url = get_permalink();
                    $course_image = get_the_post_thumbnail_url($course_id, 'full');
                    $course_excerpt = get_the_excerpt();

                    // LearnDash specific data
                    $course_price = '';
                    $course_duration = '';
                    $user_enrolled = false;

                    if (function_exists('learndash_get_course_price')) {
                        $price_args = learndash_get_course_price($course_id);
                        if (isset($price_args['price'])) {
                            if ($price_args['type'] === 'free' || empty($price_args['price'])) {
                                $course_price = 'Free';
                            } else {
                                // Format price with currency symbol
                                if (function_exists('learndash_get_currency_symbol')) {
                                    $currency_symbol = learndash_get_currency_symbol();
                                    $course_price = $currency_symbol . $price_args['price'];
                                } else {
                                    // Fallback to £ symbol
                                    $course_price = '$ ' . $price_args['price'];
                                }
                            }
                        }
                    }

                    // Check if user is enrolled
                    if (function_exists('sfwd_lms_has_access') && is_user_logged_in()) {
                        $user_enrolled = sfwd_lms_has_access($course_id, get_current_user_id());
                    }

                    // Get course duration if available
                    $course_duration_seconds = get_post_meta($course_id, '_learndash_course_grid_duration', true);

                    // Convert seconds to readable format
                    if (!empty($course_duration_seconds) && is_numeric($course_duration_seconds)) {
                        $duration_minutes = round($course_duration_seconds / 60);

                        if ($duration_minutes < 60) {
                            // Less than an hour, show in minutes
                            $course_duration = $duration_minutes . ' min' . ($duration_minutes != 1 ? 's' : '');
                        } else {
                            // More than an hour, show in hours and minutes
                            $hours = floor($duration_minutes / 60);
                            $remaining_minutes = $duration_minutes % 60;

                            $course_duration = $hours . ' hr' . ($hours != 1 ? 's' : '');
                            if ($remaining_minutes > 0) {
                                $course_duration .= ' ' . $remaining_minutes . ' min' . ($remaining_minutes != 1 ? 's' : '');
                            }
                        }
                    } else {
                        $course_duration = 'N/A';
                    }

                    // Fallback image
                    if (empty($course_image)) {
                        $course_image = get_stylesheet_directory_uri() . '/images/fire-safety.jpg';
                    }
            ?>

                    <div class="rfs-course-card rfs-post-card">
                        <!-- Course Image -->
                        <div class="rfs-course-image rfs-post-image">
                            <img src="<?php echo esc_url($course_image); ?>" alt="<?php echo esc_attr($course_title); ?>">
                            <?php if ($user_enrolled): ?>
                                <div class="rfs-ribbon">
                                    <span>Enrolled</span>
                                </div>
                            <?php else: ?>
                                <div class="rfs-ribbon">
                                    <span>
                                        <?php if (!empty($course_price) && $course_price !== 'Free'): ?>
                                            <?php echo esc_html($course_price); ?>
                                        <?php else: ?>
                                            Free
                                        <?php endif; ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="rfs-course-body rfs-post-body">
                            <!-- Tags -->
                            <div class="rfs-course-tags rfs-post-tags">
                                <?php
                                $course_categories = get_the_terms($course_id, 'ld_course_category');
                                if ($course_categories && !is_wp_error($course_categories)) {
                                    foreach ($course_categories as $category) {
                                        echo '<span class="rfs-course-tag rfs-post-tag">' . esc_html($category->name) . '</span>';
                                    }
                                }
                                ?>
                            </div>

                            <!-- Title -->
                            <div class="rfs-title-time-duration-sec">
                                <h4 class="rfs-course-title rfs-post-title"><?php echo esc_html($course_title); ?></h4>
                                <span class="rfs-course-duration">
                                    <span class="rfs-duration-text">Duration</span>
                                    <span class="rfs-duration-time"><?php echo esc_html($course_duration); ?></span>
                                </span>
                            </div>

                            <!-- Meta (Duration/Price) -->
                            <div class="rfs-course-meta rfs-post-meta">
                                <?php if (!empty($course_price) && $course_price !== 'Free'): ?>
                                    <span class="rfs-course-price"><?php echo esc_html($course_price); ?></span>
                                <?php else: ?>
                                    <span class="rfs-course-price">Free</span>
                                <?php endif; ?>
                            </div>

                            <!-- Enroll Button -->
                            <div class="rfs-btn-container">
                                <?php if ($user_enrolled): ?>
                                    <a href="<?php echo esc_url($course_url); ?>" class="rfs-btn rfs-course-enroll-btn">Continue
                                        Learning</a>
                                <?php else: ?>
                                    <a href="<?php echo esc_url($course_url); ?>" class="rfs-btn rfs-course-enroll-btn">Enroll Now</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                <?php endwhile; ?>
            <?php else: ?>
                <div class="rfs-no-courses">
                    <p>No courses found.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($atts['pagination'] === 'true' && $course_query->max_num_pages > 1): ?>
            <div class="rfs-load-more-container">
                <button class="rfs-btn rfs-load-more-btn" data-page="<?php echo esc_attr($paged); ?>"
                    data-max-pages="<?php echo esc_attr($course_query->max_num_pages); ?>"
                    data-posts-per-page="<?php echo esc_attr($atts['posts_per_page']); ?>"
                    data-orderby="<?php echo esc_attr($atts['orderby']); ?>"
                    data-order="<?php echo esc_attr($atts['order']); ?>"
                    data-post-type="<?php echo esc_attr($atts['post_type']); ?>"
                    data-target="<?php echo esc_attr($instance_id); ?>">
                    <?php echo esc_html($atts['load_more_text']); ?>
                </button>
                <div class="rfs-loading" style="display: none;">Loading...</div>
            </div>
        <?php endif; ?>
    </div>

    <?php
    wp_reset_postdata();
    $output = ob_get_contents();
    ob_end_clean();
    return $output;
}

// AJAX handler for load more courses
add_action('wp_ajax_rfs_load_more_courses', 'rfs_load_more_courses_handler');
add_action('wp_ajax_nopriv_rfs_load_more_courses', 'rfs_load_more_courses_handler');

function rfs_load_more_courses_handler()
{
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'rfs_load_more_nonce')) {
        wp_die('Security check failed');
    }

    $page = intval($_POST['page']);
    $posts_per_page = intval($_POST['posts_per_page']);
    $orderby = sanitize_text_field($_POST['orderby']);
    $order = sanitize_text_field($_POST['order']);
    $post_type = sanitize_text_field($_POST['post_type']);

    $args = array(
        'post_type' => $post_type,
        'posts_per_page' => $posts_per_page,
        'orderby' => $orderby,
        'order' => $order,
        'post_status' => 'publish',
        'paged' => $page + 1
    );

    $course_query = new WP_Query($args);

    $response = array(
        'html' => '',
        'next_page' => $page + 1,
        'max_pages' => $course_query->max_num_pages,
        'has_more' => ($page + 1) < $course_query->max_num_pages
    );

    if ($course_query->have_posts()) {
        ob_start();

        while ($course_query->have_posts()):
            $course_query->the_post();
            $course_id = get_the_ID();
            $course_title = get_the_title();
            $course_url = get_permalink();
            $course_image = get_the_post_thumbnail_url($course_id, 'full');

            // LearnDash specific data
            $course_price = '';
            $course_duration = '';
            $user_enrolled = false;

            if (function_exists('learndash_get_course_price')) {
                $price_args = learndash_get_course_price($course_id);
                if (isset($price_args['price'])) {
                    if ($price_args['type'] === 'free' || empty($price_args['price'])) {
                        $course_price = 'Free';
                    } else {
                        // Format price with currency symbol
                        if (function_exists('learndash_get_currency_symbol')) {
                            $currency_symbol = learndash_get_currency_symbol();
                            $course_price = $currency_symbol . $price_args['price'];
                        } else {
                            // Fallback to £ symbol
                            $course_price = '$ ' . $price_args['price'];
                        }
                    }
                }
            }

            // Check if user is enrolled
            if (function_exists('sfwd_lms_has_access') && is_user_logged_in()) {
                $user_enrolled = sfwd_lms_has_access($course_id, get_current_user_id());
            }
            // Get course duration if available
            $course_duration_seconds = get_post_meta($course_id, '_learndash_course_grid_duration', true);

            // Convert seconds to readable format
            if (!empty($course_duration_seconds) && is_numeric($course_duration_seconds)) {
                $duration_minutes = round($course_duration_seconds / 60);

                if ($duration_minutes < 60) {
                    // Less than an hour, show in minutes
                    $course_duration = $duration_minutes . ' min' . ($duration_minutes != 1 ? 's' : '');
                } else {
                    // More than an hour, show in hours and minutes
                    $hours = floor($duration_minutes / 60);
                    $remaining_minutes = $duration_minutes % 60;

                    $course_duration = $hours . ' hr' . ($hours != 1 ? 's' : '');
                    if ($remaining_minutes > 0) {
                        $course_duration .= ' ' . $remaining_minutes . ' min' . ($remaining_minutes != 1 ? 's' : '');
                    }
                }
            } else {
                $course_duration = 'N/A';
            }

            // Fallback image
            if (empty($course_image)) {
                $course_image = get_stylesheet_directory_uri() . '/images/fire-safety.jpg';
            }
    ?>

            <div class="rfs-course-card rfs-post-card">
                <!-- Course Image -->
                <div class="rfs-course-image rfs-post-image">
                    <img src="<?php echo esc_url($course_image); ?>" alt="<?php echo esc_attr($course_title); ?>">
                    <?php
                    if ($user_enrolled): ?>
                        <div class="rfs-ribbon">
                            <span>Enrolled</span>
                        </div>
                    <?php else: ?>
                        <div class="rfs-ribbon">
                            <span>
                                <?php if (!empty($course_price) && $course_price !== 'Free'): ?>
                                    <?php echo esc_html($course_price); ?>
                                <?php else: ?>
                                    Free
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="rfs-course-body rfs-post-body">
                    <!-- Tags -->
                    <div class="rfs-course-tags rfs-post-tags">
                        <?php
                        // Get course categories
                        $course_categories = get_the_terms($course_id, 'ld_course_category');
                        if ($course_categories && !is_wp_error($course_categories)) {
                            foreach ($course_categories as $category) {
                                echo '<span class="rfs-course-tag rfs-post-tag">' . esc_html($category->name) . '</span>';
                            }
                        }
                        ?>
                    </div>

                    <!-- Title -->
                    <div class="rfs-title-time-duration-sec">
                        <h4 class="rfs-course-title rfs-post-title"><?php echo esc_html($course_title); ?></h4>
                        <span class="rfs-course-duration">
                            <span class="rfs-duration-text">Duration</span>
                            <span class="rfs-duration-time"><?php echo esc_html($course_duration); ?></span>
                        </span>
                    </div>

                    <!-- Meta (Duration/Price) -->
                    <div class="rfs-course-meta rfs-post-meta">
                        <?php if (!empty($course_price) && $course_price !== 'Free'): ?>
                            <span class="rfs-course-price"><?php echo esc_html($course_price); ?></span>
                        <?php else: ?>
                            <span class="rfs-course-price">Free</span>
                        <?php endif; ?>
                    </div>

                    <!-- Enroll Button -->
                    <div class="rfs-btn-container">
                        <?php if ($user_enrolled): ?>
                            <a href="<?php echo esc_url($course_url); ?>" class="rfs-btn rfs-course-enroll-btn">Continue Learning</a>
                        <?php else: ?>
                            <a href="<?php echo esc_url($course_url); ?>" class="rfs-btn rfs-course-enroll-btn">Enroll Now</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

    <?php endwhile;

        $response['html'] = ob_get_clean();
    }

    wp_reset_postdata();
    wp_send_json($response);
}

//SHORTCODE FOR WOOCOMMERCE PRODUCT GRID SECTION
add_shortcode('rfs_product_list', 'rfs_product_list_shortcode');
function rfs_product_list_shortcode($atts)
{
    $atts = shortcode_atts(array(
        'post_type' => 'product',
        'posts_per_page' => 6,
        'orderby' => 'date',
        'order' => 'DESC',
        'pagination' => 'true',
        'load_more_text' => 'View all courses',
        'category' => '', // Product category slug
        'featured' => 'false', // Show only featured products
        'filter' => 'false' // Show category filter sidebar
    ), $atts, 'rfs_product_list');

    $paged = (get_query_var('paged')) ? get_query_var('paged') : 1;

    // Query for WooCommerce products
    $args = array(
        'post_type' => $atts['post_type'],
        'posts_per_page' => intval($atts['posts_per_page']),
        'orderby' => $atts['orderby'],
        'order' => $atts['order'],
        'post_status' => 'publish',
        'paged' => $paged
    );

    // Add category filter if specified
    if (!empty($atts['category'])) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'product_cat',
                'field' => 'slug',
                'terms' => $atts['category']
            )
        );
    }

    // Add featured products filter if specified
    if ($atts['featured'] === 'true') {
        $args['meta_query'] = array(
            array(
                'key' => '_featured',
                'value' => 'yes'
            )
        );
    }

    $product_query = new WP_Query($args);

    ob_start();

    // Generate unique ID for this instance
    $instance_id = 'rfs-product-grid-' . uniqid();

    return rfs_render_product_grid($product_query, $atts, $instance_id);
}

function rfs_render_product_grid($product_query, $atts, $instance_id)
{
    ob_start();
    ?>

    <div class="rfs-product-container rfs-course-container <?php echo ($atts['filter'] === 'true') ? 'rfs-with-filter' : ''; ?>"
        data-instance="<?php echo esc_attr($instance_id); ?>">

        <?php if ($atts['filter'] === 'true'): ?>
            <!-- Category Filter Sidebar -->
            <div class="rfs-product-filter-sidebar">
                <h3>Categories</h3>
                <div class="rfs-category-filters">
                    <label class="rfs-filter-item">
                        <input type="radio" name="rfs_category_filter_<?php echo esc_attr($instance_id); ?>" value="" checked>
                        <span>All Categories</span>
                    </label>
                    <?php
                    // Get all product categories
                    $categories = get_terms(array(
                        'taxonomy' => 'product_cat',
                        'hide_empty' => true,
                        'parent' => 0 // Only top-level categories
                    ));

                    if (!empty($categories) && !is_wp_error($categories)):
                        foreach ($categories as $category): ?>
                            <label class="rfs-filter-item">
                                <input type="radio" name="rfs_category_filter_<?php echo esc_attr($instance_id); ?>"
                                    value="<?php echo esc_attr($category->slug); ?>">
                                <span><?php echo esc_html($category->name); ?> (<?php echo esc_html($category->count); ?>)</span>
                            </label>
                    <?php endforeach;
                    endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="rfs-product-content">
            <div class="rfs-product-grid rfs-course-grid rfs-post-grid" id="<?php echo esc_attr($instance_id); ?>">
                <?php echo rfs_render_product_items($product_query); ?>
            </div>

            <?php
            // Check conditions to show/hide load more button
            $show_load_more = false;
            $posts_per_page = intval($atts['posts_per_page']);
            $total_found = $product_query->found_posts;

            // Show load more button only if:
            // 1. Pagination is enabled
            // 2. Posts per page is not -1 (show all)
            // 3. Posts per page is less than total found posts
            // 4. There are more pages available
            if (
                $atts['pagination'] === 'true' &&
                $posts_per_page !== -1 &&
                $posts_per_page < $total_found &&
                $product_query->max_num_pages > 1
            ):
                $show_load_more = true;
            endif;
            ?>

            <?php if ($show_load_more): ?>
                <div class="rfs-load-more-container">
                    <button class="rfs-btn rfs-load-more-btn rfs-load-more-products-btn" data-page="1"
                        data-max-pages="<?php echo esc_attr($product_query->max_num_pages); ?>"
                        data-posts-per-page="<?php echo esc_attr($atts['posts_per_page']); ?>"
                        data-orderby="<?php echo esc_attr($atts['orderby']); ?>"
                        data-order="<?php echo esc_attr($atts['order']); ?>"
                        data-post-type="<?php echo esc_attr($atts['post_type']); ?>"
                        data-category="<?php echo esc_attr($atts['category']); ?>"
                        data-featured="<?php echo esc_attr($atts['featured']); ?>"
                        data-filter="<?php echo esc_attr($atts['filter']); ?>"
                        data-target="<?php echo esc_attr($instance_id); ?>">
                        <?php echo esc_html($atts['load_more_text']); ?>
                    </button>
                    <div class="rfs-loading" style="display: none;">Loading...</div>
                </div>
            <?php else: ?>
                <?php
                // Only show "View all courses" link if posts_per_page is not -1 and there are actually more products
                if ($posts_per_page !== -1 && $posts_per_page < $total_found): ?>
                    <div class="rfs-load-more-container">
                        <a href="/shop" class="rfs-btn"><?php echo esc_html($atts['load_more_text']); ?></a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php
    wp_reset_postdata();
    $output = ob_get_contents();
    ob_end_clean();
    return $output;
}

function rfs_render_product_items($product_query)
{
    ob_start();

    if ($product_query->have_posts()):
        while ($product_query->have_posts()):
            $product_query->the_post();
            global $product;
            $product_id = get_the_ID();
            $product_title = get_the_title();
            $product_url = get_permalink();
            $product_image = get_the_post_thumbnail_url($product_id, 'full');

            // WooCommerce specific data
            $product_price = '';
            $is_on_sale = false;
            $is_in_stock = true;
            $add_to_cart_url = '';

            if (function_exists('wc_get_product')) {
                $wc_product = wc_get_product($product_id);
                if ($wc_product) {
                    // $product_price = $wc_product->get_price_html();
                    $product_price = $wc_product->get_price();
                    $product_price = wc_price($product_price);
                    $is_on_sale = $wc_product->is_on_sale();
                    $is_in_stock = $wc_product->is_in_stock();
                    $add_to_cart_url = $wc_product->add_to_cart_url();
                }
            }

            // Fallback image
            if (empty($product_image)) {
                $product_image = wc_placeholder_img_src('full');
            }

            $course_duration_seconds = get_post_meta($product_id, '_learndash_course_grid_duration', true);
            if (!empty($course_duration_seconds) && is_numeric($course_duration_seconds)) {
                $duration_minutes = round($course_duration_seconds / 60);
                if ($duration_minutes < 60) {
                    $course_duration = $duration_minutes . ' min' . ($duration_minutes != 1 ? 's' : '');
                } else {
                    $hours = floor($duration_minutes / 60);
                    $remaining_minutes = $duration_minutes % 60;
                    $course_duration = $hours . ' hr' . ($hours != 1 ? 's' : '');
                    if ($remaining_minutes > 0) {
                        $course_duration .= ' ' . $remaining_minutes . ' min' . ($remaining_minutes != 1 ? 's' : '');
                    }
                }
            } else {
                $course_duration = 'N/A';
            }
    ?>
            <div class="rfs-product-card rfs-course-card rfs-post-card">
                <!-- Product Image -->
                <div class="rfs-product-image rfs-course-image rfs-post-image">
                    <a href="<?php echo esc_url(get_permalink($product_id)); ?>">

                        <img src="<?php echo esc_url($product_image); ?>" alt="<?php echo esc_attr($product_title); ?>">
                    </a>
                    <?php if ($is_on_sale): ?>
                        <div class="rfs-ribbon rfs-sale-ribbon">
                            <span>Sale</span>
                        </div>
                    <?php elseif (!$is_in_stock): ?>
                        <div class="rfs-ribbon rfs-out-of-stock-ribbon">
                            <span>Out of Stock</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="rfs-product-body rfs-course-body rfs-post-body">
                    <!-- Tags -->
                    <div class="rfs-product-tags rfs-course-tags rfs-post-tags">
                        <?php
                        $product_categories = get_the_terms($product_id, 'product_cat');
                        if ($product_categories && !is_wp_error($product_categories)) {
                            $category_count = 0;
                            foreach ($product_categories as $category) {
                                if ($category_count >= 2)
                                    break; // Limit to 2 categories
                                echo '<span class="rfs-product-tag rfs-course-tag rfs-post-tag">' . esc_html($category->name) . '</span>';
                                $category_count++;
                            }
                        }
                        ?>
                    </div>

                    <!-- Title -->
                    <div class="rfs-title-time-duration-sec">
                        <h4 class="rfs-product-title rfs-course-title rfs-post-title"><a
                                href="<?php echo esc_url(get_permalink($product_id)); ?>"><?php echo esc_html($product_title); ?>
                            </a>
                        </h4>
                    </div>

                    <!-- Meta (Price) -->
                    <div class="rfs-product-meta rfs-course-meta rfs-post-meta">
                        <span class="rfs-product-price rfs-course-price"><?php echo $product_price; ?></span>
                        <span class="rfs-product-duration rfs-course-duration"><span class="rfs-duration-label">Duration:</span> <i
                                class="fa-regular fa-clock"></i><?php echo $course_duration; ?></span>
                    </div>

                    <!-- Add to Cart Button -->
                    <div class="rfs-btn-container">
                        <?php if ($is_in_stock): ?>
                            <a href="<?php echo esc_url(get_permalink($product_id)); ?>"
                                class="rfs-btn rfs-product-cart-btn rfs-course-enroll-btn">
                                Explore Product
                            </a>
                        <?php else: ?>
                            <button class="rfs-btn rfs-product-cart-btn rfs-course-enroll-btn" disabled>
                                Out of Stock
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="rfs-no-products rfs-no-courses">
            <p>No products found.</p>
        </div>
    <?php endif;

    return ob_get_clean();
}

// AJAX handler for load more products
add_action('wp_ajax_rfs_load_more_products', 'rfs_load_more_products_handler');
add_action('wp_ajax_nopriv_rfs_load_more_products', 'rfs_load_more_products_handler');

function rfs_load_more_products_handler()
{
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'rfs_load_more_nonce')) {
        wp_die('Security check failed');
    }

    $page = intval($_POST['page']);
    $posts_per_page = intval($_POST['posts_per_page']);
    $orderby = sanitize_text_field($_POST['orderby']);
    $order = sanitize_text_field($_POST['order']);
    $post_type = sanitize_text_field($_POST['post_type']);
    $category = sanitize_text_field($_POST['category']);
    $featured = sanitize_text_field($_POST['featured']);
    $filter_category = isset($_POST['filter_category']) ? sanitize_text_field($_POST['filter_category']) : '';

    $args = array(
        'post_type' => $post_type,
        'posts_per_page' => $posts_per_page,
        'orderby' => $orderby,
        'order' => $order,
        'post_status' => 'publish',
        'paged' => $page + 1
    );

    // Add category filter if specified (either from shortcode or filter)
    $category_to_filter = !empty($filter_category) ? $filter_category : $category;
    if (!empty($category_to_filter)) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'product_cat',
                'field' => 'slug',
                'terms' => $category_to_filter
            )
        );
    }

    // Add featured products filter if specified
    if ($featured === 'true') {
        $args['meta_query'] = array(
            array(
                'key' => '_featured',
                'value' => 'yes'
            )
        );
    }

    $product_query = new WP_Query($args);

    $response = array(
        'html' => '',
        'next_page' => $page + 1,
        'max_pages' => $product_query->max_num_pages,
        'has_more' => ($page + 1) < $product_query->max_num_pages
    );

    if ($product_query->have_posts()) {
        $response['html'] = rfs_render_product_items($product_query);
    }

    wp_reset_postdata();
    wp_send_json($response);
}

add_action('wp_footer', 'rfs_load_more_courses_handler_script');
function rfs_load_more_courses_handler_script()
{
    ?>
    <script>
        jQuery(document).ready(function($) {
            // Handle category filter change
            $(document).on('change', 'input[name^="rfs_category_filter_"]', function() {
                var $filter = $(this);
                var $container = $filter.closest('.rfs-product-container');
                var $grid = $container.find('.rfs-product-grid');
                var $loadMoreBtn = $container.find('.rfs-load-more-btn');
                var instanceId = $container.data('instance');
                var selectedCategory = $filter.val();

                // Show loading
                $grid.html('<div class="rfs-loading-products">Loading courses...</div>');

                // Reset load more button
                $loadMoreBtn.data('page', 1);

                // Get filter parameters
                var posts_per_page = $loadMoreBtn.data('posts-per-page');
                var orderby = $loadMoreBtn.data('orderby');
                var order = $loadMoreBtn.data('order');
                var post_type = $loadMoreBtn.data('post-type');
                var featured = $loadMoreBtn.data('featured');

                // AJAX request to filter products
                $.ajax({
                    url: rfs_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'rfs_filter_products',
                        filter_category: selectedCategory,
                        posts_per_page: posts_per_page,
                        orderby: orderby,
                        order: order,
                        post_type: post_type,
                        featured: featured,
                        nonce: rfs_ajax.nonce
                    },
                    success: function(response) {
                        if (response.success && response.data.html) {
                            $grid.html(response.data.html);

                            // Update load more button
                            $loadMoreBtn.data('max-pages', response.data.max_pages);
                            $loadMoreBtn.data('category', selectedCategory);

                            if (response.data.has_more) {
                                $loadMoreBtn.show();
                            } else {
                                $loadMoreBtn.hide();
                            }
                        } else {
                            $grid.html(
                                '<div class="rfs-no-products"><p>No products found in this category.</p></div>'
                            );
                            $loadMoreBtn.hide();
                        }
                    },
                    error: function() {
                        $grid.html(
                            '<div class="rfs-no-products"><p>Error loading products. Please try again.</p></div>'
                        );
                        $loadMoreBtn.hide();
                    }
                });
            });

            // Handle load more button click
            $(document).on('click', '.rfs-load-more-btn', function(e) {
                e.preventDefault();

                var $button = $(this);
                var $container = $button.closest('.rfs-course-container');
                var $grid = $container.find('.rfs-course-grid');
                var $loading = $container.find('.rfs-loading');

                // Get data attributes
                var currentPage = parseInt($button.data('page'));
                var maxPages = parseInt($button.data('max-pages'));
                var postsPerPage = $button.data('posts-per-page');
                var orderby = $button.data('orderby');
                var order = $button.data('order');
                var postType = $button.data('post-type');
                var category = $button.data('category') || '';
                var featured = $button.data('featured') || '';

                // Get selected filter category if exists
                var $selectedFilter = $container.find('input[name^="rfs_category_filter_"]:checked');
                var filterCategory = $selectedFilter.length ? $selectedFilter.val() : '';

                // Determine action based on button class
                var ajaxAction = 'rfs_load_more_courses';
                if ($button.hasClass('rfs-load-more-products-btn')) {
                    ajaxAction = 'rfs_load_more_products';
                }

                // Show loading, hide button
                $button.hide();
                $loading.show();

                // AJAX request
                $.ajax({
                    url: rfs_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: ajaxAction,
                        page: currentPage,
                        posts_per_page: postsPerPage,
                        orderby: orderby,
                        order: order,
                        post_type: postType,
                        category: category,
                        featured: featured,
                        filter_category: filterCategory,
                        nonce: rfs_ajax.nonce
                    },
                    success: function(response) {
                        if (response.html) {
                            // Append new items to grid
                            $grid.append(response.html);

                            // Update button data
                            $button.data('page', response.next_page);

                            // Check if there are more pages
                            if (response.has_more) {
                                $button.show();
                            } else {
                                var itemType = ajaxAction === 'rfs_load_more_products' ?
                                    'products' : 'courses';
                                $button.text('No more ' + itemType).prop('disabled', true);
                                $button.show();
                            }
                        } else {
                            // No more items
                            var itemType = ajaxAction === 'rfs_load_more_products' ? 'products' :
                                'courses';
                            $button.text('No more ' + itemType).prop('disabled', true);
                            $button.show();
                        }

                        $loading.hide();
                    },
                    error: function(xhr, status, error) {
                        console.log('AJAX Error:', error);
                        var itemType = ajaxAction === 'rfs_load_more_products' ? 'products' :
                            'courses';
                        $button.text('Error loading ' + itemType).addClass('error');
                        $button.show();
                        $loading.hide();
                    }
                });
            });
        });
    </script>
<?php
}

// AJAX handler for filtering products
add_action('wp_ajax_rfs_filter_products', 'rfs_filter_products_handler');
add_action('wp_ajax_nopriv_rfs_filter_products', 'rfs_filter_products_handler');

function rfs_filter_products_handler()
{
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'rfs_load_more_nonce')) {
        wp_send_json_error('Security check failed');
        return;
    }

    $posts_per_page = intval($_POST['posts_per_page']);
    $orderby = sanitize_text_field($_POST['orderby']);
    $order = sanitize_text_field($_POST['order']);
    $post_type = sanitize_text_field($_POST['post_type']);
    $featured = sanitize_text_field($_POST['featured']);
    $filter_category = isset($_POST['filter_category']) ? sanitize_text_field($_POST['filter_category']) : '';

    $args = array(
        'post_type' => $post_type,
        'posts_per_page' => $posts_per_page,
        'orderby' => $orderby,
        'order' => $order,
        'post_status' => 'publish',
        'paged' => 1
    );

    // Add category filter if specified
    if (!empty($filter_category)) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'product_cat',
                'field' => 'slug',
                'terms' => $filter_category
            )
        );
    }

    // Add featured products filter if specified
    if ($featured === 'true') {
        $args['meta_query'] = array(
            array(
                'key' => '_featured',
                'value' => 'yes'
            )
        );
    }

    $product_query = new WP_Query($args);

    // Check if load more should be shown
    $total_found = $product_query->found_posts;
    $has_more = ($posts_per_page !== -1 && $posts_per_page < $total_found && $product_query->max_num_pages > 1);

    $response = array(
        'html' => '',
        'max_pages' => $product_query->max_num_pages,
        'has_more' => $has_more
    );

    if ($product_query->have_posts()) {
        $response['html'] = rfs_render_product_items($product_query);
    }

    wp_reset_postdata();
    wp_send_json_success($response);
}


require_once get_stylesheet_directory() . '/additional_functions.php';

/* =============================
 * Admin: Course Meta Box (Level & Accreditation)
 * ============================= */

// Register post meta for LearnDash courses
add_action('init', 'rfs_register_course_custom_meta');
function rfs_register_course_custom_meta()
{
    if (!function_exists('register_post_meta')) {
        return;
    }

    $args = array(
        'type' => 'string',
        'single' => true,
        'sanitize_callback' => 'sanitize_text_field',
        'show_in_rest' => true,
        'auth_callback' => function () {
            return current_user_can('edit_posts');
        },
    );

    register_post_meta('sfwd-courses', 'course_level', $args);
    register_post_meta('sfwd-courses', 'course_accreditation', $args);
}

// Add meta box to LearnDash Course editor
add_action('add_meta_boxes', 'rfs_add_course_details_metabox');
function rfs_add_course_details_metabox()
{
    add_meta_box(
        'rfs_course_details_metabox',
        __('Course Details', 'rfs'),
        'rfs_render_course_details_metabox',
        'sfwd-courses',
        'normal',
        'high'
    );
}

function rfs_render_course_details_metabox($post)
{
    wp_nonce_field('rfs_save_course_details', 'rfs_course_details_nonce');

    $course_level = get_post_meta($post->ID, 'course_level', true);
    $course_accreditation = get_post_meta($post->ID, 'course_accreditation', true);

?>
    <div class="rfs-fields">
        <p>
            <label for="rfs_course_level"
                style="display:block;font-weight:600;"><?php esc_html_e('Course Level', 'rfs'); ?></label>
            <input type="text" id="rfs_course_level" name="rfs_course_level" class="widefat"
                value="<?php echo esc_attr($course_level); ?>" placeholder="e.g., Level 1" />
        </p>
        <p>
            <label for="rfs_course_accreditation"
                style="display:block;font-weight:600;"><?php esc_html_e('Accreditation', 'rfs'); ?></label>
            <input type="text" id="rfs_course_accreditation" name="rfs_course_accreditation" class="widefat"
                value="<?php echo esc_attr($course_accreditation); ?>" placeholder="e.g., RoSPA Assured, CPD Certified" />
        </p>
    </div>
<?php
}

// Save meta box data
add_action('save_post_sfwd-courses', 'rfs_save_course_details_metabox');
function rfs_save_course_details_metabox($post_id)
{
    // Nonce
    if (!isset($_POST['rfs_course_details_nonce']) || !wp_verify_nonce($_POST['rfs_course_details_nonce'], 'rfs_save_course_details')) {
        return;
    }

    // Autosave/Revision
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (wp_is_post_revision($post_id)) {
        return;
    }

    // Capability
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // Save values
    if (isset($_POST['rfs_course_level'])) {
        update_post_meta($post_id, 'course_level', sanitize_text_field(wp_unslash($_POST['rfs_course_level'])));
    }

    if (isset($_POST['rfs_course_accreditation'])) {
        update_post_meta($post_id, 'course_accreditation', sanitize_text_field(wp_unslash($_POST['rfs_course_accreditation'])));
    }
}

// [rfs_similar_courses posts_per_term="3" orderby="rand" order="DESC" taxonomy="ld_course_category" heading_tag="h3"]
add_shortcode('rfs_similar_courses', 'rfs_similar_courses_shortcode');
function rfs_similar_courses_shortcode($atts)
{
    $atts = shortcode_atts(array(
        'post_type' => 'sfwd-courses',
        'posts_per_term' => 3,
        'orderby' => 'rand',
        'order' => 'DESC',
        'taxonomy' => 'ld_course_category',
        'heading_tag' => 'h3',
        'course_id' => '', // optional override
    ), $atts, 'rfs_similar_courses');

    // Determine current course
    $current_id = 0;
    if (!empty($atts['course_id'])) {
        $current_id = intval($atts['course_id']);
    } elseif (is_singular($atts['post_type'])) {
        $current_id = get_the_ID();
    }
    if (!$current_id || get_post_type($current_id) !== $atts['post_type']) {
        return '';
    }

    // Get categories for current course
    $terms = get_the_terms($current_id, $atts['taxonomy']);
    if (empty($terms) || is_wp_error($terms)) {
        return '';
    }

    ob_start();
    $rendered_any = false;
?>
    <h3>Similar Courses</h3>
    <div class="rfs-course-container rfs-similar-container">
        <?php foreach ($terms as $term): ?>
            <?php
            $args = array(
                'post_type' => $atts['post_type'],
                'posts_per_page' => intval($atts['posts_per_term']),
                'orderby' => $atts['orderby'],
                'order' => $atts['order'],
                'post_status' => 'publish',
                'post__not_in' => array($current_id),
                'ignore_sticky_posts' => true,
                'tax_query' => array(
                    array(
                        'taxonomy' => $atts['taxonomy'],
                        'field' => 'term_id',
                        'terms' => array($term->term_id),
                    ),
                ),
            );

            $course_query = new WP_Query($args);
            ?>

            <?php if ($course_query->have_posts()): ?>
                <?php $rendered_any = true; ?>

                <div class="rfs-course-grid rfs-post-grid" data-term-id="<?php echo esc_attr($term->term_id); ?>">
                    <?php while ($course_query->have_posts()):
                        $course_query->the_post(); ?>
                        <?php
                        $course_id = get_the_ID();
                        $course_title = get_the_title();
                        $course_url = get_permalink();
                        $course_image = get_the_post_thumbnail_url($course_id, 'full');
                        $course_price = '';
                        $course_duration = '';
                        $user_enrolled = false;

                        // LearnDash pricing
                        if (function_exists('learndash_get_course_price')) {
                            $price_args = learndash_get_course_price($course_id);
                            if (isset($price_args['price'])) {
                                if ($price_args['type'] === 'free' || empty($price_args['price'])) {
                                    $course_price = 'Free';
                                } else {
                                    if (function_exists('learndash_get_currency_symbol')) {
                                        $currency_symbol = learndash_get_currency_symbol();
                                        $course_price = $currency_symbol . $price_args['price'];
                                    } else {
                                        $course_price = '$ ' . $price_args['price'];
                                    }
                                }
                            }
                        }

                        // Enrollment
                        if (function_exists('sfwd_lms_has_access') && is_user_logged_in()) {
                            $user_enrolled = sfwd_lms_has_access($course_id, get_current_user_id());
                        }

                        // Duration (seconds to human readable)
                        $course_duration_seconds = get_post_meta($course_id, '_learndash_course_grid_duration', true);
                        if (!empty($course_duration_seconds) && is_numeric($course_duration_seconds)) {
                            $duration_minutes = round($course_duration_seconds / 60);
                            if ($duration_minutes < 60) {
                                $course_duration = $duration_minutes . ' min' . ($duration_minutes != 1 ? 's' : '');
                            } else {
                                $hours = floor($duration_minutes / 60);
                                $remaining_minutes = $duration_minutes % 60;
                                $course_duration = $hours . ' hr' . ($hours != 1 ? 's' : '');
                                if ($remaining_minutes > 0) {
                                    $course_duration .= ' ' . $remaining_minutes . ' min' . ($remaining_minutes != 1 ? 's' : '');
                                }
                            }
                        } else {
                            $course_duration = 'N/A';
                        }

                        // Fallback image
                        if (empty($course_image)) {
                            $course_image = get_stylesheet_directory_uri() . '/images/fire-safety.jpg';
                        }
                        ?>
                        <div class="rfs-course-card rfs-post-card">
                            <div class="rfs-course-image rfs-post-image">
                                <img src="<?php echo esc_url($course_image); ?>" alt="<?php echo esc_attr($course_title); ?>">
                                <?php if ($user_enrolled): ?>
                                    <div class="rfs-ribbon"><span>Enrolled</span></div>
                                <?php else: ?>
                                    <div class="rfs-ribbon">
                                        <span>
                                            <?php if (!empty($course_price) && $course_price !== 'Free'): ?>
                                                <?php echo esc_html($course_price); ?>
                                            <?php else: ?>
                                                Free
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="rfs-course-body rfs-post-body">
                                <div class="rfs-course-tags rfs-post-tags">
                                    <?php
                                    $course_categories = get_the_terms($course_id, $atts['taxonomy']);
                                    if ($course_categories && !is_wp_error($course_categories)) {
                                        foreach ($course_categories as $c) {
                                            echo '<span class="rfs-course-tag rfs-post-tag">' . esc_html($c->name) . '</span>';
                                        }
                                    }
                                    ?>
                                </div>

                                <div class="rfs-title-time-duration-sec">
                                    <h4 class="rfs-course-title rfs-post-title"><?php echo esc_html($course_title); ?></h4>
                                    <span class="rfs-course-duration">
                                        <span class="rfs-duration-text">Duration</span>
                                        <span class="rfs-duration-time"><?php echo esc_html($course_duration); ?></span>
                                    </span>
                                </div>

                                <div class="rfs-course-meta rfs-post-meta">
                                    <?php if (!empty($course_price) && $course_price !== 'Free'): ?>
                                        <span class="rfs-course-price"><?php echo esc_html($course_price); ?></span>
                                    <?php else: ?>
                                        <span class="rfs-course-price">Free</span>
                                    <?php endif; ?>
                                </div>

                                <div class="rfs-btn-container">
                                    <?php if ($user_enrolled): ?>
                                        <a href="<?php echo esc_url($course_url); ?>" class="rfs-btn rfs-course-enroll-btn">Continue
                                            Learning</a>
                                    <?php else: ?>
                                        <a href="<?php echo esc_url($course_url); ?>" class="rfs-btn rfs-course-enroll-btn">Enroll Now</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
            <?php wp_reset_postdata(); ?>
        <?php endforeach; ?>

        <?php if (!$rendered_any): ?>
            <div class="rfs-no-courses">
                <p>No similar courses found.</p>
            </div>
        <?php endif; ?>
    </div>
<?php

    return ob_get_clean();
}


add_shortcode('rfs_menu_dropdown', 'rfs_menu_dropdown_function');
function rfs_menu_dropdown_function()
{
    ob_start();

    if (is_user_logged_in()) {

        $current_user_id = get_current_user_id();
        $user = get_userdata($current_user_id);
        $roles = $user->roles;

        // Check if user is group leader
        $is_group_leader = in_array('group_leader', $roles);

        // Check if user is team leader (meta value = 'on')
        $is_team_leader = get_user_meta($current_user_id, 'team_leader', true) === 'on';

        echo '<ul class="rfs-profile-dropdown">';

        // Always show Profile
        echo '<li><a href="/profile/"><i class="fa-solid fa-user"></i> Profile</a></li>';

        // Show Groups IF user is group leader
        if ($is_group_leader) {
            echo '<li><a href="/groups-dashboard/"><i class="fa-solid fa-users"></i> Groups</a></li>';
        }

        // Show Team Management IF user is team leader
        if ($is_team_leader) {
            echo '<li><a href="/team-management/"><i class="fa-solid fa-people-group"></i> Team Management</a></li>';
        }

        // Always show Logout
        echo '<li><a href="' . wp_nonce_url(wp_logout_url(home_url()), 'log-out') . '"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a></li>';

        echo '</ul>';
    }

    return ob_get_clean();
}





/**
 * Dynamic site logo based on LearnDash group
 * Group leaders and members see the group's logo
 */

// function get_user_group_logo_id()
// {
//     $current_user_id = get_current_user_id();

//     if (!$current_user_id) {
//         return;
//     }

//     $learndash_groups = learndash_get_users_group_ids($current_user_id, false);
//     $first = !empty($learndash_groups) ? $learndash_groups[0] : null;

//     if (!$first) {
//         return;
//     }

//     $thumbnail_id = get_post_thumbnail_id($first);

//     return $thumbnail_id;
// };

// /**
//  * Check if user is logged-in LearnDash group member or leader
//  */
// function is_ld_group_user(): int|false
// {
//     if (is_admin()) {
//         return false;
//     }

//     $user_id = get_current_user_id();
//     if (! $user_id) {
//         return false;
//     }

//     // Get group logo ID
//     $logo_id = get_user_group_logo_id($user_id);

//     // Ensure correct type (int or false only)
//     return $logo_id ? (int) $logo_id : false;
// }

// /**
//  * Swap theme_mod logo dynamically for group users
//  */
// add_filter('theme_mod_custom_logo', function ($current_id) {
//     $logo_id = is_ld_group_user();
//     if ($logo_id) {
//         return $logo_id;
//     }
//     return $current_id;
// });

// /**
//  * Fallback: replace get_custom_logo() markup for group users
//  */
// add_filter('get_custom_logo', function ($html, $blog_id) {
//     $logo_id = is_ld_group_user();
//     if (! $logo_id) {
//         return $html;
//     }

//     $img = wp_get_attachment_image(
//         $logo_id,
//         'full',
//         false,
//         array('class' => 'custom-logo', 'itemprop' => 'logo')
//     );

//     if (! $img) {
//         return $html;
//     }

//     return sprintf(
//         '<a href="%1$s" class="custom-logo-link" rel="home" aria-label="%2$s">%3$s</a>',
//         esc_url(home_url('/')),
//         esc_attr(get_bloginfo('name')),
//         $img
//     );
// }, 10, 2);




add_filter('woocommerce_login_redirect', 'custom_login_redirect_to_profile', 10, 2);
function custom_login_redirect_to_profile($redirect, $user)
{
    if (wp_doing_ajax() || defined('REST_REQUEST') && REST_REQUEST) {
        return $redirect; // don't redirect AJAX or REST requests
    }
    return site_url('/profile');
}

add_action('template_redirect', function () {
    if (wp_doing_ajax() || defined('REST_REQUEST') && REST_REQUEST) {
        return; // skip redirect during AJAX/REST
    }

    // Check if user is logged in
    if (is_user_logged_in()) {
        global $wp;
        if (strpos($wp->request, 'my-account') === 0) {
            wp_redirect(site_url('/profile'));
            exit;
        }
    }
});

add_action('init', function () {
    if (wp_doing_ajax() || defined('REST_REQUEST') && REST_REQUEST) {
        return; // skip redirects during AJAX/REST
    }

    // Redirect non-logged-in users away from wp-login.php or wp-admin
    if (!is_user_logged_in()) {
        $current_url = $_SERVER['REQUEST_URI'];
        if (strpos($current_url, 'wp-login.php') !== false || strpos($current_url, 'wp-admin') !== false) {
            wp_safe_redirect(site_url('/my-account'));
            exit;
        }
        return; // stop further checks for guests
    }

    // Restrict wp-admin access for logged-in users
    if (is_admin() && !current_user_can('administrator') && !current_user_can('editor')) {
        wp_safe_redirect(site_url('/my-account'));
        exit;
    }
});

function si_add_css()
{
?>
    <style type="text/css">
        #invoice #logo img {
            width: 20%;
            height: auto;
        }

        #invoice #header .inner .current_status span {
            display: inline-block;
            padding: 5px 12px;
            background-color: #EEE;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            background-color: #1c76bc;
            color: #FFF;
            margin-bottom: 15px;
        }

        #invoice #total_due.invoice_info {
            background-color: #1c76bc;
            color: #FFF;
            padding: 10px 20px;
            font-size: 22px;
            font-weight: 800;
            max-width: max-content;
            text-align: right;
            margin-left: auto;
            clear: both;
            margin-bottom: 0;
        }

        #invoice #items .items .item .column h3 {
            width: 100%;
            float: left;
            padding-bottom: 8px;
            padding: 20px;
            margin-bottom: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.5);
            line-height: 1;
            font-weight: 800;
            border-right: none;
            background: #1c76bc;
            color: #FFF;
        }

        #invoice #total_due.invoice_info .total {
            color: #ed0000;
        }
    </style>
<?php
}
add_action('si_head', 'si_add_css');

// AJAX handler for downloading group course reports
add_action('wp_ajax_rfs_download_group_course_report', 'rfs_download_group_course_report_handler');
add_action('wp_ajax_nopriv_rfs_download_group_course_report', 'rfs_download_group_course_report_handler');

function rfs_download_group_course_report_handler()
{
    // Verify nonce for security
    if (!wp_verify_nonce($_POST['nonce'], 'rfs_load_more_nonce')) {
        wp_send_json_error('Security check failed');
        return;
    }

    $group_id = intval($_POST['group_id']);

    if (!$group_id) {
        wp_send_json_error('Invalid group ID');
        return;
    }

    // Check if LearnDash is active
    if (!function_exists('learndash_get_groups_user_ids')) {
        wp_send_json_error('LearnDash plugin not found or not active');
        return;
    }

    // Check if current user has permission to view this group
    if (!rfs_user_can_view_group($group_id)) {
        wp_send_json_error('Permission denied');
        return;
    }

    // Generate CSV data with error handling
    try {
        $csv_data = rfs_generate_group_course_report_csv($group_id);

        if (is_wp_error($csv_data)) {
            wp_send_json_error('CSV Generation Error: ' . $csv_data->get_error_message());
            return;
        }

        if (empty($csv_data)) {
            wp_send_json_error('CSV data is empty after generation');
            return;
        }

        $group_title = get_the_title($group_id);
        $filename = sanitize_file_name($group_title . '_course_report_' . date('Y-m-d') . '.csv');

        wp_send_json_success(array(
            'csv' => $csv_data,
            'filename' => $filename
        ));
    } catch (Exception $e) {
        wp_send_json_error('Exception in CSV generation: ' . $e->getMessage());
    } catch (Error $e) {
        wp_send_json_error('Fatal error in CSV generation: ' . $e->getMessage());
    }
}

function rfs_debug_group_info($group_id)
{
    $debug = array();

    // Basic group info
    $group_post = get_post($group_id);
    $debug['group_exists'] = !empty($group_post);
    $debug['group_type'] = $group_post ? $group_post->post_type : 'none';
    $debug['group_title'] = get_the_title($group_id);

    // Check LearnDash functions
    $debug['functions_available'] = array(
        'learndash_get_groups_user_ids' => function_exists('learndash_get_groups_user_ids'),
        'learndash_get_groups_users' => function_exists('learndash_get_groups_users'),
        'learndash_group_enrolled_courses' => function_exists('learndash_group_enrolled_courses'),
        'learndash_get_group_course_ids' => function_exists('learndash_get_group_course_ids')
    );

    // Try to get users
    $group_users = array();
    if (function_exists('learndash_get_groups_user_ids')) {
        $group_users = learndash_get_groups_user_ids($group_id);
        $debug['users_method'] = 'learndash_get_groups_user_ids';
    } elseif (function_exists('learndash_get_groups_users')) {
        $users_data = learndash_get_groups_users($group_id);
        if (!empty($users_data)) {
            $group_users = array_keys($users_data);
        }
        $debug['users_method'] = 'learndash_get_groups_users';
    }

    $debug['users_found'] = count($group_users);
    $debug['users_sample'] = array_slice($group_users, 0, 3);

    // Try to get courses
    $group_courses = array();
    if (function_exists('learndash_group_enrolled_courses')) {
        $group_courses = learndash_group_enrolled_courses($group_id);
        $debug['courses_method'] = 'learndash_group_enrolled_courses';
    } elseif (function_exists('learndash_get_group_course_ids')) {
        $group_courses = learndash_get_group_course_ids($group_id);
        $debug['courses_method'] = 'learndash_get_group_course_ids';
    }

    $debug['courses_found'] = count($group_courses);
    $debug['courses_sample'] = array_slice($group_courses, 0, 3);

    // Check for errors
    if (empty($group_users)) {
        $debug['error'] = 'No users found in group ' . $group_id . ' (' . $debug['group_title'] . ')';
    } elseif (empty($group_courses)) {
        $debug['error'] = 'No courses found in group ' . $group_id . ' (' . $debug['group_title'] . ')';
    }

    return $debug;
}



function rfs_generate_group_course_report_csv($group_id)
{
    // Debug: Check if group exists
    $group_post = get_post($group_id);
    if (!$group_post || $group_post->post_type !== 'groups') {
        return new WP_Error('invalid_group', 'Invalid group ID: ' . $group_id);
    }

    // Get all users in the group
    $group_users = array();
    if (function_exists('learndash_get_groups_user_ids')) {
        $group_users = learndash_get_groups_user_ids($group_id);
    }

    // Alternative method if the above doesn't work
    if (empty($group_users) && function_exists('learndash_get_groups_users')) {
        $users_data = learndash_get_groups_users($group_id);
        if (!empty($users_data)) {
            $group_users = array_keys($users_data);
        }
    }

    // Get all courses associated with the group
    $group_courses = array();
    if (function_exists('learndash_group_enrolled_courses')) {
        $group_courses = learndash_group_enrolled_courses($group_id);
    }

    // Alternative method for getting group courses
    if (empty($group_courses) && function_exists('learndash_get_group_course_ids')) {
        $group_courses = learndash_get_group_course_ids($group_id);
    }

    if (empty($group_users)) {
        $debug_msg = sprintf(
            'No users found in group %d (%s). Users found: %d, Courses found: %d',
            $group_id,
            get_the_title($group_id),
            count($group_users),
            count($group_courses)
        );
        return new WP_Error('no_users', $debug_msg);
    }

    if (empty($group_courses)) {
        $debug_msg = sprintf(
            'No courses found in group %d (%s). Users found: %d, Courses found: %d',
            $group_id,
            get_the_title($group_id),
            count($group_users),
            count($group_courses)
        );
        return new WP_Error('no_courses', $debug_msg);
    }


    // CSV Headers
    $csv_headers = array(
        'User ID',
        'First Name',
        'Last Name',
        'Email',
        'Registration Date',
        'Course ID',
        'Course Title',
        'Enrollment Date',
        'Progress (%)',
        'Status',
        'Completion Date',
        'Quiz Attempts',
        'Best Quiz Score',
        'Certificate URL'
    );

    // Start building CSV
    $csv_rows = array();
    $csv_rows[] = $csv_headers;

    // Debug checkpoint 1
    if (empty($group_users)) {
        return new WP_Error('no_users_in_loop', 'No users available for CSV generation');
    }

    if (empty($group_courses)) {
        return new WP_Error('no_courses_in_loop', 'No courses available for CSV generation');
    }

    foreach ($group_users as $user_id) {
        $user_info = get_userdata($user_id);
        if (!$user_info) {
            continue;
        }

        $user_registration_date = date('Y-m-d H:i:s', strtotime($user_info->user_registered));

        foreach ($group_courses as $course_id) {
            $course_title = get_the_title($course_id);

            // Get real course progress data
            $progress_percentage = 0;
            $status = 'Not Started';
            $completion_date = '';

            // Get course progress
            if (function_exists('learndash_user_get_course_progress')) {
                $course_progress = learndash_user_get_course_progress($user_id, $course_id);
                if (!empty($course_progress)) {
                    // Handle both array and object responses
                    $total_steps = 0;
                    $completed_steps = 0;

                    if (is_array($course_progress)) {
                        $total_steps = isset($course_progress['total']) ? intval($course_progress['total']) : 0;
                        $completed_steps = isset($course_progress['completed']) ? intval($course_progress['completed']) : 0;
                    } elseif (is_object($course_progress)) {
                        $total_steps = isset($course_progress->total) ? intval($course_progress->total) : 0;
                        $completed_steps = isset($course_progress->completed) ? intval($course_progress->completed) : 0;
                    }

                    if ($total_steps > 0) {
                        $progress_percentage = round(($completed_steps / $total_steps) * 100, 2);
                    }

                    // Determine status
                    if ($completed_steps > 0 && $completed_steps < $total_steps) {
                        $status = 'In Progress';
                    } elseif ($completed_steps >= $total_steps && $total_steps > 0) {
                        $status = 'Completed';
                    }
                }
            }

            // Alternative check for course completion
            if ($status !== 'Completed' && function_exists('learndash_course_completed')) {
                if (learndash_course_completed($user_id, $course_id)) {
                    $status = 'Completed';
                    $progress_percentage = 100;
                }
            }

            // Get completion date (multiple methods)
            if ($status === 'Completed') {
                // Method 1: learndash_user_get_course_completed_date
                if (function_exists('learndash_user_get_course_completed_date')) {
                    $course_completed_date = learndash_user_get_course_completed_date($user_id, $course_id);
                    if ($course_completed_date) {
                        $completion_date = date('Y-m-d H:i:s', $course_completed_date);
                    }
                }

                // Method 2: Check user meta for course completion
                if (empty($completion_date)) {
                    $completed_courses = get_user_meta($user_id, '_learndash-course-completed-' . $course_id, true);
                    if ($completed_courses) {
                        $completion_date = date('Y-m-d H:i:s', $completed_courses);
                    }
                }

                // Method 3: Check course activity meta
                if (empty($completion_date)) {
                    $activity_meta = get_user_meta($user_id, 'learndash_course_completed_' . $course_id, true);
                    if ($activity_meta) {
                        $completion_date = date('Y-m-d H:i:s', $activity_meta);
                    }
                }
            }

            // Get enrollment date (multiple methods)
            $enrollment_date = '';

            // Method 1: ld_course_access_from
            if (function_exists('ld_course_access_from')) {
                $user_course_access_time = ld_course_access_from($course_id, $user_id);
                if ($user_course_access_time) {
                    $enrollment_date = date('Y-m-d H:i:s', $user_course_access_time);
                }
            }

            // Method 2: learndash_user_get_course_start_date
            if (empty($enrollment_date) && function_exists('learndash_user_get_course_start_date')) {
                $start_date = learndash_user_get_course_start_date($user_id, $course_id);
                if ($start_date) {
                    $enrollment_date = date('Y-m-d H:i:s', $start_date);
                }
            }

            // Method 3: Check user meta for course access
            if (empty($enrollment_date)) {
                $course_access_list = get_user_meta($user_id, '_learndash_course_access_list', true);
                if (is_array($course_access_list) && isset($course_access_list[$course_id])) {
                    $enrollment_date = date('Y-m-d H:i:s', $course_access_list[$course_id]);
                }
            }

            // Method 4: For group users, try to get group enrollment date
            if (empty($enrollment_date)) {
                $user_groups = learndash_get_users_group_ids($user_id);
                if (in_array($group_id, $user_groups)) {
                    // Try to get when user was added to the group
                    $group_users_meta = get_post_meta($group_id, 'learndash_group_users_' . $user_id, true);
                    if ($group_users_meta) {
                        $enrollment_date = date('Y-m-d H:i:s', $group_users_meta);
                    }
                }
            }

            // Method 5: Use user registration date as fallback
            if (empty($enrollment_date)) {
                $enrollment_date = $user_registration_date; // Fallback to registration date
            }

            // Get quiz data (multiple methods with detailed debugging)
            $quiz_attempts = 0;
            $best_quiz_score = '';
            $all_quiz_scores = array();

            // Method 1: learndash_get_course_quiz_list
            if (function_exists('learndash_get_course_quiz_list')) {
                $course_quiz_list = learndash_get_course_quiz_list($course_id);
                if (!empty($course_quiz_list)) {
                    // Handle both array and object quiz lists
                    $quiz_list = is_array($course_quiz_list) ? $course_quiz_list : (array) $course_quiz_list;

                    foreach ($quiz_list as $quiz_item) {
                        $quiz_id = null;

                        // Handle different quiz item structures
                        if (is_array($quiz_item) && isset($quiz_item['post']) && isset($quiz_item['post']->ID)) {
                            $quiz_id = $quiz_item['post']->ID;
                        } elseif (is_object($quiz_item) && isset($quiz_item->post) && isset($quiz_item->post->ID)) {
                            $quiz_id = $quiz_item->post->ID;
                        } elseif (is_array($quiz_item) && isset($quiz_item['ID'])) {
                            $quiz_id = $quiz_item['ID'];
                        } elseif (is_object($quiz_item) && isset($quiz_item->ID)) {
                            $quiz_id = $quiz_item->ID;
                        }

                        if ($quiz_id) {
                            // Count attempts using custom function
                            $quiz_attempts = get_number_of_attempts($user_id, $quiz_id, $course_id);

                            // Get best score for this quiz using custom function
                            $quiz_best_score = get_best_score($user_id, $quiz_id, $course_id);
                            if ($quiz_best_score > 0) {
                                $all_quiz_scores[] = $quiz_best_score;
                            }
                        }
                    }
                }
            }

            // Method 2: Alternative quiz lookup using course lessons
            if (empty($all_quiz_scores) && function_exists('learndash_get_course_lessons_list')) {
                $lessons = learndash_get_course_lessons_list($course_id);
                if (!empty($lessons)) {
                    foreach ($lessons as $lesson) {
                        // Get quizzes for this lesson
                        if (function_exists('learndash_get_lesson_quiz_list')) {
                            $lesson_quizzes = learndash_get_lesson_quiz_list($lesson['post'], null, $course_id);
                            if (!empty($lesson_quizzes)) {
                                foreach ($lesson_quizzes as $quiz) {
                                    $quiz_id = $quiz['post']->ID;

                                    // Count attempts using custom function
                                    $quiz_attempts = get_number_of_attempts($user_id, $quiz_id, $course_id);

                                    // Get best score for this quiz using custom function
                                    $quiz_best_score = get_best_score($user_id, $quiz_id, $course_id);
                                    if ($quiz_best_score > 0) {
                                        $all_quiz_scores[] = $quiz_best_score;
                                    }
                                }
                            }
                        }
                    }
                }
            }

            // Method 3: Direct quiz post query
            if (empty($all_quiz_scores)) {
                $quizzes = get_posts(array(
                    'post_type' => 'sfwd-quiz',
                    'posts_per_page' => -1,
                    'meta_query' => array(
                        array(
                            'key' => 'course_id',
                            'value' => $course_id,
                            'compare' => '='
                        )
                    )
                ));

                foreach ($quizzes as $quiz) {
                    // Count attempts using custom function
                    $quiz_attempts = get_number_of_attempts($user_id, $quiz->ID, $course_id);

                    // Get best score for this quiz using custom function
                    $quiz_best_score = get_best_score($user_id, $quiz->ID, $course_id);
                    if ($quiz_best_score > 0) {
                        $all_quiz_scores[] = $quiz_best_score;
                    } else {
                        $all_quiz_scores[] = 0;
                    }
                }
            }

            // Calculate best score
            if (!empty($all_quiz_scores)) {
                $best_quiz_score = max($all_quiz_scores);
            } else {
                $best_quiz_score = 0;
            }

            // Check if user passed or failed when course is completed
            if ($status === 'Completed') {
                $user_passed = false;
                $has_quiz = false;

                // Method 1: Check using learndash_get_course_quiz_list
                if (function_exists('learndash_get_course_quiz_list')) {
                    $course_quiz_list = learndash_get_course_quiz_list($course_id);
                    if (!empty($course_quiz_list)) {
                        $quiz_list = is_array($course_quiz_list) ? $course_quiz_list : (array) $course_quiz_list;

                        foreach ($quiz_list as $quiz_item) {
                            $quiz_id = null;

                            // Handle different quiz item structures
                            if (is_array($quiz_item) && isset($quiz_item['post']) && isset($quiz_item['post']->ID)) {
                                $quiz_id = $quiz_item['post']->ID;
                            } elseif (is_object($quiz_item) && isset($quiz_item->post) && isset($quiz_item->post->ID)) {
                                $quiz_id = $quiz_item->post->ID;
                            } elseif (is_array($quiz_item) && isset($quiz_item['ID'])) {
                                $quiz_id = $quiz_item['ID'];
                            } elseif (is_object($quiz_item) && isset($quiz_item->ID)) {
                                $quiz_id = $quiz_item->ID;
                            }

                            if ($quiz_id) {
                                $has_quiz = true;
                                // Check if user passed this quiz
                                if (function_exists('is_user_pass_quiz')) {
                                    if (is_user_pass_quiz($user_id, $quiz_id, $course_id)) {
                                        $user_passed = true;
                                    }
                                }
                            }
                        }
                    }
                }

                // Method 2: Check using direct quiz post query if no quizzes found yet
                if (!$has_quiz) {
                    $quizzes = get_posts(array(
                        'post_type' => 'sfwd-quiz',
                        'posts_per_page' => -1,
                        'meta_query' => array(
                            array(
                                'key' => 'course_id',
                                'value' => $course_id,
                                'compare' => '='
                            )
                        )
                    ));

                    if (!empty($quizzes)) {
                        $has_quiz = true;
                        foreach ($quizzes as $quiz) {
                            if (function_exists('is_user_pass_quiz')) {
                                if (is_user_pass_quiz($user_id, $quiz->ID, $course_id)) {
                                    $user_passed = true;
                                    break;
                                }
                            }
                        }
                    }
                }

                // Update status based on pass/fail
                if ($has_quiz) {
                    if ($user_passed) {
                        $status = 'Complete and Passed';
                    } else {
                        $status = 'Complete and Failed';
                    }
                }
            }

            // Get certificate URL (multiple methods)
            $certificate_url = '';
            if ($status === 'Completed' || $status === 'Complete and Passed' || $status === 'Complete and Failed') {

                // Method 1: learndash_get_course_certificate_link
                if (function_exists('learndash_get_course_certificate_link')) {
                    $certificate_link = learndash_get_course_certificate_link($course_id, $user_id);
                    if ($certificate_link && is_string($certificate_link)) {
                        // Extract URL from the link HTML
                        if (preg_match('/href="([^"]*)"/', $certificate_link, $matches)) {
                            if (isset($matches[1])) {
                                $url = $matches[1];
                                // Clean up the URL - remove unwanted prefixes
                                $url = preg_replace('/^(mailto:)?@?/', '', $url);
                                if (filter_var($url, FILTER_VALIDATE_URL)) {
                                    $certificate_url = $url;
                                }
                            }
                        }

                        // Alternative: if no href found, try to extract any URL from the string
                        if (empty($certificate_url)) {
                            if (preg_match('/https?:\/\/[^\s<>"]+/', $certificate_link, $url_matches)) {
                                $url = $url_matches[0];
                                $url = preg_replace('/^(mailto:)?@?/', '', $url);
                                if (filter_var($url, FILTER_VALIDATE_URL)) {
                                    $certificate_url = $url;
                                }
                            }
                        }
                    }
                }

                // Method 2: learndash_certificate_details
                if (empty($certificate_url) && function_exists('learndash_certificate_details')) {
                    $cert_details = learndash_certificate_details($course_id, $user_id);
                    if (is_array($cert_details) && isset($cert_details['certificateLink'])) {
                        $url = $cert_details['certificateLink'];
                        $url = preg_replace('/^(mailto:)?@?/', '', $url);
                        if (filter_var($url, FILTER_VALIDATE_URL)) {
                            $certificate_url = $url;
                        }
                    }
                }

                // Method 3: Build certificate URL manually (custom format)
                if (empty($certificate_url)) {
                    // Check if course has a certificate post
                    $certificate_id = learndash_get_setting($course_id, 'certificate');
                    if ($certificate_id) {
                        // Generate nonce for certificate access
                        $cert_nonce = wp_create_nonce('learndash_certificate_' . $course_id . '_' . $user_id);

                        // Build the certificate URL in your custom format
                        $base_url = home_url('/');
                        $base_url = rtrim($base_url, '/');
                        $certificate_url = $base_url . '/certificates/test-certificate/?course_id=' . intval($course_id) . '&user=' . intval($user_id) . '&cert-nonce=' . $cert_nonce;
                    }
                }

                // Method 4: Standard LearnDash format as fallback
                if (empty($certificate_url)) {
                    // Check if course has a certificate
                    $certificate_id = learndash_get_setting($course_id, 'certificate');
                    if ($certificate_id) {
                        // Build standard LearnDash URL as fallback
                        $base_url = home_url('/');
                        $base_url = rtrim($base_url, '/');
                        $certificate_url = $base_url . '/?learndash_certificate=' . intval($course_id) . '&user=' . intval($user_id);
                    }
                }

                // Method 5: Try direct certificate post lookup
                if (empty($certificate_url)) {
                    $cert_post = get_posts(array(
                        'post_type' => 'sfwd-certificates',
                        'meta_query' => array(
                            array(
                                'key' => 'course_id',
                                'value' => $course_id,
                                'compare' => '='
                            )
                        ),
                        'posts_per_page' => 1
                    ));

                    if (!empty($cert_post)) {
                        // Generate nonce for certificate access
                        $cert_nonce = wp_create_nonce('learndash_certificate_' . $course_id . '_' . $user_id);

                        // Build the certificate URL in your custom format
                        $base_url = home_url('/');
                        $base_url = rtrim($base_url, '/');
                        $certificate_url = $base_url . '/certificates/test-certificate/?course_id=' . intval($course_id) . '&user=' . intval($user_id) . '&cert-nonce=' . $cert_nonce;
                    }
                }
            }

            $csv_rows[] = array(
                $user_id,
                $user_info->first_name ? $user_info->first_name : 'N/A',
                $user_info->last_name ? $user_info->last_name : 'N/A',
                $user_info->user_email ? $user_info->user_email : 'N/A',
                $user_registration_date,
                $course_id,
                $course_title ? $course_title : 'N/A',
                $enrollment_date,
                $progress_percentage,
                $status,
                $completion_date,
                $quiz_attempts,
                $best_quiz_score,
                $certificate_url
            );
        }
    }

    // Debug checkpoint 2 - Check if rows were created
    if (count($csv_rows) <= 1) { // Only headers, no data rows
        return new WP_Error('no_csv_rows', 'No data rows generated. CSV rows count: ' . count($csv_rows));
    }

    // Convert array to CSV string
    $csv_string = rfs_array_to_csv($csv_rows);

    // Debug checkpoint 3 - Check if CSV conversion worked
    if (empty($csv_string)) {
        return new WP_Error('empty_csv_string', 'CSV conversion failed - empty string returned');
    }

    return $csv_string;
}

function rfs_array_to_csv($data)
{
    $output = '';

    foreach ($data as $row) {
        $escaped_row = array();
        foreach ($row as $field) {
            // Escape quotes and wrap in quotes if necessary
            $field = str_replace('"', '""', $field);
            if (strpos($field, ',') !== false || strpos($field, '"') !== false || strpos($field, "\n") !== false) {
                $field = '"' . $field . '"';
            }
            $escaped_row[] = $field;
        }
        $output .= implode(',', $escaped_row) . "\n";
    }

    return $output;
}

function mytheme_enqueue_dashicons()
{
    wp_enqueue_style('dashicons');
}
add_action('wp_enqueue_scripts', 'mytheme_enqueue_dashicons');

add_action('wp_footer', 'rfs_footer_scripts');
function rfs_footer_scripts()
{
?>
    <style>
        /* Main container with filter */
        .rfs-with-filter {
            display: flex;
            gap: 30px;
            align-items: flex-start;
        }

        /* Left sidebar for categories */
        .rfs-product-filter-sidebar {
            flex: 0 0 280px;
            /* Fixed width for sidebar */
            background: #ffffff;
            padding: 0;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .rfs-product-filter-sidebar h3 {
            background: #f8f9fa;
            margin: 0;
            padding: 20px;
            font-size: 24px;
            font-weight: 600;
            color: #333;
            border-bottom: 1px solid #e0e0e0;
            border-radius: 8px 8px 0 0;
        }

        /* Category filters container */
        .rfs-category-filters {
            padding: 0;
        }

        /* Individual filter items */
        .rfs-filter-item {
            display: block;
            margin: 0;
            border-bottom: 1px solid #e0e0e0;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .rfs-filter-item:last-child {
            border-bottom: none;
        }

        .rfs-filter-item:hover {
            background-color: #f8f9fa;
        }

        /* Hide the radio button */
        .rfs-filter-item input[type="radio"] {
            display: none;
        }

        /* Style the label */
        .rfs-filter-item span {
            display: block;
            padding: 15px 20px;
            font-size: 16px;
            color: #333;
            transition: all 0.3s ease;
        }

        /* Selected/checked state */
        .rfs-filter-item input[type="radio"]:checked+span {
            /* background-color: #b8e6e1; */
            background-color: #1c75bc;

            /* Light blue/teal color like in your image */
            color: #fff;
            font-weight: 500;
        }

        /* Product content area */
        .rfs-product-content {
            flex: 1;
            min-width: 0;
            /* Prevents flex item from overflowing */
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .rfs-with-filter {
                flex-direction: column;
                gap: 20px;
            }

            .rfs-product-filter-sidebar {
                flex: none;
                width: 100%;
            }
        }
    </style>
<?php
}




//testing for emamil templage
add_action('admin_menu', 'my_custom_learndash_submenu');

function my_custom_learndash_submenu()
{
    add_submenu_page(
        'learndash-lms',
        'Custom Email Settings',
        'Custom Email Settings',
        'manage_options',
        'my-custom-learndash-email',
        'my_custom_learndash_email_page'
    );
}

function my_custom_learndash_email_page()
{
    // Save values when form is submitted
    if (isset($_POST['my_custom_email_nonce']) && wp_verify_nonce($_POST['my_custom_email_nonce'], 'my_custom_email_save')) {
        update_option('rfs_course_trigger_days', sanitize_text_field($_POST['rfs_not_started_course_trigger_days']));
        update_option('rfs_not_completed_course_trigger_days', sanitize_text_field($_POST['rfs_not_completed_course_trigger_days']));
        echo '<div class="updated"><p>Settings saved.</p></div>';
    }

    // Get saved values
    $rfs_not_started_course_trigger_days = get_option('rfs_course_trigger_days', '');
    $rfs_not_completed_course_trigger_days = get_option('rfs_not_completed_course_trigger_days', '');
?>

    <div class="wrap">
        <h1><?php esc_html_e('Custom Email Settings', 'textdomain'); ?></h1>
        <form method="post">
            <?php wp_nonce_field('my_custom_email_save', 'my_custom_email_nonce'); ?>

            <table class="form-table">
                <tr>
                    <th scope="row"><label for="rfs_course_trigger_days">Reminder when enrolled user hasn't started course
                        </label></th>
                    <td>
                        <input type="number" name="rfs_not_started_course_trigger_days" id="rfs_course_trigger_days"
                            value="<?php echo esc_attr($rfs_not_started_course_trigger_days); ?>" class="regular-text" />
                        <p class="description">Enter the number of days.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="rfs_course_trigger_days">Reminder when enrolled user hasn't completed course
                        </label></th>
                    <td>
                        <input type="number" name="rfs_not_completed_course_trigger_days"
                            id="rfs_not_completed_course_trigger_days"
                            value="<?php echo esc_attr($rfs_not_completed_course_trigger_days); ?>" class="regular-text" />
                        <p class="description">Enter the number of days.</p>
                    </td>
                </tr>
            </table>

            <?php submit_button('Save Settings'); ?>
        </form>
    </div>
<?php
}


add_action('ldgr_action_email_settings_form_end', function () {
    // Load existing values if saved
    $custom_email_enable = get_option('wdm_custom_email_enable', 'off');
    $custom_email_sub = get_option('wdm_custom_email_sub', '');
    $custom_email_body = get_option('wdm_custom_email_body', '');

    // New values for "not completed"
    $custom_email_enable_completed = get_option('wdm_custom_email_enable_completed', 'off');
    $custom_email_sub_completed = get_option('wdm_custom_email_sub_completed', '');
    $custom_email_body_completed = get_option('wdm_custom_email_body_completed', '');

    // custom enrollment email 
    $custom_enrollment_enable = get_option('wdm_custom_enrollment_enable', 'off');
    // $custom_enrollment_email_sub = get_option('wdm_custom_enrollment_email_sub', '');
    $custom_enrollement_email_body = get_option('wdm_custom_enrollement_email_body', '');
?>
    <br>
    <div class="accordion">
        <label class="wdm-switch">
            <input type="checkbox" name="wdm-custom-email-enable"
                <?php echo ($custom_email_enable !== 'off') ? 'checked' : ''; ?>>
            <span class="wdm-slider round"></span>
        </label>
        <!-- <b><?php //_e('When Custom Event Happens (User)', 'wdm_ld_group'); 
                ?></b> -->
        <b><?php _e("Reminder when enrolled user hasn't started course", 'wdm_ld_group'); ?></b>
    </div>
    <div class="panel">
        <br>
        <table>
            <tr>
                <td class="wdm-label">
                    <label for="wdm-custom-email-sub"><?php _e('Subject : ', 'wdm_ld_group'); ?></label>
                </td>
                <td>
                    <input type="text" name="wdm-custom-email-sub" id="wdm-custom-email-sub" size="50"
                        value="<?php echo esc_attr($custom_email_sub); ?>">
                </td>
            </tr>
            <tr>
                <td class="wdm-label">
                    <label for="wdm-custom-email-body"><?php _e('Body : ', 'wdm_ld_group'); ?></label>
                </td>
                <td>
                    <?php
                    wp_editor(
                        stripslashes($custom_email_body),
                        'wdm-custom-email-body',
                        [
                            'media_buttons' => false,
                            'drag_drop_upload' => false,
                            'textarea_rows' => 15,
                            'textarea_name' => 'wdm-custom-email-body',
                        ]
                    );
                    ?>
                </td>
                <td class="wdm-var-sec">
                    <div>
                        <span class="wdm-var-head"><?php _e('Available Variables', 'wdm_ld_group'); ?></span>
                        <ul>
                            <li><b>{group_title}</b> : <?php _e('Displays Group Title', 'wdm_ld_group'); ?></li>
                            <li><b>{user_email}</b> : <?php _e('Displays User Email', 'wdm_ld_group'); ?></li>
                            <li><b>{course_title}</b> : <?php _e('Displays Course Title', 'wdm_ld_group'); ?></li>
                            <li><b>{user_first_name}</b> : <?php _e('Displays Learner First Name', 'wdm_ld_group'); ?></li>
                            <li><b>{user_last_name}</b> : <?php _e('Displays Learner Last Name', 'wdm_ld_group'); ?></li>
                        </ul>
                    </div>
                </td>
            </tr>
        </table><br>
    </div>


    <!-- New section for not completed -->
    <br>
    <div class="accordion">
        <label class="wdm-switch">
            <input type="checkbox" name="wdm-custom-email-enable-completed"
                <?php echo ($custom_email_enable_completed !== 'off') ? 'checked' : ''; ?>>
            <span class="wdm-slider round"></span>
        </label>
        <b><?php _e("Reminder when enrolled user hasn't completed course", 'wdm_ld_group'); ?></b>
    </div>
    <div class="panel">
        <br>
        <table>
            <tr>
                <td class="wdm-label">
                    <label for="wdm-custom-email-sub-completed"><?php _e('Subject : ', 'wdm_ld_group'); ?></label>
                </td>
                <td>
                    <input type="text" name="wdm-custom-email-sub-completed" id="wdm-custom-email-sub-completed" size="50"
                        value="<?php echo esc_attr($custom_email_sub_completed); ?>">
                </td>
            </tr>
            <tr>
                <td class="wdm-label">
                    <label for="wdm-custom-email-body-completed"><?php _e('Body : ', 'wdm_ld_group'); ?></label>
                </td>
                <td>
                    <?php
                    wp_editor(
                        stripslashes($custom_email_body_completed),
                        'wdm-custom-email-body-completed',
                        [
                            'media_buttons' => false,
                            'drag_drop_upload' => false,
                            'textarea_rows' => 15,
                            'textarea_name' => 'wdm-custom-email-body-completed',
                        ]
                    );
                    ?>
                </td>
                <td class="wdm-var-sec">
                    <div>
                        <span class="wdm-var-head"><?php _e('Available Variables', 'wdm_ld_group'); ?></span>
                        <ul>
                            <li><b>{group_title}</b> : <?php _e('Displays Group Title', 'wdm_ld_group'); ?></li>
                            <li><b>{user_email}</b> : <?php _e('Displays User Email', 'wdm_ld_group'); ?></li>
                            <li><b>{course_title}</b> : <?php _e('Displays Course Title', 'wdm_ld_group'); ?></li>
                            <li><b>{user_first_name}</b> : <?php _e('Displays Learner First Name', 'wdm_ld_group'); ?></li>
                            <li><b>{user_last_name}</b> : <?php _e('Displays Learner Last Name', 'wdm_ld_group'); ?></li>
                        </ul>
                    </div>
                </td>
            </tr>
        </table><br>
    </div>

    <!-- custom enrollment email section  -->

    <br>
    <div class="accordion">
        <label class="wdm-switch">
            <input type="checkbox" name="wdm-custom-enrollment-enable"
                <?php echo ($custom_enrollment_enable !== 'off') ? 'checked' : ''; ?>>
            <span class="wdm-slider round"></span>
        </label>
        <b><?php _e("Custom learner enrolment e-mail", 'wdm_ld_group'); ?></b>
    </div>
    <div class="panel">
        <br>
        <table>
            <!-- <tr>
                <td class="wdm-label">
                    <label for="wdm-custom-email-sub-completed"><?php //_e('Subject : ', 'wdm_ld_group'); 
                                                                ?></label>
                </td>
                <td>
                    <input type="text" name="wdm-custom-enrollment-email-sub" id="wdm-custom-email-sub-completed" size="50"
                        value="<?php //echo esc_attr($custom_enrollment_email_sub); 
                                ?>">
                </td>
            </tr> -->
            <tr>
                <!-- <td class="wdm-label">
                    <label for="wdm-custom-enrollment-email-body"><?php //_e('Body : ', 'wdm_ld_group'); 
                                                                    ?></label>
                </td> -->
                <td>
                    <?php
                    wp_editor(
                        stripslashes($custom_enrollement_email_body),
                        'wdm-custom-enrollment-email-body',
                        [
                            'media_buttons' => false,
                            'drag_drop_upload' => false,
                            'textarea_rows' => 15,
                            'textarea_name' => 'wdm-custom-enrollment-email-body',
                        ]
                    );
                    ?>
                </td>
                <td class="wdm-var-sec">
                    <div>
                        <span class="wdm-var-head"><?php _e('Available Variables', 'wdm_ld_group'); ?></span>
                        <ul>
                            <li><b>{group_title}</b> : <?php _e('Displays Group Title', 'wdm_ld_group'); ?></li>
                            <li><b>{user_email}</b> : <?php _e('Displays User Email', 'wdm_ld_group'); ?></li>
                            <li><b>{course_title}</b> : <?php _e('Displays Course Title', 'wdm_ld_group'); ?></li>
                            <li><b>{user_first_name}</b> : <?php _e('Displays Learner First Name', 'wdm_ld_group'); ?></li>
                            <li><b>{user_last_name}</b> : <?php _e('Displays Learner Last Name', 'wdm_ld_group'); ?></li>
                        </ul>
                    </div>
                </td>
            </tr>
        </table><br>
    </div>
<?php
});

add_action('admin_init', function () {
    if (
        isset($_POST['sbmt_wdm_gr_email_setting'])
        && wp_verify_nonce($_POST['sbmt_wdm_gr_email_setting'], 'wdm_gr_email_setting')
    ) {

        update_option('wdm_custom_email_enable', isset($_POST['wdm-custom-email-enable']) ? 'on' : 'off');
        update_option('wdm_custom_email_sub', sanitize_text_field($_POST['wdm-custom-email-sub'] ?? ''));
        update_option('wdm_custom_email_body', wp_kses_post($_POST['wdm-custom-email-body'] ?? ''));

        update_option('wdm_custom_email_enable_completed', isset($_POST['wdm-custom-email-enable-completed']) ? 'on' : 'off');
        update_option('wdm_custom_email_sub_completed', sanitize_text_field($_POST['wdm-custom-email-sub-completed'] ?? ''));
        update_option('wdm_custom_email_body_completed', wp_kses_post($_POST['wdm-custom-email-body-completed'] ?? ''));

        update_option('wdm_custom_enrollment_enable', isset($_POST['wdm-custom-enrollment-enable']) ? 'on' : 'off');
        // update_option('wdm_custom_enrollment_email_sub', sanitize_text_field($_POST['wdm-custom-enrollment-email-sub'] ?? ''));
        update_option('wdm_custom_enrollement_email_body', wp_kses_post($_POST['wdm-custom-enrollment-email-body'] ?? ''));
    }
});


function my_ldgr_replace_custom_vars($message, $user_id, $group_id)
{
    $user = get_userdata($user_id);
    $group = get_post($group_id);

    $replacements = [
        '{group_title}' => $group->post_title ?? '',
        '{user_email}' => $user->user_email ?? '',
        '{custom_variable}' => 'Your custom dynamic value here', // Replace with logic
    ];

    return strtr($message, $replacements);
}

// // Schedule daily check for course progress triggers
// add_action('wp', 'schedule_course_progress_check');
// function schedule_course_progress_check()
// {
//     if (!wp_next_scheduled('rfs_daily_course_progress_check')) {
//         wp_schedule_event(time(), 'daily', 'rfs_daily_course_progress_check');
//     }
// }

// Main daily check function
// add_action('rfs_daily_course_progress_check', 'rfs_check_course_progress_and_send_emails');
function rfs_check_course_progress_and_send_emails()
{
    // Check if LearnDash is active
    if (!function_exists('learndash_get_users_for_course')) {
        return; // LearnDash not active
    }

    // Get the trigger days setting
    $trigger_days = get_option('rfs_course_trigger_days', '');

    if (empty($trigger_days) || !is_numeric($trigger_days)) {
        return; // No valid days set
    }

    $trigger_days = intval($trigger_days);

    // Check both scenarios
    // rfs_check_enrolled_not_started($trigger_days);
    // rfs_check_started_not_completed($trigger_days);
}

// Helper function to check if user has started a course
function rfs_check_user_started_course($user_id, $course_id)
{
    // Method 1: Check if course has been started using learndash_course_progress
    if (function_exists('learndash_course_progress')) {
        $progress = learndash_course_progress(array(
            'user_id' => $user_id,
            'course_id' => $course_id,
            'array' => true
        ));

        if (!empty($progress) && isset($progress['completed']) && $progress['completed'] > 0) {
            return true; // User has completed some steps
        }

        if (!empty($progress) && isset($progress['total']) && isset($progress['completed'])) {
            $percentage = ($progress['total'] > 0) ? ($progress['completed'] / $progress['total']) * 100 : 0;
            if ($percentage > 0) {
                return true; // User has made some progress
            }
        }
    }

    // Method 2: Check lesson progress directly
    if (function_exists('learndash_get_course_lessons_list')) {
        $lessons = learndash_get_course_lessons_list($course_id);
        if (!empty($lessons)) {
            foreach ($lessons as $lesson) {
                $lesson_id = $lesson['post']->ID;
                if (function_exists('learndash_is_lesson_complete')) {
                    if (learndash_is_lesson_complete($user_id, $lesson_id, $course_id)) {
                        return true; // User has completed at least one lesson
                    }
                }
            }
        }
    }

    // Method 3: Check user activity meta
    global $wpdb;
    $activity_count = $wpdb->get_var($wpdb->prepare("
        SELECT COUNT(*) 
        FROM {$wpdb->usermeta} 
        WHERE user_id = %d 
        AND meta_key LIKE %s
    ", $user_id, 'learndash_course_' . $course_id . '_%'));

    if ($activity_count > 0) {
        return true; // User has some course-related meta data
    }

    // Method 4: Check for lesson completion meta
    $lesson_meta_count = $wpdb->get_var($wpdb->prepare("
        SELECT COUNT(*) 
        FROM {$wpdb->usermeta} 
        WHERE user_id = %d 
        AND meta_key LIKE %s
    ", $user_id, 'course_completed_%'));

    if ($lesson_meta_count > 0) {
        return true; // User has completed some lessons
    }

    return false; // User hasn't started
}

// Check for users who enrolled but haven't started after X days
function rfs_check_enrolled_not_started($trigger_days)
{
    if (!function_exists('learndash_get_users_for_course')) {
        return; // LearnDash functions not available
    }

    // Get all courses
    $courses = get_posts(array(
        'post_type' => 'sfwd-courses',
        'numberposts' => -1,
        'post_status' => 'publish'
    ));

    foreach ($courses as $course) {
        $course_id = $course->ID;

        // Get enrolled users using the correct method
        $user_ids = array();

        // Method 1: Try learndash_get_users_for_course with proper handling
        if (function_exists('learndash_get_users_for_course')) {
            $enrolled_users_result = learndash_get_users_for_course($course_id);

            // Handle WP_User_Query object
            if (is_object($enrolled_users_result) && method_exists($enrolled_users_result, 'get_results')) {
                $users = $enrolled_users_result->get_results();
                foreach ($users as $user) {
                    if (is_object($user) && isset($user->ID)) {
                        $user_ids[] = intval($user->ID);
                    } elseif (is_numeric($user)) {
                        $user_ids[] = intval($user);
                    }
                }
            }
            // Handle direct array response
            elseif (is_array($enrolled_users_result)) {
                foreach ($enrolled_users_result as $key => $user_data) {
                    if (is_numeric($user_data)) {
                        $user_ids[] = intval($user_data);
                    } elseif (is_object($user_data) && isset($user_data->ID)) {
                        $user_ids[] = intval($user_data->ID);
                    } elseif (is_array($user_data) && isset($user_data['ID'])) {
                        $user_ids[] = intval($user_data['ID']);
                    }
                }
            }
        }

        // Alternative method if the above doesn't work
        if (empty($user_ids)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Trying alternative method to get course users...');
            }

            // Method 2: Direct database query
            global $wpdb;
            $user_ids = $wpdb->get_col($wpdb->prepare("
                SELECT user_id 
                FROM {$wpdb->usermeta} 
                WHERE meta_key = %s 
                AND meta_value LIKE %s
            ", 'course_' . $course_id . '_access_from', '%'));

            if (empty($user_ids)) {
                // Method 3: Check user meta for course access list
                $all_users = $wpdb->get_results("
                    SELECT user_id, meta_value 
                    FROM {$wpdb->usermeta} 
                    WHERE meta_key = '_learndash_course_access_list'
                ");

                foreach ($all_users as $user_meta) {
                    $access_list = maybe_unserialize($user_meta->meta_value);
                    if (is_array($access_list) && isset($access_list[$course_id])) {
                        $user_ids[] = intval($user_meta->user_id);
                    }
                }
            }
        }

        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Final user IDs for course ' . $course_id . ': ' . print_r($user_ids, true));
        }

        if (empty($user_ids)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('No valid user IDs found for course: ' . $course_id);
            }
            continue;
        }

        foreach ($user_ids as $user_id) {
            $user_id = intval($user_id);

            if ($user_id <= 0) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('Invalid user ID: ' . $user_id);
                }
                continue;
            }

            // Verify user exists
            $user = get_userdata($user_id);
            if (!$user) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('User not found: ' . $user_id);
                }
                continue;
            }

            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Processing user: ' . $user_id . ' for course: ' . $course_id);
            }

            // Check enrollment date using user meta
            $course_access_time = get_user_meta($user_id, 'course_' . $course_id . '_access_from', true);

            if (empty($course_access_time)) {
                // Try alternative method - check if user has started the course
                $has_started = rfs_check_user_started_course($user_id, $course_id);
                if ($has_started) {
                    continue; // User has started
                }
                $course_access_time = time(); // Use current time as fallback
            }

            // Check if enrollment was X days ago
            $days_since_enrollment = floor((time() - $course_access_time) / (24 * 60 * 60));
            if ($days_since_enrollment >= $trigger_days) {
                // Check if user has started any lessons
                $has_started = rfs_check_user_started_course($user_id, $course_id);

                // If user hasn't started, user enrolled but never started
                if (!$has_started) {
                    // Check if we've already sent this specific trigger email
                    $email_sent_key = "rfs_enrolled_not_started_email_sent_{$user_id}_{$course_id}";
                    $email_already_sent = get_user_meta($user_id, $email_sent_key, true);

                    if (!$email_already_sent) {
                        // Get the group ID for this course (if any)
                        $groups = learndash_get_course_groups($course_id);
                        $group_id = !empty($groups) ? $groups[0] : $course_id; // Use course ID if no group

                        // Send the email
                        $sent = rfs_send_course_trigger_email($user_id, $group_id, 'enrolled_not_started', $course_id);

                        if ($sent) {
                            // Mark as sent to avoid duplicate emails
                            update_user_meta($user_id, $email_sent_key, time());
                        }
                    }
                }
            }
        }
    }
}

// Check for users who started but haven't completed after X days
function rfs_check_started_not_completed($trigger_days)
{
    if (!function_exists('learndash_get_users_for_course')) {
        return; // LearnDash functions not available
    }

    // Get all courses
    $courses = get_posts(array(
        'post_type' => 'sfwd-courses',
        'numberposts' => -1,
        'post_status' => 'publish'
    ));

    foreach ($courses as $course) {
        $course_id = $course->ID;

        // Get enrolled users using the correct method
        $user_ids = array();

        // Method 1: Try learndash_get_users_for_course with proper handling
        if (function_exists('learndash_get_users_for_course')) {
            $enrolled_users_result = learndash_get_users_for_course($course_id);

            // Handle WP_User_Query object
            if (is_object($enrolled_users_result) && method_exists($enrolled_users_result, 'get_results')) {
                $users = $enrolled_users_result->get_results();
                foreach ($users as $user) {
                    if (is_object($user) && isset($user->ID)) {
                        $user_ids[] = intval($user->ID);
                    } elseif (is_numeric($user)) {
                        $user_ids[] = intval($user);
                    }
                }
            }
            // Handle direct array response
            elseif (is_array($enrolled_users_result)) {
                foreach ($enrolled_users_result as $key => $user_data) {
                    if (is_numeric($user_data)) {
                        $user_ids[] = intval($user_data);
                    } elseif (is_object($user_data) && isset($user_data->ID)) {
                        $user_ids[] = intval($user_data->ID);
                    } elseif (is_array($user_data) && isset($user_data['ID'])) {
                        $user_ids[] = intval($user_data['ID']);
                    }
                }
            }
        }

        // Alternative method if the above doesn't work
        if (empty($user_ids)) {
            // Method 2: Direct database query
            global $wpdb;
            $user_ids = $wpdb->get_col($wpdb->prepare("
                SELECT user_id 
                FROM {$wpdb->usermeta} 
                WHERE meta_key = %s 
                AND meta_value LIKE %s
            ", 'course_' . $course_id . '_access_from', '%'));

            if (empty($user_ids)) {
                // Method 3: Check user meta for course access list
                $all_users = $wpdb->get_results("
                    SELECT user_id, meta_value 
                    FROM {$wpdb->usermeta} 
                    WHERE meta_key = '_learndash_course_access_list'
                ");

                foreach ($all_users as $user_meta) {
                    $access_list = maybe_unserialize($user_meta->meta_value);
                    if (is_array($access_list) && isset($access_list[$course_id])) {
                        $user_ids[] = intval($user_meta->user_id);
                    }
                }
            }
        }

        if (empty($user_ids)) {
            continue;
        }

        foreach ($user_ids as $user_id) {
            $user_id = intval($user_id);

            if ($user_id <= 0) {
                continue;
            }

            // Verify user exists
            $user = get_userdata($user_id);
            if (!$user) {
                continue;
            }
            // Check if course is already completed
            if (learndash_course_completed($user_id, $course_id)) {
                continue; // Course already completed
            }
            // Check enrollment date
            $course_access_time = get_user_meta($user_id, 'course_' . $course_id . '_access_from', true);

            if (empty($course_access_time)) {
                $course_access_time = time(); // Use current time as fallback
            }

            // Check if enrollment was X days ago
            $days_since_enrollment = floor((time() - $course_access_time) / (24 * 60 * 60));

            if ($days_since_enrollment >= $trigger_days) {
                // Check if user has started the course
                $has_started = rfs_check_user_started_course($user_id, $course_id);

                // If user has started but not completed
                if ($has_started) {
                    // Check if we've already sent this specific trigger email
                    $email_sent_key = "rfs_started_not_completed_email_sent_{$user_id}_{$course_id}";
                    $email_already_sent = get_user_meta($user_id, $email_sent_key, true);

                    if (!$email_already_sent) {
                        // Get the group ID for this course (if any)
                        $groups = learndash_get_course_groups($course_id);
                        $group_id = !empty($groups) ? $groups[0] : $course_id; // Use course ID if no group

                        // Send the email
                        // $sent = rfs_send_course_trigger_email($user_id, $group_id, 'started_not_completed', $course_id);
                        $sent = rfs_send_inprogress_course_trigger_email($user_id, $group_id, 'started_not_completed', $course_id);

                        if ($sent) {
                            // Mark as sent to avoid duplicate emails
                            update_user_meta($user_id, $email_sent_key, time());
                        }
                    }
                }
            }
        }
    }
}

// Enhanced email sending function for course triggers
function rfs_send_course_trigger_email($user_id, $group_id, $trigger_type, $course_id = null)
{
    // Check if custom email is enabled
    $custom_email_enable = get_option('wdm_custom_email_enable', 'off');
    if ($custom_email_enable !== 'on') {
        return false; // Email not enabled
    }

    // Get user data
    $user = get_userdata($user_id);
    if (!$user) {
        return false; // Invalid user
    }

    // Get email settings
    $subject = get_option('wdm_custom_email_sub', '');
    $body = get_option('wdm_custom_email_body', '');

    // Don't send if subject or body is empty
    if (empty($subject) || empty($body)) {
        return false;
    }

    // Clean up the body content from WordPress editor
    $body = wp_kses_post($body);
    $body = wpautop($body); // Convert line breaks to <p> tags

    // Enhanced variable replacements for course triggers
    $course = $course_id ? get_post($course_id) : null;
    $group = get_post($group_id);

    // Calculate days since enrollment
    $days_since_enrollment = '';
    if ($course_id) {
        $course_access_time = get_user_meta($user_id, 'course_' . $course_id . '_access_from', true);
        if ($course_access_time) {
            $days_since_enrollment = floor((time() - $course_access_time) / (24 * 60 * 60));
        }
    }

    $replacements = [
        '{group_title}' => $group->post_title ?? '',
        '{user_email}' => $user->user_email ?? '',
        '{user_first_name}' => $user->first_name ?? '',
        '{user_last_name}' => $user->last_name ?? '',
        '{user_display_name}' => $user->display_name ?? '',
        '{course_title}' => $course->post_title ?? '',
        '{course_url}' => $course_id ? get_permalink($course_id) : '',
        '{days_since_enrollment}' => $days_since_enrollment,
        '{trigger_type}' => $trigger_type,
        '{trigger_days}' => get_option('rfs_course_trigger_days', ''),
    ];

    // Replace variables in subject and body
    $subject = strtr($subject, $replacements);
    $body = strtr($body, $replacements);

    // Set email headers
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_option('blogname') . ' <' . get_option('admin_email') . '>'
    );

    // Send the email
    $sent = wp_mail($user->user_email, $subject, $body, $headers);

    // Log the email sending attempt
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log(sprintf(
            'RFS Course Trigger Email - Type: %s, User: %d, Course: %d, Group: %d, Sent: %s',
            $trigger_type,
            $user_id,
            $course_id,
            $group_id,
            $sent ? 'Yes' : 'No'
        ));
    }

    return $sent;
}

// Manual trigger function for testing
function rfs_test_course_trigger_email($user_id, $course_id, $trigger_type = 'test')
{
    $groups = learndash_get_course_groups($course_id);
    $group_id = !empty($groups) ? $groups[0] : $course_id;

    return rfs_send_course_trigger_email($user_id, $group_id, $trigger_type, $course_id);
}


// Clear email sent flags when course is completed (so they can get new triggers if re-enrolled)
add_action('learndash_course_completed', function ($data) {
    $user_id = $data['user']->ID;
    $course_id = $data['course']->ID;

    // Clear the trigger email flags
    delete_user_meta($user_id, "rfs_enrolled_not_started_email_sent_{$user_id}_{$course_id}");
    delete_user_meta($user_id, "rfs_started_not_completed_email_sent_{$user_id}_{$course_id}");
}, 10, 1);

// Admin function to manually run the check (for testing)
// add_action('wp_ajax_rfs_manual_course_check', function () {
//     if (!current_user_can('manage_options')) {
//         wp_die('Insufficient permissions');
//     }

//     rfs_check_course_progress_and_send_emails();
//     wp_send_json_success('Course progress check completed!');
// });




// Missing function that was causing the error
function rfs_user_can_view_group($group_id)
{
    // Check if user is logged in
    if (!is_user_logged_in()) {
        return false;
    }

    $current_user_id = get_current_user_id();

    // Allow administrators to view any group
    if (current_user_can('manage_options')) {
        return true;
    }

    // Check if LearnDash functions exist
    if (!function_exists('learndash_is_user_in_group') || !function_exists('learndash_is_group_leader_user')) {
        return current_user_can('edit_posts'); // Fallback permission
    }

    // Check if user is a member of the group
    if (learndash_is_user_in_group($current_user_id, $group_id)) {
        return true;
    }

    // Check if user is a group leader
    if (learndash_is_group_leader_user($current_user_id)) {
        $user_groups = learndash_get_administrators_group_ids($current_user_id);
        if (in_array($group_id, $user_groups)) {
            return true;
        }
    }

    return false;
}

function show_current_year()
{
    return date("Y");
}
add_shortcode('current_year', 'show_current_year');

// Add individual email send buttons to group dashboard user list
// add_action('learndash-group-users-list', 'rfs_add_individual_email_buttons_to_group_users');
add_action('wp_footer', 'rfs_add_individual_email_buttons_to_group_users_fallback');


// AJAX handler for sending individual user emails
add_action('wp_ajax_rfs_send_individual_user_email', 'rfs_send_individual_user_email_handler');
function rfs_send_individual_user_email_handler()
{
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'rfs_send_individual_user_email')) {
        wp_send_json_error('Security check failed');
        return;
    }

    // Check permissions
    if (!current_user_can('manage_options') && !current_user_can('edit_posts')) {
        wp_send_json_error('Insufficient permissions');
        return;
    }

    $user_id_input = sanitize_text_field($_POST['user_id']);
    $group_id = intval($_POST['group_id']);

    // Handle email-based user identification
    if (strpos($user_id_input, 'email:') === 0) {
        $email = substr($user_id_input, 6); // Remove 'email:' prefix
        $user = get_user_by('email', $email);
        if (!$user) {
            wp_send_json_error('User not found by email: ' . $email);
            return;
        }
        $user_id = $user->ID;
    } else {
        $user_id = intval($user_id_input);
        if (!$user_id) {
            wp_send_json_error('Invalid user ID format');
            return;
        }
        $user = get_userdata($user_id);
        if (!$user) {
            wp_send_json_error('User not found');
            return;
        }
    }

    // If group ID is 0, try to find user's groups
    if (!$group_id) {
        if (function_exists('learndash_get_users_group_ids')) {
            $user_groups = learndash_get_users_group_ids($user_id);
            if (!empty($user_groups)) {
                $group_id = $user_groups[0]; // Use first group
            }
        }
    }

    if (!$group_id) {
        wp_send_json_error('Could not determine group ID for this user');
        return;
    }

    // Check if user can manage this group
    if (!rfs_user_can_view_group($group_id)) {
        wp_send_json_error('Permission denied for this group');
        return;
    }

    // Check if custom email is enabled
    $custom_email_enable = get_option('wdm_custom_email_enable', 'off');
    if ($custom_email_enable !== 'on') {
        wp_send_json_error('Custom email system is not enabled');
        return;
    }

    // Get any course associated with this group for context
    $course_id = null;
    if (function_exists('learndash_group_enrolled_courses')) {
        $group_courses = learndash_group_enrolled_courses($group_id);
        if (!empty($group_courses)) {
            $course_id = $group_courses[0]; // Use first course
        }
    }

    // Send the email with manual trigger type
    $sent = rfs_send_course_trigger_email($user_id, $group_id, 'manual_individual_send', $course_id);

    if ($sent) {
        // Log the manual send
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(sprintf(
                'RFS Individual Email Send - User: %d (%s), Group: %d, Course: %d, Sender: %d',
                $user_id,
                $user->user_email,
                $group_id,
                $course_id,
                get_current_user_id()
            ));
        }

        wp_send_json_success('Email sent successfully to ' . $user->display_name);
    } else {
        wp_send_json_error('Failed to send email. Please check email settings and try again.');
    }
}

// AJAX handler to get current user's groups
add_action('wp_ajax_rfs_get_current_user_groups', 'rfs_get_current_user_groups_handler');
function rfs_get_current_user_groups_handler()
{
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'rfs_get_current_user_groups')) {
        wp_send_json_error('Security check failed');
        return;
    }

    if (!is_user_logged_in()) {
        wp_send_json_error('User not logged in');
        return;
    }

    $current_user_id = get_current_user_id();
    $user_groups = array();

    // Get user's groups using LearnDash functions
    if (function_exists('learndash_get_users_group_ids')) {
        $user_groups = learndash_get_users_group_ids($current_user_id);
    }

    // Alternative method if the above doesn't work
    if (empty($user_groups) && function_exists('learndash_get_administrators_group_ids')) {
        $admin_groups = learndash_get_administrators_group_ids($current_user_id);
        if (!empty($admin_groups)) {
            $user_groups = $admin_groups;
        }
    }

    wp_send_json_success($user_groups);
}

// Fallback function to add email buttons on group dashboard pages
function rfs_add_individual_email_buttons_to_group_users_fallback()
{
    // // Only run on group dashboard pages
    // if (!is_user_logged_in() || !(strpos($_SERVER['REQUEST_URI'], 'groups-dashboard') !== false || strpos($_SERVER['REQUEST_URI'], 'group') !== false)) {
    //     return;
    // }

    // // Check if custom email is enabled
    // $custom_email_enable = get_option('wdm_custom_email_enable', 'off');
    // if ($custom_email_enable !== 'on') {
    //     return;
    // }

    // // Try to extract group ID from URL and page content
    // $group_id = 0;
    // if (isset($_GET['group_id'])) {
    //     $group_id = intval($_GET['group_id']);
    // } elseif (preg_match('/group[s]?[\/\-_](\d+)/', $_SERVER['REQUEST_URI'], $matches)) {
    //     $group_id = intval($matches[1]);
    // }

    // // If still no group ID, try to get it from the current page context
    // global $post, $wp_query;
    // if (!$group_id && isset($wp_query->query_vars['group_id'])) {
    //     $group_id = intval($wp_query->query_vars['group_id']);
    // }

?>
    <!-- <style>
        .rfs-individual-email-btn {
            background: #0073aa;
            color: white;
            border: none;
            padding: 4px 8px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
            margin-left: 10px;
            text-decoration: none;
            display: inline-block;
        }

        .rfs-individual-email-btn:hover {
            background: #005a87;
            color: white;
        }

        .rfs-individual-email-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .rfs-email-status {
            margin-left: 5px;
            font-size: 11px;
            font-style: italic;
        }

        .rfs-email-success {
            color: #46b450;
        }

        .rfs-email-error {
            color: #dc3232;
        }

        .rfs-user-email-container {
            margin-top: 5px;
        }
    </style> -->

    <!-- <script>
        jQuery(document).ready(function($) {
            console.log('RFS: Fallback email button script loaded');

            // Try to extract group ID from page content
            var groupId = <?php //echo intval($group_id); 
                            ?>;

            // If group ID is still 0, try to find it dynamically
            if (groupId === 0) {
                console.log('RFS: Group ID is 0, trying dynamic detection...');

                // Method 1: Look for group ID in page title, headings, or data attributes
                $('h1, h2, h3, .group-title, [data-group-id]').each(function() {
                    var $el = $(this);
                    var dataGroupId = $el.data('group-id') || $el.attr('data-group-id');
                    if (dataGroupId) {
                        groupId = parseInt(dataGroupId);
                        console.log('RFS: Found group ID in heading/data:', groupId);
                        return false; // break
                    }
                });

                // by sunder  starts 
                // fixing group id  by fetching it from hidden field
                groupId = $('input[name="wdm_group_id"]').val() || groupId;
                // by sunder  ends

                // Method 2: Look for group ID in any links or forms on the page
                if (groupId === 0) {
                    $('a, form, input, button').each(function() {
                        var href = $(this).attr('href') || '';
                        var action = $(this).attr('action') || '';
                        var value = $(this).val() || '';

                        var match = (href + action + value).match(/group[_\-]?id?[=\/](\d+)/i);
                        if (match) {
                            groupId = parseInt(match[1]);
                            console.log('RFS: Found group ID in links/forms:', groupId);
                            return false; // break
                        }
                    });
                }

                // Method 3: Look in URL paths and query strings more broadly
                if (groupId === 0) {
                    var currentUrl = window.location.href;
                    var pathMatch = currentUrl.match(/group[s]?[\/\-_]?(\d+)|(\d+)[\/\-_]?group/i);
                    if (pathMatch) {
                        groupId = parseInt(pathMatch[1] || pathMatch[2]);
                        console.log('RFS: Found group ID in URL:', groupId);
                    }
                }

                // Method 4: Look for any element containing "TINSPECTION" or similar group name
                if (groupId === 0) {
                    $('*').each(function() {
                        var $el = $(this);
                        var text = $el.text();
                        var classes = $el.attr('class') || '';
                        var id = $el.attr('id') || '';

                        // Look for patterns that might contain group info
                        if (text.indexOf('INSPECTION') !== -1 || text.indexOf('group') !== -1) {
                            // Try to find any number that might be a group ID
                            var numberMatch = (text + classes + id).match(/(\d+)/);
                            if (numberMatch && parseInt(numberMatch[1]) > 0) {
                                groupId = parseInt(numberMatch[1]);
                                console.log('RFS: Found potential group ID in content:', groupId);
                                return false; // break
                            }
                        }
                    });
                }

                // Method 5: Try AJAX call to get current user's groups
                if (groupId === 0) {
                    $.ajax({
                        url: '<?php //echo admin_url("admin-ajax.php"); 
                                ?>',
                        type: 'POST',
                        async: false, // Synchronous for immediate result
                        data: {
                            action: 'rfs_get_current_user_groups',
                            nonce: '<?php //echo wp_create_nonce("rfs_get_current_user_groups"); 
                                    ?>'
                        },
                        success: function(response) {
                            if (response.success && response.data.length > 0) {
                                groupId = parseInt(response.data[0]); // Use first group
                                console.log('RFS: Found group ID via AJAX:', groupId);
                            }
                        }
                    });
                }

                console.log('RFS: Final detected group ID:', groupId);
            }

            // Try multiple times to find and add buttons
            var attempts = 0;
            var maxAttempts = 5;

            function tryAddingButtons() {
                attempts++;
                console.log('RFS: Attempt', attempts, 'to add email buttons');

                var buttonsAdded = false;

                // Look for table rows that contain email addresses
                $('table tr, tbody tr').each(function() {
                    var $row = $(this);
                    var rowText = $row.text();

                    // Skip header rows
                    if (rowText.toLowerCase().indexOf('name') !== -1 && rowText.toLowerCase().indexOf('email') !== -1) {
                        return true; // continue
                    }

                    // Look for email patterns
                    if (rowText.match(/@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/)) {
                        // Check if this row already has an email button
                        if ($row.find('.rfs-individual-email-btn').length === 0) {
                            // Try to extract user ID from various sources
                            var userId = extractUserIdFromRow($row);
                            if (userId) {
                                addEmailButtonToRow($row, userId);
                                buttonsAdded = true;
                                console.log('RFS: Added email button for user', userId);
                            }
                        }
                    }
                });

                // If no buttons were added and we haven't reached max attempts, try again
                if (!buttonsAdded && attempts < maxAttempts) {
                    setTimeout(tryAddingButtons, 2000); // Try again in 2 seconds
                } else if (buttonsAdded) {
                    console.log('RFS: Successfully added email buttons');
                } else {
                    console.log('RFS: Could not find suitable elements for email buttons after', maxAttempts, 'attempts');
                }
            }

            function extractUserIdFromRow($row) {
                var userId = null;

                // Method 1: Look for data attributes
                userId = $row.data('user-id') || $row.attr('data-user-id');
                if (userId) return userId;

                // Method 2: Look for hidden inputs or form elements
                $row.find('input, select, button').each(function() {
                    var name = $(this).attr('name') || '';
                    var value = $(this).val() || '';
                    var id = $(this).attr('id') || '';

                    // Check for user ID in various forms
                    if ((name.indexOf('user') !== -1 || id.indexOf('user') !== -1) && value.match(/^\d+$/)) {
                        userId = value;
                        return false; // break
                    }

                    // Check for user ID in data attributes
                    var dataUserId = $(this).data('user-id') || $(this).attr('data-user-id');
                    if (dataUserId) {
                        userId = dataUserId;
                        return false; // break
                    }
                });
                if (userId) return userId;

                // Method 3: Look for links with user IDs (profile links, etc.)
                $row.find('a').each(function() {
                    var href = $(this).attr('href') || '';
                    var match = href.match(/user[_\-]?id?[=\/](\d+)/i);
                    if (match) {
                        userId = match[1];
                        return false; // break
                    }

                    // Look for WordPress user profile URLs
                    var profileMatch = href.match(/\/author\/[^\/]+\/|\/user\/(\d+)|profile.*user.*(\d+)/i);
                    if (profileMatch) {
                        userId = profileMatch[1] || profileMatch[2];
                        return false; // break
                    }
                });
                if (userId) return userId;

                // Method 4: Store email for server-side lookup (better than hash)
                var emailMatch = $row.text().match(/([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/);
                if (emailMatch) {
                    // Use email as identifier - server will resolve to user ID
                    return 'email:' + emailMatch[1];
                }

                return null;
            }

            function createSafeId(userId) {
                return userId.toString().replace(/[^a-zA-Z0-9]/g, '-');
            }

            function addEmailButtonToRow($row, userId) {
                // Use the dynamically detected group ID
                var currentGroupId = groupId || <?php //echo intval($group_id); 
                                                ?> || 0;
                console.log('groud id current', currentGroupId);

                // get enrolled users  by group id
                //  let enrolled_users = <?php //echo get_group_users_progress_json($group_id);
                                            ?>;
                // console.log('enrolled_users', enrolled_users);

                var safeUserId = createSafeId(userId);

                var buttonHtml = '<div class="rfs-user-email-container">' +
                    '<button class="rfs-individual-email-btn" data-user-id="' + userId + '" data-group-id="' + currentGroupId + '" data-dynamic-group-id="true">' +
                    '📧 Send Email' +
                    '</button>' +
                    '<span class="rfs-email-status" id="email-status-' + safeUserId + '"></span>' +
                    '</div>';

                console.log('RFS: Adding button for user', userId, 'with group ID', currentGroupId);

                // Try to find the best place to add the button
                var $lastCell = $row.find('td:last-child');
                if ($lastCell.length) {
                    $lastCell.append(buttonHtml);
                } else {
                    $row.append('<td>' + buttonHtml + '</td>');
                }
            }

            // Handle email button clicks
            $(document).on('click', '.rfs-individual-email-btn', function(e) {
                e.preventDefault();

                var $button = $(this);
                var userId = $button.data('user-id');
                var buttonGroupId = $button.data('group-id');
                var $status = $('#email-status-' + createSafeId(userId));

                // Use the current detected group ID if button's group ID is 0
                var finalGroupId = buttonGroupId || groupId || 0;

                console.log('RFS: Email button clicked - User ID:', userId, 'Button Group ID:', buttonGroupId, 'Current Group ID:', groupId, 'Final Group ID:', finalGroupId);

                if (!userId || !finalGroupId) {
                    alert('Error: Missing user or group information. User ID: ' + userId + ', Final Group ID: ' + finalGroupId);
                    return;
                }

                if (!confirm('Send email to this user?')) {
                    return;
                }

                // Disable button and show loading
                $button.prop('disabled', true).text('Sending...');
                $status.removeClass('rfs-email-success rfs-email-error').text('');

                $.ajax({
                    url: '<?php //echo admin_url("admin-ajax.php"); 
                            ?>',
                    type: 'POST',
                    data: {
                        action: 'rfs_send_individual_user_email',
                        user_id: userId,
                        group_id: finalGroupId,
                        nonce: '<?php //echo wp_create_nonce("rfs_send_individual_user_email"); 
                                ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $status.addClass('rfs-email-success').text('✓ Sent!');
                            $button.text('✓ Email Sent');

                            // Reset button after 3 seconds
                            setTimeout(function() {
                                $button.prop('disabled', false).text('📧 Send Email');
                                $status.text('');
                            }, 3000);
                        } else {
                            $status.addClass('rfs-email-error').text('✗ Failed: ' + (response.data || 'Unknown error'));
                            $button.prop('disabled', false).text('📧 Send Email');
                        }
                    },
                    error: function() {
                        $status.addClass('rfs-email-error').text('✗ Request failed');
                        $button.prop('disabled', false).text('📧 Send Email');
                    }
                });
            });

            // Start trying to add buttons
            setTimeout(tryAddingButtons, 1000);
        });
    </script> -->
<?php
}



//  sunder code starts ==========
// add_action("wp_footer", function () {
//     rfs_send_inprogress_course_trigger_email(108, 6524, 'inprogress');
// });

// Enhanced email sending function for inprogress course triggers
function rfs_send_inprogress_course_trigger_email($user_id, $group_id, $trigger_type, $course_id = null)
{

    // Check if custom email is enabled
    $custom_email_enable = get_option('wdm_custom_email_enable_completed', 'off');
    if ($custom_email_enable !== 'on') {
        return false; // Email not enabled
    }

    // Get user data
    $user = get_userdata($user_id);
    if (!$user) {
        return false; // Invalid user
    }

    // Get email settings
    $subject = get_option('wdm_custom_email_sub_completed', '');
    $body = get_option('wdm_custom_email_body_completed', '');

    // Don't send if subject or body is empty
    if (empty($subject) || empty($body)) {
        return false;
    }

    // Clean up the body content from WordPress editor
    $body = wp_kses_post($body);
    $body = wpautop($body); // Convert line breaks to <p> tags

    // Enhanced variable replacements for course triggers
    $course = $course_id ? get_post($course_id) : null;
    $group = get_post($group_id);

    // Calculate days since enrollment
    $days_since_enrollment = '';
    if ($course_id) {
        $course_access_time = get_user_meta($user_id, 'course_' . $course_id . '_access_from', true);
        if ($course_access_time) {
            $days_since_enrollment = floor((time() - $course_access_time) / (24 * 60 * 60));
        }
    }

    $replacements = [
        '{group_title}' => $group->post_title ?? '',
        '{user_email}' => $user->user_email ?? '',
        '{user_first_name}' => $user->first_name ?? '',
        '{user_last_name}' => $user->last_name ?? '',
        '{user_display_name}' => $user->display_name ?? '',
        '{course_title}' => $course->post_title ?? '',
        '{course_url}' => $course_id ? get_permalink($course_id) : '',
        '{days_since_enrollment}' => $days_since_enrollment,
        '{trigger_type}' => $trigger_type,
        '{trigger_days}' => get_option('rfs_course_trigger_days', ''),
    ];

    // Replace variables in subject and body
    $subject = strtr($subject, $replacements);
    $body = strtr($body, $replacements);

    // Set email headers
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_option('blogname') . ' <' . get_option('admin_email') . '>'
    );

    // Send the email
    $sent = wp_mail($user->user_email, $subject, $body, $headers);

    // Log the email sending attempt
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log(sprintf(
            'RFS Course Trigger Email - Type: %s, User: %d, Course: %d, Group: %d, Sent: %s',
            $trigger_type,
            $user_id,
            $course_id,
            $group_id,
            $sent ? 'Yes' : 'No'
        ));
    }

    return $sent;
}

// add_action('wp_ajax_get_group_users_progress', 'get_group_users_progress_json');
// add_action('wp_ajax_nopriv_get_group_users_progress', 'get_group_users_progress_json');
// add_action('wp_footer', 'get_group_users_progress_json', 10, 1);
// function get_group_users_progress_json($group_id)
// {
//     if (!is_page('groups-dashboard')) {
//         return;
//     }

//     if (empty($group_id)) {
//         wp_send_json_error(['message' => 'Missing group_id']);
//     }

//     $group_users   = learndash_get_groups_user_ids($group_id);
//     $group_courses = learndash_group_enrolled_courses($group_id);
//     $results       = [];

//     foreach ($group_users as $user_id) {
//         $has_not_started   = false;
//         $has_not_completed = false;

//         foreach ($group_courses as $course_id) {
//             $course_progress = learndash_user_get_course_progress($user_id, $course_id);

//             if (empty($course_progress)) {
//                 $has_not_started   = true;
//                 $has_not_completed = true;
//                 break;
//             }

//             if (!learndash_course_completed($user_id, $course_id)) {
//                 $has_not_completed = true;
//             }
//         }

//         $results[] = [
//             'user_id'           => $user_id,
//             'has_not_started'   => $has_not_started,
//             'has_not_completed' => $has_not_completed,
//         ];
//     }
//     $html = '<div style="display:none;" id="group_users_progress">' . json_encode($results) . '</div>';
//     return $html;
// }



//  sunder code ends ==========

/**
 * Show theme header inside LearnDash Focus Mode
 */
add_action('template_redirect', function () {
    remove_action('wp_head', 'learndash_focus_mode_remove_theme_header');
});


// function to check either the user is pass on quiz using quiz id and course id and user id

function is_user_pass_quiz($user_id, $quiz_id, $course_id)
{
    $quiz_progress = learndash_user_get_quiz_progress($user_id, $quiz_id, $course_id);

    if (empty($quiz_progress)) {
        return false;
    }
    $last_attempt = end($quiz_progress);
    if (isset($last_attempt['pass']) && $last_attempt['pass'] === 1) {
        return true;
    }
    return false;
}

// function to check the  number of attempts of the user on the quiz
function get_number_of_attempts($user_id, $quiz_id, $course_id)
{
    $quiz_progress = learndash_user_get_quiz_progress($user_id, $quiz_id, $course_id);
    if (empty($quiz_progress)) {
        return 0;
    }
    return count($quiz_progress);
}

function get_best_score($user_id, $quiz_id, $course_id)
{
    $quiz_progress = learndash_user_get_quiz_progress($user_id, $quiz_id, $course_id);
    if (empty($quiz_progress)) {
        return 0;
    }

    // Get the last attempt
    $last_attempt = end($quiz_progress);
    return $last_attempt['score'];

    // Get score from the last attempt
    if (isset($last_attempt['score']) && !empty($last_attempt['score'])) {
        return intval($last_attempt['score']);
    }

    return 0;
}


// shyam added code to fix download csv as txt file 


function wdm_force_csv_download()
{
    if (isset($_GET['download_demo_csv']) && $_GET['download_demo_csv'] == '1') {
        $file = get_stylesheet_directory() . '/demo.csv'; // Full path on server
        if (file_exists($file)) {
            header('Content-Description: File Transfer');
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="demo.csv"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($file));
            readfile($file);
            exit;
        }
    }
}
add_action('init', 'wdm_force_csv_download');

/**
 * Get Group Leader User IDs by LearnDash Group ID
 *
 * @param int $group_id LearnDash Group ID.
 * @return array Array of user IDs of group leaders.
 */
function get_group_leader_user_ids_by_group_id($group_id)
{
    if (empty($group_id) || ! is_numeric($group_id)) {
        return array(); // Invalid group ID
    }

    $leaders = learndash_get_groups_administrators($group_id);

    if (empty($leaders)) {
        return array(); // No leaders found
    }

    // Extract only the user IDs
    $leader_ids = array_map(function ($user_obj) {
        return $user_obj->ID;
    }, $leaders);

    return $leader_ids;
}

function rfs_get_team_member_ids()
{

    $current_user_id = get_current_user_id();

    // Check if the current user is a team leader
    $is_team_leader = get_user_meta($current_user_id, 'team_leader', true) === 'on';
    if (!$is_team_leader) {
        return []; // Not a team leader → return empty
    }

    // Get the team name (string)
    $team_name = get_user_meta($current_user_id, 'team', true);

    if (empty($team_name)) {
        return [];
    }

    // Get users in same team (only user IDs)
    $user_ids = get_users([
        'meta_key' => 'team',
        'meta_value' => $team_name,
        'fields' => 'ID',
    ]);

    return $user_ids;
}


// Individual reminder
add_action('wp_ajax_rfs_send_individual_reminder', function () {

    $user_id  = intval($_POST['user_id']);
    $group_id = intval($_POST['group_id']);

    // Get user object
    $user = get_userdata($user_id);
    if (!$user) {
        wp_send_json_error("Invalid user");
    }

    // -----------------------------
    //  GET GROUP LEADER ID
    // -----------------------------
    $group_leaders = get_group_leader_user_ids_by_group_id($group_id);
    $group_leader_id = !empty($group_leaders) ? intval($group_leaders[0]) : 0;

    // -----------------------------
    //  GET LOGO OR GROUP THUMBNAIL
    // -----------------------------
    $company_logo = $group_leader_id ? get_user_meta($group_leader_id, 'company_logo', true) : '';

    if (!empty($company_logo)) {
        $final_image = $company_logo;
    } else {
        $thumbnail_id  = get_post_thumbnail_id($group_id);
        $final_image   = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'full') : '';
    }

    // -----------------------------
    //  GET COURSE NAME AND TEAM NAME
    // -----------------------------
    $courses = learndash_group_enrolled_courses($group_id);
    $course_name = !empty($courses) ? get_the_title(reset($courses)) : 'Your Course';
    $team_name   = get_user_meta($user_id, 'team', true) ?: 'Your Team';

    // -----------------------------
    //  EMAIL TEMPLATE
    // -----------------------------
    $message_template = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
</head>
<body style="margin:0;padding:0;font-family:Arial,sans-serif;background:#f5f5f5;">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;padding:30px;text-align:center;border-radius:8px;">
        {image_block}

        <p style="font-size:16px;color:#333;margin:20px 0 10px;">Hi {name},</p>
        <p style="font-size:14px;color:#555;margin:10px 0 20px;">
            Your monthly <strong>{coursename}</strong> from the <strong>{teamname}</strong> has arrived.<br>
            Click the button below to take a look at your courses.
        </p>

        <a href="{course_link}" style="display:inline-block;background:#1e73be;color:#fff;padding:12px 24px;text-decoration:none;border-radius:4px;font-weight:bold;font-size:14px;">
            START
        </a>

        <p style="font-size:12px;color:#999;margin-top:30px;">
            Thank you<br>
            
        </p>
    </div>
</body>
</html>
';

    $image_block = $final_image
        ? '<p style="text-align:center;"><img src="' . esc_url($final_image) . '" style="max-width:150px;height:auto;margin-bottom:20px;" /></p>'
        : '';

    $course_link = !empty($courses) ? get_permalink(reset($courses)) : '#';

    $message = str_replace(
        ['{name}', '{coursename}', '{teamname}', '{image_block}', '{course_link}'],
        [$user->first_name ?: $user->display_name, $course_name, $team_name, $image_block, $course_link],
        $message_template
    );

    // -----------------------------
    //   SEND EMAIL (WITHOUT SITE LOGO)
    // -----------------------------
    // Backup filters
    $wp_mail_filters = $GLOBALS['wp_filter']['wp_mail'] ?? null;
    $wp_mail_content_type_filters = $GLOBALS['wp_filter']['wp_mail_content_type'] ?? null;

    // Remove default email filters to prevent site logo
    remove_all_filters('wp_mail');
    remove_all_filters('wp_mail_content_type');

    $headers = ['Content-Type: text/html; charset=UTF-8'];

    $sent = wp_mail(
        $user->user_email,
        "Your Training Has Arrived!",
        $message,
        $headers
    );

    // Restore original filters
    if ($wp_mail_filters !== null) {
        $GLOBALS['wp_filter']['wp_mail'] = $wp_mail_filters;
    }
    if ($wp_mail_content_type_filters !== null) {
        $GLOBALS['wp_filter']['wp_mail_content_type'] = $wp_mail_content_type_filters;
    }

    wp_send_json_success("sent");
});




// Bulk reminder
add_action('wp_ajax_rfs_send_bulk_reminder', function () {
    $users = $_POST['users'] ?? [];
    $group_id = intval($_POST['group_id']);

    if (empty($users) || empty($group_id)) {
        wp_send_json_error("No users or group provided.");
    }

    // -----------------------------
    //  GET GROUP LEADER ID
    // -----------------------------
    $group_leaders = get_group_leader_user_ids_by_group_id($group_id);
    $group_leader_id = !empty($group_leaders) ? intval($group_leaders[0]) : 0;

    // -----------------------------
    //  GET LOGO OR GROUP THUMBNAIL
    // -----------------------------
    $company_logo = $group_leader_id ? get_user_meta($group_leader_id, 'company_logo', true) : '';

    if (!empty($company_logo)) {
        $final_image = $company_logo;
    } else {
        $thumbnail_id  = get_post_thumbnail_id($group_id);
        $final_image   = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'full') : '';
    }

    // -----------------------------
    //  GET COURSE NAME
    // -----------------------------
    $courses = learndash_group_enrolled_courses($group_id);
    $course_name = !empty($courses) ? get_the_title(reset($courses)) : 'Your Course';
    $course_link = !empty($courses) ? get_permalink(reset($courses)) : '#';

    // -----------------------------
    //  EMAIL TEMPLATE
    // -----------------------------
    $message_template = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
</head>
<body style="margin:0;padding:0;font-family:Arial,sans-serif;background:#f5f5f5;">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;padding:30px;text-align:center;border-radius:8px;">
        {image_block}

        <p style="font-size:16px;color:#333;margin:20px 0 10px;">Hi {name},</p>
        <p style="font-size:14px;color:#555;margin:10px 0 20px;">
            Your monthly <strong>{coursename}</strong> from the <strong>{teamname}</strong> has arrived.<br>
            Click the button below to take a look at your courses.
        </p>

        <a href="{course_link}" style="display:inline-block;background:#1e73be;color:#fff;padding:12px 24px;text-decoration:none;border-radius:4px;font-weight:bold;font-size:14px;">
            START
        </a>

        <p style="font-size:12px;color:#999;margin-top:30px;">
            Thank you<br>
            
        </p>
    </div>
</body>
</html>
';

    // -----------------------------
    //   SEND EMAIL TO EACH USER
    // -----------------------------
    // Backup filters
    $wp_mail_filters = $GLOBALS['wp_filter']['wp_mail'] ?? null;
    $wp_mail_content_type_filters = $GLOBALS['wp_filter']['wp_mail_content_type'] ?? null;

    // Remove default email filters to prevent site logo
    remove_all_filters('wp_mail');
    remove_all_filters('wp_mail_content_type');

    foreach ($users as $uid) {
        $user = get_userdata(intval($uid));
        if (!$user) continue;

        $team_name = get_user_meta($uid, 'team', true) ?: 'Your Team';
        $image_block = $final_image
            ? '<p style="text-align:center;"><img src="' . esc_url($final_image) . '" style="max-width:150px;height:auto;margin-bottom:20px;" /></p>'
            : '';

        $message = str_replace(
            ['{name}', '{coursename}', '{teamname}', '{image_block}', '{course_link}'],
            [$user->first_name ?: $user->display_name, $course_name, $team_name, $image_block, $course_link],
            $message_template
        );

        $headers = ['Content-Type: text/html; charset=UTF-8'];

        wp_mail(
            $user->user_email,
            "Your Training Has Arrived!",
            $message,
            $headers
        );
    }

    // Restore original filters
    if ($wp_mail_filters !== null) {
        $GLOBALS['wp_filter']['wp_mail'] = $wp_mail_filters;
    }
    if ($wp_mail_content_type_filters !== null) {
        $GLOBALS['wp_filter']['wp_mail_content_type'] = $wp_mail_content_type_filters;
    }

    wp_send_json_success("sent");
});



add_shortcode('team_management', function () {

    $user_id = get_current_user_id();

    // Require team leader role
    $is_team_leader = get_user_meta($user_id, 'team_leader', true) === 'on';
    if (!$is_team_leader) {
        return "<p>You do not have permission to view this page.</p>";
    }

    // Organisation + Team
    $organisation = get_user_meta($user_id, 'organisation_name', true) ?: 'Organisation';
    $team_name = get_user_meta($user_id, 'team', true) ?: 'Team';

    if (!function_exists('learndash_get_users_group_ids')) {
        return "<p>LearnDash is not active.</p>";
    }

    $group_ids = learndash_get_users_group_ids($user_id);

    $selected_group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;

    $no_image = plugins_url('assets/images/no_image.png', WDM_LDGR_PLUGIN_FILE);
    $company_logo = get_user_meta(get_current_user_id(), 'company_logo', true) ?: $no_image;
    $company_name = get_user_meta(get_current_user_id(), 'company_name', true);

    ob_start();
?>

    <div class="wdm-select-wrapper">
        <div class="ldgr-group-listing">

            <!-- -----------------------------------------
             SINGLE GROUP VIEW
        ------------------------------------------- -->
            <?php if ($selected_group_id && in_array($selected_group_id, $group_ids)):

                $group_title = get_the_title($selected_group_id);
                $courses = learndash_group_enrolled_courses($selected_group_id);
                //var_dump($courses);

                // Get team-filtered members
                $all_members = learndash_get_groups_user_ids($selected_group_id);
                $members = array_filter($all_members, function ($uid) use ($team_name) {
                    return get_user_meta($uid, 'team', true) === $team_name;
                });

            ?>
                <div class="ldgr-group-single">
                    <!-- Banner -->
                    <div class="ldgr-top-banner"
                        style="width:100%; display:flex; justify-content:space-between; align-items:center;">

                        <div class="ldgrs-left" style="display:flex; align-items:center; gap:15px;">
                            <div class="ldgr-group-image">
                                <img src="<?php echo esc_url($company_logo); ?>" alt="<?php echo esc_attr($company_name); ?>"
                                    style="width:70px; border-radius:6px;" />
                            </div>

                            <div>
                                <h1 style="margin:0; font-size:22px;"><?php echo esc_html($group_title); ?></h1>
                                <span class="ldgr-u-left" style="font-size:14px; color:#555;">
                                    <?php echo count($members) . ' member(s)'; ?>
                                </span>
                            </div>
                        </div>
                        <!-- Small Pie Chart -->
                        <div id="enroll-chart-box"
                            style="width:300px; height:90px; display:flex; justify-content:center; align-items:center;">
                            <canvas id="enrollPieChart" width="90" height="90"></canvas>
                        </div>
                        <!-- RIGHT SIDE: PIE CHART + BACK BUTTON -->
                        <div class="ldgr-right-button-container"
                            style="display:flex; flex-direction:column; align-items:flex-end; gap:10px;">
                            <!-- Bulk  Button -->
                            <div class="rfs-bulk-btns">
                                <button id="bulk-email-btn-team-management" class="button button-primary">Bulk Send Reminder</button>

                            </div>
                            <!-- Back Button -->
                            <a href="<?php echo esc_url(remove_query_arg('group_id')); ?>" class="ldgr-btn"
                                style="margin-top:5px;">
                                <i class="fa-solid fa-arrow-left"></i>Back to Teams
                            </a>
                        </div>

                    </div>

                    <!-- TABLE -->

                    <div class="rfs-table-wrapper" style="background:white; padding:15px; border-radius:6px; margin-top:20px;">
                        <table id="wdm_group" class="dataTable no-footer">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" class="bb-custom-check"></th>

                                    <th class="sorting" data-sort="name">Name</th>
                                    <th class="sorting" data-sort="email">Email</th>
                                    <th class="sorting" data-sort="status">Status</th>
                                    <th>Certificate</th>
                                    <th>Send Reminder</th>

                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!empty($members)):

                                    $chart_not_started = 0;
                                    $chart_started = 0;
                                    $chart_passed = 0;
                                    $chart_failed = 0;

                                ?>
                                    <?php foreach ($members as $uid):

                                        $user_info = get_userdata($uid);
                                        if (!$user_info)
                                            continue;

                                        $team = get_user_meta($uid, 'team', true) ?: '-';
                                        $team_leader = get_user_meta($uid, 'team_leader', true);

                                        //-----------------------------------------
                                        // LearnDash Status Logic (copied from old UI)
                                        //-----------------------------------------
                                        $status_attr = '';
                                        $status_text = '-';
                                        $any_course_failed = false;

                                        if (!empty($courses)) {
                                            foreach ($courses as $course_id) {

                                                if (!sfwd_lms_has_access($course_id, $uid))
                                                    continue;

                                                $progress = learndash_user_get_course_progress($uid, $course_id);
                                                $status = $progress['status'] ?? 'unknown';

                                                // Quiz failure check
                                                $quizzes = learndash_get_course_quiz_list($course_id);
                                                if (!empty($quizzes)) {
                                                    foreach ($quizzes as $quiz) {
                                                        $passed = is_user_pass_quiz($uid, $quiz['id'], $course_id);
                                                        if (!$passed)
                                                            $any_course_failed = true;
                                                    }
                                                }

                                                if ($status == "not_started") {
                                                    $status_attr = 'not_started';
                                                    $status_text = 'Not Started';
                                                    break;
                                                } elseif ($status == "in_progress") {
                                                    $status_attr = 'in_progress';
                                                    $status_text = 'Started';
                                                } elseif ($status == "completed") {
                                                    if ($any_course_failed) {
                                                        $status_attr = 'completed_failed';
                                                        $status_text = 'Completed and Failed';
                                                    } else {
                                                        $status_attr = 'completed_passed';
                                                        $status_text = 'Completed and Passed';
                                                    }
                                                }
                                                // count
                                                if ($status_text === 'Not Started')
                                                    $chart_not_started++;
                                                if ($status_text === 'Started')
                                                    $chart_started++;
                                                if ($status_text === 'Completed Passed')
                                                    $chart_passed++;
                                                if ($status_text === 'Completed Failed')
                                                    $chart_failed++;
                                            }
                                        }

                                        //-----------------------------------------
                                        // Certificate
                                        //-----------------------------------------
                                        $certificate_links = [];
                                        if (!empty($courses)) {
                                            foreach ($courses as $course_id) {
                                                $certificate_id = learndash_get_setting($course_id, 'certificate');
                                                $certificate_link = learndash_get_course_certificate_link($course_id, $uid);

                                                if (!empty($certificate_id) && !empty($certificate_link)) {
                                                    $certificate_links[] = $certificate_link;
                                                }
                                            }
                                        }
                                    ?>

                                        <tr
                                            data-status="<?php echo esc_attr($status_attr); ?>"
                                            data-team="<?php echo esc_attr($team); ?>">

                                            <td><input type="checkbox" class="bulk-select-user" data-user-id="<?php echo esc_attr($uid); ?>"></td>

                                            <td data-title="Name">
                                                <?php echo esc_html($user_info->first_name . " " . $user_info->last_name); ?>

                                            </td>

                                            <td data-title="Email"><?php echo esc_html($user_info->user_email); ?></td>

                                            <td class="rfs-td-data-status" data-title="Status"
                                                data-status="<?php echo esc_attr($status_attr); ?>">
                                                <?php echo esc_html($status_text); ?>
                                            </td>

                                            <td data-title="Certificate">
                                                <?php if (!empty($certificate_links)): ?>
                                                    <?php foreach ($certificate_links as $link): ?>
                                                        <a href="<?php echo esc_url($link); ?>" target="_blank">
                                                            <span class="ld-icon ld-icon-certificate"></span>
                                                        </a>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </td>

                                            <td data-title="Send reminder" class="ldgr-actions">
                                                <div class="rfs-action-wrap-td">
                                                    <div class="rfs-user-email-container">
                                                        <?php if ($status_attr === 'not_started' || $status_attr === 'in_progress'): ?>
                                                            <button class="rfs-individual-email-btn"
                                                                data-user-id="<?php echo esc_attr($uid); ?>"
                                                                data-group-id="<?php echo esc_attr($selected_group_id); ?>"
                                                                data-status="<?php echo esc_attr($status_attr); ?>">
                                                                <i class="fa-solid fa-envelope"></i> Send Reminder
                                                            </button>
                                                        <?php else: ?>
                                                            -
                                                        <?php endif; ?>

                                                    </div>
                                                </div>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>
                                    <tr class="odd">
                                        <td colspan="6" class="dataTables_empty">No users in this team</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div>

            <?php else: ?>

                <!-- -----------------------------------------
             ALL GROUPS LIST
        ------------------------------------------- -->

                <div class="ldgr-company-section">
                    <div class="lgdr-company-name">
                        <h1><?php echo esc_html($organisation . " " . $team_name); ?> - Fire Safety Training Portal</h1>
                    </div>
                </div>

                <div class="ldgr-group-items list">

                    <?php if (!empty($group_ids)): ?>
                        <?php foreach ($group_ids as $group_id):

                            $group_title = get_the_title($group_id);
                            $courses = learndash_group_enrolled_courses($group_id);

                            $all_members = learndash_get_groups_user_ids($group_id);
                            $members = array_filter($all_members, function ($uid) use ($team_name) {
                                return get_user_meta($uid, 'team', true) === $team_name;
                            });

                            $member_count = count($members);

                        ?>
                            <div class="ldgr-group-item ldgr-per-page" style="margin-top:20px;">
                                <div class="ldgr-main-group-content">

                                    <div class="rfs-gr-user-container">

                                        <div class="rfs-gr-body-container">
                                            <h2 class="gr-title">
                                                <a href="<?php echo esc_url(add_query_arg('group_id', $group_id)); ?>">
                                                    <?php echo esc_html($group_title); ?>
                                                </a>
                                            </h2>

                                            <div class="ldgr-group-courses">
                                                <ul class="ldgr-course-list">
                                                    <li class="ldgr-course-item">
                                                        <strong>
                                                            <?php
                                                            echo !empty($courses)
                                                                ? esc_html(get_the_title($courses[0]))
                                                                : "No Courses";
                                                            ?>
                                                        </strong>
                                                    </li>
                                                </ul>
                                            </div>

                                            <div class="gr-left">
                                                <?php echo esc_html("$member_count team members"); ?>
                                            </div>

                                        </div>
                                    </div>

                                </div>
                            </div>

                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No groups found for this team leader.</p>
                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>
    </div>



    <script>
        jQuery(document).ready(function($) {

            // Open popup for individual reminder
            // Send Individual Reminder 
            // Bulk select all
            var ajaxurl = "<?php echo esc_url(admin_url('admin-ajax.php')); ?>";

            $("#bulk-select-all").on("change", function() {
                $(".bulk-select-user").prop("checked", this.checked);
            });
            $(document).on("click", ".rfs-individual-email-btn", function() {
                const userId = $(this).data("user-id");
                const groupId = $(this).data("group-id");

                const btn = $(this);
                btn.text("Sending...").prop("disabled", true);

                $.post(ajaxurl, {
                    action: "rfs_send_individual_reminder",
                    user_id: userId,
                    group_id: groupId
                }, function(response) {
                    btn.text("Sent ✔").prop("disabled", false);
                    setTimeout(() => btn.text("Send Reminder"), 2000);
                });
            });




            // Bulk send reminder button
            // BULK REMINDER 
            $("#bulk-email-btn-team-management").on("click", function() {
                const selectedUsers = [];

                $(".bulk-select-user:checked").each(function() {
                    selectedUsers.push($(this).data("user-id"));
                });

                if (selectedUsers.length === 0) {
                    alert("Please select at least one user.");
                    return;
                }

                const btn = $(this);
                btn.text("Sending...").prop("disabled", true);

                $.post(ajaxurl, {
                    action: "rfs_send_bulk_reminder",
                    users: selectedUsers,
                    group_id: "<?php echo $selected_group_id; ?>"
                }, function(response) {
                    btn.text("Sent ✔").prop("disabled", false);
                    setTimeout(() => btn.text("Bulk Send Reminder"), 2000);
                });
            });



            // CLICK TO SORT
            $("#wdm_group th.sorting").on("click", function() {

                let table = $(this).parents("table");
                let tbody = table.find("tbody");
                let rows = tbody.find("tr").toArray();

                let index = $(this).index();
                let isAsc = $(this).hasClass("sort-asc");

                // Remove previous sort classes
                table.find("th").removeClass("sort-asc sort-desc");

                // Add new sort class
                $(this).addClass(isAsc ? "sort-desc" : "sort-asc");

                rows.sort(function(a, b) {
                    let A = $(a).children("td").eq(index).text().trim().toLowerCase();
                    let B = $(b).children("td").eq(index).text().trim().toLowerCase();

                    if ($.isNumeric(A) && $.isNumeric(B)) {
                        A = Number(A);
                        B = Number(B);
                    }

                    if (isAsc) {
                        return A < B ? 1 : -1; // DESC
                    } else {
                        return A > B ? 1 : -1; // ASC
                    }
                });

                $.each(rows, function(_, row) {
                    tbody.append(row);
                });
            });


        });
    </script>
    <style>
        .ldgr-top-banner {
            margin-bottom: 20px;
        }

        /* Default icon on load */
        #wdm_group th.sorting {
            background-image: url('data:image/svg+xml;utf8,<svg fill="%23999" height="14" viewBox="0 0 24 24" width="14" xmlns="http://www.w3.org/2000/svg"><path d="M7 14l5-5 5 5z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 10px center;
            cursor: pointer;
        }

        /* Ascending */
        #wdm_group th.sorting_asc {
            background-image: url('data:image/svg+xml;utf8,<svg fill="%23007bff" height="14" viewBox="0 0 24 24" width="14" xmlns="http://www.w3.org/2000/svg"><path d="M7 14l5-5 5 5z"/></svg>');
        }

        /* Descending */
        #wdm_group th.sorting_desc {
            background-image: url('data:image/svg+xml;utf8,<svg fill="%23007bff" height="14" viewBox="0 0 24 24" width="14" xmlns="http://www.w3.org/2000/svg"><path d="M7 10l5 5 5-5z"/></svg>');
        }
    </style>


<?php
    return ob_get_clean();
});
