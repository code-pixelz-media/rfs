<?php

/**
 * LDGR Group Users [wdm_group_users] shortcode group select wrapper display template.
 *
 * @since 4.0.0
 * @version 4.3.15
 *
 * @package LearnDash\Seats_Plus
 */

defined('ABSPATH') || exit;

$no_image = plugins_url('assets/images/no_image.png', WDM_LDGR_PLUGIN_FILE);
$company_logo = get_user_meta(get_current_user_id(), 'company_logo', true) ?: $no_image;
$company_name = get_user_meta(get_current_user_id(), 'company_name', true);

?>
<div class="ldgr-group-listing">

    <div class="ldgr-company-section">
        <div class="ldgr-company-logo">
            <img src="<?php echo esc_url($company_logo); ?>" alt="<?php echo esc_attr($company_name); ?>"
                style="width: 80px" />
        </div>
        <div class="lgdr-company-name">
            <h1><?php echo esc_html($company_name) ?: 'Company Name'; ?></h1>
        </div>
        <i class="fas fa-edit" id="company-edit"></i>
    </div>


    <div class="ldgr-search-groups">
        <i class="ldgr-icon-Search"></i>
        <input type="text" placeholder="Search by group name" class="ldgr-search">
    </div>
    <div class="ldgr-group-items list">
        <?php
        foreach ($group_ids as $key => $group) {
            $group_limit = intval(get_post_meta($group, 'wdm_group_users_limit_' . $group, true));
            $grp_limit_count = ($group_limit < 0) ? 0 : $group_limit;
            $grp_name = get_the_title($group);
            $sub_grp_ids = $Ld_Group_Registration_Sub_Groups->get_all_sub_group_ids($group);
        ?>
            <div class="ldgr-group-item ldgr-per-page">
                <div class="ldgr-main-group-content">
                    <span class="gr-edit">
                        <form class="wdm_search_submit" method='post'>
                            <input name="wdm_group_id" type="hidden" value="<?php echo esc_attr($group); ?>">
                            <button type="submit" style="background: transparent;color: #333;padding: 0;"><i
                                    class="ldgr-icon-Edit"></i></button>
                        </form>
                    </span>
                    <div class="rfs-gr-user-container">
                        <span class="gr-icon">
                            <!-- <i class="ldgr-icon-Language"></i> -->
                            <?php //$Ld_Group_Registration_Groups->display_group_image($group, 100); 
                            ?>
                        </span>
                        <div class="rfs-gr-body-container">
                            <h2 class="gr-title"><?php echo esc_html($grp_name); ?></h2>


                            <!-- Group Courses and Lessons Display starts -->
                            <div class="ldgr-group-courses">
                                <?php
                                // Get all courses for this group
                                $course_ids = learndash_group_enrolled_courses($group);

                                if (!empty($course_ids)) {
                                    echo '<ul class="ldgr-course-list">';
                                    foreach ($course_ids as $course_id) {
                                        echo '<li class="ldgr-course-item">';
                                        echo '<strong>' . esc_html(get_the_title($course_id)) . '</strong>';

                                        // Get lessons for this course
                                        // $lessons = learndash_get_lesson_list($course_id);
                                        // $lessons = learndash_get_lesson_list($course_id, array(
                                        //     'orderby' => 'menu_order',
                                        //     'order'   => 'ASC',
                                        // ));
                                        // if (!empty($lessons)) {
                                        //     echo '<ul class="ldgr-lesson-list">';
                                        //     foreach ($lessons as $lesson) {
                                        //         echo '<li class="ldgr-lesson-item">' . esc_html(get_the_title($lesson->ID)) . '</li>';
                                        //     }
                                        //     echo '</ul>';
                                        // } else {
                                        //     echo '<p class="ldgr-no-lessons">No lessons found.</p>';
                                        // }

                                        echo '</li>';
                                    }
                                    echo '</ul>';
                                } else {
                                    echo '<p>No courses assigned to this group.</p>';
                                }
                                ?>
                            </div>
                            <!-- End Courses/Lessons Display -->

                            <div class="gr-left">
                                <?php if (!get_post_meta($group, 'ldgr_unlimited_seats', 1)): ?>
                                    <?php
                                    printf(
                                        // translators: Group limit count.
                                        esc_html__('%d user registration left', 'wdm_ld_group'),
                                        $grp_limit_count
                                    );
                                    ?>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>

                    <div class="group-pie-chart" style="margin-left:auto;"></div>

                </div>
                <!-- cspell:disable-next-line -->
                <?php if ($is_heirarchical && !empty($sub_grp_ids)): ?>
                    <div class="ldgr-group-subgroups">
                        <h3 class="ldgr-sub-group-label">
                            <?php echo esc_html(\LearnDash_Custom_Label::get_label('subgroups')); ?>
                        </h3>
                        <?php foreach ($sub_grp_ids as $sub_group_id): ?>
                            <div class="ldgr-sub-group-item">
                                <span class="sub-group-name" title="<?php echo esc_html(get_the_title($sub_group_id)); ?>">
                                    <?php echo esc_html(mb_strimwidth(get_the_title($sub_group_id), 0, apply_filters('ldgr_course_character_truncate_limit', 50), '...')); ?></span>
                                <span class="sub-group-u-left">
                                    <?php
                                    echo esc_html(
                                        sprintf(
                                            /* translators: Seat Count. */
                                            __('No of seats %d', 'wdm_ld_group'),
                                            intval(get_post_meta($sub_group_id, 'wdm_group_users_limit_' . $sub_group_id, 1))
                                        )
                                    );
                                    ?>
                                </span>
                                <form class="wdm_search_submit" method='post'>
                                    <input name="wdm_group_id" type="hidden" value="<?php echo esc_attr($sub_group_id); ?>">
                                    <button type="submit" style="background: transparent;color: #333;padding: 0;">
                                        <i class="ldgr-icon-Edit"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php
        }
        ?>
    </div>
    <ul class="ldgr-pagination"></ul>
</div>

<!-- popup for company logo and name -->
<div class="ldgr-company-section-popup" style="display: none;">
    <div class="ldgr-company-section-popup-wrapper ldgr-popup-content">
        <!-- add nonce -->
        <!-- <?php //wp_nonce_field('ldgr_company_nonce', 'ldgr_company_nonce'); 
                ?> -->
        <i class="ldgr-icon-Close ldgr-close-popup" id="company-popup-close"></i>
        <div class="ldgr-popup-title">
            <input type="text" id="company-name" name="company-name" placeholder="Enter Company Name"
                value="<?php echo esc_attr($company_name) ?: '' ?>" />
        </div>
        <div class="ldgr-popup-body">
            <img src="<?php echo esc_url($company_logo); ?>" alt="Company Logo" style="width: 100px;" />
            <img src="" alt="Company Logo" id="company-logo-preview" style="width: 100px; display:none;" />
            <input type="file" id="company-logo" name="company-logo" accept="image/*" />
        </div>
        <button id="ldgr-company-popup-save">Save</button>
    </div>
</div>