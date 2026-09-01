/* Public website behaviour — resources/views/frontend/layouts/app.blade.php.

   The site is a single page (resources/views/frontend/index.blade.php) whose
   sections are reached through #anchors, so everything here is progressive
   enhancement on top of plain fragment links:

     - header shadow once the page has scrolled
     - scroll-spy: highlight the nav link of the section in view
     - close the mobile menu after a section link is chosen
     - client-side search + state filter for the course / center grids
     - the Centre Locator: a jVectorMap India map wired to the centers filter
     - course detail modals, addressable as /#course-{slug}
     - "Enquire" buttons that pre-select the course in the contact form
     - scroll-reveal for .fe-reveal blocks and the animated [data-count] counters

   Bootstrap's bundle (collapse, dropdown, modal, accordion) is loaded before
   this file; jQuery + jVectorMap + the India map only on the home page (they
   are plain scripts, so they run before this deferred one). Without
   JavaScript the links still scroll to their sections. */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var coarsePointer = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
    var bs = window.bootstrap;
    var header = document.querySelector('.fe-header');
    var nav = document.getElementById('feNav');

    var toArray = function (list) { return Array.prototype.slice.call(list); };
    var headerHeight = function () { return header ? header.offsetHeight : 0; };

    // Update the URL's #fragment without scrolling or adding a history entry.
    var replaceHash = function (hash) {
        if (window.history && history.replaceState) {
            history.replaceState(null, '', location.pathname + location.search + hash);
        }
    };

    // Scroll an element into view (scroll-padding-top in the CSS clears the header).
    var jumpTo = function (el, instant) {
        el.scrollIntoView({ behavior: (instant || reduceMotion) ? 'instant' : 'smooth', block: 'start' });
    };

    // ── Sticky header: add a shadow once the page has scrolled ───────────
    if (header) {
        var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    // ── Mobile menu: collapse it again after a section link is chosen ────
    if (nav && bs) {
        nav.addEventListener('click', function (event) {
            var link = event.target.closest && event.target.closest('a.nav-link');
            if (link && nav.classList.contains('show')) {
                bs.Collapse.getOrCreateInstance(nav, { toggle: false }).hide();
            }
        });
    }

    // ── Scroll-spy: highlight the nav link of the section in view ────────
    // Only nav links whose #fragment exists on this page take part (so the
    // legal pages, whose links point back at "/", are left alone).
    var spy = [];
    if (nav) {
        toArray(nav.querySelectorAll('a.nav-link')).forEach(function (link) {
            var id = link.hash ? decodeURIComponent(link.hash.slice(1)) : '';
            var target = id ? document.getElementById(id) : null;
            if (target) { spy.push({ link: link, target: target }); }
        });
    }
    if (spy.length) {
        var spyQueued = false;
        var updateSpy = function () {
            spyQueued = false;
            var line = window.scrollY + headerHeight() + 40;
            var atBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
            var current = spy[0];
            spy.forEach(function (item) {
                if (item.target.getBoundingClientRect().top + window.scrollY <= line) { current = item; }
            });
            if (atBottom) { current = spy[spy.length - 1]; }
            spy.forEach(function (item) {
                var active = item === current;
                item.link.classList.toggle('active', active);
                if (active) { item.link.setAttribute('aria-current', 'location'); } else { item.link.removeAttribute('aria-current'); }
            });
        };
        var queueSpy = function () {
            if (!spyQueued) { spyQueued = true; requestAnimationFrame(updateSpy); }
        };
        window.addEventListener('scroll', queueSpy, { passive: true });
        window.addEventListener('resize', queueSpy);
        window.addEventListener('load', queueSpy);
        updateSpy();
    }

    // ── Client-side search + state filter for the course / center grids ──
    // <input data-fe-filter="#list"> filters the [data-search] items inside
    // #list by text; [data-fe-region] buttons (and the Centre Locator map,
    // through list.feFilter) narrow it further to one [data-fe-group] whose
    // data-region matches. Groups hide when all their items are hidden,
    // [data-fe-empty] shows when nothing matches, [data-fe-count] shows how
    // many items are visible, [data-fe-region-chip] names the active state,
    // [data-fe-clear] resets everything and [data-fe-clear-region] only the
    // state. The list dispatches a "fe:filter" event after every change.
    var normalize = function (value) {
        return String(value || '').toLowerCase().replace(/\s+/g, ' ').trim();
    };
    toArray(document.querySelectorAll('input[data-fe-filter]')).forEach(function (input) {
        var scope = document.querySelector(input.getAttribute('data-fe-filter'));
        if (!scope) { return; }

        var items = toArray(scope.querySelectorAll('[data-search]'));
        var groups = toArray(scope.querySelectorAll('[data-fe-group]'));
        var pills = toArray(scope.querySelectorAll('[data-fe-region]'));
        var empty = scope.querySelector('[data-fe-empty]');
        var count = scope.querySelector('[data-fe-count]');
        var chip = scope.querySelector('[data-fe-region-chip]');
        var chipName = chip ? chip.querySelector('[data-fe-region-name]') : null;
        var results = scope.querySelector('[data-fe-results]');
        var region = '';

        // Two states can share one region key (see FrontendController::locator).
        var regionName = function (code) {
            return groups
                .filter(function (group) { return group.getAttribute('data-region') === code; })
                .map(function (group) { return group.getAttribute('data-name') || ''; })
                .join(' & ');
        };

        var apply = function () {
            var q = normalize(input.value);
            var shown = 0;
            items.forEach(function (item) {
                var group = item.closest('[data-fe-group]');
                var inRegion = region === '' || (group !== null && group.getAttribute('data-region') === region);
                var hit = inRegion && (q === '' || normalize(item.getAttribute('data-search')).indexOf(q) !== -1);
                item.hidden = !hit;
                if (hit) { shown++; }
            });
            groups.forEach(function (group) {
                group.hidden = !group.querySelector('[data-search]:not([hidden])');
            });
            pills.forEach(function (pill) {
                var active = (pill.getAttribute('data-fe-region') || '') === region;
                pill.classList.toggle('is-active', active);
                pill.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            if (chip) {
                chip.hidden = region === '';
                if (chipName) { chipName.textContent = region === '' ? '' : regionName(region); }
            }
            if (empty) { empty.hidden = shown > 0; }
            if (count) { count.textContent = String(shown); }
            scope.dispatchEvent(new CustomEvent('fe:filter', { detail: { region: region, query: q } }));
        };

        var setRegion = function (code) {
            region = code || '';
            apply();
            // On small screens the list is below the map, so bring it into view.
            if (region !== '' && results && window.innerWidth < 992) { jumpTo(results); }
        };

        scope.feFilter = {
            apply: apply,
            getRegion: function () { return region; },
            setRegion: setRegion,
            clear: function () { input.value = ''; setRegion(''); }
        };

        input.addEventListener('input', apply);
        pills.forEach(function (pill) {
            pill.addEventListener('click', function () {
                var code = pill.getAttribute('data-fe-region') || '';
                setRegion(code !== '' && code === region ? '' : code);
            });
        });
        toArray(scope.querySelectorAll('[data-fe-clear]')).forEach(function (button) {
            button.addEventListener('click', function () { scope.feFilter.clear(); input.focus(); });
        });
        toArray(scope.querySelectorAll('[data-fe-clear-region]')).forEach(function (button) {
            button.addEventListener('click', function () { setRegion(''); });
        });
        if (input.value !== '') { apply(); } // the browser restored a value (back navigation)
    });

    // ── Centre Locator: the jVectorMap India map wired to the centers filter ──
    // #feCenterMapData (FrontendController::locator) says which map regions
    // have centers, carries one marker per state and the tooltip labels.
    // Clicking a region or marker filters the list; pills and the chip keep
    // the highlighted region in step through the list's "fe:filter" event.
    var mapEl = document.getElementById('feCenterMap');
    var mapDataEl = document.getElementById('feCenterMapData');
    var mapList = document.getElementById('feCenterList');
    if (mapEl && mapDataEl && mapList && mapList.feFilter && window.jQuery && jQuery.fn.vectorMap && window.jvm && jvm.Map.maps.in_mill) {
        var locator = JSON.parse(mapDataEl.textContent || '{}');
        var regions = locator.regions || {};
        var markers = locator.markers || [];
        var labels = locator.labels || {};
        var filter = mapList.feFilter;
        var syncing = false;
        var map = null;

        var escapeHtml = function (value) {
            return String(value).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        };
        var countLabel = function (n) {
            return String(n === 1 ? labels.one : labels.many).replace(':count', n);
        };
        var tipHtml = function (name, info) {
            var detail = info && info.count
                ? countLabel(info.count) + (info.cities && info.cities.length ? ' · ' + info.cities.join(', ') : '')
                : labels.none;
            return '<strong>' + escapeHtml(name) + '</strong><span>' + escapeHtml(detail || '') + '</span>';
        };

        // Fill per region: gold where we have centers (deeper with more of
        // them), otherwise one of three blues picked from the region code so
        // the map keeps some texture.
        var blues = ['blue-1', 'blue-2', 'blue-3'];
        var fills = {};
        Object.keys(jvm.Map.maps.in_mill.paths).forEach(function (code) {
            if (regions[code]) {
                fills[code] = regions[code].count > 1 ? 'gold-2' : 'gold-1';
            } else {
                var hash = 0;
                for (var i = 0; i < code.length; i++) { hash = (hash * 31 + code.charCodeAt(i)) % 997; }
                fills[code] = blues[hash % blues.length];
            }
        });

        jQuery(mapEl).vectorMap({
            map: 'in_mill',
            backgroundColor: 'transparent',
            zoomButtons: false,
            zoomOnScroll: false,
            panOnDrag: false,
            regionsSelectable: true,
            regionsSelectableOne: true,
            regionStyle: {
                initial: { stroke: '#0e1841', 'stroke-width': 0.8, 'stroke-opacity': 1 },
                hover: { 'fill-opacity': 0.8, cursor: 'pointer' },
                selected: { fill: '#E75524' },
                selectedHover: { fill: '#ff7a4d', 'fill-opacity': 1 }
            },
            series: {
                regions: [{
                    attribute: 'fill',
                    values: fills,
                    scale: { 'blue-1': '#2c4796', 'blue-2': '#3a5cb5', 'blue-3': '#22397f', 'gold-1': '#f0b42f', 'gold-2': '#f8cd5a' }
                }]
            },
            markers: markers.map(function (marker) { return { latLng: marker.latLng, name: marker.name }; }),
            markerStyle: {
                initial: { fill: '#E75524', stroke: '#ffffff', 'stroke-width': 2, 'stroke-opacity': 1, 'fill-opacity': 1, r: 9 },
                hover: { fill: '#ff7a4d', stroke: '#ffffff', 'stroke-width': 2, r: 10, cursor: 'pointer' },
                selected: { fill: '#ffffff' },
                selectedHover: { fill: '#ffffff' }
            },
            labels: {
                markers: {
                    render: function (index) { return String(markers[index].count); },
                    // jVectorMap puts marker labels r + 5px to the right; pull
                    // them back so the count sits inside the (r = 9) circle.
                    offsets: function () { return [-14, 0]; }
                }
            },
            markerLabelStyle: {
                initial: { 'font-family': 'Inter, sans-serif', 'font-size': '10', 'font-weight': '700', fill: '#ffffff', 'text-anchor': 'middle', 'pointer-events': 'none' }
            },
            onRegionTipShow: function (event, tip, code) {
                tip.html(tipHtml(regions[code] ? regions[code].name : map.getRegionName(code), regions[code]));
            },
            onMarkerTipShow: function (event, tip, index) {
                tip.html(tipHtml(markers[index].name, markers[index]));
            },
            onRegionClick: function (event, code) {
                if (!regions[code]) { event.preventDefault(); } // nothing to show there
            },
            onRegionSelected: function (event, code, isSelected, selected) {
                if (syncing) { return; }
                if (isSelected) { filter.setRegion(code); } else if (!selected.length) { filter.setRegion(''); }
            },
            onMarkerClick: function (event, index) {
                event.preventDefault();
                var code = markers[index].code;
                filter.setRegion(filter.getRegion() === code ? '' : code);
            }
        });
        map = jQuery(mapEl).vectorMap('get', 'mapObject');

        // Keep the highlighted region in step with the filter, whichever side changed it.
        mapList.addEventListener('fe:filter', function (event) {
            var code = event.detail.region;
            var selected = map.getSelectedRegions();
            syncing = true;
            if (code && map.regions[code]) {
                if (selected.indexOf(code) === -1) {
                    map.clearSelectedRegions();
                    map.setSelectedRegions([code]);
                }
            } else if (selected.length) {
                map.clearSelectedRegions();
            }
            syncing = false;
        });
    }

    // ── Course detail modals, addressable as /#course-{slug} ─────────────
    // Opening a modal writes its id into the hash (so the link is shareable),
    // closing it goes back to #courses; landing on /#course-{slug} opens it.
    var modalFromHash = function () {
        var hash = location.hash || '';
        if (hash.indexOf('#course-') !== 0) { return null; }
        var el = document.getElementById(decodeURIComponent(hash.slice(1)));
        return el && el.classList.contains('fe-modal') ? el : null;
    };
    if (bs) {
        document.addEventListener('shown.bs.modal', function (event) {
            if (event.target.classList.contains('fe-modal')) { replaceHash('#' + event.target.id); }
        });
        document.addEventListener('hidden.bs.modal', function (event) {
            if (event.target.classList.contains('fe-modal') && location.hash === '#' + event.target.id) {
                replaceHash('#courses');
            }
        });
        window.addEventListener('hashchange', function () {
            var modal = modalFromHash();
            if (modal) { bs.Modal.getOrCreateInstance(modal).show(); }
        });

        var initial = modalFromHash();
        if (initial) {
            var catalogue = document.getElementById('courses');
            if (catalogue) { jumpTo(catalogue, true); }
            bs.Modal.getOrCreateInstance(initial).show();
        }
    }

    // ── "Enquire about this course": pre-select it and jump to the form ──
    document.addEventListener('click', function (event) {
        var trigger = event.target.closest && event.target.closest('[data-fe-enquire]');
        var contact = trigger ? document.getElementById('contact') : null;
        if (!trigger || !contact) { return; } // no form on this page: follow the link
        event.preventDefault();

        var select = document.getElementById('course_id');
        if (select) { select.value = trigger.getAttribute('data-fe-enquire'); }

        var go = function () {
            jumpTo(contact);
            replaceHash('#contact');
            var name = document.getElementById('name');
            if (name && !coarsePointer) { name.focus({ preventScroll: true }); }
        };

        var modal = trigger.closest('.modal.show');
        if (modal && bs) {
            modal.addEventListener('hidden.bs.modal', go, { once: true });
            bs.Modal.getOrCreateInstance(modal).hide();
        } else {
            go();
        }
    });

    // ── Scroll reveal ────────────────────────────────────────────────────
    var reveals = document.querySelectorAll('.fe-reveal');
    if (reveals.length) {
        if (!reduceMotion && 'IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

            toArray(reveals).forEach(function (el) { io.observe(el); });
        } else {
            toArray(reveals).forEach(function (el) { el.classList.add('is-visible'); });
        }
    }

    // ── Counters: count up from 0 to data-count the first time they scroll into view ──
    var counters = document.querySelectorAll('[data-count]');
    if (counters.length && !reduceMotion && 'IntersectionObserver' in window) {
        var formatter = window.Intl && Intl.NumberFormat ? new Intl.NumberFormat() : null;
        var format = function (n) { return formatter ? formatter.format(n) : String(n); };

        var animate = function (el) {
            var target = parseInt(el.getAttribute('data-count'), 10) || 0;
            if (target <= 0) { return; }

            var duration = 1200;
            var start = null;

            var step = function (now) {
                if (start === null) { start = now; }
                var progress = Math.min((now - start) / duration, 1);
                var eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = format(Math.round(target * eased));
                if (progress < 1) { requestAnimationFrame(step); }
            };

            requestAnimationFrame(step);
        };

        var counterObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    animate(entry.target);
                    counterObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });

        toArray(counters).forEach(function (el) { counterObserver.observe(el); });
    }
})();
