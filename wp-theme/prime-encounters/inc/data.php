<?php
if (!defined('ABSPATH')) { exit; }

/* FAQ shown on the home page and on article pages. Also used for FAQPage structured data. */
function pe_faq_items() {
    return [
        ['How do I make a request?', 'Pictures can only be shared after you complete a verification and present your meeting request. If you are already a client of another trusted agency.'],
        ['Is it confidential?', 'Absolutely. Your details are never shared and all correspondence is deleted on request.'],
        ['Which cities do you cover?', 'London, Dubai, Paris, Milan, New York, Monaco and many more — and we arrange travel anywhere in the world.'],
        ['How long does it take?', 'Usually we reply within a few hours and arrange an introduction within one to three days.'],
        ['Can I travel together?', 'Yes, our Elite Travel Companion service is designed exactly for business trips and holidays.'],
        ['What about payment?', 'Our manager will explain the rates and payment options personally after verification.'],
    ];
}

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
        'home_title'     => 'Elite Introductions & Elite Travel Companion — Prime Encounters',
        'home_desc'      => 'Prime Encounters is an elite international introductions agency: discreet dating and travel companions in Dubai, London, New York, Milan and worldwide. Verified, private portfolios.',
        'og_image'       => 0,
        'hero'           => [],
    ];
    $o = get_option('pe_settings', []);
    return array_merge($d, is_array($o) ? array_filter($o, function ($v) { return $v !== '' && $v !== null; }) : []);
}
function pe_setting($k) { $s = pe_settings(); return $s[$k] ?? ''; }
