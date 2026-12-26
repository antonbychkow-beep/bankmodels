<?php
if (!defined('ABSPATH')) { exit; }

/* Default hero slides: theme images. Replace them in Settings > Prime Encounters. */
function pe_default_hero() {
    return [
        ['alt' => 'Couple at the helm of a sailing yacht at sunset', 'desktop' => 'hero-1', 'w' => 1920, 'h' => 1072],
        ['alt' => 'Couple walking along a tropical beach at golden hour', 'desktop' => 'hero-2', 'w' => 1672, 'h' => 941],
        ['alt' => 'Couple admiring art in a private gallery', 'desktop' => 'hero-3', 'w' => 1678, 'h' => 937],
    ];
}

function pe_settings() {
    $d = [
        'email'          => 'info@primeencounters.com',
        'recipient'      => '',
        'x'              => 'https://x.com/Bankmodels1',
        'pinterest'      => 'https://www.pinterest.co.uk/bankmodelsagency/',
        'mastodon'       => 'https://mastodon.social/@bankmodels1',
        'substack'       => 'https://bankmodelsagency.substack.com/',
        'home_title'     => 'Elite Introductions & Travel Companion — Prime Encounters',
        'home_desc'      => 'Elite international introductions and discreet travel companions in Dubai, London, New York, Milan and worldwide. Verified, private portfolios.',
        'f_news_title'   => 'GET THE NEWS',
        'f_news_sub'     => 'BE THE FIRST TO RECEIVE THE NEWS',
        'f_about_title'  => 'EXCLUSIVE & DISCREET',
        'f_about_text'   => 'Prime Encounters is a luxury introductions agency offering elite companionship and discreet connections worldwide.',
        'f_touch_title'  => 'GET IN TOUCH',
        'f_touch_btn'    => 'PRIVATE ENQUIRY',
        'm_enq_top'      => 'PRIVATE ENQUIRY',
        'm_enq_title'    => 'Thank you',
        'm_enq_text'     => 'Your request has been sent. Our concierge will contact you personally within 24 hours, in complete confidence.',
        'm_sub_top'      => 'THE JOURNAL',
        'm_sub_title'    => 'Welcome',
        'm_sub_text'     => 'You are subscribed. Expect our finest stories and private invitations — never more than twice a month.',
        'm_close'        => 'CLOSE',
        'og_image'       => 0,
        'hero'           => [],
    ];
    $o = get_option('pe_settings', []);
    return array_merge($d, is_array($o) ? array_filter($o, function ($v) { return $v !== '' && $v !== null; }) : []);
}
function pe_setting($k) { $s = pe_settings(); return $s[$k] ?? ''; }
