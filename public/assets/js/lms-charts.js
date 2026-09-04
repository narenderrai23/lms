/*!
 * lms-charts.js — the LMS chart kit.
 *
 * A small set of d3-backed chart types sharing one visual spec, so any page can
 * mount a chart without restating mark sizes, colours or tooltip behaviour.
 *
 * Depends on d3 v7 as window.d3 — vendored at
 * public/assets/plugins/markmap/d3.min.js and loaded by the portal layout AFTER
 * the @stack('after-scripts') block. Call these from a `window load` handler,
 * not DOMContentLoaded, or d3 will not be defined yet.
 *
 *   LmsCharts.column('#el',  [{ key, label, value }], opts)
 *   LmsCharts.bar('#el',     [{ key, label, value }], opts)   // horizontal
 *   LmsCharts.line('#el',    [{ key, label, value }], opts)   // + optional baseline
 *   LmsCharts.heatmap('#el', [{ date, value }],       opts)   // calendar grid
 *   LmsCharts.stack('#el',   [{ label, value, step }],opts)   // part-to-whole
 *   LmsCharts.meter('#el',   value,                   opts)   // ratio vs a limit
 *   LmsCharts.spark('#el',   [numbers],               opts)   // stat-tile trend
 *
 * Every chart is redrawn on width change and every chart with more than a
 * handful of values takes a `format` function so the tooltip and axis speak the
 * page's units rather than raw numbers.
 *
 * Colour rules baked in (each ramp validated against the white card surface):
 *   SERIES  one series, one colour — never a value-ramp on nominal categories
 *   ORDINAL ordered states only (light→dark, single hue)
 *   BUCKETS heatmap magnitude; "zero" is a neutral, not the lightest step, so an
 *           empty cell stays visible instead of dissolving into the surface
 *
 * Those colours are themeable: every one reads a `--lms-chart-*` custom property
 * off <html> and falls back to the value above, so a host page can re-skin the
 * kit (or give it a dark mode) in CSS alone. See palette().
 */
(function (window, document) {
    'use strict';

    // Every colour is a CSS custom property on <html> whose fallback is the
    // kit's own value, so a page that declares none renders exactly as before
    // while a themed page (or a dark mode) re-skins every chart without JS.
    // Resolved per draw rather than at load, so a runtime theme switch lands on
    // the next redraw.
    var ROOT_STYLE   = window.getComputedStyle(document.documentElement);
    var BUCKET_STEPS = 4;      // heatmap ramp length; see palette().buckets

    function tok(name, fallback) {
        var v = ROOT_STYLE.getPropertyValue(name);
        return (v && v.trim()) || fallback;
    }

    function palette() {
        return {
            series:  tok('--lms-chart-series', '#6D5EFC'),
            hover:   tok('--lms-chart-hover', '#8B7DFD'),
            // ORDINAL — ordered states only (light→dark, single hue)
            ordinal: [
                tok('--lms-chart-ordinal-1', '#B3A8FD'),
                tok('--lms-chart-ordinal-2', '#7B67F9'),
                tok('--lms-chart-ordinal-3', '#4634C4')
            ],
            // BUCKETS — heatmap magnitude
            buckets: [
                tok('--lms-chart-bucket-1', '#B3A8FD'),
                tok('--lms-chart-bucket-2', '#8E7CFA'),
                tok('--lms-chart-bucket-3', '#6A56E8'),
                tok('--lms-chart-bucket-4', '#4634C4')
            ],
            zero:     tok('--lms-chart-zero', '#f1f5f9'),   // "nothing here" — a neutral, never a ramp step
            grid:     tok('--lms-chart-grid', '#eef2f7'),
            base:     tok('--lms-chart-base', '#e2e8f0'),
            muted:    tok('--lms-chart-muted', '#94a3b8'),
            ink:      tok('--lms-chart-ink', '#0f172a'),
            track:    tok('--lms-chart-track', '#f8fafc'),        // bar row track
            meter:    tok('--lms-chart-meter-track', '#EDEBFE'),  // meter's unfilled step
            surface:  tok('--lms-chart-surface', '#ffffff'),      // ring separating overlapping marks
            rule:     tok('--lms-chart-rule', '#cbd5e1'),         // threshold hairline
            tipLabel: tok('--lms-chart-tip-label', '#cbd5e1')
        };
    }

    var BAR_MAX = 24;  // cap the mark; never fill the whole band
    var GAP     = 2;   // surface gap separating touching marks
    var NS      = 'http://www.w3.org/2000/svg';

    // ── helpers ──────────────────────────────────────────────────

    function node(sel) {
        return typeof sel === 'string' ? document.querySelector(sel) : sel;
    }

    function svgNode(name, attrs) {
        var n = document.createElementNS(NS, name);
        for (var k in attrs) {
            if (Object.prototype.hasOwnProperty.call(attrs, k)) { n.setAttribute(k, attrs[k]); }
        }
        return n;
    }

    function clear(el) {
        while (el.firstChild) { el.removeChild(el.firstChild); }
    }

    function identity(v) { return String(v); }

    // Square at the baseline, rounded at the data end. `side` picks which end
    // gets the radius: 'top' for columns, 'right' for horizontal bars.
    function barPath(x, y, w, h, r, side) {
        if (side === 'right') {
            r = Math.min(r, h / 2, w);
            return 'M' + x + ',' + y +
                   'H' + (x + w - r) +
                   'Q' + (x + w) + ',' + y + ' ' + (x + w) + ',' + (y + r) +
                   'V' + (y + h - r) +
                   'Q' + (x + w) + ',' + (y + h) + ' ' + (x + w - r) + ',' + (y + h) +
                   'H' + x + 'Z';
        }
        r = Math.min(r, w / 2, h);
        return 'M' + x + ',' + (y + h) +
               'V' + (y + r) +
               'Q' + x + ',' + y + ' ' + (x + r) + ',' + y +
               'H' + (x + w - r) +
               'Q' + (x + w) + ',' + y + ' ' + (x + w) + ',' + (y + r) +
               'V' + (y + h) + 'Z';
    }

    // One tooltip element per chart host, positioned inside it.
    function makeTip(host) {
        var tip = document.createElement('div');
        tip.className = 'lms-chart-tip';
        tip.hidden = true;
        host.appendChild(tip);
        return {
            el: tip,
            // Values lead, labels follow — the reader already knows the series.
            show: function (value, label, x, y) {
                clear(tip);
                var v = document.createElement('div');
                v.style.fontWeight = '600';
                v.textContent = value;
                tip.appendChild(v);
                if (label) {
                    var l = document.createElement('div');
                    l.style.color = palette().tipLabel;
                    l.style.marginTop = '1px';
                    l.textContent = label;
                    tip.appendChild(l);
                }
                tip.hidden = false;
                var w = tip.offsetWidth;
                tip.style.left = Math.max(0, Math.min(host.clientWidth - w, x - w / 2)) + 'px';
                tip.style.top  = Math.max(0, y - tip.offsetHeight - 8) + 'px';
            },
            hide: function () { tip.hidden = true; }
        };
    }

    // Redraw on width change only. Guarding on width also stops the observer
    // re-entering when a render resizes the SVG it is watching.
    function responsive(host, draw) {
        var last = 0;
        function run() {
            var w = host.clientWidth;
            if (!w || w === last) { return; }
            last = w;
            draw(w);
        }
        run();
        if (window.ResizeObserver) { new window.ResizeObserver(run).observe(host); }
        else { window.addEventListener('resize', run); }
    }

    // Every chart mounts into a host that owns exactly one <svg> + one tooltip.
    function mount(sel) {
        var host = node(sel);
        if (!host || !window.d3) { return null; }
        clear(host);
        if (getComputedStyle(host).position === 'static') { host.style.position = 'relative'; }
        var svg = svgNode('svg', { role: 'img' });
        svg.style.width = '100%';
        svg.style.display = 'block';
        host.appendChild(svg);
        return { host: host, svg: svg, tip: makeTip(host) };
    }

    function niceTicks(max, count) {
        var d3 = window.d3;
        return d3.scaleLinear().domain([0, max || 1]).nice(count).ticks(count);
    }

    // ── column: trend over time / magnitude across ordered slots ──

    function column(sel, data, opts) {
        var m = mount(sel);
        if (!m || !data || !data.length) { return; }
        opts = opts || {};
        var fmt = opts.format || identity;
        var H = opts.height || 190;
        var labelEvery = opts.labelEvery || 4;

        m.svg.setAttribute('aria-label', opts.ariaLabel || 'Column chart');

        responsive(m.host, function (W) {
            var C = palette();
            var pad = { top: 14, right: 2, bottom: 24, left: opts.left || 36 };
            var iw = Math.max(0, W - pad.left - pad.right);
            var ih = H - pad.top - pad.bottom;

            m.svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
            m.svg.setAttribute('height', H);
            clear(m.svg);
            var g = svgNode('g', { transform: 'translate(' + pad.left + ',' + pad.top + ')' });
            m.svg.appendChild(g);

            var peak = data.reduce(function (a, d) { return Math.max(a, d.value); }, 0) || 1;
            var ticks = niceTicks(peak, 3);
            var domainMax = ticks[ticks.length - 1] || peak;
            var step = iw / data.length;
            var y = function (v) { return ih - (v / domainMax) * ih; };

            ticks.forEach(function (t) {
                g.appendChild(svgNode('line', { x1: 0, x2: iw, y1: y(t), y2: y(t), stroke: C.grid, 'stroke-width': 1 }));
                var lab = svgNode('text', {
                    x: -8, y: y(t), dy: '0.32em', 'text-anchor': 'end',
                    'font-size': 10, fill: C.muted, style: 'font-variant-numeric: tabular-nums'
                });
                lab.textContent = t === 0 ? '0' : fmt(t, true);
                g.appendChild(lab);
            });

            var bw = Math.min(BAR_MAX, Math.max(2, step - GAP));
            var off = (step - bw) / 2;
            var bars = [];

            data.forEach(function (d, i) {
                if (d.value <= 0) { return; }
                var p = svgNode('path', {
                    d: barPath(i * step + off, y(d.value), bw, ih - y(d.value), 4, 'top'),
                    fill: C.series
                });
                p.__i = i;
                bars.push(p);
                g.appendChild(p);
            });

            var every = Math.max(1, Math.floor(data.length / labelEvery));
            data.forEach(function (d, i) {
                if (i % every !== 0 && i !== data.length - 1) { return; }
                var t = svgNode('text', {
                    x: i * step + step / 2, y: ih + 16, 'text-anchor': 'middle',
                    'font-size': 10, fill: C.muted
                });
                t.textContent = d.label;
                g.appendChild(t);
            });

            g.appendChild(svgNode('line', { x1: 0, x2: iw, y1: ih, y2: ih, stroke: C.base, 'stroke-width': 1 }));

            // Hit target is the full column — wider than the mark it serves, and
            // present on zero slots so they still report "nothing".
            data.forEach(function (d, i) {
                var hit = svgNode('rect', { x: i * step, y: 0, width: step, height: ih, fill: 'transparent' });
                function show() {
                    bars.forEach(function (b) { b.setAttribute('fill', b.__i === i ? C.hover : C.series); });
                    m.tip.show(fmt(d.value), d.title || d.label, pad.left + i * step + step / 2, pad.top + y(d.value));
                }
                hit.addEventListener('pointerenter', show);
                hit.addEventListener('pointermove', show);
                hit.addEventListener('pointerleave', function () {
                    m.tip.hide();
                    bars.forEach(function (b) { b.setAttribute('fill', C.series); });
                });
                g.appendChild(hit);
            });
        });
    }

    // ── bar: magnitude across named categories (horizontal) ──────

    function bar(sel, data, opts) {
        var m = mount(sel);
        if (!m || !data || !data.length) { return; }
        opts = opts || {};
        var fmt = opts.format || identity;
        var rowH = opts.rowHeight || 34;
        var labelW = opts.labelWidth || 132;

        m.svg.setAttribute('aria-label', opts.ariaLabel || 'Bar chart');

        responsive(m.host, function (W) {
            var C = palette();
            var pad = { top: 4, right: 44, bottom: 4, left: labelW };
            var iw = Math.max(0, W - pad.left - pad.right);
            var H = data.length * rowH + pad.top + pad.bottom;

            m.svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
            m.svg.setAttribute('height', H);
            clear(m.svg);
            var g = svgNode('g', { transform: 'translate(' + pad.left + ',' + pad.top + ')' });
            m.svg.appendChild(g);

            var peak = opts.max || data.reduce(function (a, d) { return Math.max(a, d.value); }, 0) || 1;
            var bh = Math.min(BAR_MAX, rowH - 12);

            data.forEach(function (d, i) {
                var yTop = i * rowH + (rowH - bh) / 2;
                var w = peak ? (d.value / peak) * iw : 0;

                // Track, so a short bar still reads against a known full width.
                g.appendChild(svgNode('rect', {
                    x: 0, y: yTop, width: iw, height: bh, rx: 4, fill: C.track
                }));

                if (w > 0) {
                    g.appendChild(svgNode('path', {
                        d: barPath(0, yTop, Math.max(w, 4), bh, 4, 'right'), fill: C.series
                    }));
                }

                // Category name — text token, never the series colour.
                var name = svgNode('text', {
                    x: -12, y: yTop + bh / 2, dy: '0.32em', 'text-anchor': 'end',
                    'font-size': 12, fill: C.ink
                });
                name.textContent = d.label;
                g.appendChild(name);

                // Value at the bar tip; the row is short enough that labelling
                // every one stays legible (this is not a 30-point series).
                var val = svgNode('text', {
                    x: iw + 8, y: yTop + bh / 2, dy: '0.32em',
                    'font-size': 12, fill: C.muted, style: 'font-variant-numeric: tabular-nums'
                });
                val.textContent = fmt(d.value);
                g.appendChild(val);

                var hit = svgNode('rect', { x: -pad.left, y: i * rowH, width: W, height: rowH, fill: 'transparent' });
                hit.addEventListener('pointerenter', function () {
                    m.tip.show(fmt(d.value), d.title || d.label, pad.left + Math.max(w, 4) / 2, pad.top + yTop);
                });
                hit.addEventListener('pointerleave', m.tip.hide);
                g.appendChild(hit);
            });
        });
    }

    // ── line: trend, optionally against a threshold ──────────────

    function line(sel, data, opts) {
        var m = mount(sel);
        if (!m || !data || !data.length) { return; }
        opts = opts || {};
        var fmt = opts.format || identity;
        var H = opts.height || 190;

        m.svg.setAttribute('aria-label', opts.ariaLabel || 'Line chart');

        responsive(m.host, function (W) {
            var C = palette();
            var pad = { top: 16, right: 12, bottom: 24, left: opts.left || 36 };
            var iw = Math.max(0, W - pad.left - pad.right);
            var ih = H - pad.top - pad.bottom;

            m.svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
            m.svg.setAttribute('height', H);
            clear(m.svg);
            var g = svgNode('g', { transform: 'translate(' + pad.left + ',' + pad.top + ')' });
            m.svg.appendChild(g);

            var domainMax = opts.max || 100;
            var y = function (v) { return ih - (v / domainMax) * ih; };
            var x = function (i) { return data.length === 1 ? iw / 2 : (i / (data.length - 1)) * iw; };

            niceTicks(domainMax, 3).forEach(function (t) {
                g.appendChild(svgNode('line', { x1: 0, x2: iw, y1: y(t), y2: y(t), stroke: C.grid, 'stroke-width': 1 }));
                var lab = svgNode('text', {
                    x: -8, y: y(t), dy: '0.32em', 'text-anchor': 'end',
                    'font-size': 10, fill: C.muted, style: 'font-variant-numeric: tabular-nums'
                });
                lab.textContent = fmt(t, true);
                g.appendChild(lab);
            });

            // Threshold: solid hairline + a label, never dashed (dashing reads as
            // "projection" and adds noise the grid already carries).
            if (typeof opts.threshold === 'number') {
                g.appendChild(svgNode('line', {
                    x1: 0, x2: iw, y1: y(opts.threshold), y2: y(opts.threshold),
                    stroke: C.rule, 'stroke-width': 1
                }));
                var tl = svgNode('text', {
                    x: iw, y: y(opts.threshold) - 5, 'text-anchor': 'end',
                    'font-size': 10, fill: C.muted
                });
                tl.textContent = opts.thresholdLabel || ('Pass ' + opts.threshold + '%');
                g.appendChild(tl);
            }

            // Area wash under the line, then the 2px stroke on top.
            var path = data.map(function (d, i) { return (i ? 'L' : 'M') + x(i) + ',' + y(d.value); }).join('');
            if (data.length > 1) {
                g.appendChild(svgNode('path', {
                    d: path + 'L' + x(data.length - 1) + ',' + ih + 'L' + x(0) + ',' + ih + 'Z',
                    fill: C.series, 'fill-opacity': 0.1
                }));
                g.appendChild(svgNode('path', {
                    d: path, fill: 'none', stroke: C.series, 'stroke-width': 2,
                    'stroke-linejoin': 'round', 'stroke-linecap': 'round'
                }));
            }

            data.forEach(function (d, i) {
                // 2px surface ring keeps overlapping markers legible.
                g.appendChild(svgNode('circle', {
                    cx: x(i), cy: y(d.value), r: 5,
                    fill: d.tone || C.series, stroke: C.surface, 'stroke-width': 2
                }));
            });

            var every = Math.max(1, Math.floor(data.length / 4));
            data.forEach(function (d, i) {
                if (i % every !== 0 && i !== data.length - 1) { return; }
                var t = svgNode('text', {
                    x: x(i), y: ih + 16, 'text-anchor': 'middle', 'font-size': 10, fill: C.muted
                });
                t.textContent = d.label;
                g.appendChild(t);
            });

            g.appendChild(svgNode('line', { x1: 0, x2: iw, y1: ih, y2: ih, stroke: C.base, 'stroke-width': 1 }));

            // Generous hit slabs — the reader aims at a date, never at a 5px dot.
            data.forEach(function (d, i) {
                var half = data.length === 1 ? iw / 2 : iw / (data.length - 1) / 2;
                var hit = svgNode('rect', {
                    x: Math.max(0, x(i) - half), y: 0,
                    width: Math.min(iw, half * 2), height: ih, fill: 'transparent'
                });
                hit.addEventListener('pointerenter', function () {
                    m.tip.show(fmt(d.value), d.title || d.label, pad.left + x(i), pad.top + y(d.value));
                });
                hit.addEventListener('pointerleave', m.tip.hide);
                g.appendChild(hit);
            });
        });
    }

    // ── heatmap: a calendar grid of magnitude ────────────────────

    function heatmap(sel, data, opts) {
        var m = mount(sel);
        if (!m || !data || !data.length) { return; }
        opts = opts || {};
        var fmt = opts.format || identity;
        var GAP_C = 3;

        m.svg.setAttribute('aria-label', opts.ariaLabel || 'Activity calendar');

        // Bucket by quartile of the non-zero values, so the ramp adapts to the
        // reader's own range instead of an absolute scale that may never fill.
        var active = data.filter(function (d) { return d.value > 0; })
                         .map(function (d) { return d.value; })
                         .sort(function (a, b) { return a - b; });
        function bucket(v) {
            if (v <= 0 || !active.length) { return -1; }
            var q = Math.floor((active.indexOf(v) / active.length) * BUCKET_STEPS);
            return Math.min(BUCKET_STEPS - 1, Math.max(0, q));
        }

        responsive(m.host, function (W) {
            var C = palette();
            // Columns are weeks; rows are weekdays (Mon at top).
            var weeks = Math.ceil(data.length / 7);
            var cell = Math.max(8, Math.min(16, Math.floor((W - 28) / weeks) - GAP_C));
            var pitch = cell + GAP_C;
            var left = 28;
            var H = pitch * 7 + 18;

            m.svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
            m.svg.setAttribute('height', H);
            clear(m.svg);
            var g = svgNode('g', { transform: 'translate(' + left + ',0)' });
            m.svg.appendChild(g);

            ['Mon', '', 'Wed', '', 'Fri', '', ''].forEach(function (lab, r) {
                if (!lab) { return; }
                var t = svgNode('text', {
                    x: -8, y: r * pitch + cell / 2, dy: '0.32em',
                    'text-anchor': 'end', 'font-size': 9, fill: C.muted
                });
                t.textContent = lab;
                g.appendChild(t);
            });

            data.forEach(function (d, i) {
                var col = Math.floor(i / 7);
                var row = i % 7;
                var b = bucket(d.value);
                var rect = svgNode('rect', {
                    x: col * pitch, y: row * pitch, width: cell, height: cell, rx: 3,
                    fill: b < 0 ? C.zero : C.buckets[b]
                });
                rect.addEventListener('pointerenter', function () {
                    m.tip.show(fmt(d.value), d.label, left + col * pitch + cell / 2, row * pitch);
                });
                rect.addEventListener('pointerleave', m.tip.hide);
                g.appendChild(rect);
            });

            // Scale legend — mandatory for a continuous colour encoding.
            var ly = pitch * 7 + 10;
            var less = svgNode('text', { x: 0, y: ly, dy: '0.32em', 'font-size': 9, fill: C.muted });
            less.textContent = 'Less';
            g.appendChild(less);
            var lx = 30;
            [C.zero].concat(C.buckets).forEach(function (c, i) {
                g.appendChild(svgNode('rect', {
                    x: lx + i * 13, y: ly - 5, width: 10, height: 10, rx: 2, fill: c
                }));
            });
            var more = svgNode('text', {
                x: lx + (BUCKET_STEPS + 1) * 13 + 4, y: ly, dy: '0.32em', 'font-size': 9, fill: C.muted
            });
            more.textContent = 'More';
            g.appendChild(more);
        });
    }

    // ── stack: part-to-whole, one horizontal bar ─────────────────

    function stack(sel, segments, opts) {
        var m = mount(sel);
        if (!m || !segments || !segments.length) { return; }
        opts = opts || {};
        var fmt = opts.format || identity;
        var H = opts.height || 18;
        var total = segments.reduce(function (a, s) { return a + s.value; }, 0);
        if (!total) { return; }

        m.svg.setAttribute('aria-label', opts.ariaLabel || 'Composition');

        responsive(m.host, function (W) {
            var C = palette();
            m.svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
            m.svg.setAttribute('height', H);
            clear(m.svg);

            var x = 0;
            segments.forEach(function (s, i) {
                if (s.value <= 0) { return; }
                // Reserve the 2px surface gap between touching segments — white
                // does the separating, never a stroke around the mark.
                var raw = (s.value / total) * W;
                var w = Math.max(2, raw - (i < segments.length - 1 ? GAP : 0));
                var rect = svgNode('rect', {
                    x: x, y: 0, width: w, height: H, rx: 3,
                    fill: s.color || C.ordinal[Math.min(i, C.ordinal.length - 1)]
                });
                rect.addEventListener('pointerenter', function () {
                    m.tip.show(fmt(s.value), s.label, x + w / 2, 0);
                });
                rect.addEventListener('pointerleave', m.tip.hide);
                m.svg.appendChild(rect);
                x += raw;
            });
        });
    }

    // ── meter: one ratio against a limit ─────────────────────────

    function meter(sel, value, opts) {
        var m = mount(sel);
        if (!m) { return; }
        opts = opts || {};
        var max = opts.max || 100;
        var H = opts.height || 10;
        var pct = Math.max(0, Math.min(1, max ? value / max : 0));

        m.svg.setAttribute('aria-label', opts.ariaLabel || 'Progress meter');

        responsive(m.host, function (W) {
            var C = palette();
            m.svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
            m.svg.setAttribute('height', H);
            clear(m.svg);
            // Unfilled track is a lighter step of the fill's own ramp, so state
            // reads across the whole bar rather than fill-vs-grey.
            m.svg.appendChild(svgNode('rect', { x: 0, y: 0, width: W, height: H, rx: H / 2, fill: C.meter }));
            if (pct > 0) {
                m.svg.appendChild(svgNode('rect', {
                    x: 0, y: 0, width: Math.max(H, W * pct), height: H, rx: H / 2,
                    fill: opts.color || C.series
                }));
            }
        });
    }

    // ── spark: the stat-tile trend ───────────────────────────────

    function spark(sel, values, opts) {
        var m = mount(sel);
        if (!m || !values || values.length < 2) { return; }
        opts = opts || {};
        var H = opts.height || 32;
        m.svg.setAttribute('aria-hidden', 'true');

        responsive(m.host, function (W) {
            var C = palette();
            m.svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
            m.svg.setAttribute('height', H);
            clear(m.svg);

            var peak = Math.max.apply(null, values) || 1;
            var x = function (i) { return (i / (values.length - 1)) * W; };
            var y = function (v) { return H - 2 - (v / peak) * (H - 4); };
            var d = values.map(function (v, i) { return (i ? 'L' : 'M') + x(i) + ',' + y(v); }).join('');

            m.svg.appendChild(svgNode('path', {
                d: d + 'L' + W + ',' + H + 'L0,' + H + 'Z', fill: C.series, 'fill-opacity': 0.1
            }));
            m.svg.appendChild(svgNode('path', {
                d: d, fill: 'none', stroke: C.series, 'stroke-width': 2,
                'stroke-linejoin': 'round', 'stroke-linecap': 'round'
            }));
            // Emphasise the current period — the point the reader is asking about.
            m.svg.appendChild(svgNode('circle', {
                cx: x(values.length - 1), cy: y(values[values.length - 1]), r: 3,
                fill: C.series, stroke: C.surface, 'stroke-width': 2
            }));
        });
    }

    window.LmsCharts = {
        column: column,
        bar: bar,
        line: line,
        heatmap: heatmap,
        stack: stack,
        meter: meter,
        spark: spark,
        palette: palette,
        // Kept for callers that read colours directly — a live snapshot, so it
        // follows the page's theme like the charts do.
        get colors() {
            var c = palette();
            return { series: c.series, ordinal: c.ordinal, buckets: c.buckets, zero: c.zero };
        }
    };
}(window, document));
