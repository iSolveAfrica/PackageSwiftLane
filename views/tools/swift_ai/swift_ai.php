<?php
// *************************************************************************
// * AI Assistant (staff) - see swift_ai.php and helpers/swift_ai.php.     *
// * Tabs: Overview, Conversations, What it knows, Questions to answer,    *
// * Try it, Settings (admins). Behaviour: dataJs/swift_ai_admin.js.       *
// *************************************************************************

require_once __DIR__ . '/../../../helpers/swift_ai.php';
require_once __DIR__ . '/../../../helpers/dashboard_data.php';

$userData  = $user->cdp_getUserData();
$e         = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$canManage = swiftai_canManage($user);
swiftai_ensureTables();
$set       = swiftai_settingsAll();
$keyFromEnv = swiftai_apiKeyFromEnv();
$keySaved  = trim((string) $set['api_key']) !== '';
$tab       = preg_replace('/[^a-z]/', '', (string) ($_GET['tab'] ?? 'overview'));
?>
<!DOCTYPE html>
<html dir="<?php echo $direction_layout; ?>" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/<?php echo $core->favicon ?>">
    <title>AI Assistant | <?php echo $core->site_name ?></title>
    <?php include 'views/inc/head_scripts.php'; ?>
</head>

<body>
    <?php include 'views/inc/preloader.php'; ?>
    <div id="main-wrapper">
        <?php include 'views/inc/topbar.php'; ?>
        <?php include 'views/inc/left_sidebar.php'; ?>

        <div class="page-wrapper">
            <?php cdp_pageHeader('AI Assistant', ['sub' => 'Customer chat']); ?>

            <div class="container-fluid" id="swl-aiadm" data-tab="<?php echo $e($tab); ?>" data-manage="<?php echo $canManage ? '1' : '0'; ?>">
                <div id="resultados_ajax"></div>

                <div class="swl-aiadm-tabs" role="tablist">
                    <button type="button" class="btn btn-secondary" data-tab="overview">Overview</button>
                    <button type="button" class="btn btn-secondary" data-tab="inbox">Conversations <span class="swl-aiadm-tag is-unread" id="ai-waiting-badge" hidden>0</span></button>
                    <button type="button" class="btn btn-secondary" data-tab="knowledge">What it knows</button>
                    <button type="button" class="btn btn-secondary" data-tab="gaps">Questions to answer <span class="swl-aiadm-tag" id="ai-gaps-badge" hidden>0</span></button>
                    <button type="button" class="btn btn-secondary" data-tab="try">Try it</button>
                    <?php if ($canManage) { ?>
                    <button type="button" class="btn btn-secondary" data-tab="settings">Settings</button>
                    <?php } ?>
                </div>

                <!-- Overview -->
                <div class="swl-aiadm-pane" data-pane="overview">
                    <div class="card">
                        <div class="card-body">
                            <div class="swl-aiadm-state">
                                <span class="swl-aiadm-dot" id="ai-dot"></span>
                                <div class="flex-grow-1">
                                    <h4 class="card-title mb-1" id="ai-state-title">Checking…</h4>
                                    <div class="text-muted" id="ai-state-note"></div>
                                </div>
                                <?php if ($canManage) { ?>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="ai-enabled-switch" <?php echo $set['enabled'] === '1' ? 'checked' : ''; ?>>
                                    <label class="custom-control-label" for="ai-enabled-switch">Chat on for customers</label>
                                </div>
                                <?php } ?>
                            </div>
                            <div class="alert alert-warning mt-3 mb-0" id="ai-last-error" hidden></div>
                        </div>
                    </div>

                    <div class="row">
                        <?php
                        $k = function ($id, $label, $icon, $sub = '') {
                            cdp_dashKpi(['label' => $label, 'icon' => $icon, 'value' => '<span id="' . $id . '">–</span>', 'sub' => $sub, 'col' => 'col-md-6 col-xl-3']);
                        };
                        $k('k-chats', 'Chats (30 days)', 'solar:chat-round-dots-linear');
                        $k('k-aionly', 'Answered by AI alone', 'solar:magic-stick-3-linear', 'no person needed');
                        $k('k-waiting', 'Waiting for a person', 'solar:user-speak-linear');
                        $k('k-rating', 'Helpful ratings', 'solar:like-linear');
                        $k('k-known', 'Answers it knows', 'solar:book-2-linear');
                        $k('k-learned', 'Learned (30 days)', 'solar:graph-up-linear', 'from your team\'s replies');
                        $k('k-gaps', 'Questions to answer', 'solar:question-circle-linear');
                        $k('k-replies', 'AI replies (30 days)', 'solar:reply-linear');
                        ?>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <h4 class="card-title">How it gets better</h4>
                            <ul class="mb-0">
                                <li>When the assistant hands a chat over and someone on the team replies, it turns the answer into a general question and answer it can reuse with every customer. Personal details are left out.</li>
                                <li>Questions it could not answer are listed under <strong>Questions to answer</strong>. Type the answer once, and it uses that answer from then on.</li>
                                <li>Customers rate each reply with a thumbs up or down. Answers that help are used more often; a thumbs down offers the customer a person straight away.</li>
                                <li>Add anything customers often ask about (rates, opening hours, drop-off points, shipping times) under <strong>What it knows</strong>, or in <strong>Settings &gt; Business information</strong>.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Conversations -->
                <div class="swl-aiadm-pane" data-pane="inbox">
                    <div class="card">
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-4 mb-2">
                                    <select class="custom-select" id="ai-inbox-filter">
                                        <option value="open">Needs the team</option>
                                        <option value="waiting">Waiting for a reply</option>
                                        <option value="mine">Mine</option>
                                        <option value="ai">With the assistant</option>
                                        <option value="closed">Closed</option>
                                        <option value="all">All</option>
                                    </select>
                                </div>
                                <div class="col-md-8 mb-2">
                                    <input type="text" class="form-control" id="ai-inbox-search" placeholder="Search customer, locker or message">
                                </div>
                            </div>
                            <div class="swl-aiadm-inbox">
                                <div class="swl-aiadm-chats" id="ai-chats"></div>
                                <div class="swl-aiadm-thread" id="ai-thread">
                                    <div class="swl-aiadm-empty">Pick a chat on the left.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- What it knows -->
                <div class="swl-aiadm-pane" data-pane="knowledge">
                    <div class="card">
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-4 mb-2">
                                    <select class="custom-select" id="ai-kn-status">
                                        <option value="approved">In use</option>
                                        <option value="pending">Waiting for approval</option>
                                        <option value="rejected">Not used</option>
                                    </select>
                                </div>
                                <div class="col-md-5 mb-2">
                                    <input type="text" class="form-control" id="ai-kn-search" placeholder="Search questions and answers">
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button type="button" class="btn btn-primary btn-block" id="ai-kn-add">Add an answer</button>
                                </div>
                            </div>
                            <div id="ai-kn-list"></div>
                        </div>
                    </div>
                </div>

                <!-- Questions to answer -->
                <div class="swl-aiadm-pane" data-pane="gaps">
                    <div class="card">
                        <div class="card-body">
                            <p class="text-muted">Customers asked these and the assistant did not know the answer. Answer each one once; the assistant uses your answer from then on.</p>
                            <div id="ai-gap-list"></div>
                        </div>
                    </div>
                </div>

                <!-- Try it -->
                <div class="swl-aiadm-pane" data-pane="try">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <label for="ai-try-customer">See it as this customer (optional)</label>
                                    <select class="form-control" id="ai-try-customer"></select>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label>&nbsp;</label>
                                    <div class="text-muted">Without a customer it answers as it would to a new customer with no shipments. Nothing you type here is saved or sent to customers.</div>
                                </div>
                            </div>
                            <div class="swl-aiadm-try mt-2" id="ai-try-log"></div>
                            <div class="d-flex mt-2" style="gap: 8px;">
                                <textarea class="form-control" id="ai-try-input" rows="2" placeholder="Ask what a customer would ask, e.g. Where is my package?"></textarea>
                                <button type="button" class="btn btn-primary" id="ai-try-send">Send</button>
                                <button type="button" class="btn btn-secondary" id="ai-try-clear">Clear</button>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($canManage) { ?>
                <!-- Settings -->
                <div class="swl-aiadm-pane" data-pane="settings">
                    <form id="ai-settings" autocomplete="off">
                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title">Connection</h4>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="ai-api-key">Claude API key</label>
                                            <?php if ($keyFromEnv) { ?>
                                                <input type="text" class="form-control" disabled value="Set on the server (ANTHROPIC_API_KEY)">
                                            <?php } else { ?>
                                                <input type="password" class="form-control" id="ai-api-key" name="api_key" placeholder="<?php echo $keySaved ? 'Saved. Type a new key to replace it' : 'sk-ant-...'; ?>">
                                                <small class="form-text text-muted">From console.anthropic.com &gt; API keys. Stored on this server and never shown again.</small>
                                            <?php } ?>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label for="ai-model">Model</label>
                                            <select class="custom-select" id="ai-model" name="model">
                                                <?php foreach (swiftai_models() as $id => $label) { ?>
                                                    <option value="<?php echo $e($id); ?>" <?php echo $set['model'] === $id ? 'selected' : ''; ?>><?php echo $e($label); ?></option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label for="ai-effort">Thinking</label>
                                            <select class="custom-select" id="ai-effort" name="effort">
                                                <option value="low" <?php echo $set['effort'] === 'low' ? 'selected' : ''; ?>>Quick replies</option>
                                                <option value="medium" <?php echo $set['effort'] === 'medium' ? 'selected' : ''; ?>>Balanced</option>
                                                <option value="high" <?php echo $set['effort'] === 'high' ? 'selected' : ''; ?>>Most careful (slower)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
                                    <button type="button" class="btn btn-secondary" id="ai-test">Test connection</button>
                                    <?php if ($keySaved && !$keyFromEnv) { ?>
                                        <button type="button" class="btn btn-outline-secondary delete" id="ai-clear-key">Remove saved key</button>
                                    <?php } ?>
                                    <span id="ai-test-result" class="text-muted"></span>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title">How it talks to customers</h4>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="ai-name">Name</label>
                                            <input type="text" class="form-control" id="ai-name" name="assistant_name" maxlength="80" value="<?php echo $e($set['assistant_name']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="form-group">
                                            <label for="ai-greeting">First message</label>
                                            <input type="text" class="form-control" id="ai-greeting" name="greeting" maxlength="600" value="<?php echo $e($set['greeting']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-group">
                                            <label for="ai-info">Business information</label>
                                            <textarea class="form-control" id="ai-info" name="business_info" rows="10" maxlength="30000" placeholder="Opening hours, office and drop-off addresses, phone and WhatsApp numbers, air and sea rates, shipping times, payment methods, prohibited items, storage fees..."><?php echo $e($set['business_info']); ?></textarea>
                                            <small class="form-text text-muted">The assistant always knows this. It only states facts from here, from its answers, and from the customer's own records.</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title">Learning and limits</h4>
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="form-group">
                                            <label for="ai-learn">Answers learned from the team's replies</label>
                                            <select class="custom-select" id="ai-learn" name="learn_mode">
                                                <option value="auto" <?php echo $set['learn_mode'] === 'auto' ? 'selected' : ''; ?>>Use them straight away (you can edit or remove them)</option>
                                                <option value="review" <?php echo $set['learn_mode'] === 'review' ? 'selected' : ''; ?>>Wait for someone to approve them</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="ai-limit">Messages per customer per hour</label>
                                            <input type="number" class="form-control" id="ai-limit" name="max_per_hour" min="5" max="500" value="<?php echo (int) $set['max_per_hour']; ?>">
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">Save settings</button>
                            </div>
                        </div>
                    </form>
                </div>
                <?php } ?>
            </div>

            <!-- Answer editor -->
            <div class="modal fade" id="ai-kn-modal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-lg" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Answer</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="ai-kn-id">
                            <div class="form-group">
                                <label for="ai-kn-q">Question customers ask</label>
                                <input type="text" class="form-control" id="ai-kn-q" maxlength="1000">
                            </div>
                            <div class="form-group mb-0">
                                <label for="ai-kn-a">Answer</label>
                                <textarea class="form-control" id="ai-kn-a" rows="7" maxlength="6000"></textarea>
                                <small class="form-text text-muted">Write it as you would tell any customer. The assistant uses it as soon as you save.</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-primary" id="ai-kn-save">Save answer</button>
                        </div>
                    </div>
                </div>
            </div>

            <?php include 'views/inc/footer.php'; ?>
        </div>
    </div>
    <script src="<?= cdp_asset('dataJs/swift_ai_admin.js') ?>"></script>
</body>

</html>
