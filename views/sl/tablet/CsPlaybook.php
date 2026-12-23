<?php
/**
 * T-Playbooks (cs_playbook.php): saved replies and help articles, one beside the list. $d = sl_csPlaybookData(). Writing posts canned_save, canned_delete,
 * kb_save and kb_delete to ajax/support/admin_ajax.php; an article by someone who is not an administrator is kept as a draft by the server.
 */
include __DIR__ . '/_care.php';
$admin = !empty($d['isAdmin']);
$aj = 'ajax/support/admin_ajax.php';
$aud = ['public' => 'Everyone', 'customer' => 'Signed-in customers', 'staff' => 'Staff only'];
$items = [];
foreach ($d['canned'] as $c) $items['r' . $c['id']] = ['t' => $c['title'], 's' => $c['shortcut'] !== '' ? 'Type /' . $c['shortcut'] : 'Ready reply', 'g' => 'reply', 'i' => 'reply', 'x' => $c];
foreach ($d['kb'] as $a) $items['a' . $a['id']] = ['t' => $a['title'], 's' => 'Article' . ($a['category'] !== '' ? ', ' . strtolower($a['category']) : ''), 'g' => 'article', 'i' => preg_replace('/^i-/', '', ($d['kbIcon'])($a['category'])), 'x' => $a];
$sets = ['all' => $items, 'reply' => array_filter($items, fn($i) => $i['g'] === 'reply'), 'article' => array_filter($items, fn($i) => $i['g'] === 'article'), 'draft' => array_filter($items, fn($i) => ($i['x']['status'] ?? '') === 'draft')];
$show = isset($sets[$_GET['show'] ?? '']) ? $_GET['show'] : 'all';
$rows = $sets[$show];
$key = (string) ($_GET['open'] ?? (!empty($d['edit']['kb']) ? 'a' . $d['edit']['kb'] : (!empty($d['edit']['canned']) ? 'r' . $d['edit']['canned'] : array_key_first($rows))));
$o = $items[$key] ?? null;
$x = $o['x'] ?? null;
$mine = $x && $o['g'] === 'reply' && ($admin || (int) sl_scalar('SELECT created_by FROM cdb_cs_canned WHERE id = :i', [':i' => $x['id']], 0) === (int) $d['uid']);
$form = function (string $g, ?array $x) use ($aj, $admin, $aud, $d): string {
    $v = fn($k, $e = '') => h((string) ($x[$k] ?? $e));
    $f = '<form class="v2-shb" data-ca-form action="' . $aj . '" autocomplete="off"><input type="hidden" name="action" value="' . ($g === 'reply' ? 'canned_save' : 'kb_save') . '"><input type="hidden" name="id" value="' . (int) ($x['id'] ?? 0) . '"><label class="fld">Title<input name="title" required maxlength="160" value="' . $v('title') . '"></label><label class="fld">Text<textarea name="body" rows="9" required>' . $v('body') . '</textarea></label>';
    if ($g === 'reply') $f .= '<label class="fld">Short word<input name="shortcut" maxlength="40" value="' . $v('shortcut') . '" placeholder="Typed after / in a reply"></label>' . ($admin ? '<label class="rowx ca-ck"><input type="checkbox" name="shared" value="1"' . (!$x || !empty($x['shared']) ? ' checked' : '') . '>For the whole team</label>' : '');
    else {
        $f .= '<div class="ca-f"><label class="fld">About<input name="category" maxlength="60" list="kb-cat" value="' . $v('category') . '"></label><label class="fld">Who may read it<select name="audience">';
        foreach ($aud as $k => $l) $f .= '<option value="' . $k . '"' . (($x['audience'] ?? 'staff') === $k ? ' selected' : '') . '>' . $l . '</option>';
        $f .= '</select></label></div><datalist id="kb-cat">' . implode('', array_map(fn($c) => '<option value="' . h($c) . '">', $d['kbCategories'])) . '</datalist><label class="fld">Check it again on<input type="date" name="review_at" value="' . h(substr((string) ($x['review_at'] ?? ''), 0, 10)) . '"></label>';
        $f .= $admin ? '<label class="fld">State<select name="status">' . implode('', array_map(fn($k, $l) => '<option value="' . $k . '"' . (($x['status'] ?? 'draft') === $k ? ' selected' : '') . '>' . $l . '</option>', ['published', 'draft', 'retired'], ['In use', 'Draft', 'Taken away'])) . '</select></label>' : '<input type="hidden" name="status" value="draft">';
    }
    return $f . '<button type="submit" class="tbtn pri wide">' . ($x ? 'Save' : 'Add') . '</button></form>';
};
$can = !empty($d['ready']);
if ($can) {
    sl_phoneSheet('new-pick', 'New playbook', '<button type="button" class="mx-row" data-sheet="new-reply"><span class="mx-li"><i class="ic i-reply" aria-hidden="true"></i></span><span class="mx-rm"><b>Ready reply</b><small>Text to put into an answer</small></span></button><button type="button" class="mx-row" data-sheet="new-article"><span class="mx-li"><i class="ic i-book" aria-hidden="true"></i></span><span class="mx-rm"><b>Article</b><small>How something works</small></span></button>');
    sl_phoneSheet('new-reply', 'New ready reply', $form('reply', null));
    sl_phoneSheet('new-article', 'New article', $form('article', null));
}
if ($can) sl_phoneSheet('edit', 'Change', '<div data-ca-fill></div>');
$lines = $x ? preg_split('/\R/', trim((string) $x['body'])) : [];
$steps = array_values(array_filter($lines, fn($l) => preg_match('/^\s*\d+[.)]\s+\S/', $l)));
?>
<?= sl_tabletTop('Playbooks', count($d['canned']) . ' ready repl' . (count($d['canned']) === 1 ? 'y' : 'ies') . ' · ' . count($d['kb']) . ' article' . (count($d['kb']) === 1 ? '' : 's'), $can ? '<button type="button" class="tbtn pri" data-sheet="new-pick" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>New playbook</button>' : '') ?>
<main class="tc fit"><div class="sp3">
<section class="pn tl" data-tb-part="list" aria-label="Playbooks"><div class="top"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Search answers" placeholder="Search answers" autocomplete="off" data-ca-filter></label><?= ca_chips([['all', 'All', count($items)], ['reply', 'Replies', count($sets['reply'])], ['article', 'Articles', count($sets['article'])], ['draft', 'Drafts', count($sets['draft'])]], 'show', $show, 'Which playbooks', ['open', 'kb', 'canned'], 'all') ?></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($rows as $k => $i): $on = (string) $k === $key; $st = $i['x']['status'] ?? ''; $votes = ($i['x']['helpful'] ?? 0) + ($i['x']['not_helpful'] ?? 0); ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> data-tb-swap data-ca-row data-ca-more="<?= h(mb_substr(strip_tags($i['x']['body']), 0, 300)) ?>" href="<?= h(sl_url(['open' => $k, 'kb' => null, 'canned' => null])) ?>"><span class="gi<?= $i['g'] === 'article' ? ' blue' : '' ?>"><i class="ic i-<?= h($i['i']) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($i['t']) ?></b><small><?= h($i['s']) ?></small></span><?php if ($st === 'draft' || $st === 'retired'): ?><span class="sl-pill plain"><?= $st === 'draft' ? 'Draft' : 'Away' ?></span><?php elseif ($votes): ?><span class="rt"><b><?= round(100 * $i['x']['helpful'] / $votes) ?>%</b><span>helped</span></span><?php endif; ?></a><?php endforeach; ?><?php if (!$rows) echo ca_none('book', 'No playbooks here yet'); ?></div></section>
<section class="pn clip" data-tb-part="detail" aria-label="Playbook"><?php if (!$o): echo ca_none('book', 'No playbook chosen'); else: ?>
<div class="ca-h" style="border:0;padding-bottom:4px"><?= ca_up() ?><div class="ca-ht"><h2 style="font-size:22px;white-space:normal"><?= h($o['t']) ?></h2></div><?php if ($mine || $o['g'] === 'article'): ?><button type="button" class="mx-ib" data-ca-tpl="edit" aria-label="Change"><i class="ic i-edit" aria-hidden="true"></i></button><?php endif; ?></div>
<div class="ca-sd scr ca-rd"><?php if (count($steps) > 1): $n = 0; foreach ($lines as $l): if (trim($l) === '') continue; if (!in_array($l, $steps, true)): ?><p><?= h(strip_tags($l)) ?></p><?php else: ?><div class="ca-stepr"><span><?= ++$n ?></span><p><?= h(preg_replace('/^\s*\d+[.)]\s+/', '', $l)) ?></p></div><?php endif; endforeach; elseif ($o['g'] === 'reply'): ?><div class="say ca-bub"><div class="msg" data-ca-copytext><?= nl2br(h($x['body'])) ?></div></div><?php else: foreach (preg_split('/\R{2,}/', trim($x['body'])) as $p): ?><p><?= nl2br(h(strip_tags($p))) ?></p><?php endforeach; endif; ?></div>
<div class="ca-ft"><button type="button" class="tbtn" data-ca-copy="<?= h(strip_tags($x['body'])) ?>"><i class="ic i-copy" aria-hidden="true"></i>Copy the text</button><a class="tbtn pri" href="<?= h(sl_route('CsInbox')) ?>"><i class="ic i-ticket" aria-hidden="true"></i>Go to the inbox</a></div>
<?php if ($mine || $o['g'] === 'article'): ?><template data-ca-tplof="edit" data-title="<?= $o['g'] === 'reply' ? 'Change the reply' : 'Change the article' ?>"><?= $form($o['g'], $x) ?></template><?php endif; endif; ?></section>
<section class="pn scr<?= $o ? '' : ' hid' ?>" data-tb-part="side" aria-label="About"><?php if ($o): ?><div class="ph in"><h2>About</h2><?php if ($o['g'] === 'article' && $x['status'] === 'published' && $x['audience'] !== 'staff'): ?><span class="sl-pill delivered">Mr. GEE uses it</span><?php endif; ?></div><div class="ca-sd">
<?php if ($o['g'] === 'article'): $v = $x['helpful'] + $x['not_helpful']; echo ca_kv([['Who may read it', $aud[$x['audience']] ?? ucfirst($x['audience'])], ['State', ['published' => 'In use', 'draft' => 'Draft', 'retired' => 'Taken away'][$x['status']] ?? $x['status']], ['Helped', $v ? round(100 * $x['helpful'] / $v) . '% of ' . $v : 'No answers yet', $v ? 'up' : ''], ['Written by', (string) $x['owner']], ['Last changed', sl_date($x['updated_at'], 'j M Y')], ['Check again', $x['review_at'] ? sl_date($x['review_at'], 'j M Y') : '', !empty($x['needs_review']) ? 'wn' : '']]);
else: echo ca_kv([['Who may use it', $x['shared'] ? 'The whole team' : 'Only you'], ['Short word', $x['shortcut'] !== '' ? '/' . $x['shortcut'] : 'None']]); endif;
$near = array_slice(array_filter($items, fn($i, $k) => (string) $k !== $key && $i['g'] === $o['g'] && ($o['g'] === 'reply' || strcasecmp($i['x']['category'], $x['category']) === 0), ARRAY_FILTER_USE_BOTH), 0, 4, true);
if ($near): ?><div><div class="ph"><h2>Goes with this</h2></div><?php foreach ($near as $k => $i): ?><a class="lr" data-tb-swap href="<?= h(sl_url(['open' => $k, 'kb' => null, 'canned' => null])) ?>"><span class="gi<?= $i['g'] === 'article' ? ' blue' : '' ?>"><i class="ic i-<?= h($i['i']) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($i['t']) ?></b><small><?= h($i['s']) ?></small></span><i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php endforeach; ?></div><?php endif; ?>
<?php if ($mine || ($admin && $o['g'] === 'article' && $x['status'] !== 'retired')): ?><button type="button" class="tbtn bad wide" data-ca-post="<?= $aj ?>" data-ca-go="<?= h(sl_url(['open' => null, 'kb' => null, 'canned' => null])) ?>" data-p-action="<?= $o['g'] === 'reply' ? 'canned_delete' : 'kb_delete' ?>" data-p-id="<?= (int) $x['id'] ?>" data-sl-yes="<?= $o['g'] === 'reply' ? 'Delete the reply' : 'Take it away' ?>" data-sl-confirm="<?= $o['g'] === 'reply' ? 'Delete this ready reply? This cannot be undone.' : 'Take this article away? Nobody can read it any more. You can bring it back later.' ?>"><?= $o['g'] === 'reply' ? 'Delete' : 'Take it away' ?></button><?php endif; ?></div><?php endif; ?></section></div></main>
