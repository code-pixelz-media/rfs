<?php

/**
 * Template: LDGR group name box.
 *
 * @since 4.0.0
 * @version 4.3.15
 *
 * @package LearnDash\Seats_Plus
 */

defined('ABSPATH') || exit;
?>
<br>
<br>
<input type="hidden" class='ldgr_new_price' name='ldgr_new_price' value='<?php echo esc_attr($price); ?>'>
<input type="hidden" class='ldgr_total_price' name='ldgr_total_price' value='<?php echo esc_attr($price); ?>'>
<?php if ('off' !== $display_product_footer) : ?>
    <div class="ldgr-cal <?php echo ('individual' === $default_option) ? 'ldgr-hide' : ''; ?>">
        <div class="ldgr-grp-info">
            <div class="ldgr-g-name">
                <span class="ldgr-g-lbl">
                    <?php
                    echo esc_html(
                        sprintf(
                            // translators: group label.
                            __('%s Name: ', 'wdm_ld_group'),
                            $group_label
                        )
                    );
                    ?>
                </span>
                <span class="ldgr-g-val"><?php echo get_option('ldgr_autofill_group_name') == 'on' ? esc_html(get_the_title($product_id) . ' | ' . date('m/d/Y')) : ''; ?></span>
            </div>
        </div>
        <div class="ldgr-seats">
            <span class="ldgr-g-lbl"><?php esc_html_e('Seats:', 'wdm_ld_group'); ?></span>
            <span class="ldgr-g-val"></span>
        </div>
        <div class="ldgr-g-price">
            <span class="ldgr-total"><?php esc_html_e('Total:', 'wdm_ld_group'); ?></span>
            <span class="ldgr-value">
                <?php
                echo wp_kses(
                    wc_price('0.00'),
                    [
                        'span' => [],
                        'bdi'  => [],
                    ]
                );
                ?>
            </span>
            <span class="ldgr-discounted-value"> </span>
            <span class="ldgr-g-discount-lbl"><?php esc_html_e('Discounted price', 'wdm_ld_group'); ?></span>
        </div>
    </div>
<?php endif; ?>

<!-- custom additional seats starts  -->
<?php
// global $post, $woocommerce;

// // Check if post or woo cart empty.
// if (empty($post) || empty($woocommerce)) {
//     return;
// }

// $product_id                = $post->ID;
// $is_group_purchase_enabled = get_post_meta($product_id, '_is_group_purchase_active', true);
// // var_dump('before');
// // Check if group purchase enabled.
// if ('on' !== $is_group_purchase_enabled) {
//     return;
// }
// // var_dump('here');
// $current_user = wp_get_current_user();
// $user_id      = get_current_user_id();
// $email        = $current_user->user_email;

// // Check if first time purchase or whether the product is a subscription.
// // if (! \wc_customer_bought_product($email, $user_id, $product_id) || 'subscription' === ldgr_get_woo_product_type($product_id)) {
// // 	return;
// // }
// // var_dump('manually');
// // $user_id = get_current_user_id();
// $value_show = get_post_meta($product_id, '_is_checkbox_show_front_end', true);

// if ('on' !== $value_show) {
//     $default_option = 'group';
// } else {
//     $default_option = get_post_meta($product_id, '_ldgr_front_default_option', true);
// }
// $user_id = get_current_user_id();

// // $user_group_id             = get_user_meta($user_id, 'ldgr_group_product_' . $product_id, true);
// $is_enabled_dynamic_course = get_post_meta($product_id, 'ldgr_enable_dynamic_group', true);
// $group_label               = 'Group';
// $lower_group_label         = 'Group';
// $course_label              = 'Course';

// if (class_exists('LearnDash_Custom_Label')) {
//     $course_label      = learndash_get_custom_label('course');
//     $group_label       = learndash_get_custom_label('group');
//     $lower_group_label = \LearnDash_Custom_Label::label_to_lower('group');
// }

// // get groups
// // $args = array(
// // 	'post_type'      => 'groups',
// // 	'post_status'    => 'publish',
// // 	'posts_per_page' => -1,
// // 	'author'         => $user_id,
// // 	'fields'         => 'ids',
// // );
// // var_dump($user_id);
// // $user_group_id = get_posts($args);
// $user_group_id = learndash_get_administrators_group_ids($user_id);

// // var_dump($user_group_id);

// // If no groups found, fallback to original behavior
// if (empty($user_group_id)) {
//     $user_group_id = get_user_meta($user_id, 'ldgr_group_product_' . $product_id, true);
// }

// if ($user_group_id) {
//     ldgr_get_template(
//         WDM_LDGR_PLUGIN_DIR . '/modules/templates/dynamic-group/ldgr-dynamic-group-dropdown.template.php',
//         [
//             'default_option'            => $default_option,
//             'group_ids'                 => $user_group_id,
//             'is_enabled_dynamic_course' => $is_enabled_dynamic_course,
//             'group_label'               => $group_label,
//             'course_label'              => $course_label,
//             'lower_group_label'         => $lower_group_label,
//             'ldgr_nonce'                => wp_create_nonce('ldgr_variation_nonce'),
//             'class' => 'ldgr_additional_seats_dropdown',
//         ]
//     );
// }
if (!is_user_logged_in()) {
    $product_title = get_the_title($product_id);

?>
    <script>
        jQuery(document).ready(function($) {
            const productTitle = '<?php echo esc_js($product_title); ?>';
            setTimeout(() => {
                const $field = jQuery('input[name="ldgr_group_name"]');
                $field.val("<?php echo $product_title ?: ''; ?>")
                    .trigger('input')
                    .trigger('change');
                // $field.prop('readonly', true);
            }, 500);
        });
    </script>
<?php
}
?>

<!-- custom additional seats ends  -->


<div class="<?php echo esc_html($group_section_classes); ?>" <?php echo ('individual' == $default_option) ? 'style="display:none;"' : ''; ?>>
    <label class="ldgr_group_name_switch" for="ldgr_group_name" style="display:none;">
        <strong><?php esc_html_e('Group Name', 'wdm_ld_group'); ?></strong>
    </label>
    <?php if (empty($variation_ids)) : ?>
        <input
            type="text"
            name="ldgr_group_name"
            value="<?php get_option('ldgr_autofill_group_name') == 'on' ? esc_html_e(get_the_title($product_id) . ' | ' . date('m/d/Y')) : ''; ?>"
            placeholder="<?php printf( /* translators: Group label */esc_html__('Enters a name for your %s', 'wdm_ld_group'), \LearnDash_Custom_Label::label_to_lower('group')); ?>"
            data-product-id="<?php echo esc_html($product_id); ?>"
            <?php echo empty($group_name) ? '' : 'readonly'; ?> />
    <?php else : ?>
        <?php foreach ($group_name as $variation => $details) : ?>
            <input
                id="<?php echo esc_html('ldgr_variation_' . $variation); ?>"
                class="ldgr_variation_group_options <?php echo esc_html($instance->check_for_default_variation_class($variation, $default_attributes)); ?>"
                type="<?php echo ($details['in_cart'] && empty($details['value'])) ? 'hidden' : 'text'; ?>"
                name="<?php echo esc_html('ldgr_group_name_' . $variation); ?>"
                value="<?php get_option('ldgr_autofill_group_name') == 'on' ? esc_html_e(get_the_title($product_id) . ' | ' . date('m/d/Y')) : ''; ?>"
                placeholder="<?php printf( /* translators: Group label */esc_html__('Enter a name for your %s', 'wdm_ld_group'), \LearnDash_Custom_Label::label_to_lower('group')); ?>"
                data-product-id="<?php echo esc_html($variation); ?>"
                <?php // echo empty( $details['value'] ) ? '' : 'readonly'; 
                ?> />
        <?php endforeach; ?>
    <?php endif; ?>
</div>



<?php



ldgr_get_template(
    WDM_LDGR_PLUGIN_DIR . '/modules/templates/ldgr-product-related-courses.template.php',
    [
        'group_label'             => $group_label,
        'courses_label'           => $courses_label,
        'product_courses'         => $product_courses,
        'def_course_image'        => $def_course_image,
        'display_product_courses' => get_option('ldgr_display_product_courses'),
    ]
);
?>