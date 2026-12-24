<?php
/**
 * Office sign-in geofence, exemptions and appraisal scoring (no database).
 *
 *   php tests/hrm/access_test.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('CDP_ROOT', dirname(__DIR__, 2));
require_once CDP_ROOT . '/helpers/hr_access.php';
require_once CDP_ROOT . '/helpers/ops_db.php';

$pass = 0;
$fail = 0;
function eq($label, $expected, $actual)
{
    global $pass, $fail;
    if ($expected === $actual) {
        $pass++;
        return;
    }
    $fail++;
    fwrite(STDERR, "FAIL {$label}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n");
}

// distance: 0.0005 deg of latitude is ~55.6 m anywhere
eq('distance 0.0005 deg lat ~ 55.6 m', 56, (int) round(hr_geoDistance(5.6037, -0.1870, 5.6042, -0.1870)));
eq('distance zero', 0, (int) round(hr_geoDistance(5.6, -0.18, 5.6, -0.18)));
eq('Accra to Kumasi ~ 200 km', 200, (int) round(hr_geoDistance(5.6037, -0.1870, 6.6885, -1.6244) / 1000));

$office = [['branch_id' => 1, 'name' => 'Accra HQ', 'lat' => 5.6037, 'lng' => -0.1870, 'radius_m' => null]];
$us = ['branch_id' => 2, 'name' => 'US Office', 'lat' => 40.7357, 'lng' => -74.1724, 'radius_m' => 80];
$cfg = ['radius_m' => 50, 'max_accuracy_m' => 100, 'unassigned' => 'allow'];

$d = hr_geoDecide($office, 5.60390, -0.18700, 10, $cfg);   // ~22 m away
eq('inside 50 m', true, $d['ok']);
eq('inside: branch', 1, $d['branch_id']);
$d = hr_geoDecide($office, 5.60460, -0.18700, 5, $cfg);    // ~100 m, accuracy 5
eq('100 m away refused', false, $d['ok']);
eq('refusal reason', 'outside', $d['reason']);
eq('distance reported', 100, $d['distance_m']);
$d = hr_geoDecide($office, 5.60410, -0.18700, 20, $cfg);   // ~44.5 m
eq('44 m inside', true, $d['ok']);
$d = hr_geoDecide($office, 5.60430, -0.18700, 20, $cfg);   // ~66.7 m, accuracy 20 -> within 50 + 20
eq('66 m with 20 m accuracy is accepted', true, $d['ok']);
$d = hr_geoDecide($office, 5.60430, -0.18700, 5, $cfg);    // same spot, precise fix
eq('66 m with 5 m accuracy is refused', false, $d['ok']);
$d = hr_geoDecide($office, 5.60390, -0.18700, 500, $cfg);
eq('imprecise location refused', 'low_accuracy', $d['reason']);
$d = hr_geoDecide($office, null, null, 0, $cfg);
eq('no location refused', 'no_location', $d['reason']);
$d = hr_geoDecide($office, 'abc', '1', 0, $cfg);
eq('garbage location refused', false, $d['ok']);
$d = hr_geoDecide([], 5.6, -0.18, 10, $cfg);
eq('no office + allow', true, $d['ok']);
$d = hr_geoDecide([], 5.6, -0.18, 10, ['unassigned' => 'block'] + $cfg);
eq('no office + block', false, $d['ok']);
$both = array_merge($office, [$us]);
$d = hr_geoDecide($both, 40.73590, -74.17240, 15, $cfg);   // ~22 m from the US office
eq('US office: signs in at the nearest assigned office', 2, $d['branch_id']);
eq('US office ok', true, $d['ok']);
$d = hr_geoDecide($both, 40.73630, -74.17240, 5, $cfg);    // ~67 m: US office radius 80 m
eq('office own radius (80 m) wins over default', true, $d['ok']);

// who is affected: admins and super admins never; customers never; drivers only by setting
$c = ['drivers' => false];
eq('super admin exempt', false, hr_accessApplies(4, false, $c));
eq('admin exempt', false, hr_accessApplies(3, false, $c));
eq('staff applies', true, hr_accessApplies(2, false, $c));
eq('driver exempt by default', false, hr_accessApplies(1, false, $c));
eq('driver when switched on', true, hr_accessApplies(1, false, ['drivers' => true]));
eq('agency never', false, hr_accessApplies(1, true, ['drivers' => true]));
eq('customer never', false, hr_accessApplies(0, false, ['drivers' => true]));

// paths open before the office sign-in
eq('login open', true, hr_accessOpenPath('login.php'));
eq('logout open', true, hr_accessOpenPath('logout.php'));
eq('sign-in page open', true, hr_accessOpenPath('hr_signin.php'));
eq('sign-in endpoint open', true, hr_accessOpenPath('ajax/hrm/signin_ajax.php'));
eq('dashboard blocked', false, hr_accessOpenPath('index.php'));
eq('other ajax blocked', false, hr_accessOpenPath('ajax/hrm/hrm_ajax.php'));
eq('a page merely starting with "login" is not open', false, hr_accessOpenPath('loginhistory_admin.php'));

// appraisal scoring
require_once CDP_ROOT . '/helpers/hr_people.php';
eq('weighted score', 3.6, hr_appraisalScore([['weight' => 60, 'score' => 4], ['weight' => 40, 'score' => 3]]));
eq('unscored KPIs ignored', 4.0, hr_appraisalScore([['weight' => 50, 'score' => 4], ['weight' => 50, 'score' => '']]));
eq('no scores', null, hr_appraisalScore([['weight' => 50]]));
$bands = '4.5:Outstanding,3.5:Exceeds expectations,2.5:Meets expectations,1.5:Below expectations,0:Unsatisfactory';
eq('rating 3.6', 'Exceeds expectations', hr_ratingFor(3.6, $bands));
eq('rating 4.5', 'Outstanding', hr_ratingFor(4.5, $bands));
eq('rating 1.0', 'Unsatisfactory', hr_ratingFor(1.0, $bands));

echo "access and people: {$pass} passed, {$fail} failed\n";
exit($fail ? 1 : 0);
