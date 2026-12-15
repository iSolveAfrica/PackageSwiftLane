<?php
/**
 * Notice Board: notices to employees (everyone, a department = role, or picked people)
 * or to clients (everyone or picked customers), with formatted text and one attachment.
 * Publishing posts staff notices for everyone into Chat's "Company announcements" and
 * queues WhatsApp / e-mail: staff follow their Chat 🔔 settings (announcements),
 * customers follow their own message preferences (helpers/comms.php).
 */
require_once __DIR__ . '/internal_chat_plus.php';

function nb_db(): PDO
{
    static $db = null;
    if ($db) return $db;
    $db = (new Conexion())->dbh;
    try {
        $db->query('SELECT 1 FROM cdb_notices LIMIT 1');
    } catch (Throwable $e) {
        $db->exec(file_get_contents(CDP_ROOT . '/migrations/2026_12_02_notice_board.sql'));
    }
    return $db;
}

function nb_q(string $sql, array $a = []): PDOStatement
{
    $q = nb_db()->prepare($sql);
    $q->execute($a);
    return $q;
}

function nb_canManage(): bool
{
    return ic_canAnnounce();
}

function nb_fileDir(): string
{
    $d = CDP_ROOT . '/uploads/notices';
    if (!is_dir($d)) @mkdir($d, 0750, true);
    if (!is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "Require all denied\nDeny from all\n");
    return $d;
}

/** Keep simple formatting only: paragraphs, bold/italic/underline/strike, lists, headings, links. */
function nb_clean(string $html): string
{
    $html = trim($html);
    if ($html === '') return '';
    $allowed = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'ol', 'ul', 'li', 'a', 'h3', 'h4', 'div', 'blockquote'];
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="nb">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $walk = function (DOMNode $n) use (&$walk, $allowed, $doc) {
        for ($c = $n->firstChild; $c; $c = $next) {
            $next = $c->nextSibling;
            if ($c instanceof DOMElement) {
                $tag = strtolower($c->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed'], true)) { $n->removeChild($c); continue; }
                $walk($c);
                if (!in_array($tag, $allowed, true)) {
                    while ($c->firstChild) $n->insertBefore($c->firstChild, $c);
                    $n->removeChild($c);
                    continue;
                }
                $href = $tag === 'a' ? trim($c->getAttribute('href')) : '';
                foreach (iterator_to_array($c->attributes) as $at) $c->removeAttribute($at->name);
                if ($tag === 'a' && preg_match('~^(https?://|mailto:)~i', $href)) {
                    $c->setAttribute('href', $href);
                    $c->setAttribute('target', '_blank');
                    $c->setAttribute('rel', 'noopener');
                }
            } elseif ($c instanceof DOMComment) {
                $n->removeChild($c);
            }
        }
    };
    $root = $doc->getElementById('nb');
    if (!$root) return htmlspecialchars(strip_tags($html), ENT_QUOTES, 'UTF-8');
    $walk($root);
    $out = '';
    foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
    return trim($out);
}

function nb_text(string $html): string
{
    $t = preg_replace(['~<br\s*/?>~i', '~</(p|div|li|h3|h4)>~i', '~<li>~i'], ["\n", "\n", '• '], $html);
    return trim(preg_replace("/\n{3,}/", "\n\n", html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8')));
}

/** Staff roles as departments: [id => name]. */
function nb_departments(): array
{
    $out = [];
    $ids = ic_roleIds();
    if (!$ids) return $out;
    foreach (nb_q('SELECT role_id, role_name FROM cdb_user_roles WHERE role_id IN (' . implode(',', array_map('intval', $ids)) . ') ORDER BY role_name')->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[(int) $r['role_id']] = (string) $r['role_name'];
    }
    return $out;
}

function nb_staff(): array
{
    $ids = ic_roleIds() ?: [0];
    return nb_q('SELECT id, fname, lname, userlevel, avatar FROM cdb_users WHERE active=1 AND userlevel IN (' . implode(',', array_map('intval', $ids)) . ') ORDER BY fname, lname')->fetchAll(PDO::FETCH_ASSOC);
}

function nb_clients(): array
{
    return nb_q('SELECT id, fname, lname, locker FROM cdb_users WHERE active=1 AND userlevel=1 ORDER BY fname, lname LIMIT 5000')->fetchAll(PDO::FETCH_ASSOC);
}

/** User ids a notice goes to. */
function nb_targets(array $n): array
{
    $picked = array_values(array_filter(array_map('intval', json_decode((string) ($n['recipients'] ?? ''), true) ?: [])));
    if ($picked) return $picked;
    if ($n['audience'] === 'clients') return array_map('intval', nb_q('SELECT id FROM cdb_users WHERE active=1 AND userlevel=1')->fetchAll(PDO::FETCH_COLUMN));
    if (!empty($n['role_id'])) return array_map('intval', nb_q('SELECT id FROM cdb_users WHERE active=1 AND userlevel=?', [(int) $n['role_id']])->fetchAll(PDO::FETCH_COLUMN));
    return array_map('intval', array_column(nb_staff(), 'id'));
}

/** Who a notice is for, in words. */
function nb_toLabel(array $n, array $depts): string
{
    $picked = json_decode((string) ($n['recipients'] ?? ''), true) ?: [];
    $who = $n['audience'] === 'clients' ? 'Clients' : 'Employees';
    if ($picked) return $who . ' · ' . count($picked) . ' selected';
    if ($n['audience'] !== 'clients' && !empty($n['role_id'])) return $who . ' · ' . ($depts[(int) $n['role_id']] ?? 'Department');
    return $who . ' · Everyone';
}

/** Can the signed-in person see this notice? */
function nb_visible(array $n, int $uid): bool
{
    if (nb_canManage()) return true;
    $isClient = sl_userIs('client');
    if (($n['audience'] === 'clients') !== $isClient) return false;
    $picked = array_map('intval', json_decode((string) ($n['recipients'] ?? ''), true) ?: []);
    if ($picked) return in_array($uid, $picked, true);
    if (!$isClient && !empty($n['role_id'])) return (int) ($_SESSION['userlevel'] ?? 0) === (int) $n['role_id'];
    return true;
}

/** Save a notice from the form; returns its id. */
function nb_save(array $in, ?array $file, int $uid): int
{
    $aud = ($in['audience'] ?? '') === 'clients' ? 'clients' : 'staff';
    $heading = trim((string) ($in['heading'] ?? ''));
    if ($heading === '' || mb_strlen($heading) > 200) throw new DomainException('Give the notice a heading (up to 200 characters).');
    $body = nb_clean((string) ($in['body'] ?? ''));
    if (mb_strlen($body) > 200000) throw new DomainException('The notice text is too long.');
    $role = $aud === 'staff' && (int) ($in['role_id'] ?? 0) > 0 ? (int) $in['role_id'] : null;
    if ($role !== null && !isset(nb_departments()[$role])) throw new DomainException('Choose a valid department.');
    $picked = array_values(array_unique(array_filter(array_map('intval', (array) ($in['recipients'] ?? [])))));
    if ($picked) {
        $valid = array_map('intval', $aud === 'clients' ? array_column(nb_clients(), 'id') : array_column(nb_staff(), 'id'));
        $picked = array_values(array_intersect($picked, $valid));
    }
    $fk = $fn = $fm = null;
    if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) throw new DomainException('The file did not upload. Check its size and try again.');
        if ($file['size'] > 15 * 1048576) throw new DomainException('Files can be up to 15 MB.');
        $fm = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ok = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'text/plain', 'text/csv',
            'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'];
        if (!in_array($fm, $ok, true)) throw new DomainException('Attach a PDF, image, Word, Excel, PowerPoint or text file.');
        $fk = bin2hex(random_bytes(20));
        if (!move_uploaded_file($file['tmp_name'], nb_fileDir() . '/' . $fk)) throw new RuntimeException('Cannot store the file.');
        $fn = preg_replace('/[\x00-\x1F\x7F\/\\\\]/', '', basename((string) $file['name'])) ?: 'attachment';
        $fn = mb_substr($fn, 0, 180);
    }
    nb_q('INSERT INTO cdb_notices(audience,heading,body,role_id,recipients,file_key,file_name,file_mime,created_by,created_at) VALUES(?,?,?,?,?,?,?,?,?,NOW())',
        [$aud, $heading, $body, $role, $picked ? json_encode($picked) : null, $fk, $fn, $fm, $uid]);
    return (int) nb_db()->lastInsertId();
}

/** Tell everyone the notice is for: Chat (staff, everyone), WhatsApp / e-mail per preferences. */
function nb_publish(int $id, int $uid, bool $chat, bool $send): void
{
    $n = nb_q('SELECT * FROM cdb_notices WHERE id=?', [$id])->fetch(PDO::FETCH_ASSOC);
    if (!$n) return;
    $text = nb_text($n['body']);
    $site = defined('SITE_URL') ? rtrim(SITE_URL, '/') . '/' : '';
    $link = $site . 'notice_board.php?id=' . $id;
    $everyoneStaff = $n['audience'] === 'staff' && empty($n['role_id']) && empty($n['recipients']);
    if ($chat && $everyoneStaff) {
        try {
            $s = new InternalChat(nb_db(), $uid, ic_roleIds());
            ic_plusInstall($s->db);
            $cid = ic_announceChat($s);
            $s->send($cid, bin2hex(random_bytes(12)), mb_substr("📌 NOTICE: " . $n['heading'] . "\n\n" . $text . ($n['file_name'] ? "\n\n📎 " . $n['file_name'] . ' — open the notice: ' . $link : ''), 0, 8000));
        } catch (Throwable $e) {
            error_log('Notice to chat failed: ' . $e->getMessage());
        }
    }
    if (!$send) return;
    $targets = array_values(array_diff(nb_targets($n), [$uid]));
    $task = function () use ($n, $targets, $text, $link) {
        try {
            require_once CDP_ROOT . '/helpers/comms.php';
            if (!function_exists('cdp_commQueueRaw')) return;
            $staff = $n['audience'] === 'staff';
            $s = $staff ? new InternalChat(nb_db(), 0, ic_roleIds()) : null;
            $snippet = mb_strlen($text) > 600 ? mb_substr($text, 0, 600) . '…' : $text;
            foreach (array_chunk($targets, 200) as $chunk) {
                $rows = nb_q('SELECT id,fname,email,phone FROM cdb_users WHERE id IN (' . implode(',', $chunk) . ')')->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $u) {
                    $p = $staff ? ic_prefs($s, (int) $u['id']) : ['announce_whatsapp' => true, 'announce_email' => true];
                    $o = ['event' => 'notice_board', 'kind' => 'transactional', 'name' => (string) $u['fname'],
                        'subject' => 'Notice: ' . $n['heading'], 'body' => "📌 Notice: " . $n['heading'] . "\n\n" . $snippet . "\n\nRead it: " . $link,
                        'dedupe' => 'notice:' . $n['id'] . ':' . $u['id']];
                    if ($p['announce_whatsapp'] && trim((string) $u['phone']) !== '') cdp_commQueueRaw($u['phone'], 'whatsapp', [], $o);
                    if ($p['announce_email'] && filter_var($u['email'], FILTER_VALIDATE_EMAIL)) cdp_commQueueRaw($u['email'], 'email', [], $o);
                }
            }
        } catch (Throwable $e) {
            error_log('Notice send failed: ' . $e->getMessage());
        }
    };
    if (is_file(CDP_ROOT . '/helpers/after_response.php')) {
        require_once CDP_ROOT . '/helpers/after_response.php';
        if (function_exists('cdp_afterResponse')) { cdp_afterResponse($task); return; }
    }
    $task();
}
