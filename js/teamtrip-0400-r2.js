/**
 * TeamTrip 0.4.0 web management.
 *
 * All write operations reuse the frozen OCS API contract:
 * - trip creation and snapshot updates go through api#putTrip (baseRevision/force/409),
 * - trip deletion goes through api#deleteTrip.
 * The web performs a read-modify-write of the full snapshot and preserves
 * every field it does not know about. Successful saves refresh the affected
 * sections in place instead of reloading the whole page.
 *
 * Revision r5: dedicated per-revision file name so browsers cannot serve a
 * stale copy, identity based in-use detection (activities reference their
 * category and payment mode by UUID, travelers by name) and the default time
 * zone selection when creating trips.
 *
 * Revision r7: the icon picker offers a large curated catalog grouped into
 * category tabs; full-text search spans all tabs, while the active tab
 * filters the unfiltered grid. Falls back gracefully when a menu has no
 * tabs (older markup).
 *
 * Revision 0400-r1 (snapshot schema v2, TeamBill currency parity): the
 * settings screen manages the additional trip currencies with their
 * conversion rates (trip.currencies: code, rateToMain, order) and the
 * read-modify-write lifts schemaVersion 1 snapshots to 2, matching iOS 1.3.
 * Costs without a rate keep their raw amount, currencies referenced by
 * activities cannot be removed, and changing the main currency drops a
 * colliding additional entry and resets item cost currencies that already
 * use the new main currency.
 *
 * Revision 0400-r2: the main currency select moves from the budgets form
 * to the top of the currencies & budgets section, where the read-only
 * main-currency block stood. It saves through its own mainCurrency form;
 * the budgets form below now only carries the budget amounts per category.
 */
(function () {
    'use strict';

    var requestToken = '';

    function request(method, url, params) {
        var headers = {
            'Accept': 'application/json',
            'OCS-APIRequest': 'true'
        };
        if (requestToken !== '') {
            headers.requesttoken = requestToken;
        }
        var options = {
            method: method,
            credentials: 'same-origin',
            headers: headers
        };
        if (params) {
            options.body = new URLSearchParams(params);
            headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
        }
        return window.fetch(url, options);
    }

    function upperUuid() {
        var value = '';
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            value = window.crypto.randomUUID();
        } else {
            value = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (character) {
                var random = Math.random() * 16 | 0;
                return (character === 'x' ? random : (random & 0x3 | 0x8)).toString(16);
            });
        }
        return value.toUpperCase();
    }

    function init(config) {
        var snapshot = null;
        var trip = null;
        if (typeof config.snapshot === 'string' && config.snapshot !== '') {
            try {
                snapshot = JSON.parse(config.snapshot);
            } catch (error) {
                snapshot = null;
            }
            trip = snapshot !== null && typeof snapshot.trip === 'object' && snapshot.trip !== null
                ? snapshot.trip
                : null;
        }

        var travelerPalette = ['#007AFF', '#FF3B30', '#FF9500', '#34C759', '#AF52DE', '#FF2D55', '#5856D6', '#00C7BE'];

        function showNotice(type, message) {
            var notice = document.querySelector('[data-teamtrip-manage-notice]');
            if (!notice) {
                return;
            }
            notice.className = 'teamtrip-form-notice is-' + type;
            notice.setAttribute('role', 'alert');
            notice.textContent = message;
            notice.hidden = false;
        }

        function setFormBusy(form, busy) {
            form.querySelectorAll('button').forEach(function (button) {
                button.disabled = busy;
            });
        }

        function sameUuid(a, b) {
            return String(a).toLowerCase() === String(b).toLowerCase();
        }

        function listFor(kind) {
            if (trip === null) {
                return null;
            }
            if (kind === 'traveler') {
                if (!Array.isArray(trip.travelers)) {
                    trip.travelers = [];
                }
                return trip.travelers;
            }
            if (kind === 'category') {
                if (!Array.isArray(trip.categories)) {
                    trip.categories = [];
                }
                return trip.categories;
            }
            if (kind === 'paymentMode') {
                if (!Array.isArray(trip.paymentModes)) {
                    trip.paymentModes = [];
                }
                return trip.paymentModes;
            }
            if (kind === 'currency') {
                if (!Array.isArray(trip.currencies)) {
                    trip.currencies = [];
                }
                return trip.currencies;
            }
            return null;
        }

        /* Currencies are identified by their ISO code (the snapshot entries
         * may carry a UUID from iOS, but the code is the stable key the web
         * and the iOS app both rely on). */
        function findCurrencyByCode(list, code) {
            var wanted = String(code || '').trim().toUpperCase();
            if (wanted === '') {
                return null;
            }
            for (var index = 0; index < list.length; index++) {
                var entry = list[index];
                if (entry && typeof entry === 'object' &&
                    String(entry.code || '').trim().toUpperCase() === wanted) {
                    return entry;
                }
            }
            return null;
        }

        function mainCurrencyCode() {
            return String((trip && trip.currencyCode) || '').trim().toUpperCase();
        }

        /* Resolved cost currency of an item, mirroring the iOS helper:
         * an empty or missing currencyCode falls back to the main currency. */
        function resolvedItemCurrencyCode(item) {
            var raw = String((item && item.currencyCode) || '').trim().toUpperCase();
            return raw !== '' ? raw : mainCurrencyCode();
        }

        /* Rate input normalization: accepts the locale comma as the decimal
         * separator; the value must be a finite, positive number. */
        function normalizeRate(value) {
            var normalized = String(value === undefined || value === null ? '' : value)
                .trim()
                .replace(',', '.');
            if (normalized === '' || !/^[0-9]*\.?[0-9]+$/.test(normalized)) {
                return null;
            }
            var rate = parseFloat(normalized);
            if (!isFinite(rate) || rate <= 0) {
                return null;
            }
            return Math.round(rate * 1e10) / 1e10;
        }

        function findByUuid(list, entityUuid) {
            for (var index = 0; index < list.length; index++) {
                var entry = list[index];
                if (entry && typeof entry === 'object' && sameUuid(entry.uuid, entityUuid)) {
                    return entry;
                }
            }
            return null;
        }

        function nextOrder(list) {
            var max = -1;
            list.forEach(function (entry) {
                if (entry && typeof entry === 'object' && isFinite(Number(entry.order))) {
                    max = Math.max(max, Number(entry.order));
                }
            });
            return max + 1;
        }

        function sanitizeName(value) {
            return String(value || '').trim().slice(0, 100);
        }

        /* Conflict handling: the frozen API answers stale baseRevision values
         * with HTTP 409. The web offers reload or an explicit force overwrite. */
        var pendingSnapshot = null;
        var conflictDialog = document.querySelector('[data-teamtrip-conflict-dialog]');

        function closeConflictDialog() {
            if (conflictDialog) {
                conflictDialog.hidden = true;
            }
        }

        function saveSnapshot(managedSnapshot, force) {
            /* Snapshot schema v2: the web 0.4.0 understands the additional
             * currencies, so every write lifts a version 1 snapshot to
             * version 2 (iOS 1.3 accepts both; older iOS builds must be
             * updated before the server sees 0.4.0, see the rollout order in
             * the sync contract). Future versions are never downgraded. */
            if (managedSnapshot !== null && typeof managedSnapshot === 'object' &&
                Number(managedSnapshot.schemaVersion) === 1) {
                managedSnapshot.schemaVersion = 2;
            }
            var params = {
                snapshot: JSON.stringify(managedSnapshot),
                baseRevision: String(config.revision)
            };
            if (force) {
                params.force = 'true';
            }
            return request('PUT', config.putApiUrl, params).then(function (response) {
                if (response.status === 409) {
                    return { conflict: true };
                }
                if (!response.ok) {
                    throw new Error('Request failed with status ' + response.status);
                }
                return { conflict: false };
            });
        }

        function saveAndReload(managedSnapshot, form) {
            return saveSnapshot(managedSnapshot, false).then(function (result) {
                if (result.conflict) {
                    pendingSnapshot = managedSnapshot;
                    if (conflictDialog) {
                        conflictDialog.hidden = false;
                    }
                    return;
                }
                return refreshManagedSections().then(function () {
                    showNotice('success', String(config.savedMessage || ''));
                });
            }).catch(function () {
                setFormBusy(form, false);
                showNotice('error', form.getAttribute('data-teamtrip-error') || '');
            });
        }

        /* Dynamic update: after a successful save the affected sections are
         * fetched from the server and swapped in place, so the page never
         * reloads completely. The fresh config island also updates the
         * snapshot and revision used as the base for the next save. */
        var MANAGED_SECTION_IDS = ['categories', 'payment-modes', 'currencies', 'costs'];

        function refreshManagedSections() {
            return window.fetch(window.location.pathname + window.location.search, {
                credentials: 'same-origin',
                headers: { 'Accept': 'text/html' }
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Request failed with status ' + response.status);
                }
                return response.text();
            }).then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var configElement = doc.getElementById('teamtrip-0300-config');
                if (configElement !== null) {
                    try {
                        var freshConfig = JSON.parse(configElement.textContent || '{}');
                        if (freshConfig !== null && typeof freshConfig === 'object') {
                            if (typeof freshConfig.revision === 'number') {
                                config.revision = freshConfig.revision;
                            }
                            if (typeof freshConfig.snapshot === 'string' && freshConfig.snapshot !== '') {
                                config.snapshot = freshConfig.snapshot;
                                var freshSnapshot = null;
                                try {
                                    freshSnapshot = JSON.parse(freshConfig.snapshot);
                                } catch (snapshotError) {
                                    freshSnapshot = null;
                                }
                                snapshot = freshSnapshot;
                                trip = snapshot !== null && typeof snapshot.trip === 'object' && snapshot.trip !== null
                                    ? snapshot.trip
                                    : null;
                            }
                        }
                    } catch (configError) {
                        /* keep the previous configuration */
                    }
                }
                pendingSnapshot = null;
                MANAGED_SECTION_IDS.forEach(function (sectionId) {
                    var currentSection = document.getElementById(sectionId);
                    var freshSection = doc.getElementById(sectionId);
                    if (currentSection === null || freshSection === null) {
                        return;
                    }
                    currentSection.parentNode.replaceChild(freshSection, currentSection);
                    wireAll(freshSection);
                });
            }).catch(function () {
                window.location.reload();
            });
        }

        if (conflictDialog) {
            conflictDialog.querySelectorAll('[data-teamtrip-conflict-reload]').forEach(function (button) {
                button.addEventListener('click', function () {
                    window.location.reload();
                });
            });
            conflictDialog.querySelectorAll('[data-teamtrip-conflict-force]').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (pendingSnapshot === null) {
                        closeConflictDialog();
                        return;
                    }
                    var forcedSnapshot = pendingSnapshot;
                    saveSnapshot(forcedSnapshot, true).then(function () {
                        closeConflictDialog();
                        return refreshManagedSections().then(function () {
                            showNotice('success', String(config.savedMessage || ''));
                        });
                    }).catch(function () {
                        closeConflictDialog();
                        showNotice('error', conflictDialog.getAttribute('data-teamtrip-error') || '');
                    });
                });
            });
            conflictDialog.querySelectorAll('[data-teamtrip-conflict-cancel]').forEach(function (button) {
                button.addEventListener('click', function () {
                    pendingSnapshot = null;
                    closeConflictDialog();
                });
            });
        }

        /* Entity name and symbol editing (categories, payment modes, travelers). */
        function wireEntityForm(form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (trip === null) {
                    return;
                }
                var kind = form.getAttribute('data-teamtrip-manage');
                if (kind === 'budgets') {
                    handleBudgets(form);
                    return;
                }
                if (kind === 'mainCurrency') {
                    handleMainCurrency(form);
                    return;
                }
                if (kind === 'currency') {
                    handleCurrency(form);
                    return;
                }
                var list = listFor(kind);
                if (list === null) {
                    return;
                }
                var entity = findByUuid(list, form.getAttribute('data-entity-uuid') || '');
                if (entity === null) {
                    return;
                }
                var nameField = form.querySelector('[name="name"]');
                var name = sanitizeName(nameField ? nameField.value : '');
                if (name === '') {
                    return;
                }
                var iconField = form.querySelector('[name="iconSystemName"]');
                if (iconField) {
                    var iconValue = String(iconField.value || '').trim();
                    if (iconValue !== '') {
                        entity.iconSystemName = iconValue;
                    }
                }
                setFormBusy(form, true);
                entity.name = name;
                saveAndReload(snapshot, form);
            });
        }

        /* Additional currencies: rate and (when unused) code of one entry. */
        function handleCurrency(form) {
            if (trip === null) {
                return;
            }
            var list = listFor('currency');
            var entity = findCurrencyByCode(list, form.getAttribute('data-entity-code') || '');
            if (entity === null) {
                return;
            }
            var codeField = form.querySelector('[name="code"]');
            var newCode = String(codeField ? codeField.value : entity.code || '').trim().toUpperCase();
            var rateField = form.querySelector('[name="rate"]');
            var rate = normalizeRate(rateField ? rateField.value : '');
            if (rate === null) {
                showNotice('error', String(config.invalidRateMessage || ''));
                return;
            }
            if (newCode === '' || !/^[A-Z]{3}$/.test(newCode)) {
                return;
            }
            if (newCode !== String(entity.code || '').trim().toUpperCase()) {
                /* A code change must stay unique and keep clear of the main
                 * currency; the template select already excludes these, this
                 * is the defensive second guard. */
                if (newCode === mainCurrencyCode() || findCurrencyByCode(list, newCode) !== null) {
                    return;
                }
                entity.code = newCode;
            }
            setFormBusy(form, true);
            entity.rateToMain = rate;
            saveAndReload(snapshot, form);
        }

        /* After a main-currency change, mirroring the iOS settings screen:
         * drop a colliding additional entry and reset item cost currencies
         * that already reference the new main currency (an empty item
         * currencyCode means the main currency). */
        function resolveMainCurrencyChange(newMain) {
            var main = String(newMain || '').trim().toUpperCase();
            if (main === '') {
                return;
            }
            if (Array.isArray(trip.currencies)) {
                trip.currencies = trip.currencies.filter(function (entry) {
                    return !(entry && typeof entry === 'object' &&
                        String(entry.code || '').trim().toUpperCase() === main);
                });
            }
            if (Array.isArray(trip.items)) {
                trip.items.forEach(function (item) {
                    if (item && typeof item === 'object' &&
                        String(item.currencyCode || '').trim().toUpperCase() === main) {
                        delete item.currencyCode;
                    }
                });
            }
        }

        /* Budget amounts per category; the trip currency itself is selected
         * in the mainCurrency form at the top of the currencies section. */
        function handleBudgets(form) {
            setFormBusy(form, true);
            if (!Array.isArray(trip.budgets)) {
                trip.budgets = [];
            }
            var categories = Array.isArray(trip.categories) ? trip.categories : [];
            var amountByCategory = {};
            form.querySelectorAll('[data-teamtrip-budget-category]').forEach(function (input) {
                var amount = parseFloat(input.value);
                amountByCategory[String(input.getAttribute('data-teamtrip-budget-category')).toLowerCase()] =
                    isFinite(amount) && amount >= 0 ? Math.round(amount * 100) / 100 : 0;
            });
            categories.forEach(function (category) {
                if (!category || typeof category !== 'object' || !category.uuid) {
                    return;
                }
                var key = String(category.uuid).toLowerCase();
                if (!Object.prototype.hasOwnProperty.call(amountByCategory, key)) {
                    return;
                }
                var existing = null;
                trip.budgets.forEach(function (budget) {
                    if (budget && typeof budget === 'object' && budget.categoryId &&
                        String(budget.categoryId).toLowerCase() === key) {
                        existing = budget;
                    }
                });
                if (existing !== null) {
                    existing.amount = amountByCategory[key];
                } else {
                    trip.budgets.push({
                        amount: amountByCategory[key],
                        categoryId: category.uuid,
                        typeRaw: typeof category.linkedTypeRaw === 'string' ? category.linkedTypeRaw : ''
                    });
                }
            });
            saveAndReload(snapshot, form);
        }

        /* Main currency select at the top of the currencies & budgets
         * section: a change applies the same cleanup as the former budgets
         * path (drop a colliding additional entry, reset item cost
         * currencies equal to the new main currency) and saves alone, so
         * budget amounts edited below are never touched by this form. */
        function handleMainCurrency(form) {
            if (trip === null) {
                return;
            }
            var currencyField = form.querySelector('[name="currencyCode"]');
            if (currencyField === null || !/^[A-Za-z]{3}$/.test(String(currencyField.value))) {
                return;
            }
            var newMain = String(currencyField.value).toUpperCase();
            if (newMain === mainCurrencyCode()) {
                return;
            }
            setFormBusy(form, true);
            trip.currencyCode = newMain;
            resolveMainCurrencyChange(newMain);
            saveAndReload(snapshot, form);
        }

        /* Adding an additional currency: ISO code from the select, positive
         * rate, unique and distinct from the main currency (TeamBill parity:
         * one entry per currency with its conversion rate to the main one). */
        function addCurrency(form, list) {
            var codeField = form.querySelector('[name="code"]');
            var rateField = form.querySelector('[name="rate"]');
            var code = String(codeField ? codeField.value : '').trim().toUpperCase();
            var rate = normalizeRate(rateField ? rateField.value : '');
            if (code === '' || !/^[A-Z]{3}$/.test(code)) {
                return;
            }
            if (rate === null) {
                showNotice('error', String(config.invalidRateMessage || ''));
                return;
            }
            if (code === mainCurrencyCode() || findCurrencyByCode(list, code) !== null) {
                return;
            }
            setFormBusy(form, true);
            list.push({
                code: code,
                rateToMain: rate,
                order: nextOrder(list)
            });
            saveAndReload(snapshot, form);
        }

        /* Adding travelers, categories and payment modes. */
        function wireAddForm(form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (trip === null) {
                    return;
                }
                var kind = form.getAttribute('data-teamtrip-add');
                var list = listFor(kind);
                if (list === null) {
                    return;
                }
                if (kind === 'currency') {
                    addCurrency(form, list);
                    return;
                }
                var nameField = form.querySelector('[name="name"]');
                var name = sanitizeName(nameField ? nameField.value : '');
                if (name === '') {
                    return;
                }
                setFormBusy(form, true);

                if (kind === 'traveler') {
                    list.push({
                        colorHex: travelerPalette[list.length % travelerPalette.length],
                        name: name,
                        order: nextOrder(list),
                        uuid: upperUuid()
                    });
                    trip.travelersCount = list.length;
                } else if (kind === 'category') {
                    var typeField = form.querySelector('[name="categoryType"]');
                    var typeRaw = typeField ? String(typeField.value) : 'activity';
                    var typeDefaults = (config.categoryTypeDefaults && config.categoryTypeDefaults[typeRaw]) || {};
                    var categoryUuid = upperUuid();
                    list.push({
                        hidesRoutePlanning: typeDefaults.hidesRoutePlanning === true,
                        iconSystemName: typeof typeDefaults.iconSystemName === 'string' && typeDefaults.iconSystemName !== ''
                            ? typeDefaults.iconSystemName
                            : 'sparkles',
                        linkedTypeRaw: typeRaw,
                        name: name,
                        order: nextOrder(list),
                        uuid: categoryUuid
                    });
                    if (!Array.isArray(trip.budgets)) {
                        trip.budgets = [];
                    }
                    trip.budgets.push({ amount: 0, categoryId: categoryUuid, typeRaw: typeRaw });
                } else if (kind === 'paymentMode') {
                    var iconField = form.querySelector('[name="iconSystemName"]');
                    list.push({
                        iconSystemName: iconField ? String(iconField.value) : 'creditcard',
                        name: name,
                        order: nextOrder(list),
                        uuid: upperUuid()
                    });
                }

                saveAndReload(snapshot, form);
            });
        }

        /* Removal restrictions matching the iOS app: entries that are
         * referenced by activities cannot be removed. Activities reference
         * their category and their payment mode by UUID (categoryId and
         * paymentModeId); travelers are referenced by their plain name
         * (paidBy and paidFor). The category type or icon is never used for
         * this decision. */
        function isEntityUsed(kind, entity) {
            var items = trip !== null && Array.isArray(trip.items) ? trip.items : [];
            if (kind === 'category') {
                for (var index = 0; index < items.length; index++) {
                    var item = items[index];
                    if (!item || typeof item !== 'object') {
                        continue;
                    }
                    if (sameUuid(item.categoryId || '', entity.uuid || '')) {
                        return true;
                    }
                    var itemName = '';
                    if (typeof item.categoryName === 'string') {
                        itemName = item.categoryName;
                    } else if (typeof item.category === 'string') {
                        itemName = item.category;
                    } else if (item.category && typeof item.category === 'object' && typeof item.category.name === 'string') {
                        itemName = item.category.name;
                    }
                    itemName = itemName.toLowerCase().trim();
                    if (itemName !== '' && itemName === String(entity.name || '').toLowerCase().trim()) {
                        return true;
                    }
                }
                return false;
            }
            if (kind === 'paymentMode') {
                for (var modeIndex = 0; modeIndex < items.length; modeIndex++) {
                    var modeItem = items[modeIndex];
                    if (!modeItem || typeof modeItem !== 'object') {
                        continue;
                    }
                    if (sameUuid(modeItem.paymentModeId || '', entity.uuid || '')) {
                        return true;
                    }
                }
                return false;
            }
            if (kind === 'traveler') {
                var name = String(entity.name || '').toLowerCase().trim();
                if (name === '') {
                    return false;
                }
                for (var position = 0; position < items.length; position++) {
                    var candidate = items[position];
                    if (!candidate || typeof candidate !== 'object') {
                        continue;
                    }
                    if (String(candidate.paidBy || '').toLowerCase().trim() === name) {
                        return true;
                    }
                    var paidFor = Array.isArray(candidate.paidFor) ? candidate.paidFor : [];
                    for (var entryIndex = 0; entryIndex < paidFor.length; entryIndex++) {
                        if (String(paidFor[entryIndex] || '').toLowerCase().trim() === name) {
                            return true;
                        }
                    }
                }
                return false;
            }
            if (kind === 'currency') {
                /* Mirrors the iOS isCurrencyInUse: an activity with a cost
                 * counts as usage when its resolved currency matches. */
                var currencyCode = String(entity.code || '').trim().toUpperCase();
                if (currencyCode === '') {
                    return false;
                }
                for (var currencyIndex = 0; currencyIndex < items.length; currencyIndex++) {
                    var currencyItem = items[currencyIndex];
                    if (!currencyItem || typeof currencyItem !== 'object') {
                        continue;
                    }
                    var currencyCost = Number(currencyItem.cost);
                    if (!isFinite(currencyCost) || currencyCost === 0) {
                        continue;
                    }
                    if (resolvedItemCurrencyCode(currencyItem) === currencyCode) {
                        return true;
                    }
                }
                return false;
            }
            return false;
        }

        /* Removing categories and payment modes. The remove control may be a
         * standalone form or a plain button inside the entry's manage form. */
        function removeEntity(source, busyForm) {
            if (trip === null) {
                return;
            }
            var kind = source.getAttribute('data-teamtrip-remove');
            var list = listFor(kind);
            if (list === null) {
                return;
            }
            var entity;
            var entityCode = '';
            if (kind === 'currency') {
                entityCode = String(source.getAttribute('data-entity-code') || '').trim().toUpperCase();
                entity = findCurrencyByCode(list, entityCode);
            } else {
                entity = findByUuid(list, source.getAttribute('data-entity-uuid') || '');
            }
            if (entity === null) {
                return;
            }
            if (isEntityUsed(kind, entity)) {
                showNotice('error', source.getAttribute('data-teamtrip-blocked') || '');
                return;
            }
            var confirmation = source.getAttribute('data-teamtrip-confirm') || '';
            if (confirmation !== '' && !window.confirm(confirmation)) {
                return;
            }
            setFormBusy(busyForm, true);

            if (kind === 'currency') {
                trip.currencies = list.filter(function (entry) {
                    return !(entry && typeof entry === 'object' &&
                        String(entry.code || '').trim().toUpperCase() === entityCode);
                });
                saveAndReload(snapshot, busyForm);
                return;
            }

            var entityUuid = source.getAttribute('data-entity-uuid') || '';
            var keep = list.filter(function (entry) {
                return !(entry && typeof entry === 'object' && sameUuid(entry.uuid, entityUuid));
            });
            if (kind === 'traveler') {
                trip.travelers = keep;
                trip.travelersCount = keep.length;
            } else if (kind === 'category') {
                trip.categories = keep;
                if (Array.isArray(trip.budgets)) {
                    trip.budgets = trip.budgets.filter(function (budget) {
                        return !(budget && typeof budget === 'object' && budget.categoryId &&
                            sameUuid(budget.categoryId, entityUuid));
                    });
                }
            } else if (kind === 'paymentMode') {
                trip.paymentModes = keep;
            }

            saveAndReload(snapshot, busyForm);
        }

        function wireRemoveForm(form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                removeEntity(form, form);
            });
        }

        function wireRemoveButton(button) {
            button.addEventListener('click', function () {
                removeEntity(button, button.closest('form') || button);
            });
        }

        /* Trip deletion (owner only). */
        function wireDeleteTripForm(form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                var confirmation = form.getAttribute('data-teamtrip-confirm') || '';
                if (confirmation !== '' && !window.confirm(confirmation)) {
                    return;
                }
                setFormBusy(form, true);
                request('DELETE', config.deleteApiUrl).then(function (response) {
                    if (!response.ok) {
                        throw new Error('Request failed with status ' + response.status);
                    }
                    window.location.assign(config.backUrl || window.location.href);
                }).catch(function () {
                    setFormBusy(form, false);
                    showNotice('error', form.getAttribute('data-teamtrip-error') || '');
                });
            });
        }

        /* Trip creation on the overview page. */
        function wireCreateForm(form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();

                var titleField = form.querySelector('[name="title"]');
                var title = sanitizeName(titleField ? titleField.value : '').slice(0, 255);
                if (title === '') {
                    return;
                }

                var departureField = form.querySelector('[name="departureAt"]');
                var arrivalField = form.querySelector('[name="arriveHomeAt"]');
                var departure = departureField && departureField.value !== ''
                    ? new Date(departureField.value).toISOString()
                    : new Date().toISOString();
                var arrival = arrivalField && arrivalField.value !== ''
                    ? new Date(arrivalField.value).toISOString()
                    : departure;
                var timezoneField = form.querySelector('[name="homeTimeZoneId"]');
                var homeTimeZoneId = timezoneField && timezoneField.value !== ''
                    ? String(timezoneField.value)
                    : 'Europe/Vienna';
                var destinationZoneField = form.querySelector('[name="destinationTimeZoneId"]');
                var destinationTimeZoneId = destinationZoneField && destinationZoneField.value !== ''
                    ? String(destinationZoneField.value)
                    : homeTimeZoneId;
                var currencyField = form.querySelector('[name="currencyCode"]');
                var currencyCode = currencyField && /^[A-Za-z]{3}$/.test(String(currencyField.value))
                    ? String(currencyField.value).toUpperCase()
                    : 'EUR';

                var tripUuid = upperUuid();
                var now = new Date().toISOString();
                var categories = (config.defaultCategories || []).map(function (category, index) {
                    return {
                        hidesRoutePlanning: category.hidesRoutePlanning === true,
                        iconSystemName: typeof category.iconSystemName === 'string' && category.iconSystemName !== ''
                            ? category.iconSystemName
                            : 'sparkles',
                        linkedTypeRaw: category.typeRaw,
                        name: category.name,
                        order: typeof category.order === 'number' ? category.order : index,
                        uuid: upperUuid()
                    };
                });
                var paymentModes = (config.defaultPaymentModes || []).map(function (mode, index) {
                    return {
                        iconSystemName: typeof mode.iconSystemName === 'string' && mode.iconSystemName !== ''
                            ? mode.iconSystemName
                            : 'creditcard',
                        name: mode.name,
                        order: typeof mode.order === 'number' ? mode.order : index,
                        uuid: upperUuid()
                    };
                });

                /* Snapshot schema v2: new trips created on the server carry
                 * the (initially empty) list of additional currencies from
                 * the start, matching the iOS 1.3 upload format. */
                var createdSnapshot = {
                    schemaVersion: 2,
                    trip: {
                        allowOverlaps: false,
                        arriveDestinationAt: departure,
                        arriveHomeAt: arrival,
                        budgets: categories.map(function (category) {
                            return { amount: 0, categoryId: category.uuid, typeRaw: category.linkedTypeRaw };
                        }),
                        categories: categories,
                        createdAt: now,
                        currencies: [],
                        currencyCode: currencyCode,
                        departureAt: departure,
                        destinationTimeZoneId: destinationTimeZoneId,
                        homeTimeZoneId: homeTimeZoneId,
                        items: [],
                        languageRaw: typeof config.language === 'string' && config.language !== ''
                            ? config.language
                            : 'en',
                        paymentModes: paymentModes,
                        returnDepartAt: departure,
                        title: title,
                        travelers: [{
                            colorHex: '#007AFF',
                            name: typeof config.selfTravelerName === 'string' && config.selfTravelerName !== ''
                                ? config.selfTravelerName
                                : 'Me',
                            order: 0,
                            uuid: upperUuid()
                        }],
                        travelersCount: 1,
                        updatedAt: now,
                        uuid: tripUuid
                    }
                };

                setFormBusy(form, true);
                request('PUT', String(config.apiUrl || '').replace('UUIDPLACEHOLDER', tripUuid), {
                    snapshot: JSON.stringify(createdSnapshot),
                    baseRevision: '0'
                }).then(function (response) {
                    if (!response.ok) {
                        throw new Error('Request failed with status ' + response.status);
                    }
                    window.location.assign(String(config.redirectUrl || '').replace('UUIDPLACEHOLDER', tripUuid));
                }).catch(function () {
                    setFormBusy(form, false);
                    showNotice('error', form.getAttribute('data-teamtrip-error') || '');
                });
            });
        }

        /* Icon pickers: the current icon opens a popover that offers
         * full-text search over all available symbols, like the iOS picker. */
        function closeAllIconMenus(except) {
            document.querySelectorAll('[data-teamtrip-icon-picker]').forEach(function (picker) {
                if (picker === except) {
                    return;
                }
                var menu = picker.querySelector('[data-teamtrip-icon-menu]');
                var currentButton = picker.querySelector('[data-teamtrip-icon-current]');
                if (menu && !menu.hidden) {
                    menu.hidden = true;
                }
                if (currentButton) {
                    currentButton.setAttribute('aria-expanded', 'false');
                }
            });
        }

        function wireIconPicker(picker) {
            var input = picker.querySelector('input[type="hidden"]');
            var currentButton = picker.querySelector('[data-teamtrip-icon-current]');
            var menu = picker.querySelector('[data-teamtrip-icon-menu]');
            if (!input || !currentButton || !menu) {
                return;
            }
            var currentEmoji = currentButton.querySelector('[data-teamtrip-icon-emoji]');
            var search = menu.querySelector('[data-teamtrip-icon-search]');
            var options = menu.querySelectorAll('button[data-teamtrip-symbol]');
            var tabs = menu.querySelectorAll('[data-teamtrip-icon-tab]');
            var activeTab = tabs.length > 0
                ? tabs[0].getAttribute('data-teamtrip-icon-tab')
                : null;

            /* Without a search term only the icons of the active tab are
             * visible; a search term matches across all tabs. */
            function applyVisibility() {
                var needle = search
                    ? String(search.value || '').toLowerCase().trim()
                    : '';
                options.forEach(function (option) {
                    var haystack = String(option.getAttribute('data-search') || '').toLowerCase();
                    var matchesNeedle = haystack.indexOf(needle) !== -1;
                    var inTab = activeTab === null
                        || option.getAttribute('data-teamtrip-tab') === activeTab;
                    option.hidden = needle !== '' ? !matchesNeedle : !inTab;
                });
            }

            function closeMenu() {
                menu.hidden = true;
                currentButton.setAttribute('aria-expanded', 'false');
            }

            function selectOption(option) {
                input.value = option.getAttribute('data-teamtrip-symbol') || '';
                if (currentEmoji) {
                    var optionEmoji = option.querySelector('[aria-hidden="true"]');
                    currentEmoji.textContent = optionEmoji ? optionEmoji.textContent : '';
                }
                options.forEach(function (other) {
                    var selected = other === option;
                    other.classList.toggle('is-selected', selected);
                    other.setAttribute('aria-pressed', selected ? 'true' : 'false');
                    other.hidden = false;
                });
                closeMenu();
            }

            currentButton.addEventListener('click', function () {
                if (menu.hidden) {
                    closeAllIconMenus(picker);
                    menu.hidden = false;
                    currentButton.setAttribute('aria-expanded', 'true');
                    if (tabs.length > 0) {
                        activeTab = tabs[0].getAttribute('data-teamtrip-icon-tab');
                        tabs.forEach(function (tab) {
                            tab.classList.toggle('is-active', tab === tabs[0]);
                        });
                    }
                    if (search) {
                        search.value = '';
                    }
                    applyVisibility();
                    if (search) {
                        search.focus();
                    }
                } else {
                    closeMenu();
                }
            });

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    activeTab = tab.getAttribute('data-teamtrip-icon-tab');
                    tabs.forEach(function (other) {
                        other.classList.toggle('is-active', other === tab);
                    });
                    if (search) {
                        search.value = '';
                    }
                    applyVisibility();
                    if (search) {
                        search.focus();
                    }
                });
            });

            options.forEach(function (option) {
                option.addEventListener('click', function () {
                    selectOption(option);
                });
            });

            if (search) {
                search.addEventListener('input', applyVisibility);
            }
        }

        /* Wires all interactive controls inside the given root. Called once
         * for the whole document and again for every freshly swapped
         * section, so dynamic updates never lose their event handlers. */
        function wireAll(root) {
            root.querySelectorAll('[data-teamtrip-icon-picker]').forEach(wireIconPicker);
            root.querySelectorAll('[data-teamtrip-manage]').forEach(wireEntityForm);
            root.querySelectorAll('[data-teamtrip-add]').forEach(wireAddForm);
            root.querySelectorAll('[data-teamtrip-remove]').forEach(function (element) {
                if (element.tagName === 'FORM') {
                    wireRemoveForm(element);
                } else {
                    wireRemoveButton(element);
                }
            });
            root.querySelectorAll('[data-teamtrip-delete]').forEach(wireDeleteTripForm);
            root.querySelectorAll('[data-teamtrip-create]').forEach(wireCreateForm);
        }

        wireAll(document);
        document.addEventListener('click', function (event) {
            closeAllIconMenus(event.target && event.target.closest
                ? event.target.closest('[data-teamtrip-icon-picker]')
                : null);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeAllIconMenus(null);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        requestToken = window.OC && typeof window.OC.requestToken === 'string'
            ? window.OC.requestToken
            : '';

        var configElement = document.getElementById('teamtrip-0300-config');
        if (!configElement) {
            return;
        }
        var config = {};
        try {
            config = JSON.parse(configElement.textContent || '{}');
        } catch (error) {
            config = {};
        }
        if (config === null || typeof config !== 'object') {
            config = {};
        }
        init(config);
    });
}());
