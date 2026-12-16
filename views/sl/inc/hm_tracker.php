<?php
/**
 * Activity monitor tracker on every page (customers, staff, riders and signed-out visitors): see helpers/heatmap.php.
 * Included by the page shells (shell_end, plain_end, phone/_end, legacy topbar, sign-in pages). Off when the setting
 * "hm_enabled" is "0"; the monitor's own pages are tracked without a page recording.
 */
if (!empty($GLOBALS['slHmDone'])) return;
$GLOBALS['slHmDone'] = true;
require_once CDP_ROOT . '/helpers/heatmap.php';
$hmOn = true;
if (function_exists('sl_slSetting')) {
    try { $hmOn = (string) sl_slSetting('hm_enabled', '1') !== '0'; } catch (Throwable $e) { $hmOn = true; }
}
$hmTok = $hmOn ? hm_token() : '';
if ($hmTok !== ''):
    $hmRoot = function_exists('sl_pwa_root') ? sl_pwa_root() : '';
    $hmBoard = (string) ($slPage['board'] ?? '');
    $hmCfg = ['url' => $hmRoot . 'ajax/sl/hm_collect.php', 'tok' => $hmTok, 'lib' => cdp_asset($hmRoot . 'assets/vendor/rrweb/rrweb-record-2.2.2.min.js'),
        'idle' => HM_IDLE_SECONDS, 'rec' => $hmBoard !== 'Monitor' && basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) !== 'monitor.php' && empty($GLOBALS['slProtected'])]; // protected areas: actions only, never a page recording
?>
<script>window.SL_HM = <?= json_encode($hmCfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;</script>
<script defer src="<?= h(cdp_asset($hmRoot . 'dataJs/sl/hm_tracker.js')) ?>"></script>
<?php endif;
