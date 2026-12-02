{{--
    webshop-pickup — a pénztár-szakaszok stílusa és szkriptje (egyszer, a layout styles / scripts stackjébe).
    Semleges, a webshop pénztárdobozaihoz illő alap; az ügyfél arculatát a projekt rétege adja (.ws-pickup-* osztályok).
--}}
@once
    @push('styles')
        <style>
            .ws-pickup-step { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; margin-right: 8px; border-radius: 50%; background: rgba(255, 255, 255, .2); font-size: 15px; }
            .ws-pickup-choices { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
            .ws-pickup-choice { display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; margin: 0; border: 1px solid #ced4da; border-radius: 8px; cursor: pointer; background: #fff; }
            .ws-pickup-choice input { margin-top: 4px; flex: none; }
            .ws-pickup-choice.is-selected { border-color: var(--primary, #0d6efd); box-shadow: 0 0 0 1px var(--primary, #0d6efd); }
            .ws-pickup-choice-body { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
            .ws-pickup-choice-title { font-weight: 700; }
            .ws-pickup-choice-meta { font-size: 14px; color: #6c757d; }
            .ws-pickup-day-layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; }
            @media (min-width: 576px) { .ws-pickup-day-layout { grid-template-columns: minmax(260px, 1fr) minmax(0, 1fr); } }
            .ws-pickup-calendar { border: 1px solid #dee2e6; border-radius: 8px; padding: 12px; min-height: 280px; }
            .ws-pickup-cal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
            .ws-pickup-cal-title { font-weight: 700; }
            .ws-pickup-cal-nav { width: 32px; height: 32px; border-radius: 50%; border: 1px solid #dee2e6; background: #fff; line-height: 1; }
            .ws-pickup-cal-nav:disabled { opacity: .35; cursor: default; }
            .ws-pickup-cal-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 4px; text-align: center; }
            .ws-pickup-cal-wd { font-size: 12px; color: #6c757d; padding: 4px 0; }
            .ws-pickup-cal-day { height: 36px; border-radius: 6px; border: 1px solid transparent; background: transparent; font-size: 14px; color: #adb5bd; padding: 0; }
            .ws-pickup-cal-day.is-available { border-color: #ced4da; color: #212529; font-weight: 600; background: #fff; cursor: pointer; }
            .ws-pickup-cal-day.is-available:hover { border-color: var(--primary, #0d6efd); }
            .ws-pickup-cal-day.is-full { background: #f1ece4; color: #8a7d70; text-decoration: line-through; }
            .ws-pickup-cal-day.is-selected { background: var(--primary, #0d6efd); border-color: var(--primary, #0d6efd); color: #fff; }
            .ws-pickup-cal-day.is-today { box-shadow: inset 0 0 0 1px #6c757d; }
            .ws-pickup-info { display: flex; gap: 8px; padding: 10px 12px; border-radius: 8px; background: #f8f5ef; font-size: 14px; margin-bottom: 10px; }
            .ws-pickup-info i { margin-top: 3px; flex: none; }
            .ws-pickup-info-warn { background: #fdf1d8; }
            .ws-pickup-selected { display: flex; gap: 8px; align-items: center; font-weight: 600; }
            .ws-pickup-legend { display: flex; flex-wrap: wrap; gap: 6px 16px; list-style: none; padding: 0; margin: 12px 0 0; font-size: 13px; color: #6c757d; }
            .ws-pickup-legend li { display: flex; align-items: center; gap: 6px; }
            .ws-pickup-legend-mark { width: 12px; height: 12px; border-radius: 3px; border: 1px solid #ced4da; }
            .ws-pickup-legend-mark.is-selected { background: var(--primary, #0d6efd); border-color: var(--primary, #0d6efd); }
            .ws-pickup-legend-mark.is-full { background: #f1ece4; border-color: #f1ece4; }
            .ws-pickup-slots { display: flex; flex-wrap: wrap; gap: 8px; }
            .ws-pickup-slot { position: relative; margin: 0; }
            .ws-pickup-slot input { position: absolute; opacity: 0; pointer-events: none; }
            .ws-pickup-slot span { display: inline-block; padding: 8px 14px; border: 1px solid #ced4da; border-radius: 6px; font-weight: 600; font-size: 14px; cursor: pointer; background: #fff; }
            .ws-pickup-slot input:checked + span { background: var(--primary, #0d6efd); border-color: var(--primary, #0d6efd); color: #fff; }
            .ws-pickup-slot input:focus-visible + span { outline: 2px solid var(--primary, #0d6efd); outline-offset: 2px; }
            .ws-pickup-slot input:disabled + span { background: #f1ece4; color: #8a7d70; text-decoration: line-through; cursor: default; }
            .ws-pickup-summary { padding: 10px 12px; border-radius: 8px; background: #f8f5ef; font-size: 14px; margin-bottom: 12px; }
            .ws-pickup-summary div { display: flex; gap: 8px; align-items: center; }
        </style>
    @endpush

    @push('scripts')
        <script>
            (function () {
                'use strict';

                var dayBox = document.getElementById('ws-pickup-day');
                if (!dayBox) {
                    return;
                }
                var i18n = JSON.parse(dayBox.getAttribute('data-i18n') || '{}');
                var calendarUrl = dayBox.getAttribute('data-calendar-url');
                var slotsUrl = dayBox.getAttribute('data-slots-url');
                var calendarEl = dayBox.querySelector('.js-pickup-calendar');
                var dateInput = dayBox.querySelector('.js-pickup-date');
                var selectedEl = dayBox.querySelector('.js-pickup-selected span');
                var earliestEl = dayBox.querySelector('.js-pickup-earliest');
                var fullEl = dayBox.querySelector('.js-pickup-full');
                var slotBox = document.getElementById('ws-pickup-slot');
                var slotsEl = slotBox ? slotBox.querySelector('.js-pickup-slots') : null;
                var slotSubtitle = slotBox ? slotBox.querySelector('.js-pickup-slot-subtitle') : null;
                var wantedSlot = slotBox ? slotBox.getAttribute('data-selected') : '';
                var state = {month: dateInput.value ? dateInput.value.slice(0, 7) : null, dateLabel: '', locationName: ''};

                function locationId() {
                    var checked = document.querySelector('.js-pickup-location:checked');
                    return checked ? checked.value : '';
                }

                function escapeHtml(text) {
                    return String(text).replace(/[&<>"']/g, function (c) {
                        return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
                    });
                }

                function getJson(url, params) {
                    var query = Object.keys(params).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]); }).join('&');
                    return fetch(url + '?' + query, {credentials: 'same-origin', headers: {'Accept': 'application/json'}})
                        .then(function (r) { return r.ok ? r.json() : null; })
                        .catch(function () { return null; });
                }

                function renderCalendar(data) {
                    var html = '<div class="ws-pickup-cal-head">'
                        + '<button type="button" class="ws-pickup-cal-nav js-pickup-month" data-month="' + (data.prev || '') + '" aria-label="' + escapeHtml(i18n.prev) + '"' + (data.prev ? '' : ' disabled') + '>&lsaquo;</button>'
                        + '<span class="ws-pickup-cal-title">' + escapeHtml(data.title) + '</span>'
                        + '<button type="button" class="ws-pickup-cal-nav js-pickup-month" data-month="' + (data.next || '') + '" aria-label="' + escapeHtml(i18n.next) + '"' + (data.next ? '' : ' disabled') + '>&rsaquo;</button>'
                        + '</div><div class="ws-pickup-cal-grid">';
                    (i18n.weekdays || []).forEach(function (wd) { html += '<span class="ws-pickup-cal-wd">' + escapeHtml(wd) + '</span>'; });
                    for (var i = 0; i < data.offset; i++) { html += '<span></span>'; }
                    data.days.forEach(function (day) {
                        var classes = 'ws-pickup-cal-day is-' + day.state + (day.today ? ' is-today' : '') + (day.date === dateInput.value ? ' is-selected' : '');
                        var disabled = day.state === 'available' ? '' : ' disabled';
                        html += '<button type="button" class="' + classes + ' js-pickup-day" data-date="' + day.date + '"' + disabled + '>' + day.day + '</button>';
                    });
                    calendarEl.innerHTML = html + '</div>';

                    earliestEl.querySelector('span').textContent = data.earliest_text || '';
                    fullEl.classList.toggle('d-none', !data.full_text);
                    fullEl.querySelector('span').textContent = data.full_text || '';
                    state.locationName = data.location ? data.location.name : '';
                }

                function loadCalendar(month) {
                    var id = locationId();
                    if (!id) {
                        calendarEl.innerHTML = '';
                        return Promise.resolve();
                    }
                    var params = {location: id};
                    if (month) { params.month = month; }
                    return getJson(calendarUrl, params).then(function (data) {
                        if (!data) { return; }
                        state.month = data.month;
                        // a választott nap már nem választható ennél a helynél (betelt, zárva): újra kell választani
                        if (dateInput.value && dateInput.value.slice(0, 7) === data.month) {
                            var current = data.days.filter(function (d) { return d.date === dateInput.value; })[0];
                            if (!current || current.state !== 'available') {
                                setDate('');
                            }
                        }
                        renderCalendar(data);
                    });
                }

                function setDate(date) {
                    dateInput.value = date;
                    if (!date) {
                        selectedEl.textContent = i18n.none_selected;
                        state.dateLabel = '';
                    }
                    loadSlots();
                }

                function renderSlots(slots) {
                    if (!slotsEl) { return; }
                    if (!slots.length) {
                        slotsEl.innerHTML = '<span class="text-muted">' + escapeHtml(dateInput.value ? i18n.no_slots : i18n.pick_day_first) + '</span>';
                        updateSummary();
                        return;
                    }
                    var html = '';
                    slots.forEach(function (slot) {
                        var disabled = slot.state !== 'available';
                        var checked = !disabled && slot.value === wantedSlot;
                        html += '<label class="ws-pickup-slot"><input type="radio" name="pickup_slot" value="' + escapeHtml(slot.value) + '"'
                            + (checked ? ' checked' : '') + (disabled ? ' disabled' : '') + '><span>' + escapeHtml(slot.label)
                            + (slot.state === 'full' ? ' (' + escapeHtml(i18n.slot_full) + ')' : '') + '</span></label>';
                    });
                    slotsEl.innerHTML = html;
                    updateSummary();
                }

                function loadSlots() {
                    if (!slotsEl) { return; }
                    if (!dateInput.value || !locationId()) {
                        renderSlots([]);
                        return;
                    }
                    getJson(slotsUrl, {location: locationId(), date: dateInput.value}).then(function (data) {
                        if (!data) { return; }
                        if (data.selected_text) { selectedEl.textContent = data.selected_text; }
                        if (slotSubtitle && data.subtitle) { slotSubtitle.textContent = data.subtitle; }
                        state.dateLabel = data.date_label || '';
                        renderSlots(data.slots || []);
                    });
                }

                // A választás összefoglalója a pénztár összesítőjében (hely, nap, idősáv)
                function updateSummary() {
                    var anchor = document.getElementById('ws-sum-extra');
                    if (!anchor || !anchor.parentNode) { return; }
                    var box = document.querySelector('.js-pickup-summary');
                    if (!box) {
                        box = document.createElement('div');
                        box.className = 'ws-pickup-summary js-pickup-summary';
                        anchor.parentNode.insertBefore(box, anchor.parentNode.firstChild);
                    }
                    var slot = document.querySelector('input[name="pickup_slot"]:checked');
                    var rows = [];
                    if (state.locationName) { rows.push('<div><i class="fa-solid fa-store" aria-hidden="true"></i>' + escapeHtml(state.locationName) + '</div>'); }
                    if (state.dateLabel) { rows.push('<div><i class="fa-regular fa-calendar" aria-hidden="true"></i>' + escapeHtml(state.dateLabel) + '</div>'); }
                    if (slot) { rows.push('<div><i class="fa-regular fa-clock" aria-hidden="true"></i>' + escapeHtml(slot.nextElementSibling.textContent) + '</div>'); }
                    box.innerHTML = rows.join('');
                    box.style.display = rows.length ? '' : 'none';
                }

                calendarEl.addEventListener('click', function (event) {
                    var nav = event.target.closest('.js-pickup-month');
                    if (nav && !nav.disabled) {
                        loadCalendar(nav.getAttribute('data-month'));
                        return;
                    }
                    var day = event.target.closest('.js-pickup-day');
                    if (day && !day.disabled) {
                        calendarEl.querySelectorAll('.js-pickup-day.is-selected').forEach(function (el) { el.classList.remove('is-selected'); });
                        day.classList.add('is-selected');
                        setDate(day.getAttribute('data-date'));
                    }
                });

                document.querySelectorAll('.js-pickup-location').forEach(function (input) {
                    input.addEventListener('change', function () {
                        document.querySelectorAll('.ws-pickup-choice').forEach(function (label) {
                            label.classList.toggle('is-selected', label.contains(input) && input.checked);
                        });
                        wantedSlot = '';
                        loadCalendar(state.month).then(loadSlots);
                    });
                });

                if (slotsEl) {
                    slotsEl.addEventListener('change', function (event) {
                        if (event.target.name === 'pickup_slot') {
                            wantedSlot = event.target.value;
                            updateSummary();
                        }
                    });
                }

                loadCalendar(state.month).then(loadSlots);
            })();
        </script>
    @endpush
@endonce
