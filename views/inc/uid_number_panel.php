<?php
/**
 * Panel shown under the number on the add forms (shipments, pickups,
 * packages). See helpers/unique_ids.php.
 *
 * Expects:
 *   $uidScope       'order_no' or 'package_no'
 *   $track          the number issued to this user for this form
 *   $uidKind        'package' | 'shipment' | 'pickup' (wording)
 *   $uidLabelUrl    label print page, "?id=" is appended
 *   $uidReceiptUrl  receipt / invoice print page, "?id=" is appended
 *   $uidViewUrl     record view page, "?id=" is appended
 *
 * Shows:
 *   - that the number is reserved for this user;
 *   - any other numbers issued to this user that are NOT SAVED in the system;
 *   - a "Get a new number" button.
 * And defines cdp_uidConfirmSaved(resp), the post-save confirmation every add
 * form calls: the number read back from the database, label/receipt checks,
 * and a checklist the user ticks before creating the next record.
 */
require_once __DIR__ . '/../../helpers/unique_ids.php';

$uidUserId  = (int) ($_SESSION['userid'] ?? 0);
$uidUnsaved = [];
foreach (cdp_uidUnsavedFor($uidScope, $uidUserId, 50) as $r) {
    if ($r->value !== (string) $track) {
        $uidUnsaved[] = $r;
    }
}
$uidKindLabel = $uidKind ?? 'package';
?>
<div class="col-12" id="uid_panel">
    <div class="alert alert-info py-2 mb-2" style="font-size:.95em">
        <i class="fa fa-lock"></i>
        Number <b id="uid_current"><?php echo htmlspecialchars((string) $track, ENT_QUOTES, 'UTF-8'); ?></b>
        is reserved for you. No one else can use it. It is saved in the system
        only after you press Save and see the green confirmation.
        <button type="button" class="btn btn-sm btn-outline-secondary ml-2" id="uid_new_btn">
            Get a new number
        </button>
    </div>
    <?php if ($uidUnsaved): ?>
        <div class="alert alert-warning py-2 mb-2" id="uid_unsaved_box">
            <b><i class="fa fa-exclamation-triangle"></i>
                <?php echo count($uidUnsaved); ?> number(s) issued to you are NOT SAVED in the system:</b>
            <ul class="mb-1 mt-1">
                <?php foreach ($uidUnsaved as $r): ?>
                    <li>
                        <b class="uid-unsaved-no"><?php echo htmlspecialchars($r->value, ENT_QUOTES, 'UTF-8'); ?></b>
                        (issued <?php echo htmlspecialchars($r->created_at, ENT_QUOTES, 'UTF-8'); ?>)
                        <a href="#" class="uid-use ml-2" data-no="<?php echo htmlspecialchars($r->value, ENT_QUOTES, 'UTF-8'); ?>">Use this number</a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <small>If a box already carries one of these numbers, use that number to save it.</small>
        </div>
    <?php endif; ?>
</div>
<script>
// jQuery is loaded in the footer: wire up once the page is parsed.
document.addEventListener("DOMContentLoaded", function () {
    var UID_SCOPE   = <?php echo json_encode($uidScope); ?>;
    var UID_KIND    = <?php echo json_encode($uidKindLabel); ?>;
    var UID_LABEL   = <?php echo json_encode($uidLabelUrl ?? ''); ?>;
    var UID_RECEIPT = <?php echo json_encode($uidReceiptUrl ?? ''); ?>;
    var UID_VIEW    = <?php echo json_encode($uidViewUrl ?? ''); ?>;

    function esc(v) {
        return String(v == null ? "" : v).replace(/[&<>"']/g, function (c) {
            return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
        });
    }
    function setNumber(no) {
        $("#order_no").val(no);
        $("#order_no_main").val(no);
        $("#uid_current").text(no);
    }

    $(document).on("click", ".uid-use", function (e) {
        e.preventDefault();
        setNumber($(this).data("no"));
    });

    $(document).on("click", "#uid_new_btn", function () {
        $.ajax({
            type: "POST", dataType: "json", url: "ajax/uid_number.php",
            data: { action: "new", scope: UID_SCOPE },
            success: function (r) {
                if (r && r.ok) {
                    var old = $("#order_no").val();
                    setNumber(r.order_no);
                    if (old && old !== r.order_no && window.Swal) {
                        Swal.fire({ icon: "info", title: "New number: " + r.order_no,
                            text: old + " stays reserved for you and is listed as NOT SAVED until a " + UID_KIND + " is saved with it." });
                    }
                }
            }
        });
    });

    /**
     * Post-save confirmation. resp is the save handler's JSON:
     * order_track (read back from the database), verified, shipment_id.
     */
    window.cdp_uidConfirmSaved = function (resp, shipment_id) {
        resp = resp || {};
        var track = resp.order_track || "";
        var verified = !!resp.verified;
        var id = shipment_id || resp.shipment_id;

        var html =
            "<div style='font-size:1.05em'>" +
            (verified
                ? "<div class='alert alert-success mb-2'><i class='fa fa-check-circle'></i> Saved in the system as<br>" +
                  "<b style='font-size:1.8em;letter-spacing:1px'>" + esc(track) + "</b><br>" +
                  "<small>Checked: the database was read back after saving and holds exactly this number, on one record only.</small></div>"
                : "<div class='alert alert-danger mb-2'><i class='fa fa-times-circle'></i> The " + esc(UID_KIND) +
                  " was saved, but the number could not be confirmed. The system has <b>" + esc(track) +
                  "</b>. Check it in the list before labelling the box.</div>") +
            "<div class='text-left'>" +
            "<div id='uid_label_check' class='mb-1'><i class='fa fa-spinner fa-spin'></i> Checking the label…</div>" +
            (UID_RECEIPT ? "<div id='uid_receipt_check' class='mb-2'><i class='fa fa-spinner fa-spin'></i> Checking the receipt…</div>" : "") +
            "<div class='mt-2'><b>Before you create the next " + esc(UID_KIND) + ", confirm:</b></div>" +
            "<label class='d-block mt-1'><input type='checkbox' id='uid_ok_box'> The SAS written on the package is <b>" + esc(track) + "</b></label>" +
            "<label class='d-block'><input type='checkbox' id='uid_ok_print'> The SAS on the printed label / receipt is <b>" + esc(track) + "</b></label>" +
            "</div>" +
            "<div class='mt-2'>" +
            (UID_LABEL ? "<a class='btn btn-sm btn-primary mr-1' target='_blank' href='" + esc(UID_LABEL) + "?id=" + encodeURIComponent(id) + "'><i class='fa fa-print'></i> Print label</a>" : "") +
            (UID_RECEIPT ? "<a class='btn btn-sm btn-info mr-1' target='_blank' href='" + esc(UID_RECEIPT) + "?id=" + encodeURIComponent(id) + "'><i class='fa fa-file'></i> Print receipt</a>" : "") +
            (UID_VIEW ? "<a class='btn btn-sm btn-secondary' href='" + esc(UID_VIEW) + "?id=" + encodeURIComponent(id) + "'>Open " + esc(UID_KIND) + "</a>" : "") +
            "</div></div>";

        function checkPrint(url, el, what) {
            if (!url) { return; }
            $.get(url + "?id=" + encodeURIComponent(id) + "&uid_check=1").done(function (page) {
                var ok = typeof page === "string" && page.indexOf(track) !== -1;
                $(el).html(ok
                    ? "<span class='text-success'><i class='fa fa-check'></i> The " + what + " shows " + esc(track) + "</span>"
                    : "<span class='text-danger'><i class='fa fa-times'></i> The " + what + " does NOT show " + esc(track) + ". Do not use it. Report this.</span>");
            }).fail(function () {
                $(el).html("<span class='text-muted'>Could not check the " + what + " automatically. Compare it by eye.</span>");
            });
        }

        Swal.fire({
            title: verified ? "Saved" : "Check the number",
            html: html,
            icon: verified ? "success" : "warning",
            width: 640,
            allowOutsideClick: false,
            allowEscapeKey: false,
            confirmButtonText: "Create next " + UID_KIND,
            didOpen: function () {
                var btn = Swal.getConfirmButton();
                btn.disabled = true;
                $("#uid_ok_box, #uid_ok_print").on("change", function () {
                    btn.disabled = !($("#uid_ok_box").is(":checked") && $("#uid_ok_print").is(":checked"));
                });
                checkPrint(UID_LABEL, "#uid_label_check", "label");
                checkPrint(UID_RECEIPT, "#uid_receipt_check", "receipt");
            }
        }).then(function (result) {
            if (result.isConfirmed) {
                // Fresh page: a new number is issued for the next record.
                window.location.href = window.location.pathname;
            }
        });
    };
});
</script>
