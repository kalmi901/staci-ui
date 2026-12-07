<?php

defined('ABSPATH') || exit;

// Change this version whenever the published terms change.
const STACI_REGISTRATION_TERMS_VERSION = '1.0';

function staci_registration_terms_page() {
    $page = get_page_by_path('terms-and-conditions', OBJECT, 'page');
    if (!$page || $page->post_status !== 'publish' || $page->post_password !== ''
        || !has_shortcode($page->post_content, 'staci_registration_terms')) {
        return null;
    }

    return $page;
}

function staci_render_registration_terms() {
    ob_start();
    require __DIR__ . '/terms-and-conditions.html';
    return ob_get_clean();
}

add_shortcode('staci_registration_terms', 'staci_render_registration_terms');

function staci_allow_public_registration_terms($bypass) {
    $page = staci_registration_terms_page();

    return $bypass || ($page && is_page($page->ID));
}

add_filter('v_forcelogin_bypass', 'staci_allow_public_registration_terms');

function staci_registration_terms_accepted() {
    return ($_POST['staci_terms_version'] ?? null) === STACI_REGISTRATION_TERMS_VERSION;
}

function staci_render_registration_terms_field() {
    $page = staci_registration_terms_page();
    if (!$page) {
        echo '<p>' . esc_html__('Registration is temporarily unavailable because the terms and conditions cannot be displayed.', 'staci-tool') . '</p>';
        return;
    }
    ?>
    <p class="staci-registration-terms">
        <label for="staci_terms_version">
            <input id="staci_terms_version" name="staci_terms_version" type="checkbox"
                value="<?php echo esc_attr(STACI_REGISTRATION_TERMS_VERSION); ?>" required
                <?php checked(staci_registration_terms_accepted()); ?>>
            <?php esc_html_e('I have read and accept the Terms and Conditions.', 'staci-tool'); ?>
        </label>
        <a href="<?php echo esc_url(get_permalink($page)); ?>" target="_blank" rel="noopener">
            <?php esc_html_e('Read the Terms and Conditions (opens in a new tab)', 'staci-tool'); ?>
        </a>
    </p>
    <?php
}

add_action('register_form', 'staci_render_registration_terms_field');

function staci_validate_registration_terms($errors) {
    if (!staci_registration_terms_page()) {
        $errors->add('staci_terms_unavailable', __('Registration is temporarily unavailable because the terms and conditions cannot be displayed.', 'staci-tool'));
    } elseif (!staci_registration_terms_accepted()) {
        $errors->add('staci_terms_required', __('Please read and accept the Terms and Conditions to register.', 'staci-tool'));
    }

    return $errors;
}

add_filter('registration_errors', 'staci_validate_registration_terms');

function staci_record_registration_terms($user_id) {
    if (staci_registration_terms_accepted()) {
        update_user_meta($user_id, 'staci_registration_terms_acceptance', array(
            'version' => STACI_REGISTRATION_TERMS_VERSION,
            'accepted_at_utc' => gmdate('c'),
        ));
    }
}

add_action('register_new_user', 'staci_record_registration_terms');
