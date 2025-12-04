<?php

/**
 * Enrolled users tab contents display template.
 *
 * @since 4.0.0
 * @version 4.3.15
 *
 * @package LearnDash\Seats_Plus
 */

defined('ABSPATH') || exit;
?>

<?php
global $wpdb;
$teams = $wpdb->get_col("
    SELECT DISTINCT meta_value 
    FROM $wpdb->usermeta 
    WHERE meta_key = 'team'
    AND meta_value != ''
    ORDER BY meta_value ASC
");
?>
<div id="tab-1"
    class="tab-content <?php echo (! learndash_is_groups_hierarchical_enabled() || false !== $is_sub_group) ? 'current' : ''; ?>">
    <?php if ('on' === $is_fix_group_limit && ! $is_unlimited) : ?>
        <div class="ldgr-fix-group-limit">
            <div>
                <span class="dashicons dashicons-warning"></span>
            </div>
            <div>
                <p>
                    <span>
                        <strong>
                            <?php printf( /* translators: Group Label. */esc_html__('The number of users you can enroll in this %s is fixed', 'wdm_ld_group'), \LearnDash_Custom_Label::label_to_lower('group')); ?>
                        </strong>
                    </span>
                </p>
                <p>
                    <?php
                    echo wp_kses(
                        __(
                            'Removing users will not increase the <strong>"User Registrations Left"</strong>'
                        ),
                        [
                            'strong' => [],
                        ]
                    );
                    ?>
                </p>
            </div>
        </div>
    <?php endif; ?>


    <!-- <input type='button' id='bulk_remove' value='<?php //esc_html_e('Bulk Remove', 'wdm_ld_group');
                                                        ?>'> -->


    <div id="report-wrapper" class="progress-team-filter-wrap">
        <input type="hidden" id="group_id_hidden" value="<?php echo esc_attr($group_id); ?>">
        <div class="rfs-filters-select">

            <!-- Progress Filter -->
            <div class="progress-filter-rfs">
                <label for="progress-filter">Filter by Progress: </label>
                <select id="progress-filter">
                    <option value="">All</option>
                    <option value="not_started">Not Started</option>
                    <option value="in_progress">In Progress</option>
                    <option value="completed">Completed and Failed</option>
                    <option value="completed_passed">Completed and Passed</option>
                </select>
            </div>

            <!-- Team Filter -->
            <div class="team-filter-rfs">
                <label for="team-filter">Filter by Team: </label>
                <select id="team-filter">
                    <option value="">All Teams</option>
                    <?php if (!empty($teams)): ?>
                        <?php foreach ($teams as $team): ?>
                            <option value="<?php echo esc_attr($team); ?>">
                                <?php echo esc_html($team); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="">No Teams Found</option>
                    <?php endif; ?>
                </select>
            </div>
        </div>

        <!-- Pie Chart -->
        <div id="enroll-chart-box">
            <canvas id="enrollPieChart"></canvas>
        </div>

    </div>
    <!-- Bulk  Button -->
    <div class="rfs-bulk-btns">
        <button id="bulk-email-btn" class="button button-primary">Bulk Send Reminder</button>
        <input type='button' id='bulk_remove_user' value='<?php esc_html_e('Bulk Remove', 'wdm_ld_group'); ?>'>
    </div>



    <div class="rfs-table-wrapper">
        <table id='wdm_group'>
            <thead>
                <tr>
                    <th><input type="checkbox" name="select_all" class="bb-custom-check"></th>
                    <th><?php esc_html_e('Name', 'wdm_ld_group'); ?></th>
                    <th><?php esc_html_e('Email', 'wdm_ld_group'); ?></th>
                    <th><?php esc_html_e('Team', 'wdm_ld_group'); ?></th>
                    <th><?php esc_html_e('Status', 'wdm_ld_group'); ?></th>
                    <th><?php esc_html_e('Certificate', 'wdm_ld_group'); ?></th>
                    <th><?php esc_html_e('Send reminder', 'wdm_ld_group'); ?> </th>
                    <th><?php esc_html_e('Remove', 'wdm_ld_group'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Put in a method.
                $default = ['removal_request' => []];

                if (! empty($users)) {
                    $removal_request['removal_request'] = maybe_unserialize(get_post_meta($group_id, 'removal_request', true));
                    $removal_request                    = array_filter($removal_request);

                    $removal_request = wp_parse_args($removal_request, $default);
                    $removal_request = $removal_request['removal_request'];

                    $ldgr_reinvite_user  = get_option('ldgr_reinvite_user');
                    $reinvite_class_data = 'wdm-reinvite';
                    $reinvite_text_data  = apply_filters('wdm_change_reinvite_label', __('Re-Invite', 'wdm_ld_group'));

                    foreach ($users as $k => $value) {
                        $user_data = get_user_by('id', $value);
                ?>
                        <!--  sunder code starts  -->
                        <?php
                        $user_id = $value;

                        // 1. Get all course IDs in the group
                        $group_courses = learndash_group_enrolled_courses($group_id);

                        $show_button = false;
                        $status_attr = '';
                        $status_text = '';
                        $certificate_links = [];
                        $any_course_failed = false; // Track if any course has a failed quiz
                        if (! empty($group_courses)) {

                            foreach ($group_courses as $course_id) {
                                // Make sure user is actually enrolled in the course
                                if (sfwd_lms_has_access($course_id, $user_id)) {





                                    // 2. Get user course progress
                                    $course_progress = learndash_user_get_course_progress($user_id, $course_id);

                                    // 2. Get user course progress
                                    $course_progress = learndash_user_get_course_progress($user_id, $course_id);

                                    $course_completed = isset($course_progress['completed']) ? (bool) $course_progress['completed'] : false;
                                    // certificate section starts 
                                    $certificate_id = learndash_get_setting($course_id, 'certificate');
                                    $certificate_link = learndash_get_course_certificate_link($course_id, $user_id);

                                    // Collect certificates if course completed
                                    if ($course_completed && !empty($certificate_id) && !empty($certificate_link)) {
                                        $certificate_links[] = [
                                            'course_title' => get_the_title($course_id),
                                            'link' => $certificate_link,
                                        ];
                                    }
                                    // certificate section ends

                                    // quiz section starts
                                    $quizzes = learndash_get_course_quiz_list($course_id);
                                    // $quiz_id = $q
                                    // var_dump($quizzes);
                                    $all_quizzes_passed = true;
                                    if (!empty($quizzes)) {
                                        foreach ($quizzes as $quiz_id) {
                                            // var_dump();
                                            $quiz_status = is_user_pass_quiz($user_id, $quiz_id['id'], $course_id);

                                            if ($quiz_status === false) {
                                                $all_quizzes_passed = false;
                                                $any_course_failed = true; // Mark that a failure occurred
                                                break;
                                            }
                                        }
                                    }
                                    // var_dump($user_id, $quiz_id, $course_id);
                                    // var_dump
                                    // var_dump($all_quizzes_passed);

                                    // quiz section ends



                                    $percentage = isset($course_progress['percentage']) ? (int) $course_progress['percentage'] : 0;
                                    $completed  = isset($course_progress['completed']) ? (bool) $course_progress['completed'] : false;

                                    $status = isset($course_progress['status']) ? $course_progress['status'] : 'unknown';

                                    if ($status == "not_started") {
                                        // User has NOT started at least one course
                                        $show_button = true;
                                        $status_attr = 'not_started';
                                        $status_text = 'Not Started';
                                        break;
                                    } elseif ($status == "in_progress") {
                                        // User has started but NOT completed
                                        $show_button = true;
                                        $status_attr = 'in_progress';
                                        $status_text = 'Started';
                                        // We don't break here, in case we find a "not_started" later — but if you prefer first match, you can break.
                                    } elseif ($status == 'completed' && !$any_course_failed) {
                                        // Only set to completed_passed if no failures yet
                                        $status_attr = 'completed_passed';
                                        $status_text = 'Completed and Passed';
                                    }
                                }
                            }
                            // Override status if any course has a failed quiz
                            if ($any_course_failed && $status_attr != 'not_started' && $status_attr != 'in_progress') {
                                $show_button = false;
                                $status_attr = 'completed';
                                $status_text = 'Completed and Failed';
                            }
                        }

                        ?>
                        <!--  sunder code ends  -->
                        <!-- <tr> -->
                        <!-- <tr data-status="<?php //echo esc_attr($status_attr); 
                                                ?>"> -->
                        <tr data-status="<?php echo esc_attr($status_attr); ?>"
                            data-team="<?php echo esc_attr(get_user_meta($value, 'team', true)); ?>">
                            <td class="select_action">
                                <input type="checkbox" name="bulk_select" data-user_id="<?php echo esc_html($value); ?>"
                                    data-group_id="<?php echo esc_html($group_id); ?>">
                            </td>
                            <td data-title="Name">
                                <p>
                                    <?php
                                    echo esc_html(get_user_meta($value, 'first_name', true) . ' ' . get_user_meta($value, 'last_name', true));

                                    // Check team_leader checkbox meta
                                    $team_leader = get_user_meta($value, 'team_leader', true);

                                    if (! empty($team_leader)) {
                                        echo ' <span class="team-pill">Team Leader</span>';
                                    }
                                    ?>
                                </p>
                            </td>

                            <td data-title="Email">
                                <p><?php echo esc_html($user_data->user_email); ?></p>
                            </td>
                            <?php
                            if (! in_array($value, $removal_request)) {
                                $class_data = 'wdm_remove_user';
                                $text_data  = __('Remove', 'wdm_ld_group');
                            } else {
                                $class_data = 'request_sent';
                                $text_data  = __('Request sent', 'wdm_ld_group');
                            }
                            ?>
                            <td data-title="Team">
                                <p class="team"><?php echo esc_html(get_user_meta($value, 'team', true)); ?></p>
                            </td>
                            <td data-title="Status">
                                <p class="user_progress_status"><?php echo $status_text ?: ''; ?></p>
                            </td>
                            <td data-title="Certificate">
                                <?php if (!empty($certificate_links)) : ?>
                                    <?php foreach ($certificate_links as $cert) : ?>
                                        <a href="<?php echo esc_url($cert['link']); ?>" target="_blank"
                                            title="<?php echo esc_attr('Download certificate for ' . $cert['course_title']); ?>">
                                            <span class="ld-icon ld-icon-certificate"></span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <!-- <em>No certificates yet</em> -->
                                <?php endif; ?>
                            </td>
                            <td data-title="Send Reminder" class="ldgr-actions">

                                <?php if ($show_button) : ?>

                                    <div class="rfs-user-email-container">
                                        <button class="rfs-individual-email-btn" data-user-id=<?php echo esc_attr($user_id); ?>
                                            data-status="<?php echo esc_attr($status_attr); ?>"
                                            data-group-id="<?php echo intval($group_id); ?>">
                                            <i class="fa-solid fa-envelope"></i> Send reminder
                                        </button>

                                    </div>

                                <?php endif; ?>

                            </td>

                            <td data-title="Remove" class="ldgr-actions">

                                <?php if ('on' == $ldgr_reinvite_user) { ?>
                                    <a href="#" data-user_id="<?php echo esc_html($value); ?>"
                                        data-group_id="<?php echo esc_html($group_id); ?>"
                                        class="<?php echo esc_html($reinvite_class_data); ?> button">
                                        <i class="fa-solid fa-envelope-open"></i> <?php echo esc_html($reinvite_text_data); ?>
                                    </a>

                                <?php } ?>
                                <?php if (apply_filters('wdm_ldgr_remove_user_button', true, $value, $group_id)) { ?>
                                    <a href="#" data-user_id="<?php echo esc_attr($value); ?>"
                                        data-group_id="<?php echo esc_attr($group_id); ?>"
                                        data-nonce=<?php echo esc_attr(wp_create_nonce('ldgr_nonce_remove_user')); ?>
                                        class="<?php echo esc_attr($class_data); ?> button">
                                        <i class="fa-solid fa-trash-can"></i> <?php echo esc_html($text_data); ?>
                                    </a>
                                <?php } ?>
                                <?php do_action('ldgr_group_row_action', $value, $group_id); ?>
                                <span class="dashicons dashicons-update spin hide"></span>

                            </td>


                        </tr>
                <?php
                    }
                }
                ?>
            </tbody>
        </table>
    </div>

</div>

<!-- create popup -->
<!-- popup for individual email -->
<div class="ldgr-individual-email-popup" style="display: none;">
    <div class="ldgr-popup-content">
        <div class="panel">
            <button type="button" class="ldgr-close-popup"><?php esc_html_e('', 'wdm_ld_group'); ?> <i
                    class="fa-solid fa-xmark"></i></button>
            <table>
                <tr>
                    <td class="wdm-label">
                        <label for="wdm-custom-email-sub"><?php _e('Subject : ', 'wdm_ld_group'); ?></label>
                    </td>
                    <td>
                        <input type="text" name="wdm-custom-email-sub" id="wdm-custom-email-sub" size="50" value="">
                    </td>
                </tr>
                <tr>
                    <td class="wdm-label">
                        <label for="wdm-custom-email-body"><?php _e('Body : ', 'wdm_ld_group'); ?></label>
                    </td>
                    <td>
                        <?php
                        wp_editor(
                            '',
                            'wdm-custom-individual-email-body',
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
                                <li><b>{user_first_name}</b> :
                                    <?php _e('Displays Learner First Name', 'wdm_ld_group'); ?></li>
                                <li><b>{user_last_name}</b> : <?php _e('Displays Learner Last Name', 'wdm_ld_group'); ?>
                                </li>
                            </ul>
                        </div>
                    </td>
                </tr>
            </table>
            <input type="hdden" id="rfs-final-user-id" value="" style="display: none;">
            <input type="hdden" id="rfs-final-group-id" value="" style="display: none;">


            <input type="button" class="rfs-send-individual-email-btn"
                value="<?php esc_html_e('Send Email', 'wdm_ld_group'); ?>">
            <div class="rfs-email-status-message">
                <span class="rfs-email-spinner dashicons dashicons-update spin hide"></span>
                <span class="rfs-email-status-text"></span>
            </div>
        </div>
    </div>
</div>


<!-- Popup for buld email remidner-->
<div class="ldgr-bulk-email-popup" style="display: none;">
    <div class="ldgr-popup-content">
        <div class="panel">
            <button type="button" class="ldgr-close-bulk-popup"><?php esc_html_e('', 'wdm_ld_group'); ?> <i
                    class="fa-solid fa-xmark"></i></button>
            <table>
                <tr>
                    <td class="wdm-label">
                        <label for="wdm-custom-email-sub"><?php _e('Subject : ', 'wdm_ld_group'); ?></label>
                    </td>
                    <td>
                        <input type="text" name="wdm-custom-bulk-email-sub" id="wdm-custom-bulk-email-sub" size="50"
                            value="">
                    </td>
                </tr>
                <tr>
                    <td class="wdm-label">
                        <label for="wdm-custom-bulk-email-body"><?php _e('Body : ', 'wdm_ld_group'); ?></label>
                    </td>
                    <td>
                        <?php
                        wp_editor(
                            '',
                            'wdm-custom-bulk-email-body',
                            [
                                'media_buttons' => false,
                                'drag_drop_upload' => false,
                                'textarea_rows' => 15,
                                'textarea_name' => 'wdm-custom-bulk-email-body',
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
                                <li><b>{user_first_name}</b> :
                                    <?php _e('Displays Learner First Name', 'wdm_ld_group'); ?></li>
                                <li><b>{user_last_name}</b> : <?php _e('Displays Learner Last Name', 'wdm_ld_group'); ?>
                                </li>
                            </ul>
                        </div>
                    </td>
                </tr>
            </table>
            <!-- <input type="hdden" id="rfs-final-user-id" value="" style="display: none;">
            <input type="hdden" id="rfs-final-group-id" value="" style="display: none;"> -->


            <input type="button" class="rfs-send-bulk-email-btn"
                value="<?php esc_html_e('Send Email', 'wdm_ld_group'); ?>">
            <div class="rfs-email-status-message">
                <span class="rfs-email-spinner dashicons dashicons-update spin hide"></span>
                <span class="rfs-email-status-text"></span>
            </div>
        </div>
    </div>
</div>
<!-- End of first Tab  -->