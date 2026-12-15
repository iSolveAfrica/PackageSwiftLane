"use strict";

// ============================================================================
// HR & Payroll charts (dataJs/hrm_hub.js). Small dependency-free SVG charts
// drawn with the Swift Lane tokens (assets/swiftlane/hrm.css defines the
// series colours for light and .dk dark surfaces; palette validated for CVD
// separation). Every chart has a hover tooltip, a legend with values (so
// identity and numbers never depend on colour alone) and an aria-label.
// ============================================================================

(function () {
    var HC = window.HC = {};
    var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    var SERIES = ['var(--hc-1)', 'var(--hc-2)', 'var(--hc-3)', 'var(--hc-4)', 'var(--hc-5)', 'var(--hc-6)', 'var(--hc-7)', 'var(--hc-8)'];
    HC.color = function (i) { return SERIES[i % SERIES.length]; };
    HC.fmt = function (n, d) {
        n = Number(n) || 0;
        var a = Math.abs(n);
        if (d === 'short') {
            if (a >= 1e6) { return (n / 1e6).toFixed(1).replace(/\.0$/, '') + 'M'; }
            if (a >= 1e4) { return (n / 1e3).toFixed(1).replace(/\.0$/, '') + 'k'; }
            return n.toLocaleString(undefined, { maximumFractionDigits: 1 });
        }
        return n.toLocaleString(undefined, { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 });
    };

    // one floating tooltip for the page
    var tip;
    function tooltip() {
        if (!tip) {
            tip = document.createElement('div');
            tip.className = 'hc-tip';
            tip.setAttribute('role', 'status');
            document.body.appendChild(tip);
        }
        return tip;
    }
    HC.tipShow = function (ev, html) {
        var t = tooltip();
        t.innerHTML = html;
        t.style.display = 'block';
        var x = ev.clientX + 14, y = ev.clientY + 14, w = t.offsetWidth, h = t.offsetHeight;
        if (x + w > window.innerWidth - 8) { x = ev.clientX - w - 14; }
        if (y + h > window.innerHeight - 8) { y = ev.clientY - h - 14; }
        t.style.left = x + 'px';
        t.style.top = y + 'px';
    };
    HC.tipHide = function () { if (tip) { tip.style.display = 'none'; } };

    function legend(items, unit) {
        return '<ul class="hc-legend">' + items.map(function (it) {
            return '<li><span class="hc-key" style="background:' + it.color + '"></span><span class="hc-lab">' + esc(it.label) + '</span>'
                + (it.value !== undefined ? '<span class="hc-val">' + esc(it.value) + (unit || '') + '</span>' : '') + '</li>';
        }).join('') + '</ul>';
    }

    function bind(root) {
        root.querySelectorAll('[data-tip]').forEach(function (el) {
            el.addEventListener('mousemove', function (ev) { HC.tipShow(ev, el.getAttribute('data-tip')); });
            el.addEventListener('mouseleave', HC.tipHide);
            el.addEventListener('focus', function () { var r = el.getBoundingClientRect(); HC.tipShow({ clientX: r.right, clientY: r.top }, el.getAttribute('data-tip')); });
            el.addEventListener('blur', HC.tipHide);
        });
    }
    HC.mount = function (el, html) {
        if (typeof el === 'string') { el = document.querySelector(el); }
        if (!el) { return; }
        el.innerHTML = html;
        bind(el);
    };

    function empty(msg) { return '<div class="hc-empty">' + esc(msg || 'No data yet') + '</div>'; }
    function allZero(series) { return series.every(function (se) { return se.values.every(function (v) { return !(Number(v) > 0); }); }); }

    /** Donut: data [{label, value}], opts {title, center, unit, max: 6 slices then "Other"} */
    HC.donut = function (data, opts) {
        opts = opts || {};
        data = (data || []).map(function (d) { return { label: d.label, value: Number(d.value) || 0 }; }).filter(function (d) { return d.value > 0; });
        if (!data.length) { return empty(opts.empty); }
        var max = opts.max || 6;
        if (data.length > max) {
            var rest = data.slice(max - 1).reduce(function (s, d) { return s + d.value; }, 0);
            data = data.slice(0, max - 1).concat([{ label: 'Other', value: rest }]);
        }
        var total = data.reduce(function (s, d) { return s + d.value; }, 0);
        var R = 54, r = 36, cx = 64, cy = 64, a0 = -Math.PI / 2, gap = data.length > 1 ? 0.03 : 0;
        var paths = data.map(function (d, i) {
            var frac = d.value / total, a1 = a0 + frac * Math.PI * 2;
            var s = a0 + gap / 2, e = Math.max(s + 0.001, a1 - gap / 2), big = (e - s) > Math.PI ? 1 : 0;
            var p;
            if (frac >= 0.9999) {
                p = 'M' + cx + ',' + (cy - R) + 'A' + R + ',' + R + ' 0 1 1 ' + (cx - 0.01) + ',' + (cy - R) + 'L' + (cx - 0.01) + ',' + (cy - r) + 'A' + r + ',' + r + ' 0 1 0 ' + cx + ',' + (cy - r) + 'Z';
            } else {
                p = 'M' + (cx + R * Math.cos(s)) + ',' + (cy + R * Math.sin(s)) + 'A' + R + ',' + R + ' 0 ' + big + ' 1 ' + (cx + R * Math.cos(e)) + ',' + (cy + R * Math.sin(e))
                    + 'L' + (cx + r * Math.cos(e)) + ',' + (cy + r * Math.sin(e)) + 'A' + r + ',' + r + ' 0 ' + big + ' 0 ' + (cx + r * Math.cos(s)) + ',' + (cy + r * Math.sin(s)) + 'Z';
            }
            a0 = a1;
            return '<path d="' + p + '" fill="' + HC.color(i) + '" tabindex="0" class="hc-hit" data-tip="<b>' + esc(d.label) + '</b><br>' + esc(HC.fmt(d.value, opts.decimals)) + (opts.unit || '') + ' · ' + Math.round(frac * 100) + '%"></path>';
        }).join('');
        var center = opts.center !== undefined ? opts.center : HC.fmt(total, opts.decimals);
        return '<div class="hc hc-donut"><svg viewBox="0 0 128 128" role="img" aria-label="' + esc((opts.title || 'Chart') + ': ' + data.map(function (d) { return d.label + ' ' + d.value; }).join(', ')) + '">'
            + paths + '<text x="64" y="62" text-anchor="middle" class="hc-c1">' + esc(center) + '</text><text x="64" y="78" text-anchor="middle" class="hc-c2">' + esc(opts.centerLabel || 'total') + '</text></svg>'
            + legend(data.map(function (d, i) { return { label: d.label, value: HC.fmt(d.value, opts.decimals), color: HC.color(i) }; }), opts.unit) + '</div>';
    };

    /** Horizontal bars: [{label, value}], opts {unit, decimals, color, valueFmt} */
    HC.hbars = function (data, opts) {
        opts = opts || {};
        data = data || [];
        if (!data.length) { return empty(opts.empty); }
        var max = Math.max.apply(null, data.map(function (d) { return Number(d.value) || 0; }).concat([1]));
        return '<div class="hc hc-hbars" role="img" aria-label="' + esc(opts.title || 'Bar chart') + '">' + data.map(function (d, i) {
            var v = Number(d.value) || 0, w = Math.max(0.5, v / max * 100);
            var vt = opts.valueFmt ? opts.valueFmt(v, d) : HC.fmt(v, opts.decimals) + (opts.unit || '');
            return '<div class="hc-hrow" tabindex="0" data-tip="<b>' + esc(d.label) + '</b><br>' + esc(vt) + '"><div class="hc-hlab"><span>' + esc(d.label) + '</span><span class="hc-hval">' + esc(vt) + '</span></div>'
                + '<div class="hc-htrack"><div class="hc-hfill" style="width:' + w.toFixed(1) + '%;background:' + (opts.color || (opts.multi ? HC.color(i) : 'var(--hc-1)')) + '"></div></div></div>';
        }).join('') + '</div>';
    };

    /**
     * Columns / stacked columns over categories.
     * labels: [..], series: [{name, values:[..]}], opts {stacked, unit, height, decimals}
     */
    HC.columns = function (labels, series, opts) {
        opts = opts || {};
        if (!labels || !labels.length || !series || !series.length || allZero(series)) { return empty(opts.empty); }
        var W = 640, H = opts.height || 220, padL = 44, padB = 26, padT = 10, padR = 8;
        var iw = W - padL - padR, ih = H - padT - padB;
        var totals = labels.map(function (_, i) {
            return opts.stacked ? series.reduce(function (s, se) { return s + (Number(se.values[i]) || 0); }, 0) : Math.max.apply(null, series.map(function (se) { return Number(se.values[i]) || 0; }));
        });
        var max = niceMax(Math.max.apply(null, totals.concat([1])));
        var step = iw / labels.length, bw = Math.max(4, Math.min(42, step * (opts.stacked ? 0.6 : 0.75) / (opts.stacked ? 1 : series.length)));
        var y = function (v) { return padT + ih - v / max * ih; };
        var out = gridY(max, W, padL, padR, y, opts);
        labels.forEach(function (lab, i) {
            var x0 = padL + step * i + (step - (opts.stacked ? bw : bw * series.length + 2 * (series.length - 1))) / 2, base = 0;
            var tipRows = series.map(function (se, si) { return '<span class="hc-tk" style="background:' + HC.color(si) + '"></span>' + esc(se.name) + ': <b>' + esc(HC.fmt(se.values[i], opts.decimals)) + (opts.unit || '') + '</b>'; }).join('<br>');
            series.forEach(function (se, si) {
                var v = Number(se.values[i]) || 0;
                if (v <= 0) { return; }
                var x = opts.stacked ? x0 : x0 + si * (bw + 2);
                var top = y(base + v), bot = y(base), h = Math.max(1, bot - top - (opts.stacked && base > 0 ? 2 : 0));
                var isTop = !opts.stacked || si === series.length - 1 || series.slice(si + 1).every(function (s2) { return !(Number(s2.values[i]) > 0); });
                out += '<path d="' + roundTop(x, top, bw, h, isTop ? Math.min(4, bw / 2, h) : 0) + '" fill="' + HC.color(si) + '"></path>';
                base += opts.stacked ? v : 0;
            });
            out += '<rect x="' + (padL + step * i) + '" y="' + padT + '" width="' + step + '" height="' + ih + '" fill="transparent" class="hc-hit" tabindex="0" data-tip="' + esc('<b>' + esc(lab) + '</b><br>' + tipRows) + '"></rect>';
            if (labels.length <= 14 || i % Math.ceil(labels.length / 12) === 0) {
                out += '<text x="' + (padL + step * i + step / 2) + '" y="' + (H - 8) + '" text-anchor="middle" class="hc-ax">' + esc(opts.shortLabel ? opts.shortLabel(lab) : lab) + '</text>';
            }
        });
        return '<div class="hc"><svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="' + esc(opts.title || 'Column chart') + '" preserveAspectRatio="none" class="hc-svg">' + out + '</svg>'
            + (series.length > 1 ? legend(series.map(function (se, i) { return { label: se.name, color: HC.color(i), value: opts.legendTotals ? HC.fmt(se.values.reduce(function (a, b) { return a + (Number(b) || 0); }, 0), opts.decimals) : undefined }; }), opts.unit) : '') + '</div>';
    };

    /** Lines / areas over categories with a crosshair tooltip. series: [{name, values}], opts {area, unit} */
    HC.lines = function (labels, series, opts) {
        opts = opts || {};
        if (!labels || labels.length < 2 || !series || !series.length || allZero(series)) { return empty(opts.empty || 'Not enough history yet'); }
        var W = 640, H = opts.height || 220, padL = 44, padB = 26, padT = 12, padR = 10;
        var iw = W - padL - padR, ih = H - padT - padB;
        var max = niceMax(Math.max.apply(null, series.reduce(function (a, s) { return a.concat(s.values.map(Number)); }, [1])));
        var x = function (i) { return padL + iw * i / (labels.length - 1); };
        var y = function (v) { return padT + ih - (Number(v) || 0) / max * ih; };
        var out = gridY(max, W, padL, padR, y, opts);
        series.forEach(function (se, si) {
            var pts = se.values.map(function (v, i) { return x(i).toFixed(1) + ',' + y(v).toFixed(1); });
            if (opts.area) {
                out += '<path d="M' + x(0) + ',' + y(0) + 'L' + pts.join('L') + 'L' + x(labels.length - 1) + ',' + y(0) + 'Z" fill="' + HC.color(si) + '" opacity="' + (series.length > 1 ? 0.10 : 0.16) + '"></path>';
            }
            out += '<polyline points="' + pts.join(' ') + '" fill="none" stroke="' + HC.color(si) + '" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"></polyline>';
            var last = se.values.length - 1;
            out += '<circle cx="' + x(last) + '" cy="' + y(se.values[last]) + '" r="4" fill="' + HC.color(si) + '" stroke="var(--card)" stroke-width="2"></circle>';
        });
        var step = iw / (labels.length - 1);
        labels.forEach(function (lab, i) {
            var rows = series.map(function (se, si) { return '<span class="hc-tk" style="background:' + HC.color(si) + '"></span>' + esc(se.name) + ': <b>' + esc(HC.fmt(se.values[i], opts.decimals)) + esc(opts.unit || '') + '</b>'; }).join('<br>');
            out += '<g class="hc-xh"><line x1="' + x(i) + '" x2="' + x(i) + '" y1="' + padT + '" y2="' + (padT + ih) + '"></line>'
                + '<rect x="' + (x(i) - step / 2) + '" y="' + padT + '" width="' + step + '" height="' + ih + '" fill="transparent" class="hc-hit" tabindex="0" data-tip="' + esc('<b>' + esc(lab) + '</b><br>' + rows) + '"></rect></g>';
            if (labels.length <= 13 || i % Math.ceil(labels.length / 10) === 0 || i === labels.length - 1) {
                out += '<text x="' + x(i) + '" y="' + (H - 8) + '" text-anchor="middle" class="hc-ax">' + esc(opts.shortLabel ? opts.shortLabel(lab) : lab) + '</text>';
            }
        });
        return '<div class="hc"><svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="' + esc(opts.title || 'Line chart') + '" preserveAspectRatio="none" class="hc-svg">' + out + '</svg>'
            + (series.length > 1 ? legend(series.map(function (se, i) { return { label: se.name, color: HC.color(i), value: opts.legendLast ? HC.fmt(se.values[se.values.length - 1], opts.decimals) : undefined }; }), opts.unit) : '') + '</div>';
    };

    /** Radial gauge 0-100 with label. */
    HC.gauge = function (value, label, opts) {
        opts = opts || {};
        var v = Math.max(0, Math.min(100, Number(value) || 0));
        var R = 46, c = Math.PI * R, off = c * (1 - v / 100);
        var tone = v >= (opts.good || 80) ? 'var(--green)' : v >= (opts.ok || 50) ? 'var(--hc-4)' : 'var(--red)';
        return '<div class="hc-gauge" role="img" aria-label="' + esc(label + ' ' + v + '%') + '"><svg viewBox="0 0 120 70"><path d="M14,62 A46,46 0 0 1 106,62" fill="none" stroke="var(--active)" stroke-width="10" stroke-linecap="round"></path>'
            + '<path d="M14,62 A46,46 0 0 1 106,62" fill="none" stroke="' + tone + '" stroke-width="10" stroke-linecap="round" stroke-dasharray="' + c.toFixed(1) + '" stroke-dashoffset="' + off.toFixed(1) + '"></path>'
            + '<text x="60" y="58" text-anchor="middle" class="hc-c1">' + Math.round(v) + (opts.unit === undefined ? '%' : opts.unit) + '</text></svg><div class="hc-gl">' + esc(label) + '</div></div>';
    };

    /** Sparkline for KPI tiles. */
    HC.spark = function (values) {
        values = (values || []).map(Number);
        if (values.length < 2) { return ''; }
        var max = Math.max.apply(null, values.concat([1])), min = Math.min.apply(null, values.concat([0]));
        var pts = values.map(function (v, i) { return (i * 100 / (values.length - 1)).toFixed(1) + ',' + (28 - (v - min) / (max - min || 1) * 26).toFixed(1); });
        return '<svg class="hc-spark" viewBox="0 0 100 30" preserveAspectRatio="none" aria-hidden="true"><path d="M0,30L' + pts.join('L') + 'L100,30Z" fill="var(--hc-1)" opacity=".12"></path><polyline points="' + pts.join(' ') + '" fill="none" stroke="var(--hc-1)" stroke-width="2" vector-effect="non-scaling-stroke"></polyline></svg>';
    };

    /** Hour-of-day strip (0-23). */
    HC.hourStrip = function (data) {
        if (!data || !data.length || data.every(function (d) { return !(Number(d.value) > 0); })) { return empty('No recorded activity yet'); }
        var max = Math.max.apply(null, data.map(function (d) { return Number(d.value) || 0; }).concat([0.1]));
        return '<div class="hc-hours" role="img" aria-label="Active hours by time of day">' + data.map(function (d) {
            var p = (Number(d.value) || 0) / max;
            return '<span tabindex="0" class="hc-hr" style="--p:' + p.toFixed(2) + '" data-tip="<b>' + esc(d.label) + ':00</b><br>' + esc(HC.fmt(d.value, 1)) + ' active h"><i style="height:' + Math.max(3, p * 100).toFixed(0) + '%"></i><em>' + esc(Number(d.label) % 3 === 0 ? d.label : '') + '</em></span>';
        }).join('') + '</div>';
    };

    function niceMax(v) {
        if (v <= 0) { return 1; }
        var p = Math.pow(10, Math.floor(Math.log10(v))), n = v / p;
        return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 2.5 ? 2.5 : n <= 5 ? 5 : 10) * p;
    }
    function gridY(max, W, padL, padR, y, opts) {
        var out = '';
        for (var k = 0; k <= 4; k++) {
            var v = max * k / 4, yy = y(v).toFixed(1);
            out += '<line x1="' + padL + '" x2="' + (W - padR) + '" y1="' + yy + '" y2="' + yy + '" class="hc-grid' + (k === 0 ? ' hc-base' : '') + '"></line>'
                + '<text x="' + (padL - 6) + '" y="' + (Number(yy) + 4) + '" text-anchor="end" class="hc-ax">' + esc(HC.fmt(v, 'short')) + '</text>';
        }
        return out;
    }
    function roundTop(x, y, w, h, r) {
        if (r <= 0) { return 'M' + x + ',' + y + 'h' + w + 'v' + h + 'h' + (-w) + 'Z'; }
        return 'M' + x + ',' + (y + h) + 'V' + (y + r) + 'Q' + x + ',' + y + ' ' + (x + r) + ',' + y + 'H' + (x + w - r) + 'Q' + (x + w) + ',' + y + ' ' + (x + w) + ',' + (y + r) + 'V' + (y + h) + 'Z';
    }
})();
