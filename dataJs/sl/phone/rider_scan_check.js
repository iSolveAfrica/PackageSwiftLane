/* Scan check on the phone (views/sl/phone/RiderScan.php): shows what the server said about the last scan: on my list,
   not on my list, or ticked before. Listens to the ro:scan event of dataJs/sl/rider_scan.js. */
(function () {
  'use strict';
  var root = document.querySelector('[data-ro-scan]'), tpl = document.getElementById('ro-check');
  if (!root || !tpl) return;
  var cam = root.querySelector('.mx-scan'), video = root.querySelector('[data-ro-video]'), input = root.querySelector('[data-ro-form] input'), box = null;
  function q(s) { return box.querySelector(s); }
  function close() { if (!box) return; box.remove(); box = null; cam.hidden = false; }
  root.addEventListener('ro:scan', function (e) {
    var j = e.detail.answer || {}, kind = j.success && j.match ? (j.already ? 'dup' : 'ok') : (j.match === false ? 'bad' : '');
    close();
    if (!kind || (kind === 'ok' && video && !video.hidden)) return; // the camera stays on while labels match
    cam.parentNode.insertBefore(tpl.content.cloneNode(true), cam);
    box = root.querySelector('[data-rc]'); cam.hidden = kind !== 'bad' && kind !== 'dup' ? true : !(video && !video.hidden);
    q('[data-rc-vf]').classList.add(kind === 'ok' ? 'hit' : 'miss');
    q('[data-rc-p]').textContent = { ok: 'On your list', bad: 'Not on your list', dup: 'Scanned before' }[kind];
    var ban = q('[data-rc-ban]'), say = function (cls, icon, text) { ban.hidden = false; ban.className = 'mx-ban ' + cls; ban.querySelector('i').className = 'ic ic-sm i-' + icon; ban.querySelector('span').textContent = text; };
    if (kind === 'ok') say('ok', 'check', j.trk + ' is on your list. ' + j.scanned + ' of ' + j.total + ' scanned on this job.');
    if (kind === 'dup') say('warn', 'copy', 'You scanned ' + j.trk + (j.was_at ? ' at ' + j.was_at : ' before') + '. It still counts once.');
    q('[data-rc-tell]').hidden = kind !== 'bad';
    if (kind === 'bad') {
      var row = root.querySelector('[data-ro-parcel]:not(.ok)');
      if (row) {
        q('[data-rc-cols]').hidden = false;
        q('[data-rc-need]').textContent = row.querySelector('.mono').textContent;
        q('[data-rc-who]').textContent = row.querySelector('.mx-rm b').textContent;
        q('[data-rc-got]').textContent = e.detail.code.slice(0, 40);
      } else say('bad', 'alert', e.detail.code.slice(0, 40) + ' is not on one of your open jobs. Do not take it.');
      q('[data-rc-next]').textContent = 'Scan again';
    }
    setTimeout(function () { if (box) box.scrollIntoView({ block: 'center' }); }, 80); // after the list has moved to the ticked row
  });
  root.addEventListener('click', function (e) { if (e.target.closest('[data-rc-next]')) { close(); input.value = ''; if (!video || video.hidden) input.focus(); } });
})();
