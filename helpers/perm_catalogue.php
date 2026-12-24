<?php
/**
 * Every permission the menu asks for is in the permission catalogue (cdb_user_module_actions), so it can be
 * granted to a role, a department or one person, even on a server where a migration that adds it was never run.
 *
 * Adds catalogue entries only: nobody is granted anything here (super admins already pass every check).
 * Called by the screens that grant permissions (manage_permissions.php, permission_catalogue.php), at most once
 * an hour per PHP process + session.
 */
require_once __DIR__ . '/sl_nav.php';

if (!function_exists('sl_permEnsureCatalogue')) {

    /** Permission keys the app checks that are not role names or capability flags. */
    function sl_permRequired(): array
    {
        $want = [
            // Insights › Forensics (migrations/2026_12_15_forensics.sql)
            'view_forensics' => 'Forensics: trace packages, staff, customers and days across every log',
            'use_forensics_ai' => 'Forensics: ask Mr. GEE for written summaries',
        ];
        $groups = array_merge(sl_navStaff(), function_exists('sl_navCustomer') ? sl_navCustomer() : []);
        foreach ($groups as $g) {
            foreach ($g['items'] ?? [] as $item) {
                foreach (array_merge([$item], $item['children'] ?? []) as $it) {
                    foreach ((array) ($it['perm'] ?? []) as $p) {
                        $p = (string) $p;
                        // role names and capability flags (ai:use, cs:manage ...) are not catalogue permissions
                        if ($p === '' || strpos($p, ':') !== false || in_array($p, ['superadmin', 'admin', 'client', 'driver'], true)) {
                            continue;
                        }
                        $want[$p] = $want[$p] ?? ('Open ' . $g['label'] . ' › ' . $it['label']);
                    }
                }
            }
        }
        return $want;
    }

    /** Adds the missing keys. Returns the keys added. */
    function sl_permEnsureCatalogue(bool $force = false): array
    {
        if (!$force && !empty($_SESSION['sl_perm_cat_at']) && time() - (int) $_SESSION['sl_perm_cat_at'] < 3600) {
            return [];
        }
        $_SESSION['sl_perm_cat_at'] = time();
        try {
            $pdo = (new Conexion)->dbh;
            $have = array_flip($pdo->query('SELECT action_name FROM cdb_user_module_actions')->fetchAll(PDO::FETCH_COLUMN));
            $missing = array_diff_key(sl_permRequired(), $have);
            if (!$missing) {
                return [];
            }
            $mod = $pdo->query("SELECT id FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI' LIMIT 1")->fetchColumn();
            if (!$mod) {
                $pdo->exec("INSERT INTO cdb_user_module_permissions (module_name, description) VALUES ('SWIFTLANE_UI', 'Swift Lane interface, logs, finance and warehouse permissions')");
                $mod = $pdo->lastInsertId();
            }
            $ins = $pdo->prepare('INSERT INTO cdb_user_module_actions (module_id, action_name, description_module) SELECT ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions WHERE action_name = ?)');
            foreach ($missing as $key => $desc) {
                $ins->execute([(int) $mod, $key, mb_substr($desc, 0, 255), $key]);
            }
            return array_keys($missing);
        } catch (Throwable $e) {
            error_log('SL_PERM_CATALOGUE ' . $e->getMessage());
            return [];
        }
    }
}
