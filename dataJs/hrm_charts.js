"use strict";

// ============================================================================
// HR & Payroll charts (dataJs/hrm_hub.js). Small dependency-free charts of squares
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
            el.addEventListener('click', function (ev) { HC.tipShow(ev, el.getAttribute('data-tip')); });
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
        // a hundred squares split by share; largest remainder, and a part that is there always shows
        var n = data.map(function (d) { return Math.max(1, Math.floor(d.value / total * 100)); });
        var sum = function () { return n.reduce(function (a, b) { return a + b; }, 0); };
        var rest = data.map(function (d, i) { return i; }).sort(function (a, b) { return (data[b].value / total * 100 % 1) - (data[a].value / total * 100 % 1); });
        for (var k = 0; sum() < 100; k++) { n[rest[k % rest.length]]++; }
        while (sum() > 100) { n[n.indexOf(Math.max.apply(null, n))]--; }
        var sq = data.map(function (d, i) {
            var t = '<i class="hc-hit" style="background:' + HC.color(i) + '" data-tip="<b>' + esc(d.label) + '</b><br>' + esc(HC.fmt(d.value, opts.decimals)) + (opts.unit || '') + ' · ' + Math.round(d.value / total * 100) + '%"></i>';
            return new Array(n[i] + 1).join(t);
        }).join('');
        var center = opts.center !== undefined ? opts.center : HC.fmt(total, opts.decimals);
        return '<div class="hc hc-donut"><p class="hc-sum"><b>' + esc(center) + '</b> ' + esc(opts.centerLabel || 'total') + '</p><div class="hc-sq" role="img" aria-label="' + esc((opts.title || 'Chart') + ': ' + data.map(function (d) { return d.label + ' ' + d.value; }).join(', ')) + '">' + sq + '</div>'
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
            var f = v > 0 ? Math.max(1, Math.round(w / 5)) : 0, c = opts.color || (opts.multi ? HC.color(0) : 'var(--hc-1)');
            return '<div class="hc-hrow" tabindex="0" data-tip="<b>' + esc(d.label) + '</b><br>' + esc(vt) + '"><div class="hc-hlab"><span>' + esc(d.label) + '</span><span class="hc-hval">' + esc(vt) + '</span></div>'
                + squares(f, c) + '</div>';
        }).join('') + '</div>';
    };

    /**
     * Columns / stacked columns over categories.
     * labels: [..], series: [{name, values:[..]}], opts {stacked, unit, height, decimals}
     */
    HC.columns = function (labels, series, opts) {
        opts = opts || {};
        if (!labels || !labels.length || !series || !series.length || allZero(series)) { return empty(opts.empty); }
        return rows(labels, series, opts);
    };

    /** Lines / areas over categories with a crosshair tooltip. series: [{name, values}], opts {area, unit} */
    HC.lines = function (labels, series, opts) {
        opts = opts || {};
        if (!labels || labels.length < 2 || !series || !series.length || allZero(series)) { return empty(opts.empty || 'Not enough history yet'); }
        return rows(labels, series, opts);
    };

    /** Radial gauge 0-100 with label. */
    HC.gauge = function (value, label, opts) {
        opts = opts || {};
        var v = Math.max(0, Math.min(100, Number(value) || 0));
        var tone = v >= (opts.good || 80) ? 'var(--green)' : v >= (opts.ok || 50) ? 'var(--hc-4)' : 'var(--red)';
        return '<div class="hc-gauge" role="img" aria-label="' + esc(label + ' ' + v + '%') + '"><p class="hc-sum"><b>' + Math.round(v) + (opts.unit === undefined ? '%' : opts.unit) + '</b> ' + esc(label) + '</p>' + squares(Math.round(v / 5), tone) + '</div>';
    };

    /** Sparkline for KPI tiles. */
    HC.spark = function (values) {
        values = (values || []).map(Number);
        if (values.length < 2) { return ''; }
        values = values.slice(-7);
        var max = Math.max.apply(null, values.concat([1]));
        return '<span class="hc-spark" aria-hidden="true">' + values.map(function (v) { return '<i' + (v > 0 ? ' style="--v:' + Math.round(v / max * 100) + '"' : ' class="z"') + '></i>'; }).join('') + '</span>';
    };

    /** Hour-of-day strip (0-23). */
    HC.hourStrip = function (data) {
        if (!data || !data.length || data.every(function (d) { return !(Number(d.value) > 0); })) { return empty('No recorded activity yet'); }
        var max = Math.max.apply(null, data.map(function (d) { return Number(d.value) || 0; }).concat([0.1]));
        return '<div class="hc-hours" role="img" aria-label="Active hours by time of day">' + data.map(function (d) {
            var p = (Number(d.value) || 0) / max;
            return '<span tabindex="0" class="hc-hr" data-tip="<b>' + esc(d.label) + ':00</b><br>' + esc(HC.fmt(d.value, 1)) + ' active h"><i' + (p > 0 ? ' style="--v:' + Math.round(p * 100) + '"' : ' class="z"') + '></i><em>' + esc(d.label) + '</em></span>';
        }).join('') + '</div>';
    };

    /** Twenty squares, n of them filled. */
    function squares(n, colour) {
        var o = '';
        for (var i = 0; i < 20; i++) { o += '<i' + (i < n ? ' style="background:' + colour + '"' : '') + '></i>'; }
        return '<div class="hc-sq is-row" aria-hidden="true">' + o + '</div>';
    }
    /** One row of squares for each series: the stronger the colour, the higher the figure. Point at one, tap it or tab to it to read it. */
    function rows(labels, series, opts) {
        var few = labels.length <= 13;
        return '<div class="hc hc-rows" role="group" aria-label="' + esc(opts.title || 'Chart') + '">' + series.map(function (se, si) {
            var v = labels.map(function (_, i) { return Number(se.values[i]) || 0; }), max = Math.max.apply(null, v.concat([0.0001]));
            var total = v.reduce(function (a, b) { return a + b; }, 0);
            return '<div class="hc-srow"><div class="hc-hlab"><span><i class="hc-key" style="background:' + HC.color(si) + '"></i> ' + esc(se.name) + '</span>' + (opts.legendTotals ? '<span class="hc-hval">' + esc(HC.fmt(total, opts.decimals)) + (opts.unit || '') + '</span>' : '') + '</div>'
                + '<div class="hc-cells' + (few ? ' few' : '') + '"' + (few ? ' style="grid-template-columns:repeat(' + labels.length + ',minmax(0,1fr))"' : '') + '>' + labels.map(function (l, i) {
                    var short = String(opts.shortLabel ? opts.shortLabel(l) : l);
                    return '<span tabindex="0" class="hc-cell" data-tip="<b>' + esc(l) + '</b><br>' + esc(se.name) + ': ' + esc(HC.fmt(v[i], opts.decimals)) + esc(opts.unit || '') + '"><i' + (v[i] > 0 ? ' style="--c:' + HC.color(si) + ';--v:' + Math.round(v[i] / max * 100) + '"' : ' class="z"') + '>' + (few ? esc(HC.fmt(v[i], 'short')) : esc(String(+(/(\d{1,2})$/.exec(short) || [0, 0])[1] || ''))) + '</i>' + (few ? '<em>' + esc(short) + '</em>' : '') + '</span>';
                }).join('') + '</div></div>';
        }).join('') + '</div>';
    }
})();
