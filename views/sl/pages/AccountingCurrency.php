<?php /** Authorized USD / GHS entry-date preview. */ ?>
<section class="sl-card">
    <h1>Accounting</h1>
    <p>Accounting currency is GHS. Shipment source amounts are USD.</p>
    <h2>Entry-date conversion</h2>
    <p>Preview the recorded rate for an entry date. Historical dates use the last recorded rate effective by the end of that day. Today uses the rate effective now.</p>
    <form method="get" action="accounting.php">
        <label>USD amount <input class="sl-in" name="amount" inputmode="decimal" required value="<?= h($d['amount']) ?>"></label>
        <label>Entry date <input class="sl-in" name="date" type="date" required max="<?= h(date('Y-m-d')) ?>" value="<?= h($d['date']) ?>"></label>
        <button class="sl-btn" type="submit">Preview conversion</button>
    </form>
    <?php if ($d['error'] !== ''): ?>
        <p role="alert"><?= h($d['error']) ?></p>
    <?php elseif ($d['conversion']): $conversion = $d['conversion']; ?>
        <dl>
            <dt>Source amount</dt><dd>USD <?= h(number_format($conversion['usd_minor'] / 100, 2)) ?></dd>
            <dt>Accounting amount</dt><dd>GHS <?= h(number_format($conversion['ghs_minor'] / 100, 2)) ?></dd>
            <dt>GHS per USD</dt><dd><?= h($conversion['rate']) ?></dd>
            <dt>Rate effective from</dt><dd><?= h($conversion['effective_at']) ?></dd>
        </dl>
        <p>This is a conversion preview. Posting and historical migration are pending implementation.</p>
    <?php endif; ?>
</section>
