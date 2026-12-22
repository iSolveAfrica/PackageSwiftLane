/* Barcode box: [data-e-scan="#input"] opens the camera where the browser can read barcodes itself (BarcodeDetector),
   puts the number in the input and presses [data-e-scan-go]. Anywhere else a tap puts the cursor in the input, where a
   hand scanner or the keyboard types. Used by views/sl/phone/PackageIntake.php, WarehouseDelivery.php, NewConsolidation.php. */
(function () {
  'use strict';
  document.querySelectorAll('[data-e-scan]').forEach(function (box) {
    var input = document.querySelector(box.getAttribute('data-e-scan')), go = box.getAttribute('data-e-scan-go');
    var view = box.matches('.mx-vf') ? box : box.querySelector('.mx-vf'), hint = box.querySelector('small') || box.parentNode.querySelector('small'), text = hint.textContent, stream = null, video = null, timer = 0;
    function stop(msg) {
      clearInterval(timer); timer = 0;
      if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
      if (video) video.remove();
      stream = video = null; hint.textContent = msg || text;
    }
    function found(code) {
      stop(); input.value = code; input.dispatchEvent(new Event('input', { bubbles: true }));
      if (navigator.vibrate) navigator.vibrate(60);
      var b = go && document.querySelector(go);
      if (b) b.click(); else input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }));
    }
    function start() {
      if (!('BarcodeDetector' in window) || !navigator.mediaDevices) { input.focus(); return; }
      navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (s) {
        var d = new window.BarcodeDetector(), busy = false;
        stream = s; video = document.createElement('video'); video.playsInline = true; video.muted = true; video.srcObject = s;
        view.insertBefore(video, view.firstChild); video.play(); hint.textContent = 'Point at the barcode. Tap to stop.';
        timer = setInterval(function () {
          if (busy || !video) return; busy = true;
          d.detect(video).then(function (r) { if (r.length && r[0].rawValue) found(r[0].rawValue.trim()); }).catch(function () {}).finally(function () { busy = false; });
        }, 300);
      }).catch(function () { stop('The camera is not available. Type the number below.'); input.focus(); });
    }
    box.addEventListener('click', function () { if (stream) stop(); else start(); });
    window.addEventListener('pagehide', function () { stop(); });
  });
})();
