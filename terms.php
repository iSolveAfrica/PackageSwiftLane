<?php
// *************************************************************************
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *************************************************************************
// Public terms and conditions (Swift Lane design, plain page: views/sl/pages/Terms.php).
require_once 'loader.php';
$core = new Core();
require_once 'helpers/sl_view.php';
$site = (string) ($core->site_name ?? 'Swift Lane');
// The sections, shared by the web page (views/sl/pages/Terms.php) and the phone screen (views/sl/phone/Terms.php).
$sections = [
    ['Acceptance of terms', 'By accessing and using our website and services, you agree to be bound by these Terms and Conditions. If you disagree with any part of these terms, you should not use our site.'],
    ['Services', 'We provide shipping, tracking and logistics services under the conditions set out in these terms of use. We reserve the right to modify or discontinue any service without prior notice.'],
    ['User responsibility', 'The user is responsible for providing accurate information in all forms and processes on the site. Any attempt at fraud, information tampering, or misuse may result in account suspension.'],
    ['Intellectual property', 'All content on this site, including text, graphics and logos, is the property of ' . $site . ' or its respective owners and is protected by copyright law.'],
    ['Modifications', 'We reserve the right to modify these Terms at any time. Modifications will take effect as soon as they are published on the website.'],
    ['Governing law', 'These Terms are governed by the laws in effect in the country where our company is registered.'],
];
sl_render('Terms', ['title' => 'Terms and conditions', 'board' => '', 'plain' => true, 'robots' => 'index, follow', 'description' => 'The terms and conditions for using the Swift Lane website and shipping services.', 'canonical' => 'terms.php'], [
    'site' => $site,
    'email' => (string) ($core->site_email ?? ''),
    'sections' => $sections,
    'updated' => is_file(__FILE__) ? date('j M Y', filemtime(__FILE__)) : '',
]);
