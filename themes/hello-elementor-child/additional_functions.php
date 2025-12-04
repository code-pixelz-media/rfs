<?php

// Add metabox for multiple media upload to sfwd-courses post type

use function ElementorDeps\DI\value;

add_action('add_meta_boxes', 'add_course_gallery_metabox');

function add_course_gallery_metabox()
{
    add_meta_box(
        'course-gallery-metabox',
        'Course Gallery',
        'course_gallery_metabox_callback',
        'sfwd-courses',
        'normal',
        'high'
    );
}

// Metabox callback function
function course_gallery_metabox_callback($post)
{
    // Add nonce field for security
    wp_nonce_field('course_gallery_metabox', 'course_gallery_metabox_nonce');

    $post_id = $post->ID;
?>
    <div class="course-gallery-container">
        <style>
            .misha-gallery {
                list-style: none;
                margin: 0;
                padding: 0;
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
            }

            .misha-gallery li {
                position: relative;
                width: 80px;
                height: 80px;
                border: 2px solid #ddd;
                border-radius: 4px;
                overflow: hidden;
                cursor: move;
            }

            .misha-gallery li span {
                display: block;
                width: 100%;
                height: 100%;
                background-size: cover;
                background-position: center;
                background-repeat: no-repeat;
            }

            .misha-gallery-remove {
                position: absolute;
                top: -5px;
                right: -5px;
                width: 20px;
                height: 20px;
                background: #dc3232;
                color: white;
                border-radius: 50%;
                text-decoration: none;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
                line-height: 1;
            }

            .misha-gallery-remove:hover {
                background: #a00;
                color: white;
            }

            .misha-upload-button {
                margin-top: 10px;
            }
        </style>

        <ul class="misha-gallery">
            <?php
            $image_ids = ($image_ids = get_post_meta($post_id, 'course_gallery_images', true)) ? $image_ids : array();

            foreach ($image_ids as $i => &$id) {
                $url = wp_get_attachment_image_url($id, array(80, 80));
                if ($url) {
            ?>
                    <li data-id="<?php echo esc_attr($id); ?>">
                        <span style="background-image:url('<?php echo esc_url($url); ?>')"></span>
                        <a href="#" class="misha-gallery-remove">&times;</a>
                    </li>
            <?php
                } else {
                    unset($image_ids[$i]);
                }
            }
            ?>
        </ul>
        <input type="hidden" name="course_gallery_images" value="<?php echo esc_attr(join(',', $image_ids)); ?>" />
        <a href="#" class="button misha-upload-button">Add Images</a>

        <script type="text/javascript">
            jQuery(document).ready(function($) {

                // Click event for upload button
                $(document).on('click', '.misha-upload-button', function(event) {
                    event.preventDefault();

                    const button = $(this);
                    const hiddenField = button.prev();
                    const hiddenFieldValue = hiddenField.val() ? hiddenField.val().split(',') : [];

                    // Create media uploader
                    let customUploader;

                    // If the uploader object has already been created, reopen the dialog
                    if (customUploader) {
                        customUploader.open();
                        return;
                    }

                    // Extend the wp.media object
                    customUploader = wp.media.frames.file_frame = wp.media({
                        title: 'Choose Images for Gallery',
                        button: {
                            text: 'Add Selected Images'
                        },
                        multiple: true, // Set to true to allow multiple files to be selected
                        library: {
                            type: 'image'
                        }
                    });

                    // When images are selected, run a callback
                    customUploader.on('select', function() {
                        const attachments = customUploader.state().get('selection').toJSON();

                        attachments.forEach(function(attachment) {
                            // Check if image is not already added
                            if (hiddenFieldValue.indexOf(attachment.id.toString()) === -1) {
                                // Get the image thumbnail
                                const thumbnailUrl = attachment.sizes && attachment.sizes.thumbnail ?
                                    attachment.sizes.thumbnail.url : attachment.url;

                                // Add every selected image to the <ul> list
                                $('.misha-gallery').append(
                                    '<li data-id="' + attachment.id + '">' +
                                    '<span style="background-image:url(' + thumbnailUrl + ')"></span>' +
                                    '<a href="#" class="misha-gallery-remove">×</a>' +
                                    '</li>'
                                );

                                // And to hidden field
                                hiddenFieldValue.push(attachment.id);
                            }
                        });

                        // Refresh sortable
                        $('.misha-gallery').sortable('refresh');
                        // Add the IDs to the hidden field valueani 
                        hiddenField.val(hiddenFieldValue.join(','));
                    });

                    // Open the uploader dialog
                    customUploader.open();
                });

                // Remove image event
                $(document).on('click', '.misha-gallery-remove', function(event) {
                    event.preventDefault();

                    const button = $(this);
                    const imageId = button.parent().data('id').toString();
                    const container = button.parent().parent();
                    const hiddenField = container.next();
                    const hiddenFieldValue = hiddenField.val() ? hiddenField.val().split(",") : [];
                    const i = hiddenFieldValue.indexOf(imageId);

                    button.parent().remove();

                    // Remove certain array element
                    if (i != -1) {
                        hiddenFieldValue.splice(i, 1);
                    }

                    // Add the IDs to the hidden field value 
                    hiddenField.val(hiddenFieldValue.join(','));

                    // Refresh sortable
                    container.sortable('refresh');
                });

                // Reordering the images with drag and drop
                $('.misha-gallery').sortable({
                    items: 'li',
                    cursor: '-webkit-grabbing',
                    scrollSensitivity: 40,
                    stop: function(event, ui) {
                        ui.item.removeAttr('style');

                        let sort = new Array();
                        const container = $(this);

                        // Each time after dragging we resort our array
                        container.find('li').each(function(index) {
                            sort.push($(this).attr('data-id'));
                        });

                        // Add the array value to the hidden input field
                        container.next().val(sort.join(','));
                    }
                });

            });
        </script>
    </div>
<?php
}


/**
 * Get company logo OR group thumbnail.
 *
 * @param int $group_id
 * @return string  URL of image
 */
function get_group_logo_or_thumbnail($group_id)
{

    // 1. Company logo (user meta)
    $company_logo = get_user_meta(get_current_user_id(), 'company_logo', true);

    if (! empty($company_logo)) {
        return esc_url($company_logo);
    }

    // 2. Group thumbnail
    $thumb_id  = get_post_thumbnail_id($group_id);
    $thumb_url = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'full') : '';

    return esc_url($thumb_url);
}


// Save metabox data
add_action('save_post', 'save_course_gallery_metabox');

function save_course_gallery_metabox($post_id)
{
    // Check if nonce is valid
    if (!isset($_POST['course_gallery_metabox_nonce']) || !wp_verify_nonce($_POST['course_gallery_metabox_nonce'], 'course_gallery_metabox')) {
        return;
    }

    // Check if user has permissions to save data
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // Check if not an autosave
    if (wp_is_post_autosave($post_id)) {
        return;
    }

    // Check if not a revision
    if (wp_is_post_revision($post_id)) {
        return;
    }

    // Check if this is the correct post type
    if (get_post_type($post_id) !== 'sfwd-courses') {
        return;
    }

    // Save the gallery images
    if (isset($_POST['course_gallery_images'])) {
        $image_ids = $_POST['course_gallery_images'];

        // Clean up the data
        if (!empty($image_ids)) {
            $image_ids = explode(',', $image_ids);
            $image_ids = array_map('intval', $image_ids);
            $image_ids = array_filter($image_ids);
        } else {
            $image_ids = array();
        }

        update_post_meta($post_id, 'course_gallery_images', $image_ids);
    } else {
        delete_post_meta($post_id, 'course_gallery_images');
    }
}

// Enqueue media scripts on admin pages
add_action('admin_enqueue_scripts', 'course_gallery_admin_scripts');

function course_gallery_admin_scripts($hook)
{
    global $post;

    // Only load on post edit pages for sfwd-courses post type
    if (($hook == 'post-new.php' || $hook == 'post.php') && isset($post) && $post->post_type == 'sfwd-courses') {
        wp_enqueue_media();
        wp_enqueue_script('jquery-ui-sortable');
    }
}


// ==========================sunder code starts ============


add_action('woocommerce_before_thankyou', 'cpm_add_button_before_thankyou');

function cpm_add_button_before_thankyou($order_id)
{
    if (!$order_id)
        return;

    $order = wc_get_order($order_id);

    $order_type = ''; // default

    foreach ($order->get_items() as $item) {
        $is_group_reg = $item->get_meta('_ldgr_is_group_reg_order');
        $dynamic_opt = $item->get_meta('ldgr_dynamic_option');

        if ($is_group_reg == 1) {
            $order_type = 'group';
        }

        if ($is_group_reg != 1 && !empty($dynamic_opt)) {
            $order_type = 'individual';
        }
    }
    $groups_dashboard_page = ldgr_get_groups_dashboard_page();

    if ($order_type == 'group') {
        echo '<a href="' . esc_url(get_the_permalink($groups_dashboard_page)) . '" class="button">Proceed to group</a>';
    } else if ($order_type == 'individual') {
        echo '<a href="' . esc_url(home_url('/profile')) . '" class="button">View courses</a>';
    }
}

// $html = apply_filters( 'woocommerce_display_item_meta', $html, $item, $args );

add_action('woocommerce_display_item_meta', function ($html, $item, $args) {
    $is_group_reg = $item->get_meta('_ldgr_is_group_reg_order');
    $dynamic_opt = $item->get_meta('ldgr_dynamic_option');

    if ($is_group_reg != 1 && !empty($dynamic_opt)) {
        // $order_type = 'individual';
        $html = '';
    }
    return $html;
}, 10, 3);


function add_excerpts_to_ld_courses()
{
    add_post_type_support('sfwd-courses', 'excerpt');
}
add_action('init', 'add_excerpts_to_ld_courses');


add_shortcode('iccpm_courses_review', 'iccpm_courses_review');
function iccpm_courses_review()
{
    ob_start();
    global $post;

    if (!$post || $post->post_type != 'sfwd-courses') {
        return;
    }
    $post_id = $post->ID;
    echo learndash_course_reviews_locate_template('reviews.php', array('course_id' => $post_id));
    return ob_get_clean();
}


/**
 * shortcode for course reviews
 */
add_shortcode('cpm_courses_reviews', 'cpm_get_course_reviews');
function cpm_get_course_reviews($atts)
{
    ob_start();
    $per_page = isset($atts['per_page']) ? $atts['per_page'] : 10;

    // getting courses review having 5 star rating
    $reviews = get_comments(
        array(
            'post_type' => 'sfwd-courses',
            'type' => 'ld_review',
            'status' => 'approve',
            'posts_per_page' => $per_page,
            'orderby' => 'rand',
            'meta_query' => [
                [
                    'key' => 'rating',
                    'value' => 5,
                    'compare' => '>=',
                ]
            ],

        )

    );
?>
    <div class="rfs-course-review-wrapper">
        <?php
        if (empty($reviews)) {
            echo '<p>No reviews found</p>';
            return;
        }

        foreach ($reviews as $review) {
            $title = get_comment_meta($review->comment_ID, 'review_title', true);
            $comment_date = get_comment_date('Y-m-d', $review->comment_ID);
            $new_date = date('jS M Y', strtotime($comment_date));

        ?>
            <div class="rfs-course-review rfs-box-shadow">
                <div class="rfs-review-header">
                    <h4 class="rfs-review-title"><?php echo esc_html($title); ?></h4>
                    <span class="rfs-review-date"><?php echo esc_html($new_date); ?></span>
                </div>

                <div class="rfs-review-ratings">
                    <div class="rfs-review-img">
                        <?php
                        echo '<img src="' . get_stylesheet_directory_uri() . '/images/star.png" alt="My Image">';
                        ?>
                    </div>
                    <div class="rfs-review-img">
                        <?php
                        echo '<img src="' . get_stylesheet_directory_uri() . '/images/star.png" alt="My Image">';
                        ?>
                    </div>
                    <div class="rfs-review-img">
                        <?php
                        echo '<img src="' . get_stylesheet_directory_uri() . '/images/star.png" alt="My Image">';
                        ?>
                    </div>
                    <div class="rfs-review-img">
                        <?php
                        echo '<img src="' . get_stylesheet_directory_uri() . '/images/star.png" alt="My Image">';
                        ?>
                    </div>
                    <div class="rfs-review-img">
                        <?php
                        echo '<img src="' . get_stylesheet_directory_uri() . '/images/star.png" alt="My Image">';
                        ?>
                    </div>
                </div>
                <!-- <div class="rfs-review-ratings">
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                </div> -->
                <div class="rfs-review-content"><?php echo esc_html($review->comment_content); ?></div>
                <div class="rfs-review-footer">
                    <div class="rfs-review-author"><?php echo esc_html($review->comment_author); ?></div>
                    <div class="rfs-review-status">
                        <i class="fa-solid fa-check"></i>
                        <span class="rfs-verified">Verfified</span>
                    </div>
                </div>

            </div>
        <?php
            // echo $title;
            // echo $review->comment_content;
            // echo $review->comment_author;
            // echo $new_date;
        }
        ?>
    </div>
<?php
    return ob_get_clean();
}


// function to replace the template of group users tabs
add_filter('ldgr_filter_template_path', function ($template_path, $args) {
    // Target only the specific template you want to replace
    if (strpos($template_path, 'ldgr-group-users-tabs.template.php') !== false) {
        // Point to your custom file in the theme
        $custom_template = get_stylesheet_directory() . '/ldgr-overrides/ldgr-group-users-tabs.template.php';

        if (file_exists($custom_template)) {
            return $custom_template;
        }
    }

    if (strpos($template_path, 'ldgr-group-report.template.php') !== false) {
        // Point to your custom file in the theme
        $custom_template = get_stylesheet_directory() . '/ldgr-overrides/ldgr-group-report.template.php';

        if (file_exists($custom_template)) {
            return $custom_template;
        }
    }

    if (strpos($template_path, 'ldgr-group-users-select-wrapper.template.php') !== false) {
        // Point to your custom file in the theme
        $custom_template = get_stylesheet_directory() . '/ldgr-overrides/ldgr-group-users-select-wrapper.template.php';


        if (file_exists($custom_template)) {
            return $custom_template;
        }
    }

    if (strpos($template_path, 'ldgr-group-name-box.template.php') !== false) {
        // Point to your custom file in the theme
        $custom_template = get_stylesheet_directory() . '/ldgr-overrides/ldgr-group-name-box.template.php';


        if (file_exists($custom_template)) {
            return $custom_template;
        }
    }
    if (strpos($template_path, 'ldgr-dynamic-group-dropdown.template.php') !== false) {
        // Point to your custom file in the theme
        $custom_template = get_stylesheet_directory() . '/ldgr-overrides/ldgr-dynamic-group-dropdown.template.php';


        if (file_exists($custom_template)) {
            return $custom_template;
        }
    }


    return $template_path;
}, 10, 2);


add_filter('ldgr_filter_group_registration_tab_contents', function ($tab_contents, $group_id) {

    // Loop through tabs and replace the enrolled users template path
    foreach ($tab_contents as &$tab) {
        if (isset($tab['template']) && strpos($tab['template'], 'enrolled-users-tab.template.php') !== false) {
            $tab['template'] = get_stylesheet_directory() . '/ldgr-overrides/enrolled-users-tab.template.php';
        }
    }

    return $tab_contents;
}, 10, 2);

/**
 * Function to save group email content
 */
add_action('wp_ajax_rfs_save_group_email_content', 'rfs_save_group_email_content');
function rfs_save_group_email_content()
{
    if (!DOING_AJAX)
        return;
    $content = $_POST['content']; //$_POST['content'];
    $groupId = (int) sanitize_text_field($_POST['group_id']); //$_POST['group_id'];

    $user_id = get_current_user_id();
    if (empty($content) || empty($groupId)) {
        wp_send_json_error('Empty fields');
    }
    // add user_id ot the meta key
    $meta_key = 'group_email_content_' . $user_id;
    update_post_meta($groupId, $meta_key, $content);
    wp_send_json_success('Email content saved successfully.');
    wp_die();
}


/**
 * Function to send group custom email
 */

// add_action('ld_added_group_access', function ($user_id, $group_id) {
//     // Get user object
//     $user = get_user_by('ID', $user_id);
//     if (!$user) return;
//     // Get group title
//     $group_title = get_the_title($group_id);
//     $headers = array(
//         'Content-Type: text/html; charset=UTF-8',
//         'From: rfs <no-reply@' . $_SERVER['SERVER_NAME'] . '>'
//     );
//     wp_mail('chakramanijoshi@gmail.com', "Welcome to {$group_title}!", 'check', $headers);

//     // Get group thumbnail URL
//     $thumbnail_id  = get_post_thumbnail_id($group_id);
//     $thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'full') : '';

//     // Get custom email message for this user & group
//     $meta_key      = 'group_email_content_' . get_current_user_id();
//     $email_message = get_post_meta($group_id, $meta_key, true);

//     if ($email_message) {
//         // Build HTML email
//         $email_body  = "<h2>Welcome to {$group_title}!</h2>";
//         if ($thumbnail_url) {
//             $email_body .= "<img src='{$thumbnail_url}' alt='{$group_title}' style='max-width:100px; height:auto; display:block; margin-bottom:20px;'>";
//         }
//         $email_body .= "<p>{$email_message}</p>";
//         $site_name = get_bloginfo('name'); // Get site title
//         // Set headers for HTML email


//         // Send email
//         wp_mail($user->user_email, "Welcome to {$group_title}!", $email_body, $headers);
//     }
// }, 10, 2);


/**
 * Add user_email variable support to group enrollment emails
 * This adds the missing {user_email} variable processing and displays it in Available Variables
 * WITHOUT modifying any core plugin files - only using additional_functions.php
 */

// 1. Add backend processing for group_email_content and group_image variables in group enrollment emails
add_action('ld_added_group_access', 'process_group_variables_in_group_enrollment', 5, 2);
function process_group_variables_in_group_enrollment($user_id, $group_id)
{
    // Add filters to process group_email_content and group_image in subject and body
    add_filter('option_wdm-u-add-gr-sub', function ($subject) use ($group_id) {
        if (!empty($subject)) {
            // Process group_email_content
            $current_user_id = get_current_user_id();
            $meta_key = 'group_email_content_' . $current_user_id;
            $group_email_content = get_post_meta($group_id, $meta_key, true);
            $group_email_content = is_string($group_email_content) ? $group_email_content : '';
            $subject = str_replace('{group_email_content}', $group_email_content, $subject);

            // Process group_image
            $group_image_html = get_group_image_html($group_id);
            $subject = str_replace('{group_image}', $group_image_html, $subject);
        }
        return $subject;
    });

    add_filter('option_wdm-u-add-gr-body', function ($body) use ($group_id) {
        if (!empty($body)) {
            // Process group_email_content
            $current_user_id = get_current_user_id();
            $meta_key = 'group_email_content_' . $current_user_id;
            $group_email_content = get_post_meta($group_id, $meta_key, true);
            $group_email_content = is_string($group_email_content) ? $group_email_content : '';
            $body = str_replace('{group_email_content}', $group_email_content, $body);

            // Process group_image
            $group_image_html = get_group_image_html($group_id);
            $body = str_replace('{group_image}', $group_image_html, $body);
        }
        return $body;
    });
}

// 2. Helper function to get group image HTML
function get_group_image_html($group_id)
{
    // Get group featured image
    $thumbnail_id = get_post_thumbnail_id($group_id);
    $thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'medium') : '';

    // If no featured image, try to get a custom logo from group meta
    if (!$thumbnail_url) {
        $custom_logo_url = get_post_meta($group_id, 'group_custom_logo', true);
        $thumbnail_url = $custom_logo_url ? $custom_logo_url : '';
    }

    // If still no image, use site logo or default
    if (!$thumbnail_url) {
        $custom_logo_id = get_theme_mod('custom_logo');
        if ($custom_logo_id) {
            $thumbnail_url = wp_get_attachment_image_url($custom_logo_id, 'medium');
        }
    }

    if ($thumbnail_url) {
        $group_title = get_the_title($group_id);
        return '<img src="' . esc_url($thumbnail_url) . '" alt="' . esc_attr($group_title) . '" style="max-width:200px; height:auto; display:block; margin:0 auto 20px auto;" />';
    }

    return '';
}

// 3. Hook into group email filters for account creation emails
add_filter('wdm_group_email_subject', 'add_group_variables_to_group_email_subject', 10, 3);
function add_group_variables_to_group_email_subject($subject, $group_id, $user_id)
{
    // Process group_email_content
    $current_user_id = get_current_user_id();
    $meta_key = 'group_email_content_' . $current_user_id;
    $group_email_content = get_post_meta($group_id, $meta_key, true);
    $group_email_content = is_string($group_email_content) ? $group_email_content : '';
    $subject = str_replace('{group_email_content}', $group_email_content, $subject);

    // Process group_image
    $group_image_html = get_group_image_html($group_id);
    $subject = str_replace('{group_image}', $group_image_html, $subject);

    return $subject;
}

add_filter('wdm_group_email_body', 'add_group_variables_to_group_email_body', 10, 3);
function add_group_variables_to_group_email_body($body, $group_id, $user_id)
{
    // Process group_email_content
    $current_user_id = get_current_user_id();
    $meta_key = 'group_email_content_' . $current_user_id;
    $group_email_content = get_post_meta($group_id, $meta_key, true);
    $group_email_content = is_string($group_email_content) ? $group_email_content : '';
    $body = str_replace('{group_email_content}', $group_email_content, $body);

    // Process group_image
    $group_image_html = get_group_image_html($group_id);
    $body = str_replace('{group_image}', $group_image_html, $body);

    return $body;
}

// 4. Add JavaScript to dynamically insert custom variables in Available Variables section
add_action('admin_footer', 'add_custom_variables_to_available_variables');
function add_custom_variables_to_available_variables()
{
    // Only run on the Group Registration email settings page
    $screen = get_current_screen();
    if (!$screen || !isset($_GET['page']) || $_GET['page'] !== 'ldgr_settings') {
        return;
    }

    // Check if we're on the email settings tab
    if (!isset($_GET['tab']) || $_GET['tab'] !== 'email-setting') {
        return;
    }
?>
    <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Find the "When User gets added into Group (User)" section's Available Variables
            $('.wdm-var-sec').each(function() {
                var $varSection = $(this);
                var $varList = $varSection.find('ul');

                // Check if this is the right section by looking for specific variables
                if ($varList.find('li:contains("{user_first_name}")').length > 0 &&
                    $varList.find('li:contains("{login_url}")').length > 0 &&
                    $varList.find('li:contains("{group_email_content}")').length === 0) {

                    // Insert custom variables after user_last_name
                    var $userLastNameLi = $varList.find('li:contains("{user_last_name}")');
                    if ($userLastNameLi.length > 0) {
                        $userLastNameLi.after('<li><b>{group_email_content}</b> : Displays Custom Group Email Content</li>');
                        $userLastNameLi.after('<li><b>{group_image}</b> : Displays Group Image/Logo</li>');
                    } else {
                        // Fallback: add at the end if user_last_name not found
                        $varList.append('<li><b>{group_image}</b> : Displays Group Image/Logo</li>');
                        $varList.append('<li><b>{group_email_content}</b> : Displays Custom Group Email Content</li>');
                    }
                }
            });
        });
    </script>
<?php
}


add_action('wp_ajax_wdm_fetch_group_report', 'wdm_fetch_group_report');
function wdm_fetch_group_report()
{
    $group_id = (int) sanitize_text_field($_POST['group_id']); //$_POST['group_id']; // or pass via shortcode attribute if needed
    $course_id = sanitize_text_field($_POST['course_id']); // may be numeric or 'all'
    $users = learndash_get_groups_user_ids($group_id);
    // $course_ids = learndash_group_enrolled_courses($group_id);
    if (empty($users) || empty($course_id)) {
        wp_send_json_error("No users or courses found.");
    }

    $completed_failed = 0;
    $completed_passed = 0;
    $in_progress = 0;
    $not_started = 0;

    // If "All" selected, combine data from all enrolled courses.
    if ($course_id === 'all') {
        $group_courses = learndash_group_enrolled_courses($group_id);
        if (empty($group_courses)) {
            wp_send_json_error("No courses found for this group.");
        }

        foreach ($group_courses as $single_course_id) {
            foreach ($users as $user_id) {
                // certificate section starts 

                $status = learndash_course_status($single_course_id, $user_id, true);

                // $certificate_id = learndash_get_setting($course_id, 'certificate');
                // $certificate_link = learndash_get_course_certificate_link($course_id, $user_id);

                if ($status === 'completed') {
                    // Check quiz results
                    $quizzes = learndash_get_course_quiz_list($single_course_id);
                    $all_quizzes_passed = true;
                    if (!empty($quizzes)) {
                        foreach ($quizzes as $quiz) {
                            //    ÷\ $quiz_status = learndash_is_quiz_complete($user_id, $quiz['id'], $single_course_id);
                            $quiz_status = is_user_pass_quiz($user_id, $quiz['id'], $course_id);
                            if ($quiz_status === false) {
                                $all_quizzes_passed = false;
                                break;
                            }
                        }
                    }
                    // Increment counters based on quiz results
                    if ($all_quizzes_passed) {
                        $completed_passed++;
                    } else {
                        $completed_failed++;
                    }
                } elseif ($status === 'in_progress') {
                    $in_progress++;
                } elseif ($status === 'not_started') {
                    $not_started++;
                }
            }
        }
    } else {
        // Single course only
        $course_id = intval($course_id);
        if (empty($course_id)) {
            wp_send_json_error("Invalid course ID.");
        }

        foreach ($users as $user_id) {
            $status = learndash_course_status($course_id, $user_id, true);

            // $certificate_id = learndash_get_setting($course_id, 'certificate');
            // $certificate_link = learndash_get_course_certificate_link($course_id, $user_id);

            if ($status === 'completed') {

                // Check quiz results
                $quizzes = learndash_get_course_quiz_list($course_id);

                $all_quizzes_passed = true;
                if (!empty($quizzes)) {
                    foreach ($quizzes as $quiz) {
                        // $quiz_status = learndash_is_quiz_complete($user_id, $quiz['id'], $course_id);
                        $quiz_status = is_user_pass_quiz($user_id, $quiz['id'], $course_id);
                        if ($quiz_status === false) {
                            $all_quizzes_passed = false;
                            break;
                        }
                    }
                }
                // Increment counters based on quiz results
                if ($all_quizzes_passed) {
                    $completed_passed++;
                } else {
                    $completed_failed++;
                }
                // $completed++;
                // if (!empty($certificate_id) && !empty($certificate_link)) {
                //     $completed_passed++;
                // } else {
                //     $completed_failed++;
                // }
            } elseif ($status === 'in_progress') {
                $in_progress++;
            } elseif ($status === 'not_started') {
                $not_started++;
            }
        }
    }

    wp_send_json_success([
        'completed_passed' => $completed_passed,
        'completed_failed' => $completed_failed,
        'in_progress' => $in_progress,
        'not_started' => $not_started,
    ]);

    wp_die();
}

add_action('wp_ajax_rfs_fetch_group_report', 'rfs_fetch_group_report');
add_action('wp_ajax_nopriv_rfs_fetch_group_report', 'rfs_fetch_group_report');

function rfs_fetch_group_report()
{
    $group_id = (int) sanitize_text_field($_POST['group_id']);

    if (empty($group_id)) {
        wp_send_json_error("Invalid group ID.");
    }

    $users = learndash_get_groups_user_ids($group_id);
    $courses = learndash_group_enrolled_courses($group_id);

    if (empty($users) || empty($courses)) {
        wp_send_json_error("No users or courses found.");
    }

    $completed = 0;
    $in_progress = 0;
    $not_started = 0;

    foreach ($users as $user_id) {
        foreach ($courses as $course_id) {
            $status = learndash_course_status($course_id, $user_id, true); // raw status string
            if ($status === 'completed') {
                $completed++;
            } elseif ($status === 'in_progress') {
                $in_progress++;
            } elseif ($status === 'not_started') {
                $not_started++;
            }
        }
    }

    wp_send_json_success([
        'completed' => $completed,
        'in_progress' => $in_progress,
        'not_started' => $not_started,
        'total_courses' => count($courses),
        'total_users' => count($users),
    ]);

    wp_die();
}

add_action('wp_ajax_rfs_fetch_email_content_by_status', 'rfs_fetch_email_content_by_status');
function rfs_fetch_email_content_by_status()
{
    if (!DOING_AJAX)
        return;

    $status = sanitize_text_field($_POST['status']);
    $user_id = (int) sanitize_text_field($_POST['user_id']);
    $group_id = (int) sanitize_text_field($_POST['group_id']);
    // var_dump($group_id);

    $subject = '';
    $body = '';


    // from admin dashboard starts 
    // --- Global fallback options ---
    $global_not_started_enabled = get_option('wdm_custom_email_enable', 'off');
    $global_not_started_sub = get_option('wdm_custom_email_sub', '');

    $global_not_started_body = get_option('wdm_custom_email_body', '');
    $global_not_started_days = (int) get_option('rfs_course_trigger_days', 0);

    $global_not_completed_enabled = get_option('wdm_custom_email_enable_completed', 'off');
    $global_not_completed_sub = get_option('wdm_custom_email_sub_completed', '');
    $global_not_completed_body = get_option('wdm_custom_email_body_completed', '');
    $global_not_completed_days = (int) get_option('rfs_not_completed_course_trigger_days', 0);

    //  $custom_email_enable = get_option('wdm_custom_email_enable', 'off');

    // $rfs_not_started_course_trigger_days = get_option('rfs_course_trigger_days', '') ?? 0;
    // $rfs_not_completed_course_trigger_days = get_option('rfs_not_completed_course_trigger_days', '') ?? 0;

    // $custom_email_enable = get_option('wdm_custom_email_enable', 'off');
    // $custom_email_sub = get_option('wdm_custom_email_sub', '') ?? '';
    // $custom_email_body = get_option('wdm_custom_email_body', '') ?? '';

    // // New values for "not completed"
    // $custom_email_enable_completed = get_option('wdm_custom_email_enable_completed', 'off');
    // $custom_email_sub_completed = get_option('wdm_custom_email_sub_completed', '') ?? '';
    // $custom_email_body_completed = get_option('wdm_custom_email_body_completed', '') ?? '';

    // from admin dashbaord ends 

    $group_settings = get_post_meta($group_id, '_ldgr_email_settings', true);
    $group_settings = is_array($group_settings) ? $group_settings : [];


    // Group-specific or fallback values
    $not_started_days = !empty($group_settings['course_not_started_reminder_days'])
        ? (int) $group_settings['course_not_started_reminder_days']
        : $global_not_started_days;
    // $not_started_days = 1;

    $not_completed_days = !empty($group_settings['course_not_completed_reminder_days'])
        ? (int) $group_settings['course_not_completed_reminder_days']
        : $global_not_completed_days;
    // $not_completed_days = 1;


    // $not_started_sub = 'not started subject';
    $not_started_sub = !empty($group_settings['course_not_started_email_sub'])
        ? $group_settings['course_not_started_email_sub']
        : $global_not_started_sub;

    // $not_started_body = 'not started body';
    $not_started_body = !empty($group_settings['course_not_started_email_body'])
        ? $group_settings['course_not_started_email_body']
        : $global_not_started_body;

    // $not_completed_sub = 'not completed subjects';
    $not_completed_sub = !empty($group_settings['course_not_completed_email_sub'])
        ? $group_settings['course_not_completed_email_sub']
        : $global_not_completed_sub;

    // $not_completed_body = 'not completed body';
    $not_completed_body = !empty($group_settings['course_not_completed_email_body'])
        ? $group_settings['course_not_completed_email_body']
        : $global_not_completed_body;




    if ($status == 'in_progress') {
        // New values for "not completed"
        // $custom_email_enable_completed = get_option('wdm_custom_email_enable_completed', 'off');

        // $custom_email_sub_completed = get_option('wdm_custom_email_sub_completed', '');
        // $custom_email_body_completed = get_option('wdm_custom_email_body_completed', '');
        if ($global_not_started_enabled) {
            $subject = $not_completed_sub;
            $body = $not_completed_body;
        }
    } else {
        // $custom_email_enable = get_option('wdm_custom_email_enable', 'off');
        // $custom_email_sub = get_option('wdm_custom_email_sub', '');
        // $custom_email_body = get_option('wdm_custom_email_body', '');

        if ($global_not_completed_enabled) {
            $subject = $not_started_sub;
            $body = $not_started_body;
        }
    }

    wp_send_json_success([
        'subject' => $subject,
        'body' => $body,
    ]);


    wp_die();
}

add_action('wp_ajax_rfs_send_individual_user_email_custom', 'rfs_send_individual_user_email_custom');
function rfs_send_individual_user_email_custom()
{
    if (!DOING_AJAX)
        return;

    $user_id = (int) sanitize_text_field($_POST['user_id']);
    $group_id = (int) sanitize_text_field($_POST['group_id']);
    $subject = sanitize_text_field($_POST['subject']);
    $body = $_POST['body'];

    $result = rfs_send_individual_user_email($user_id, $group_id, $subject, $body);
    wp_send_json_success([
        'result' => $result,
    ]);
    wp_die();
}

function rfs_send_individual_user_email($user_id, $group_id, $subject, $body)
{
    // Check if custom email is enabled

    // Get user data
    $user = get_userdata($user_id);
    if (!$user) {
        return false; // Invalid user
    }


    // Don't send if subject or body is empty
    if (empty($subject) || empty($body)) {
        return false;
    }

    // Clean up the body content from WordPress editor
    $body = wp_kses_post($body);
    $body = wpautop($body); // Convert line breaks to <p> tags


    $group = get_post($group_id);

    // Calculate days since enrollment
    // $days_since_enrollment = '';
    // if ($course_id) {
    //     $course_access_time = get_user_meta($user_id, 'course_' . $course_id . '_access_from', true);
    //     if ($course_access_time) {
    //         $days_since_enrollment = floor((time() - $course_access_time) / (24 * 60 * 60));
    //     }
    // }
    $courses = learndash_group_enrolled_courses($group_id);


    if (empty($courses)) {
        return false;
    }

    // $course = $courses[0]; // Get the first enrolled course for variable replacement
    $course = reset($courses); // Get the first enrolled course for variable replacement
    // get permalink of course
    $course_permalink = get_permalink($course);
    $course_title = get_the_title($course);

    // Get group thumbnail 

    $thumbnail_id = get_post_thumbnail_id($group_id);
    //$thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'full') : '';
    $thumbnail_url = get_group_logo_or_thumbnail($group_id);

    $replacements = [
        '{group_id}' => $group_id,
        '{group_title}' => $group->post_title ?? '',
        '{group_thumbnail}' => $thumbnail_url, // Add this
        '{user_email}' => $user->user_email ?? '',
        '{user_first_name}' => $user->first_name ?? '',
        '{user_last_name}' => $user->last_name ?? '',
        '{user_display_name}' => $user->display_name ?? '',
        '{course_title}' => $course_title ?? '',
        '{trigger_days}' => get_option('rfs_course_trigger_days', ''),
    ];

    // Replace variables in subject and body
    $subject = strtr($subject, $replacements);
    $body = strtr($body, $replacements);

    // Wrap body in HTML email template with group thumbnail
    $email_body = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
        </head>
        <body style="margin: 0; padding: 0; font-family: Arial, sans-serif;">
            <div style="max-width: 600px; margin: 0 auto; padding: 20px;">';
    // Add group thumbnail if it exists
    if ($thumbnail_url) {
        $email_body .= '
                <div style="text-align: center; margin-bottom: 20px;">
                    <img src="' . esc_url($thumbnail_url) . '" alt="' . esc_attr($group->post_title ?? '') . '" style="max-width: 100%; height: auto; max-height: 200px;" />
                </div>';
    }
    if (!empty($course_permalink)) {
        $email_body .= '
                                    <div style="text-align:center; margin-bottom:20px;">
                                        <a href="' . esc_url($course_permalink) . '" style="display:inline-block; background:#1e73be; color:#ffffff; padding:10px 16px; text-decoration:none; border-radius:4px; font-weight:600;">
                                            ' . esc_html($course_title) . '
                                        </a>
                                    </div>';
    }



    $email_body .= '
                <div style="background: #ffffff; padding: 20px;">
                    ' . $body . '
                </div>
            </div>
        </body>
        </html>';


    if ($thumbnail_url) {
        // Store the original filters before removing them
        $wp_mail_filters = $GLOBALS['wp_filter']['wp_mail'] ?? null;
        $wp_mail_content_type_filters = $GLOBALS['wp_filter']['wp_mail_content_type'] ?? null;

        // Remove email template filters temporarily so that site logo won't appear to the email by default
        remove_all_filters('wp_mail');
        remove_all_filters('wp_mail_content_type');
    }
    // Set email headers
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_option('blogname') . ' <' . get_option('admin_email') . '>'
    );
    // Send the email
    $sent = wp_mail($user->user_email, $subject, $email_body, $headers);

    if ($thumbnail_url) {
        // Restore the original filters after sending
        if ($wp_mail_filters !== null) {
            $GLOBALS['wp_filter']['wp_mail'] = $wp_mail_filters;
        }
        if ($wp_mail_content_type_filters !== null) {
            $GLOBALS['wp_filter']['wp_mail_content_type'] = $wp_mail_content_type_filters;
        }
    }

    // Log the email sending attempt
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log(sprintf(
            'RFS Course Trigger Email - User: %d, Group: %d, Sent: %s',
            $user_id,
            $group_id,
            $sent ? 'Yes' : 'No'
        ));
    }

    return $sent;
}


/**
 * function to  add content before add to cart button   
 */
function custom_content_before_add_to_cart()
{
    if (is_user_logged_in()) {
        return;
    }

    echo '<p class="custom-login-message">Already have a group? <a href="' . esc_url(wp_login_url(get_permalink())) . '">Login.</a></p>';
    // single_add_to_cart_button class of the add to cart button
?>
    <script>
        jQuery(document).ready(function($) {
            // Move the custom message above the add to cart button
            var $message = $('.custom-login-message');
            // var $addToCartButton = $('.single_add_to_cart_button');
            var $addToCartButton = $('.single_add_to_cart_button');
            if ($message.length && $addToCartButton.length) {
                $message.insertAfter($addToCartButton);
            }
        });
    </script>
<?php
}
add_action('woocommerce_before_add_to_cart_button', 'custom_content_before_add_to_cart');

add_action('wp_ajax_rfs_send_bulk_reminder_emails', 'rfs_send_bulk_reminder_emails');
function rfs_send_bulk_reminder_emails()
{
    // Sanitize and get input data
    $users_data = isset($_POST['users']) ? $_POST['users'] : [];
    $subject = sanitize_text_field($_POST['subject']);
    $body = wp_kses_post($_POST['body']);

    if (empty($users_data) || empty($subject) || empty($body)) {
        wp_send_json_error('Missing required fields.');
    }

    $sent_count = 0;
    $failed_users = [];

    foreach ($users_data as $user_data) {
        $user_id = isset($user_data['user_id']) ? intval($user_data['user_id']) : 0;
        $group_id = isset($user_data['group_id']) ? intval($user_data['group_id']) : 0;

        if (!$user_id || !$group_id) {
            $failed_users[] = $user_data;
            continue;
        }

        $user = get_userdata($user_id);
        $group = get_post($group_id);

        if (!$user || !$group) {
            $failed_users[] = $user_data;
            continue;
        }

        $courses = learndash_group_enrolled_courses($group_id);


        if (empty($courses)) {
            continue;
        }

        // $course = $courses[0]; // Get the first enrolled course for variable replacement
        $course = reset($courses); // Get the first enrolled course for variable replacement
        // get permalink of course
        $course_permalink = get_permalink($course);
        $course_title = get_the_title($course);

        $thumbnail_id = get_post_thumbnail_id($group_id);
        //$thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'full') : '';
        $thumbnail_url = get_group_logo_or_thumbnail($group_id);

        // Prepare replacements
        $replacements = [
            '{group_id}' => $group_id,
            '{group_title}' => $group->post_title ?? '',
            '{user_email}' => $user->user_email ?? '',
            '{user_first_name}' => $user->first_name ?? '',
            '{user_last_name}' => $user->last_name ?? '',
            '{user_display_name}' => $user->display_name ?? '',
            '{course_title}' => $course_title ?? '',
            '{trigger_days}' => get_option('rfs_course_trigger_days', ''),
        ];

        // Replace placeholders in subject and body
        $user_subject = strtr($subject, $replacements);
        $user_body = strtr($body, $replacements);

        $courses = learndash_group_enrolled_courses($group_id);

        if (empty($courses)) {
            return false;
        }
        $course = $courses[0]; // Get the first enrolled course for variable replacement
        // get permalink of course
        $course_permalink = get_permalink($course);

        $course_title = get_the_title($course);
        // Wrap body in HTML email template with group thumbnail
        $email_body = '
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <meta charset="UTF-8">
                    </head>
                    <body style="margin: 0; padding: 0; font-family: Arial, sans-serif;">
                        <div style="max-width: 600px; margin: 0 auto; padding: 20px;">';


        // Add group thumbnail if it exists
        if ($thumbnail_url) {
            $email_body .= '
                            <div style="text-align: center; margin-bottom: 20px;">
                                <img src="' . esc_url($thumbnail_url) . '" alt="' . esc_attr($group->post_title ?? '') . '" style="max-width: 100%; height: auto; max-height: 200px;" />
                            </div>';
        }
        if (!empty($course_permalink)) {
            $email_body .= '
                                    <div style="text-align:center; margin-bottom:20px;">
                                        <a href="' . esc_url($course_permalink) . '" style="display:inline-block; background:#1e73be; color:#ffffff; padding:10px 16px; text-decoration:none; border-radius:4px; font-weight:600;">
                                            ' . esc_html($course_title) . '
                                        </a>
                                    </div>';
        }

        $email_body .= '
                            <div style="background: #ffffff; padding: 20px;">
                                ' . wpautop($user_body) . '
                            </div>
                        </div>
                    </body>
                    </html>';


        if ($thumbnail_url) {
            // Store the original filters before removing them
            $wp_mail_filters = $GLOBALS['wp_filter']['wp_mail'] ?? null;
            $wp_mail_content_type_filters = $GLOBALS['wp_filter']['wp_mail_content_type'] ?? null;

            // Remove email template filters temporarily so that site logo won't appear to the email by default
            remove_all_filters('wp_mail');
            remove_all_filters('wp_mail_content_type');
        }
        // Set email headers
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_option('blogname') . ' <' . get_option('admin_email') . '>'
        );
        // Send the email

        $sent = wp_mail($user->user_email, $user_subject, $email_body, $headers);

        if ($thumbnail_url) {
            // Restore the original filters after sending
            if ($wp_mail_filters !== null) {
                $GLOBALS['wp_filter']['wp_mail'] = $wp_mail_filters;
            }
            if ($wp_mail_content_type_filters !== null) {
                $GLOBALS['wp_filter']['wp_mail_content_type'] = $wp_mail_content_type_filters;
            }
        }


        // // Email headers
        // $headers = [
        //     'Content-Type: text/html; charset=UTF-8',
        //     'From: ' . get_option('blogname') . ' <' . get_option('admin_email') . '>'
        // ];

        // // Send email
        // $sent = wp_mail($user->user_email, $user_subject, wpautop($user_body), $headers);

        if ($sent) {
            $sent_count++;
        } else {
            $failed_users[] = $user_data;
        }
    }

    // Return response
    wp_send_json_success([
        'sent_count' => $sent_count,
        'failed_users' => $failed_users,
    ]);
}





add_action('wp_ajax_ldgr_save_email_settings', 'ldgr_save_email_settings_callback');

function ldgr_save_email_settings_callback()
{
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ldgr_email_settings_nonce_action')) {
        wp_send_json_error('Invalid nonce');
    }

    $group_id = intval($_POST['group_id']);
    if (!$group_id) {
        wp_send_json_error('Missing group ID');
    }

    $save_type = sanitize_text_field($_POST['save_type'] ?? '');

    // Fetch existing saved settings
    $existing = get_post_meta($group_id, '_ldgr_email_settings', true);
    $existing = is_array($existing) ? $existing : [];


    if ($save_type === 'not_started') {
        $existing['course_not_started_email_sub'] = sanitize_text_field($_POST['course_not_started_email_sub'] ?? '');
        $existing['course_not_started_email_body'] = wp_kses_post($_POST['course_not_started_email_body'] ?? '');
        $existing['course_not_started_reminder_days'] = intval($_POST['course_not_started_reminder_days'] ?? 0);
        update_post_meta($group_id, '_ldgr_email_settings', $existing);
        wp_send_json_success('Not started reminder saved.');
    }

    if ($save_type === 'not_completed') {
        $existing['course_not_completed_email_sub'] = sanitize_text_field($_POST['course_not_completed_email_sub'] ?? '');
        $existing['course_not_completed_email_body'] = wp_kses_post($_POST['course_not_completed_email_body'] ?? '');
        $existing['course_not_completed_reminder_days'] = intval($_POST['course_not_completed_reminder_days'] ?? 0);
        update_post_meta($group_id, '_ldgr_email_settings', $existing);
        wp_send_json_success('Not completed reminder saved.');
    }

    if ($save_type === 'custom_enrolment') {
        $content = wp_kses_post($_POST['enrolled_user_custom_email_template'] ?? '');
        $user_id = get_current_user_id();
        update_post_meta($group_id, 'group_email_content_' . $user_id, $content);
        wp_send_json_success('Custom enrolment email saved.');
    }

    wp_send_json_error('Invalid save type');

    // $fields = [
    //     'course_not_started_email_sub',
    //     'course_not_started_email_body',
    //     'course_not_completed_email_sub',
    //     'course_not_completed_email_body',
    //     'course_not_started_reminder_days',
    //     // 'course_not_started_second_reminder',
    //     'course_not_completed_reminder_days',
    //     // 'course_not_completed_second_reminder'
    // ];
    // $data = [];
    // foreach ($fields as $field) {
    //     $data[$field] = sanitize_text_field($_POST[$field] ?? '');
    // }
    // // wp_die();

    // //  Option 1: Save in group meta (recommended for LD groups)
    // update_post_meta($group_id, '_ldgr_email_settings', $data);

    // //  Option 2: Save per admin user instead (if per user settings needed)
    // // $current_user_id = get_current_user_id();
    // // update_user_meta($current_user_id, '_ldgr_email_settings_' . $group_id, $data);

    // // saving cutsom email content for enrolled users
    // $content = $_POST['enrolled_user_custom_email_template']; //$_POST['content'];

    // $user_id = get_current_user_id();
    // // add user_id ot the meta key
    // $meta_key = 'group_email_content_' . $user_id;
    // update_post_meta($group_id, $meta_key, $content);


    // wp_send_json_success("Email settings saved successfully.");
}


// lesson order 
add_filter('learndash_get_lesson_list_args', function ($args, $id, $course_id) {

    // Only modify if you're targeting specific courses (optional)
    // if ($course_id != 123) return $args;

    $args['orderby'] = 'menu_order';
    $args['order'] = 'ASC';

    return $args;
}, 10, 3);


/**
 * Cron function for sending email to the users who have not completed or started the course
 */


add_action('rfs_daily_email_reminder_check', 'ldgr_send_course_reminders_callback');
function ldgr_send_course_reminders_callback()
{

    // --- Global fallback options ---
    $global_not_started_enabled = get_option('wdm_custom_email_enable', 'off');
    $global_not_started_sub = get_option('wdm_custom_email_sub', '');

    $global_not_started_body = get_option('wdm_custom_email_body', '');
    $global_not_started_days = (int) get_option('rfs_course_trigger_days', 0);

    $global_not_completed_enabled = get_option('wdm_custom_email_enable_completed', 'off');
    $global_not_completed_sub = get_option('wdm_custom_email_sub_completed', '');
    $global_not_completed_body = get_option('wdm_custom_email_body_completed', '');
    $global_not_completed_days = (int) get_option('rfs_not_completed_course_trigger_days', 0);

    //  $custom_email_enable = get_option('wdm_custom_email_enable', 'off');

    // --- Get all groups ---
    $groups = get_posts([
        'post_type' => 'groups',
        'post_status' => 'publish',
        'numberposts' => -1,
    ]);



    foreach ($groups as $group) {
        $group_id = $group->ID;

        // Try to get per-group email settings
        $group_settings = get_post_meta($group_id, '_ldgr_email_settings', true);
        $group_settings = is_array($group_settings) ? $group_settings : [];


        // Group-specific or fallback values
        $not_started_days = !empty($group_settings['course_not_started_reminder_days'])
            ? (int) $group_settings['course_not_started_reminder_days']
            : $global_not_started_days;
        // $not_started_days = 1;

        $not_completed_days = !empty($group_settings['course_not_completed_reminder_days'])
            ? (int) $group_settings['course_not_completed_reminder_days']
            : $global_not_completed_days;
        // $not_completed_days = 1;



        // $not_started_sub = 'not started subject';
        $not_started_sub = !empty($group_settings['course_not_started_email_sub'])
            ? $group_settings['course_not_started_email_sub']
            : $global_not_started_sub;

        // $not_started_body = 'not started body';
        $not_started_body = !empty($group_settings['course_not_started_email_body'])
            ? $group_settings['course_not_started_email_body']
            : $global_not_started_body;

        // $not_completed_sub = 'not completed subjects';
        $not_completed_sub = !empty($group_settings['course_not_completed_email_sub'])
            ? $group_settings['course_not_completed_email_sub']
            : $global_not_completed_sub;

        // $not_completed_body = 'not completed body';
        $not_completed_body = !empty($group_settings['course_not_completed_email_body'])
            ? $group_settings['course_not_completed_email_body']
            : $global_not_completed_body;

        if (!$not_started_days && !$not_completed_days)
            continue;

        //  Fetch group users
        $user_ids = learndash_get_groups_user_ids($group_id);

        // die();

        if (empty($user_ids))
            continue;  // this will skip the loop if there are no users in the group

        //  Fetch group courses
        $courses = learndash_group_enrolled_courses($group_id);


        if (empty($courses))
            continue;  // this willl skip the loop if there are no courses in the group

        foreach ($user_ids as $user_id) {
            foreach ($courses as $course_id) {
                $course_progress = learndash_user_get_course_progress($user_id, $course_id);
                $status = $course_progress['status']; // 'not_started', 'in_progress', 'completed'

                // Skip if completed
                if ($status === 'completed') {
                    continue;
                }
                // // this need to be removed 
                // update_user_meta($user_id, "_last_not_started_{$group_id}_{$course_id}", '');
                // update_user_meta($user_id, "_last_not_completed_{$group_id}_{$course_id}", '');


                // Get last email sent date from user meta
                $last_not_started_sent = get_user_meta($user_id, "_last_not_started_{$group_id}_{$course_id}", true);
                $last_not_completed_sent = get_user_meta($user_id, "_last_not_completed_{$group_id}_{$course_id}", true);



                $today = date('Y-m-d');

                // --- Not Started Reminder ---
                if ($status === 'not_started' && $not_started_days > 0) {
                    // if admin has disabled email return
                    if ($global_not_started_enabled !== 'on') {
                        return false; // Email not enabled
                    }

                    $should_send = false;

                    if (empty($last_not_started_sent)) {
                        // Never sent before, send now
                        $should_send = true;
                    } else {
                        // Calculate days since last email
                        $last_sent_date = new DateTime($last_not_started_sent);
                        $current_date = new DateTime($today);
                        $days_diff = $current_date->diff($last_sent_date)->days;

                        // Send if X days have passed
                        if ($days_diff >= $not_started_days) {
                            $should_send = true;
                        }
                    }

                    if ($should_send) {
                        // echo "Sending NOT STARTED email to User $user_id for Course $course_id\n";
                        ldgr_send_custom_email($user_id, $group_id, $not_started_sub, $not_started_body, $course_id,);

                        // Save today's date
                        update_user_meta($user_id, "_last_not_started_{$group_id}_{$course_id}", $today);
                    }
                }

                // ---  Not Completed Reminder (In Progress) ---
                if ($status === 'in_progress' && $not_completed_days > 0) {

                    // if admin has disabled email return
                    if ($global_not_completed_enabled !== 'on') {
                        return false; // Email not enabled
                    }
                    $should_send = false;

                    if (empty($last_not_completed_sent)) {
                        // Never sent before, send now
                        $should_send = true;
                    } else {
                        // Calculate days since last email
                        $last_sent_date = new DateTime($last_not_completed_sent);
                        $current_date = new DateTime($today);
                        $days_diff = $current_date->diff($last_sent_date)->days;

                        // Send if X days have passed
                        if ($days_diff >= $not_completed_days) {
                            $should_send = true;
                        }
                    }

                    if ($should_send) {
                        // echo " Sending NOT COMPLETED email to User $user_id for Course $course_id\n";
                        // ldgr_send_custom_email($user_id, $not_completed_sub, $not_completed_body, $group_id, $course_id, 'not_completed');
                        ldgr_send_custom_email($user_id, $group_id, $not_completed_sub, $not_completed_body, $course_id);
                        // Save today's date
                        update_user_meta($user_id, "_last_not_completed_{$group_id}_{$course_id}", $today);
                    }
                }
            }
        }
    }
}

/**
 * Email template
 */
function ldgr_send_custom_email($user_id, $group_id, $subject, $body, $course_id)
{

    // Get user data
    $user = get_userdata($user_id);
    if (!$user) {
        return false; // Invalid user
    }

    // Get email settings
    // $subject = get_option('wdm_custom_email_sub', '');
    // $body = get_option('wdm_custom_email_body', '');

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
    // $days_since_enrollment = '';
    // if ($course_id) {
    //     $course_access_time = get_user_meta($user_id, 'course_' . $course_id . '_access_from', true);
    //     if ($course_access_time) {
    //         $days_since_enrollment = floor((time() - $course_access_time) / (24 * 60 * 60));
    //     }
    // }
    $thumbnail_id = get_post_thumbnail_id($group_id);
    //$thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'full') : '';
    $thumbnail_url = get_group_logo_or_thumbnail($group_id);


    $replacements = [
        '{group_id}' => $group_id,
        '{group_title}' => $group->post_title ?? '',
        '{user_email}' => $user->user_email ?? '',
        '{user_first_name}' => $user->first_name ?? '',
        '{user_last_name}' => $user->last_name ?? '',
        '{user_display_name}' => $user->display_name ?? '',
        '{course_title}' => $course->post_title ?? '',
        '{course_url}' => $course_id ? get_permalink($course_id) : '',
        // '{days_since_enrollment}' => $days_since_enrollment,
        // '{trigger_type}' => $trigger_type,
        '{trigger_days}' => get_option('rfs_course_trigger_days', ''),
    ];

    // Replace variables in subject and body
    $subject = strtr($subject, $replacements);
    $body = strtr($body, $replacements);

    // // Set email headers
    // $headers = array(
    //     'Content-Type: text/html; charset=UTF-8',
    //     'From: ' . get_option('blogname') . ' <' . get_option('admin_email') . '>'
    // );

    // // Send the email
    // $sent = wp_mail($user->user_email, $subject, $body, $headers);


    // Wrap body in HTML email template with group thumbnail
    $email_body = '
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <meta charset="UTF-8">
                    </head>
                    <body style="margin: 0; padding: 0; font-family: Arial, sans-serif;">
                        <div style="max-width: 600px; margin: 0 auto; padding: 20px;">';
    if (!empty($course_id) && $course) {
        $course_url = get_permalink($course_id);
        if ($course_url) {
            $email_body .= '
                                    <div style="text-align:center; margin-bottom:20px;">
                                        <a href="' . esc_url($course_url) . '" style="display:inline-block; background:#1e73be; color:#ffffff; padding:10px 16px; text-decoration:none; border-radius:4px; font-weight:600;">
                                            ' . esc_html($course->post_title) . '
                                        </a>
                                    </div>';
        }
    }

    // Add group thumbnail if it exists
    if ($thumbnail_url) {
        $email_body .= '
                            <div style="text-align: center; margin-bottom: 20px;">
                                <img src="' . esc_url($thumbnail_url) . '" alt="' . esc_attr($group->post_title ?? '') . '" style="max-width: 100%; height: auto; max-height: 200px;" />
                            </div>';
    }

    $email_body .= '
                            <div style="background: #ffffff; padding: 20px;">
                                ' . $body . '
                            </div>
                        </div>
                    </body>
                    </html>';


    if ($thumbnail_url) {
        // Store the original filters before removing them
        $wp_mail_filters = $GLOBALS['wp_filter']['wp_mail'] ?? null;
        $wp_mail_content_type_filters = $GLOBALS['wp_filter']['wp_mail_content_type'] ?? null;

        // Remove email template filters temporarily so that site logo won't appear to the email by default
        remove_all_filters('wp_mail');
        remove_all_filters('wp_mail_content_type');
    }
    // Set email headers
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_option('blogname') . ' <' . get_option('admin_email') . '>'
    );
    // Send the email

    $sent = wp_mail($user->user_email, $subject, $email_body, $headers);

    if ($thumbnail_url) {
        // Restore the original filters after sending
        if ($wp_mail_filters !== null) {
            $GLOBALS['wp_filter']['wp_mail'] = $wp_mail_filters;
        }
        if ($wp_mail_content_type_filters !== null) {
            $GLOBALS['wp_filter']['wp_mail_content_type'] = $wp_mail_content_type_filters;
        }
    }




    // Log the email sending attempt
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log(sprintf(
            'RFS Course Trigger Email - Type: %s, User: %d, Course: %d, Group: %d, Sent: %s',
            // $trigger_type,
            $user_id,
            $course_id,
            $group_id,
            $sent ? 'Yes' : 'No'
        ));
    }

    return $sent;
}


/**
 * Allow group leaders to see all their groups in the "Add to existing group" dropdown,
 * even if the purchased course isn't already assigned to that group.
 */
// add_filter('ulgm_group_license_groups_for_user', function ($groups, $user_id, $product_id) {
//     // Get all groups where the user is a group leader
//     $user_groups = learndash_get_administrators_group_ids($user_id);
//     if (! empty($user_groups)) {
//         foreach ($user_groups as $group_id) {
//             $groups[$group_id] = get_the_title($group_id);
//         }
//     }
//     return $groups;
// }, 10, 3);



// add_action('woocommerce_order_status_processing', 'ldgr_add_course_to_any_groups', 999, 1);
// add_action('woocommerce_order_status_completed', 'ldgr_add_course_to_any_groups', 999, 1);

function ldgr_add_course_to_any_groups($order_id)
{

    $already_processed = get_post_meta($order_id, '_ldgr_custom_courses_enrolled', true);
    if ($already_processed) {
        error_log('LDGR: Order #' . $order_id . ' already processed, skipping...');
        return;
    }

    error_log('LDGR: Processing order #' . $order_id . ' for the first time');

    $order = wc_get_order($order_id);

    if (!$order) {
        return;
    }

    // Log to debug.log
    error_log('=== LDGR Order Debug: Order #' . $order_id . ' ===');
    error_log('Order Status: ' . $order->get_status());
    // Get order items
    foreach ($order->get_items() as $item_id => $item) {
        $product_id = $item->get_product_id();
        error_log('Product ID: ' . $product_id);
        error_log('inside===');


        // Check if this was a dynamic group purchase
        $ldgr_dynamic_option = wc_get_order_item_meta($item_id, '_ldgr_dynamic_option', true);
        $ldgr_dynamic_value = wc_get_order_item_meta($item_id, '_ldgr_dynamic_value', true);
        error_log('Dynamic Option: ' . $ldgr_dynamic_option);
        error_log('Dynamic Value (Group ID): ' . $ldgr_dynamic_value);

        // If "add courses" or "increase seats" option was selected
        if (($ldgr_dynamic_option === 'add_courses' || $ldgr_dynamic_option === 'increase_seats') && !empty($ldgr_dynamic_value)) {
            $group_id = intval($ldgr_dynamic_value);
            $quantity = $item->get_quantity();

            error_log('Group ID: ' . $group_id);
            error_log('Quantity: ' . $quantity);

            // Get courses associated with this product
            $product_courses = get_post_meta($product_id, '_related_course', true);

            error_log('Product Courses Raw: ' . print_r($product_courses, true));
            if (empty($product_courses)) {
                continue;
            }

            if (!is_array($product_courses)) {
                $product_courses = array($product_courses);
            }

            // Get all current group members
            $group_users = learndash_get_groups_user_ids($group_id);

            error_log('Group Members: ' . print_r($group_users, true));

            // Add courses to the group
            foreach ($product_courses as $course_id) {
                // Check if course is already associated with group
                $group_courses = learndash_group_enrolled_courses($group_id);

                if (!in_array($course_id, $group_courses)) {

                    error_log('Adding Course ID ' . $course_id . ' to Group ID ' . $group_id);
                    // Add course to group


                    // Method 1: Use LearnDash function
                    ld_update_group_access($group_id, $course_id, false);

                    // Method 2: Also update using post meta (backup method)
                    $existing_courses = get_post_meta($group_id, 'learndash_group_enrolled_' . $group_id, true);
                    if (!is_array($existing_courses)) {
                        $existing_courses = array();
                    }
                    if (!in_array($course_id, $existing_courses)) {
                        $existing_courses[] = $course_id;
                        update_post_meta($group_id, 'learndash_group_enrolled_' . $group_id, $existing_courses);
                    }

                    // Method 3: Update course's group association
                    $course_groups = learndash_get_course_groups($course_id);
                    if (!in_array($group_id, $course_groups)) {
                        $course_groups[] = $group_id;
                        learndash_set_course_groups($course_id, $course_groups);
                    }

                    error_log('LDGR: Course #' . $course_id . ' added to group #' . $group_id . ' successfully');






                    // Enroll all existing group members in the new course
                    if (!empty($group_users)) {
                        foreach ($group_users as $user_id) {
                            error_log('Enrolling User ID ' . $user_id . ' in Course ID ' . $course_id);
                            ld_update_course_access($user_id, $course_id);
                        }
                    }
                }
            }

            //     // Update seat count for the group
            //     $current_limit = get_post_meta($group_id, 'wdm_group_total_users_limit_' . $group_id, true);
            //     $current_limit = intval($current_limit);
            //     $new_limit = $current_limit + $quantity;

            //     update_post_meta($group_id, 'wdm_group_total_users_limit_' . $group_id, $new_limit);

            //     // Update seats purchased meta
            //     $seats_purchased = get_post_meta($group_id, 'wdm_group_users_limit_' . $group_id, true);
            //     $seats_purchased = intval($seats_purchased);
            //     $new_seats_purchased = $seats_purchased + $quantity;

            //     update_post_meta($group_id, 'wdm_group_users_limit_' . $group_id, $new_seats_purchased);
        }
    }
    update_post_meta($order_id, '_ldgr_custom_courses_enrolled', true);
    // error_log('Updated Group ID ' . $group_id . ' seat limit to ' . $new_limit);
}


/**
 * Save the dynamic group selection to order meta during checkout
 */
// add_action('woocommerce_checkout_create_order_line_item', 'ldgr_custom_save_dynamic_selection', 10, 4);

function ldgr_custom_save_dynamic_selection($item, $cart_item_key, $values, $order)
{
    if (isset($values['ldgr_dynamic_option'])) {
        $item->add_meta_data('_ldgr_dynamic_option', $values['ldgr_dynamic_option'], true);
    }

    if (isset($values['ldgr_dynamic_value'])) {
        $item->add_meta_data('_ldgr_dynamic_value', $values['ldgr_dynamic_value'], true);
    }
}



add_filter('ldgr_group_email_message', function ($message, $extra_data) {
    // $log_file = get_stylesheet_directory() . '/wp-mail-error.log';
    // file_put_contents($log_file, $message, FILE_APPEND);
    if (!empty($extra_data['group_id'])) {
        $group_id = $extra_data['group_id'];



        // Replace the placeholder with the actual group ID
        $message = str_replace('{group_id}', $group_id, $message);

        // Get group thumbnail
        // $thumbnail_id = get_post_thumbnail_id($group_id);
        //$thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'full') : '';
        $thumbnail_url = get_group_logo_or_thumbnail($group_id);

        if ($thumbnail_url) {
            // Group thumbnail HTML with proper styling
            $new_logo_html = '<div style="text-align:center; margin-bottom:20px; font-family:Arial; font-weight:500;">
                                <img src="' . esc_url($thumbnail_url) . '" alt="Group Logo" style="border:none; display:inline; font-size:14px; line-height:100%; outline:none; text-decoration:none; text-transform:capitalize; max-width:200px; height:auto; font-family:Arial; font-weight:500;">
                              </div>';

            // Remove ALL existing images (both logos)
            $message = preg_replace('/<div[^>]*style="[^"]*text-align:center[^"]*"[^>]*>.*?<img[^>]+>.*?<\/div>/is', '', $message);

            // Add the group logo at the beginning
            $message = $new_logo_html . $message;
        } else {
            $img = mailtpl_get_options('header_logo', '');

            $new_logo_html = '<div style="text-align:center; margin-bottom:20px; font-family:Arial; font-weight:500;">
                                <img src="' . esc_url($img) . '" alt="Group Logo" style="border:none; display:inline; font-size:14px; line-height:100%; outline:none; text-decoration:none; text-transform:capitalize; max-width:200px; height:auto; font-family:Arial; font-weight:500;">
                                </div>';

            $message = $new_logo_html . $message;
        }
    } else {
        $img = mailtpl_get_options('header_logo', '');

        $new_logo_html = '<div style="text-align:center; margin-bottom:20px; font-family:Arial; font-weight:500;">
                                <img src="' . esc_url($img) . '" alt="Group Logo" style="border:none; display:inline; font-size:14px; line-height:100%; outline:none; text-decoration:none; text-transform:capitalize; max-width:200px; height:auto; font-family:Arial; font-weight:500;">
                              </div>';
        $message = $new_logo_html . $message;
    }

    return $message;
}, 9999999999, 2);

// woocommerce_thankyou page hook 
// 

/**
 * Function for fixing the order total for Sprout Invoices
 */

add_action('woocommerce_thankyou', 'rfs_sprout_invoice', 99999, 1);

function rfs_sprout_invoice($order_id)
{
    // Get the WooCommerce order
    $order = wc_get_order($order_id);
    if (!$order) {
        return;
    }

    // Check if the payment method is Sprout Invoices
    if ($order->get_payment_method() !== 'sprout_invoices') {
        return;
    }

    // Get WooCommerce order totals
    $order_total = $order->get_subtotal(); // Total after discounts

    // Get Sprout Invoices data (assuming Sprout Invoices has a way to retrieve the invoice)
    // Note: Sprout Invoices stores invoices as custom post types (si_invoice)
    $invoices = get_posts([
        'post_type' => 'sa_invoice',
        'meta_query' => [
            [
                'key' => '_si_woocommerce_order',
                'value' => $order_id,
                'compare' => '='
            ]
        ]
    ]);

    if (empty($invoices)) {
        return; // No Sprout Invoice found for this order
    }

    $invoice = $invoices[0];
    $invoice_id = $invoice->ID;

    // Get Sprout Invoice total (stored as meta, adjust key as per Sprout Invoices documentation)
    $sprout_total = get_post_meta($invoice_id, '_total', true);

    // Compare totals
    if ($sprout_total != $order_total || $order_total < $sprout_total) {

        $discount_amount = $order_total - $sprout_total;
        $formated_discount_amount = si_get_number_format($discount_amount);
        $discount_percent = ($discount_amount / $order_total) * 100;
        $formated_discount_percent = si_get_number_format($discount_percent);
        // $order_discount_percent = $order->get_discount_percent();


        // Calculate the correct total (subtract discount from Sprout total)
        $new_total = $order_total;


        // Update Sprout Invoice total
        // update_post_meta($invoice_id, '_total', $new_total);
        update_post_meta($invoice_id, '_doc_discount', $formated_discount_percent);

        // Optionally, add discount as a line item in Sprout Invoice
        // $line_items = get_post_meta($invoice_id, '_line_items', true);
        // if (!is_array($line_items)) {
        //     $line_items = [];
        // }

        // // Update line items$updated_line_items = $line_items;
        // $updated_line_items[0]['total'] = $order_total;

        // // Ensure total doesn't go negative
        // if ($updated_line_items[0]['total'] < 0) {
        //     $updated_line_items[0]['total'] = 0;
        //     error_log('Sprout Invoice: Adjusted line item total to 0 to prevent negative value for invoice ID ' . $invoice_id);
        // }

        // // Update line items
        // update_post_meta($invoice_id, '_doc_line_items', $updated_line_items);
        // update_post_meta($invoice_id, '_line_items', $line_items);

        // Optionally, trigger Sprout Invoices to recalculate totals
        do_action('si_recalculate_totals', $invoice_id);
    }

    // Optionally, update order status to processing if needed
    // if ($order->has_status('wc-sprout-invoice')) {
    //     $order->update_status('wc-processing');
    //     $order->save();
    // }
}


// Fix LearnDash WooCommerce null array error in auto_complete_transaction
// add_filter('learndash_woocommerce_auto_complete_order', function ($enable, $order_id) {
//     if (!$enable || !$order_id) {
//         return $enable;
//     }

//     $order = wc_get_order($order_id);
//     if (!$order) {
//         return $enable;
//     }
//     // var_dump($order_id);

//     // Pre-validate all items to prevent null errors
//     foreach ($order->get_items() as $item) {
//         $product_id = $item->get_variation_id() > 0 ? $item->get_variation_id() : $item->get_product_id();

//         // var_dump($product_id);
//         if (!$product_id) {
//             continue;
//         }

//         // Ensure meta exists and is properly formatted
//         $courses = get_post_meta($product_id, '_related_course', true);
//         $groups = get_post_meta($product_id, '_related_group', true);
//         // var_dump($courses);
//         // var_dump($groups);
//         var_dump('here');

//         // // Fix null or invalid data
//         // if (!is_array($courses)) {
//         //     if (empty($courses)) {
//         //         update_post_meta($product_id, '_related_course', array());
//         //     } else {
//         //         update_post_meta($product_id, '_related_course', array($courses));
//         //     }
//         // }

//         // if (!is_array($groups)) {
//         //     if (empty($groups)) {
//         //         update_post_meta($product_id, '_related_group', array());
//         //     } else {
//         //         update_post_meta($product_id, '_related_group', array($groups));
//         //     }
//         // }
//     }

//     return $enable;
// }, 5, 2); // Priority 5 to run before the main function

// Add to theme's functions.php temporarily
// add_action('woocommerce_checkout_process', function () {
//     wc_get_logger()->debug('Checkout process started', array('source' => 'checkout-debug'));
// });

// add_action('woocommerce_after_checkout_validation', function ($data, $errors) {
//     wc_get_logger()->error(
//         'Checkout errors: ' . print_r($errors->get_error_messages(), true),
//         array('source' => 'checkout-debug')
//     );
// }, 10, 2);


// add_filter('woocommerce_checkout_posted_data', function ($data) {
//     error_log('Checkout Data: ' . print_r($data, true));
//     return $data;
// });

// add_action('woocommerce_after_checkout_validation', function ($data, $errors) {
//     if ($errors->has_errors()) {
//         error_log('Checkout Errors: ' . print_r($errors->get_error_messages(), true));
//     }
// }, 10, 2);

//

/**
 * Overriding plugin js so that enrolled user button doesn't clicked twice
 */


function rfs_custom_content_after_add_to_cart()
{

    // Echo content.
    echo '<div class="flexible_payment" style="margin-top:10px;"><strong> Flexible payment. </strong> </br>
    <span>Choose to pay now or request a pro-forma invoice at checkout.</span>
    </div>';
?>
    <script>
        jQuery(document).ready(function($) {
            // Move the custom message above the add to cart button
            var $message = $('.custom-login-message');
            var flexible_payment = $('.flexible_payment');
            var $addToCartButton = $('.single_add_to_cart_button');
            if ($message.length && $addToCartButton.length) {
                flexible_payment.insertAfter($message);
            } else {
                flexible_payment.insertAfter($addToCartButton);
            }
            // var $addToCartButton = $('.single_add_to_cart_button');
        });
    </script>
<?php
}
add_action('woocommerce_before_add_to_cart_button', 'rfs_custom_content_after_add_to_cart');


// Add this to functions.php or a custom plugin
add_action('init', function () {
    if (isset($_POST['ld_learner_profile_update']) && wp_verify_nonce($_POST['ld_profile_nonce'], 'ld_update_profile')) {
        $user_id = get_current_user_id();
        // Update first & last name
        // update_user_meta($user_id, 'first_name', sanitize_text_field($_POST['first_name']));
        // update_user_meta($user_id, 'last_name', sanitize_text_field($_POST['last_name']));
        // wp_update_user(array('ID' => $user_id, 'first_name' => $_POST['first_name'], 'last_name' => $_POST['last_name']));

        // Update avatar (using Simple Local Avatars or default WP)
        if (!empty($_FILES['profile_photo']['name'])) {
            if (!function_exists('media_handle_upload')) {
                require_once(ABSPATH . 'wp-admin/includes/file.php');
                require_once(ABSPATH . 'wp-admin/includes/media.php');
                require_once(ABSPATH . 'wp-admin/includes/image.php');
            }

            $attachment_id = media_handle_upload('profile_photo', 0);

            // die(var_dump($attachment_id));
            if (is_wp_error($attachment_id)) {
                $error = 'Photo upload failed: ' . $attachment_id->get_error_message();
            } else {
                // Get image URL
                $image_url = wp_get_attachment_url($attachment_id);
                // Save to user meta
                update_user_meta($user_id, 'profile_picture', $image_url);
                // This is the KEY: Store the attachment ID in user meta so get_avatar() recognizes it
                // update_user_meta($user_id, 'wp_user_avatar', $attachment_id);

                // // Optional: Also remove Gravatar fallback (force local avatar)
                // update_user_meta($user_id, 'learndash_avatar_type', 'local'); // if using LearnDash

                // // Delete old avatar if exists (optional cleanup)
                // $old_avatar = get_user_meta($user_id, 'wp_user_avatar', true);
                // if ($old_avatar && $old_avatar != $attachment_id) {
                //     wp_delete_attachment($old_avatar, true);
                // }
            }
        }

        // Update password if provided
        if (!empty($_POST['new_password']) || !empty($_POST['confirm_password'])) {
            if ($_POST['new_password'] !== $_POST['confirm_password']) {
                $error = 'Passwords do not match.';
            } elseif (strlen($_POST['new_password']) < 6) {
                $error = 'Password must be at least 6 characters.';
            } else {
                wp_set_password($_POST['new_password'], $user_id);
                $success .= 'Password changed successfully. ';
            }
        }


        if (empty($error)) {
            $success .= 'Profile updated successfully!';
            $redirect_url = add_query_arg(array(
                'success' => urlencode($success),
                'error' => ''
            ));
            // $user = get_userdata($user_id); // Refresh user data
        } else {
            $redirect_url = add_query_arg(array(
                'success' => '',
                'error' => urlencode($error)
            ));
        }

        // safe redirect with parameters

        wp_safe_redirect($redirect_url);
        exit;
    }
});

add_shortcode('learner_edit_profile', 'ld_group_learner_edit_profile_form');
function ld_group_learner_edit_profile_form()
{
    // var_dump($_GET['error']);

    if (!is_user_logged_in()) {
        return '<p>You must be logged in to edit your profile.</p>';
    }

    $user = wp_get_current_user();
    $user_id = $user->ID;

    // Check if user is enrolled via a LearnDash group
    $groups = learndash_get_users_group_ids($user_id);


    // $groups = learndash_get_administrators_group_ids($user_id);
    /*   if (empty($groups)) {
        return '<p>You are not enrolled in any group.</p>';
    } */

    $success = isset($_REQUEST['success']) ? sanitize_text_field(wp_unslash($_REQUEST['success'])) : '';
    $error = isset($_REQUEST['error']) ? sanitize_text_field(wp_unslash($_REQUEST['error'])) : '';
    // var_dump($error);
    // Handle form submission


    // Get organization data from the first group (group leader sets this via custom fields or group meta)
    $group_id = reset($groups);
    $group = get_post($group_id);
    $org_name = $group->post_title;
    $org_logo_url = get_the_post_thumbnail_url($group_id);

    if (empty($org_logo_url)) {
        $plugin_asset_path = WP_PLUGIN_DIR . '/ld-group-registration/assets/images/no_image.png';

        if (file_exists($plugin_asset_path)) {
            // Use plugin asset if plugin is present
            $org_logo_url = plugins_url('ld-group-registration/assets/images/no_image.png');
        } elseif (file_exists(get_stylesheet_directory() . '/images/no_image.png')) {
            // Fallback to child-theme image
            $org_logo_url = get_stylesheet_directory_uri() . '/images/no_image.png';
        } elseif (file_exists(get_template_directory() . '/images/no_image.png')) {
            // Fallback to parent theme image
            $org_logo_url = get_template_directory_uri() . '/images/no_image.png';
        } else {
            // Final generic WP fallback
            $org_logo_url = includes_url('images/media/default.png');
        }
    }
    ob_start();
    $custom_avatar = get_user_meta($user_id, 'profile_picture', true);
?>


    <div class="ld-learner-profile-form">
        <h2>Edit Your Profile</h2>

        <!-- add back button -->
        <div class="ldgr-btn">
            <a href="#" class="button back-button" onclick="event.preventDefault(); history.back();"><i
                    class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <noscript>
            <div class="ldgr-btn">
                <a href="<?php echo esc_url(wp_get_referer() ? wp_get_referer() : home_url()); ?>" class="button"><i
                        class="fa-solid fa-arrow-left"></i> Back</a>
            </div>
        </noscript>
        <script>
            // Optional: keyboard shortcut (Escape) to go back
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    if (window.history.length > 1) {
                        window.history.back();
                    } else {
                        window.location.href = '<?php echo esc_js(home_url()); ?>';
                    }
                }
            });
        </script>
        <?php if ($success)
            echo '<div class="success">' . esc_html($success) . '</div>'; ?>
        <?php if ($error)
            echo '<div class="error">' . esc_html($error) . '</div>'; ?>
        <form method="post" enctype="multipart/form-data">

            <!-- Profile Photo -->
            <div class="form-row">
                <label>Profile Photo</label>
                <div class="rfs-upload-section">
                    <div class="avatar-preview">
                        <?php echo get_avatar($user_id, 120); ?>
                        <!-- <p><strong>Current Photo</strong></p> -->
                    </div>
                    <div class="rfs-upload-area">
                        <input type="file" name="profile_photo" id="profile_photo" accept="image/jpeg,image/png,image/gif">

                        <div class="upload-preview" id="uploadPreview" style="display:none; margin-top:15px;">
                            <p><strong>New Photo Preview:</strong></p>
                            <img src="" alt="Preview" id="previewImg"
                                style="width:120px; height:120px; object-fit:cover; border-radius:50%; border:3px solid #2271b1;">
                        </div>

                        <div class="help-text">JPG, PNG, GIF • Max 2MB recommended</div>
                    </div>

                </div>
            </div>

            <!-- First Name -->
            <div class="form-row">
                <label for="first_name">First Name</label>
                <input type="text" name="first_name" value="<?php echo esc_attr($user->first_name); ?>" required readonly>
            </div>

            <!-- Last Name -->
            <div class="form-row">
                <label for="last_name">Last Name</label>
                <input type="text" name="last_name" value="<?php echo esc_attr($user->last_name); ?>" required readonly>
            </div>

            <!-- Password -->
            <div class="form-row">
                <label for="new_password">New Password</label>
                <div class="password-wrapper">
                    <input type="password" name="new_password" id="new_password" placeholder="Leave blank to keep current">
                    <span class="toggle-password" onclick="togglePass('new_password')"><i
                            class="fa-solid fa-eye-slash"></i></span>
                </div>
            </div>

            <div class="form-row">
                <label for="confirm_password">Confirm Password</label>
                <div class="password-wrapper">
                    <input type="password" name="confirm_password" id="confirm_password">
                    <span class="toggle-password" onclick="togglePass('confirm_password')"><i
                            class="fa-solid fa-eye-slash"></i></span>
                </div>
            </div>

            <!-- Organization Name (Read-only) -->
            <div class="form-row">
                <label>Organization Name</label>
                <input type="text" value="<?php echo esc_attr($org_name); ?>" readonly class="readonly-field">
                <!-- <small>Set by your group leader</small> -->
            </div>

            <!-- Organization Logo (Read-only) -->
            <div class="form-row">
                <label>Organization Logo</label>
                <div>
                    <?php if ($org_logo_url): ?>
                        <img src="<?php echo esc_url($org_logo_url); ?>" alt="Organization Logo" class="org-logo-preview">
                    <?php else: ?>
                        <p>No logo uploaded by group leader</p>
                    <?php endif; ?>
                    <!-- <br><small>Set by your group leader</small> -->
                </div>
            </div>

            <?php wp_nonce_field('ld_update_profile', 'ld_profile_nonce'); ?>
            <input type="hidden" name="ld_learner_profile_update" value="1">

            <div class="form-row">
                <label></label>
                <button type="submit"
                    style="padding:10px 30px; background:#2271b1; color:white; border:none; border-radius:4px; cursor:pointer;">
                    Update Profile
                </button>
            </div>
        </form>
    </div>

    <script>
        function togglePass(id) {
            const field = document.getElementById(id);
            if (field.type === "password") {
                field.type = "text";
            } else {
                field.type = "password";
            }
        }
    </script>

<?php
    return ob_get_clean();
}


function get_custom_avatar($avatar, $id_or_email, $size, $default, $alt)
{
    $user_id = '';

    if (is_numeric($id_or_email)) {
        $user_id = (int) $id_or_email;
    } elseif (is_object($id_or_email)) {
        if (!empty($id_or_email->user_id)) {
            $user_id = (int) $id_or_email->user_id;
        }
    } else {
        $user = get_user_by('email', $id_or_email);
        if ($user) {
            $user_id = $user->ID;
        }
    }
    if ($user_id) {
        $custom_avatar = get_user_meta($user_id, 'profile_picture', true);

        if ($custom_avatar) {
            $avatar = "<img alt='{$alt}' src='{$custom_avatar}' class='avatar avatar-{$size} photo' height='{$size}' width='{$size}' />";
        }
    }

    return $avatar;
}
add_filter('get_avatar', 'get_custom_avatar', 9999, 5);

add_shortcode('rfs_get_user_details', function () {
    $user_id = get_current_user_id();
    $user = get_user_by('ID', $user_id);
    $user_name = $user->display_name;

    if (!is_user_logged_in()) {
        return;
    }

?>
    <div class="rfs-author-box">
        <div class="rfs-custom-author-avatar">
            <?php echo get_avatar($user_id, 120); ?>
        </div>

        <div class="rfs-custom-author-user">
            <?php echo $user_name; ?>
        </div>
    </div>
<?php
});

/**
 * Function to upload company name and logo
 */
add_action('wp_ajax_ldgr_upload_company_details', 'ldgr_upload_company_details');
function ldgr_upload_company_details()
{
    // Security Check
    // check_ajax_referer('ldgr_upload_logo_nonce', 'security');

    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'Not logged in']);
    }

    $current_user_id = get_current_user_id();

    // Validate file
    $company_name = sanitize_text_field($_POST['company_name']);
    if (!empty($_FILES['file'])) {

        $file = $_FILES['file'];

        // Allowed types
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($file['type'], $allowed)) {
            wp_send_json_error(['message' => 'Only JPG, PNG, WEBP allowed']);
        }

        // Upload image using WP function
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        $upload = wp_handle_upload($file, ['test_form' => false]);

        if (isset($upload['error'])) {
            wp_send_json_error(['message' => $upload['error']]);
        }

        // Now get all LearnDash groups where current user is group leader/admin
        // if (function_exists('learndash_get_administrators_group_ids')) {
        //     $group_ids = learndash_get_administrators_group_ids($current_user_id);
        // } else {
        //     $group_ids = [];
        // }
        // var_dump($group_ids);
        // die();
        // if (empty($group_ids)) {
        //     wp_send_json_error(['message' => 'No groups found for this user']);
        // }

        // Attach image to media library
        $attachment_id = wp_insert_attachment(
            [
                'post_title'     => 'Group Logo',
                'post_type'      => 'attachment',
                'post_mime_type' => $upload['type'],
                'guid'           => $upload['url'],
            ],
            $upload['file']
        );
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        wp_update_attachment_metadata($attachment_id, wp_generate_attachment_metadata($attachment_id, $upload['file']));

        // get attachment url and save it to the user meta
        $attachment_url = wp_get_attachment_url($attachment_id);
        update_user_meta($current_user_id, 'company_logo', $attachment_url);
    }
    update_user_meta($current_user_id, 'company_name', $company_name);

    wp_send_json_success([
        'message' => 'Logo uploaded successfully!',
        'image_url' => $upload['url']
    ]);
}


/**
 * Function to save company name in checkout
 */
add_action('woocommerce_checkout_update_order_meta', function ($order_id) {
    if (!empty($_POST['company_name'])) {
        $order = wc_get_order($order_id);
        $user_id = $order->get_user_id();
        update_user_meta($user_id, 'company_name', sanitize_text_field($_POST['company_name']));
    }
});




// ---------
add_action('woocommerce_process_shop_order_meta', 'my_shop_order_save', 10);
function my_shop_order_save($order_id)
{
    // die('ere1');
    if (! is_admin()) {
        return;
    }

    $order = wc_get_order($order_id);
    if (!$order) {
        return;
    }

    // Check if order status is being changed to completed
    // if ($order->get_status() !== 'completed') {
    //     return; // Do nothing unless the saved status is completed
    // }

    // Get user who placed the order
    $user_id = $order->get_user_id();

    if (!$user_id) {
        return;
    }

    // Get LearnDash groups of that user
    $group_ids = learndash_get_users_group_ids($user_id);
    if (empty($group_ids)) {
        return;
    }

    // die(var_dump($group_ids, $user_id));
    return;

    // Loop groups and notify group leaders
    foreach ($group_ids as $group_id) {

        $leaders = learndash_get_groups_administrators($group_id);

        if (!empty($leaders)) {
            foreach ($leaders as $leader_id) {

                $leader = get_user_by('id', $leader_id);
                if (!$leader || empty($leader->user_email)) continue;

                $to = $leader->user_email;
                $subject = "A Group Member's Order is Completed";
                $message = "Hello,

                A user (ID: {$user_id}) has had their order (#{$order_id}) marked as Completed.

    Group ID: {$group_id}

        Regards.";
                $headers = ['Content-Type: text/plain; charset=UTF-8'];

                wp_mail($to, $subject, $message, $headers);
            }
        }
    }
    // die(var_dump($post));
    // fires when admin clicks "Save Order"
}



// ==========================sunder code ends ============
