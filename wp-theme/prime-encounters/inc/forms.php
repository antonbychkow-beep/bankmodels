<?php
if (!defined('ABSPATH')) { exit; }

/* Contact and newsletter forms. Submissions are e-mailed and NOT stored in the database. */
add_action('wp_ajax_nopriv_pe_enquiry', 'pe_handle_enquiry');
add_action('wp_ajax_pe_enquiry', 'pe_handle_enquiry');
add_action('wp_ajax_nopriv_pe_subscribe', 'pe_handle_subscribe');
add_action('wp_ajax_pe_subscribe', 'pe_handle_subscribe');

function pe_form_guard() {
    if (!empty($_POST['website'])) { wp_send_json_success(); }               // honeypot: pretend success
    $ip  = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'x';
    $key = 'pe_rl_' . md5($ip);
    $n   = (int) get_transient($key);
    if ($n >= 8) { wp_send_json_error(['message' => 'Too many requests. Please try again in an hour.'], 429); }
    set_transient($key, $n + 1, HOUR_IN_SECONDS);
}
function pe_recipient() {
    $r = pe_setting('recipient');
    return $r ?: (pe_setting('email') ?: get_option('admin_email'));
}
function pe_clean_line($v, $max = 200) {
    $v = sanitize_text_field(wp_unslash($v ?? ''));
    return mb_substr(str_replace(["\r", "\n"], ' ', $v), 0, $max);
}

function pe_handle_enquiry() {
    pe_form_guard();
    $name  = pe_clean_line($_POST['name'] ?? '', 120);
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $phone = pe_clean_line($_POST['phone'] ?? '', 60);
    $msg   = mb_substr(sanitize_textarea_field(wp_unslash($_POST['message'] ?? '')), 0, 4000);
    if ($name === '' || !is_email($email)) {
        wp_send_json_error(['message' => 'Please enter your name and a valid email address.'], 400);
    }
    $body = "New private enquiry\n\nName: $name\nEmail: $email\nPhone: $phone\n\nMessage:\n$msg\n";
    $ok = wp_mail(pe_recipient(), 'New private enquiry — ' . PE_BRAND, $body, ['Reply-To: ' . $name . ' <' . $email . '>']);
    if (!$ok) { wp_send_json_error(['message' => 'Sorry, we could not send your request. Please email us directly.'], 500); }
    wp_send_json_success();
}

function pe_handle_subscribe() {
    pe_form_guard();
    $name  = pe_clean_line($_POST['name'] ?? '', 120);
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    if (!is_email($email)) { wp_send_json_error(['message' => 'Please enter a valid email address.'], 400); }
    /* Hook for a newsletter service (e.g. EmailOctopus): add_action('pe_new_subscriber', fn($email, $name) => ...) */
    do_action('pe_new_subscriber', $email, $name);
    $ok = wp_mail(pe_recipient(), 'New newsletter subscriber — ' . PE_BRAND, "Name: $name\nEmail: $email\n", ['Reply-To: ' . $email]);
    if (!$ok) { wp_send_json_error(['message' => 'Sorry, we could not subscribe you right now. Please try again later.'], 500); }
    wp_send_json_success();
}
