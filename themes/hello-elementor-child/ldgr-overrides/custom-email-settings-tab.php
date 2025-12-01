<?php

/**
 * The is custom made template for email settings tab content in LearnDash Group Registration add-on.
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

?>
<div class="tab-content" id="tab-<?php echo esc_attr($content['id']); ?>">
    <?php
    $data = $content['data'];
    $group_id = $data['group_id'];


    // Fetch saved settings from the group meta
    $saved_settings = get_post_meta($group_id, '_ldgr_email_settings', true);

    // Make sure it's an array to prevent warnings
    $saved_settings = is_array($saved_settings) ? $saved_settings : [];

    // from admin dashboard starts 
    $rfs_not_started_course_trigger_days = get_option('rfs_course_trigger_days', '') ?? 0;
    $rfs_not_completed_course_trigger_days = get_option('rfs_not_completed_course_trigger_days', '') ?? 0;

    $custom_email_enable = get_option('wdm_custom_email_enable', 'off');
    $custom_email_sub = get_option('wdm_custom_email_sub', '') ?? '';
    $custom_email_body = get_option('wdm_custom_email_body', '') ?? '';

    // New values for "not completed"
    $custom_email_enable_completed = get_option('wdm_custom_email_enable_completed', 'off');
    $custom_email_sub_completed = get_option('wdm_custom_email_sub_completed', '') ?? '';
    $custom_email_body_completed = get_option('wdm_custom_email_body_completed', '') ?? '';

    // from admin dashbaord ends 

    ?>
    <form method="post" action="" id="ldgr_group_email_reminders_setting">
        <?php wp_nonce_field('ldgr_email_settings_nonce_action', 'ldgr_email_settings_nonce_field'); ?>
        <input type="hidden" name="ldgr_group_id" value="<?php echo esc_attr($group_id); ?>">

        <!-- Custom email content for the enorlled user starts -->
        <div id="enrolled-user-email-custom-tempalte">

            <h5 class="ldgr-popup-title"><?php esc_html_e('Custom learner enrolment e-mail', 'wdm_ld_group'); ?></h5>
            <div class="">

                <table>
                    <tr>

                        <td>
                            <?php
                            $meta_key = 'group_email_content_' . get_current_user_id();
                            $custom_enrollement_email_body = get_option('wdm_custom_enrollement_email_body', '');
                            $email_content = get_post_meta($group_id, $meta_key, true);
                            $enrollment_email_content = $email_content ? $email_content : $custom_enrollement_email_body;


                            // var_dump($email_content);
                            wp_editor(
                                $enrollment_email_content ?: '',
                                'group_email_content',
                                [
                                    'media_buttons' => false,
                                    'drag_drop_upload' => false,
                                    'textarea_rows' => 15,
                                    'textarea_name' => 'group_email_content',
                                    // 'tinymce'          => false,  // disables Visual tab
                                    'quicktags'        => false,  // disables Text (HTML) tab
                                ]
                            );
                            ?>
                        </td>
                        <td class="wdm-var-sec">
                            <div>
                                <span
                                    class="wdm-var-head"><?php _e('Available Variables', 'wdm_ld_group'); ?></span>
                                <ul>
                                    <li><b>{group_title}</b> :
                                        <?php _e('Displays Group Title', 'wdm_ld_group'); ?></li>
                                    <li><b>{user_email}</b> :
                                        <?php _e('Displays User Email', 'wdm_ld_group'); ?></li>
                                    <li><b>{course_title}</b> : <?php _e('Displays Course Title', 'wdm_ld_group'); ?></li>
                                    <li><b>{user_first_name}</b> : <?php _e('Displays Learner First Name', 'wdm_ld_group'); ?></li>
                                    <li><b>{user_last_name}</b> : <?php _e('Displays Learner Last Name', 'wdm_ld_group'); ?></li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                </table>
                <div>
                    <button type="button" class="rfs-save-email" data-type="custom_enrolment">Save Enrolment Email</button>
                    <div class="rfs-email-status-message">
                        <span class="rfs-email-spinner dashicons dashicons-update spin hide"></span>
                        <span class="rfs-email-status-text"></span>
                    </div>
                </div>
            </div>


        </div>


        <div>
            <h5>Reminder when enrolled user hasn't started course</h5>
            <div class="rfs-email-wth-count">
                <label for="course_not_started_reminder_days">Send email every </label>
                <!-- <input type="number" id="course_not_started_first_reminder" name="course_not_started_first_reminder" min="0" value=""> -->
                <input type="number" id="course_not_started_reminder_days" name="course_not_started_reminder_days"
                    min="0" value="<?php
                                    if (isset($saved_settings['course_not_started_reminder_days']) && $saved_settings['course_not_started_reminder_days']) {
                                        echo esc_attr($saved_settings['course_not_started_reminder_days'] ?? 0);
                                    } else {
                                        echo esc_attr($rfs_not_started_course_trigger_days) ?: 0;
                                    }

                                    ?>">
                <span> days.</span>
            </div>
            <div class="ldgr-email-settings-not-started">
                <div class="ldgr-popup-content">
                    <div class="panel">
                        <table>
                            <tr>
                                <td class="wdm-label">
                                    <label for="wdm-custom-email-sub"><?php _e('Subject : ', 'wdm_ld_group'); ?></label>
                                </td>

                                <td>
                                    <input type="text" name="course-not-started-email-sub"
                                        id="course-not-started-email-sub" size="50" value="<?php
                                                                                            if (isset($saved_settings['course_not_started_email_sub']) && $saved_settings['course_not_started_email_sub']) {
                                                                                                echo esc_attr($saved_settings['course_not_started_email_sub'] ?? '');
                                                                                            } else {
                                                                                                echo esc_attr($custom_email_sub);
                                                                                            }

                                                                                            //     echo esc_attr($saved_settings['course_not_started_email_sub'] ?? ''); 
                                                                                            ?>">
                                </td>
                            </tr>
                            <tr>
                                <td class="wdm-label">
                                    <label
                                        for="wdm-custom-bulk-email-body"><?php _e('Body : ', 'wdm_ld_group'); ?></label>
                                </td>
                                <td>
                                    <?php
                                    wp_editor(
                                        $saved_settings['course_not_started_email_body'] ?: $custom_email_body,
                                        'course-not-started-email-body',
                                        [
                                            'media_buttons' => false,
                                            'drag_drop_upload' => false,
                                            'textarea_rows' => 15,
                                            'textarea_name' => 'course-not-started-email-body',
                                            'quicktags'        => false,  // disables Text (HTML) tab

                                        ]
                                    );
                                    ?>
                                </td>
                                <td class="wdm-var-sec">
                                    <div>
                                        <span
                                            class="wdm-var-head"><?php _e('Available Variables', 'wdm_ld_group'); ?></span>
                                        <ul>
                                            <li><b>{group_title}</b> :
                                                <?php _e('Displays Group Title', 'wdm_ld_group'); ?></li>
                                            <li><b>{user_email}</b> :
                                                <?php _e('Displays User Email', 'wdm_ld_group'); ?></li>
                                            <li><b>{course_title}</b> : <?php _e('Displays Course Title', 'wdm_ld_group'); ?></li>
                                            <li><b>{user_first_name}</b> : <?php _e('Displays Learner First Name', 'wdm_ld_group'); ?></li>
                                            <li><b>{user_last_name}</b> : <?php _e('Displays Learner Last Name', 'wdm_ld_group'); ?></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        </table>
                        <div>
                            <button type="button" class="rfs-save-email" data-type="not_started">Save "Not Started" Reminder</button>
                            <div class="rfs-email-status-message">
                                <span class="rfs-email-spinner dashicons dashicons-update spin hide"></span>
                                <span class="rfs-email-status-text"></span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <div>
            <h5> Reminder when enrolled user hasn't completed course</h5>
            <div class="rfs-email-wth-count">
                <label for="course_not_completed_reminder_days">Send email every </label>
                <input type="number" id="course_not_completed_reminder_days" name="course_not_completed_reminder_days"
                    min="0" value="<?php
                                    if (isset($saved_settings['course_not_completed_reminder_days']) && $saved_settings['course_not_completed_reminder_days']) {
                                        echo esc_attr($saved_settings['course_not_completed_reminder_days'] ?? 0);
                                    } else {
                                        echo esc_attr($rfs_not_completed_course_trigger_days) ?: 0;
                                    }


                                    //echo esc_attr($saved_settings['course_not_completed_reminder_days'] ?? ''); 
                                    ?>">
                <!-- <input type="number" id="course_not_completed_first_reminder" name="course_not_completed_first_reminder" min="0" value=""> -->
                <span> days.</span>
            </div>
            <div class="ldgr-email-settings-not-started">
                <div class="ldgr-popup-content">
                    <div class="panel">
                        <!-- <button type="button" class="ldgr-close-bulk-popup"><?php esc_html_e('', 'wdm_ld_group'); ?> <i
                            class="fa-solid fa-xmark"></i></button> -->
                        <table>
                            <tr>
                                <td class="wdm-label">
                                    <label for="wdm-custom-email-sub"><?php _e('Subject : ', 'wdm_ld_group'); ?></label>
                                </td>
                                <td>
                                    <input type="text" name="course-not-completed-email-sub"
                                        id="course-not-completed-email-sub" size="50"
                                        value="<?php echo esc_attr($saved_settings['course_not_completed_email_sub'] ?: $custom_email_sub_completed); ?>">
                                </td>
                            </tr>
                            <tr>
                                <td class=" wdm-label">
                                    <label
                                        for="wdm-custom-bulk-email-body"><?php _e('Body : ', 'wdm_ld_group'); ?></label>
                                </td>
                                <td>
                                    <?php
                                    wp_editor(
                                        $saved_settings['course_not_completed_email_body'] ?? $custom_email_body_completed,
                                        'course-not-completed-email-body',
                                        [
                                            'media_buttons' => false,
                                            'drag_drop_upload' => false,
                                            'textarea_rows' => 15,
                                            'textarea_name' => 'course-not-completed-email-body',
                                            'quicktags'        => false,  // disables Text (HTML) tab
                                        ]
                                    );
                                    ?>
                                </td>
                                <td class="wdm-var-sec">
                                    <div>
                                        <span
                                            class="wdm-var-head"><?php _e('Available Variables', 'wdm_ld_group'); ?></span>
                                        <ul>
                                            <li><b>{group_title}</b> :
                                                <?php _e('Displays Group Title', 'wdm_ld_group'); ?></li>
                                            <li><b>{user_email}</b> :
                                                <?php _e('Displays User Email', 'wdm_ld_group'); ?></li>
                                            <li><b>{course_title}</b> : <?php _e('Displays Course Title', 'wdm_ld_group'); ?></li>
                                            <li><b>{user_first_name}</b> : <?php _e('Displays Learner First Name', 'wdm_ld_group'); ?></li>
                                            <li><b>{user_last_name}</b> : <?php _e('Displays Learner Last Name', 'wdm_ld_group'); ?></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        </table>
                        <div>
                            <button type="button" class="rfs-save-email" data-type="not_completed">Save "Not Completed" Reminder</button>
                            <div class="rfs-email-status-message">
                                <span class="rfs-email-spinner dashicons dashicons-update spin hide"></span>
                                <span class="rfs-email-status-text"></span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>







    </form>

</div>