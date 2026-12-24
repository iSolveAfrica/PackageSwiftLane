<?php
/** Unknown address (ErrorDocument 404 in .htaccess). Uses no database, so it also works when that is down. */
require_once __DIR__ . '/helpers/error_page.php';
cdp_errorPage(404, 'This page is not here', 'The address may be old or typed wrong. Track a parcel or sign in to carry on.', ['Track a parcel' => 'track.php', 'Sign in' => 'login.php']);
