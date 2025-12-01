<?php

/**
 * Template: LDGR Dynamic group dropdown.
 *
 * @since 4.3.0
 * @version 4.3.15
 *
 * @package LearnDash\Seats_Plus
 */

// Exit if accessed directly.
defined('ABSPATH') || exit;

// custom code starts 
// if (!isset($class) && empty($class)) {
//     return;
// }

// var_dump($group_ids);
// check if groups_ids is in trash or publish
if ($group_ids) {
    foreach ($group_ids as $key => $value) {
        if (!defined('LEARNDASH_VERSION')) {
            return;
        }
        // Only include published/active groups and skip drafted/inactive groups.
        if (false === get_post_status($value) || 'publish' !== get_post_status($value)) {
            unset($group_ids[$key]);
        }
    }
}
// var_dump($group_ids);
// var_dump($is_enabled_dynamic_course);



// custom code ends

?>
<!-- <br>
    <br> -->
<div class="ldgr_dynamic_options" <?php echo ('individual' == $default_option) ? 'style="display:none;"' : ''; ?>>
    <label for="ldgr_action">
        <strong><?php esc_html_e('I want to ', 'wdm_ld_group'); ?></strong>
    </label>
    <select name="ldgr_dynamic_option" class="ldgr_dynamic_options_select">
        <!-- custom code starts -->
        <?php if (!$group_ids) { ?>
            <!-- custom code ends  -->
            <option value='create_new'>
                <?php
                printf(
                    /* translators: Group label */
                    esc_html__('Create new %s', 'wdm_ld_group'),
                    $group_label
                );
                ?>
            </option>
        <?php } ?>
        <?php if ($is_enabled_dynamic_course) { ?>
            <option value='add_courses'>
                <?php
                printf(
                    /* translators: Group label */
                    esc_html__('Add %1$s to existing %2$s', 'wdm_ld_group'),
                    $course_label,
                    $group_label
                );
                ?>
            </option>
        <?php } ?>
        <option value='increase_seats'>
            <?php
            printf(
                /* translators: Group label */
                esc_html__('Increase seats to existing %s', 'wdm_ld_group'),
                $lower_group_label
            );
            ?>
        </option>
    </select>
</div>
<!-- // custom code starts  -->
<?php $product_title = get_the_title($product_id);
$first_group_id = '';
if (!empty($group_ids) && is_array($group_ids)) {
    $first_group_id = reset($group_ids);
}

?>
<script>
    jQuery(document).ready(function() {
        // console.log('js woking');
        if (<?php echo !empty($group_ids) && is_array($group_ids) ? 'true' : 'false'; ?>) {
            // jQuery('.ldgr_dynamic_options_select').val('create_new').trigger('change');
            jQuery('.ldgr_group_name').hide();
            jQuery('.ldgr_dynamic_values').show();

            // select field
            setTimeout(() => {
                jQuery('.ldgr_dynamic_values_select').val('<?php echo $first_group_id; ?>').trigger('change');
            }, 500)
        } else {

            setTimeout(() => {
                const $field = jQuery('input[name="ldgr_group_name"]');
                $field.val("<?php echo $product_title ?: ''; ?>")
                    .trigger('input')
                    .trigger('change');
                // $field.prop('readonly', true);
            }, 500);
        }

    });
</script>
<!-- custom code ends  -->

<div class="ldgr_dynamic_values" style="display:none;">
    <label for="ldgr_action">
        <strong>
            <?php
            echo esc_html(
                sprintf(
                    /* translators: Group label. */
                    _x('%s Name', 'Additional Group Options', 'wdm_ld_group'),
                    $group_label
                )
            );
            ?>
        </strong>
    </label>
    <select name="ldgr_dynamic_value"
        class="ldgr_dynamic_values_select"
        data-nonce="<?php echo esc_attr($ldgr_nonce); ?>">
        <option value=''>
            <?php
            printf(
                /* translators: Group label */
                esc_html__('Select %s Name ', 'wdm_ld_group'),
                $group_label
            );
            ?>
        </option>
        <?php
        if (! empty($group_ids)) {
            foreach ($group_ids as $key => $value) {
                if (! defined('LEARNDASH_VERSION')) {
                    return;
                }
                // Only include published/active groups and skip drafted/inactive groups.
                if (false === get_post_status($value) || 'publish' !== get_post_status($value)) {
                    continue;
                }
                $courses    = learndash_group_enrolled_courses($value);
                $user_limit = get_post_meta($value, 'wdm_group_total_users_limit_' . $value, true);
        ?>
                <option
                    value='<?php echo esc_attr($value); ?>'
                    data-courses='<?php echo esc_attr(htmlspecialchars(json_encode($courses), ENT_QUOTES, 'UTF-8')); ?>'
                    data-users='<?php echo esc_attr(htmlspecialchars($user_limit, ENT_QUOTES, 'UTF-8')); ?>'>
                    <?php echo esc_html(get_the_title($value)); ?></option>
        <?php
            }
        }
        ?>
    </select>
</div>