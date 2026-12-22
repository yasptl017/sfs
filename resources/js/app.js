const shell = document.getElementById('adminShell');
const toggle = document.getElementById('sidebarToggle');
const sidebar = document.getElementById('sidebar');
const shade = document.getElementById('mobileShade');

if (shell && toggle) {
    const desktopQuery = window.matchMedia('(min-width: 768px)');

    if (localStorage.getItem('forest-sidebar') === 'collapsed' && desktopQuery.matches) {
        shell.classList.add('is-collapsed');
    }

    const syncToggleState = () => {
        const expanded = desktopQuery.matches
            ? !shell.classList.contains('is-collapsed')
            : shell.classList.contains('mobile-open');
        const sidebarAvailable = desktopQuery.matches || shell.classList.contains('mobile-open');

        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.setAttribute('aria-label', expanded ? 'Close navigation' : 'Open navigation');

        if (sidebarAvailable) {
            sidebar?.removeAttribute('inert');
            sidebar?.removeAttribute('aria-hidden');
        } else {
            sidebar?.setAttribute('inert', '');
            sidebar?.setAttribute('aria-hidden', 'true');
        }
    };

    const closeMobile = () => {
        const focusWasInSidebar = sidebar?.contains(document.activeElement);
        shell.classList.remove('mobile-open');
        syncToggleState();

        if (focusWasInSidebar) {
            toggle.focus();
        }
    };

    syncToggleState();

    toggle.addEventListener('click', () => {
        if (desktopQuery.matches) {
            shell.classList.toggle('is-collapsed');
            localStorage.setItem(
                'forest-sidebar',
                shell.classList.contains('is-collapsed') ? 'collapsed' : 'expanded',
            );
        } else {
            shell.classList.toggle('mobile-open');
        }

        syncToggleState();
    });

    shade?.addEventListener('click', closeMobile);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && shell.classList.contains('mobile-open')) {
            closeMobile();
        }
    });

    desktopQuery.addEventListener('change', (event) => {
        shell.classList.remove('mobile-open');

        if (!event.matches) {
            shell.classList.remove('is-collapsed');
        } else if (localStorage.getItem('forest-sidebar') === 'collapsed') {
            shell.classList.add('is-collapsed');
        }

        syncToggleState();
    });
}

const partyForm = document.querySelector('[data-party-registration-form]');

if (partyForm) {
    const alert = document.getElementById('partyFormAlert');
    const copyInput = document.getElementById('copy_party_sr_no');
    const copyButton = partyForm.querySelector('[data-copy-party-entry]');
    const editToggle = partyForm.querySelector('[data-edit-copied-entry]');
    const fields = [...partyForm.querySelectorAll('[data-party-field]')];
    const serialField = document.getElementById('party_sr_no');
    const editing = !!partyForm.querySelector('input[name="_method"][value="PUT"]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    let copiedMode = false;

    const showAlert = (message, type = 'success') => {
        alert.textContent = message;
        alert.className = type === 'success'
            ? 'rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800'
            : 'rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800';
        alert.focus();
    };

    const setValue = (field, value) => {
        if (field.type === 'radio') {
            field.checked = field.value === value;
            return;
        }

        field.value = value ?? '';
    };

    const setCopiedFieldState = () => {
        if (!copiedMode) {
            fields.forEach((field) => field.disabled = false);
            return;
        }

        fields.forEach((field) => {
            field.disabled = field !== serialField && !editToggle.checked;
        });
    };

    const clearForm = (nextSerial = serialField.value) => {
        fields.forEach((field) => {
            field.disabled = false;

            if (field.type === 'radio') {
                field.checked = field.value === 'Active';
                return;
            }

            if (field.tagName === 'SELECT' && field.options[0]?.value === '') {
                field.selectedIndex = 0;
                return;
            }

            field.value = '';
        });

        partyForm.querySelectorAll('input[type="file"]').forEach(input => input.value = '');
        copyInput.value = '';
        partyForm.elements.bank_name.dispatchEvent(new Event('change'));
        serialField.value = nextSerial;
        copiedMode = false;
        editToggle.checked = false;
    };

    editToggle?.addEventListener('change', setCopiedFieldState);

    copyButton?.addEventListener('click', async () => {
        const copyId = copyInput.value.trim();

        if (!copyId) {
            showAlert('Enter Sr. No. before copying entry.', 'error');
            return;
        }

        try {
            const response = await fetch(`${partyForm.dataset.copyUrl}/${encodeURIComponent(copyId)}`, {
                headers: {
                    Accept: 'application/json',
                },
            });

            if (!response.ok) {
                showAlert('No party found in database for this Sr. No.', 'error');
                return;
            }

            const { party } = await response.json();

            fields.forEach((field) => {
                setValue(field, party[field.name]);
            });

            partyForm.elements.bank_name.dispatchEvent(new Event('change'));
            copiedMode = true;
            setCopiedFieldState();
            showAlert('Copied entry loaded from database. Turn on Edit copied entry to modify fields.');
        } catch (error) {
            showAlert('Copy failed. Please try again.', 'error');
        }
    });

    partyForm.addEventListener('reset', (event) => {
        if (!editing) {
            event.preventDefault();
            clearForm();
        }
        alert.className = 'hidden rounded-lg border px-4 py-3 text-sm font-semibold';
        alert.textContent = '';
    });

    partyForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = partyForm.querySelector('button[type="submit"]');
        if (submit.disabled) return;
        submit.disabled = true;
        fields.forEach((field) => field.disabled = false);

        try {
            const response = await fetch(partyForm.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: new FormData(partyForm),
            });

            const result = await response.json();

            if (!response.ok) {
                const message = result.message || Object.values(result.errors || {})[0]?.[0] || 'Please check the form and try again.';
                showAlert(message, 'error');
                return;
            }

            const code = partyForm.elements.party_code.value;
            if (!editing) clearForm(result.next_serial);
            showAlert(editing ? result.message : `Party ${code} saved. Check the registration before starting a voucher.`);
            const link = document.createElement('a');
            link.href = partyForm.dataset.redirectUrl + '?q=' + encodeURIComponent(code);
            link.className = 'underline';
            link.textContent = 'Find this party';
            alert.append(' ', link);
        } catch (error) {
            showAlert('Could not confirm the save. Check the party list before trying again.', 'error');
        } finally {
            submit.disabled = false;
            setCopiedFieldState();
        }
    });
}

const partyTableSearch = document.querySelector('[data-party-table-search]');

partyTableSearch?.addEventListener('input', () => {
    const query = partyTableSearch.value.trim().toLocaleLowerCase();

    document.querySelectorAll('[data-party-table-row]').forEach((row) => {
        row.hidden = query !== '' && !row.textContent.toLocaleLowerCase().includes(query);
    });
});
const wlBeneficiaryForm = document.querySelector('[data-wl-beneficiary-form]');

if (wlBeneficiaryForm?.hasAttribute('data-wl-copy-mode')) {
    const editToggle = wlBeneficiaryForm.querySelector('[data-wl-edit-copied-entry]');
    const editableFields = [...wlBeneficiaryForm.querySelectorAll('input:not([type="hidden"]):not([type="file"]):not([readonly]), select, textarea')];

    const setWlCopiedFieldState = () => {
        editableFields.forEach((field) => field.disabled = !editToggle.checked);
    };

    setWlCopiedFieldState();
    editToggle.addEventListener('change', setWlCopiedFieldState);
    wlBeneficiaryForm.addEventListener('submit', () => editableFields.forEach((field) => field.disabled = false));
}
const wlBeneficiarySearch = document.querySelector('[data-wl-beneficiary-search]');

wlBeneficiarySearch?.addEventListener('input', () => {
    const query = wlBeneficiarySearch.value.trim().toLocaleLowerCase();

    document.querySelectorAll('[data-wl-beneficiary-row]').forEach((row) => {
        row.hidden = query !== '' && !row.textContent.toLocaleLowerCase().includes(query);
    });
});
const sfSearch = document.querySelector('[data-sf-search]'); sfSearch?.addEventListener('input', () => { const q = sfSearch.value.toLocaleLowerCase(); document.querySelectorAll('[data-sf-row]').forEach((row) => row.hidden = q !== '' && !row.textContent.toLocaleLowerCase().includes(q)); });

const dps=document.querySelector('[data-division-party-search]');dps?.addEventListener('input',()=>{const q=dps.value.toLowerCase();document.querySelectorAll('[data-division-party-row]').forEach(r=>r.hidden=q!==''&&!r.textContent.toLowerCase().includes(q));});

const budgetCodeSearch=document.querySelector('[data-budget-code-search]');budgetCodeSearch?.addEventListener('input',()=>{const q=budgetCodeSearch.value.toLowerCase();document.querySelectorAll('[data-budget-code-row]').forEach(r=>r.hidden=q!==''&&!r.textContent.toLowerCase().includes(q));});

const allotmentFromCircleForm = document.querySelector('[data-allotment-from-circle-form]');

if (allotmentFromCircleForm) {
    let budgetCodeDetails = {};
    try { budgetCodeDetails = JSON.parse(allotmentFromCircleForm.dataset.budgetCodeDetails || '{}'); } catch (error) { budgetCodeDetails = {}; }

    const budgetCodeSelect = allotmentFromCircleForm.querySelector('[data-allotment-budget-code]');
    const rateField = allotmentFromCircleForm.querySelector('#rate');
    const targetField = allotmentFromCircleForm.querySelector('#target');
    const allotmentField = allotmentFromCircleForm.querySelector('#allotment');
    let allotmentWasChangedManually = Boolean(allotmentField?.value);

    const showBudgetDetails = () => {
        const details = budgetCodeDetails[budgetCodeSelect?.value] || {};
        allotmentFromCircleForm.querySelectorAll('[data-budget-detail]').forEach((field) => field.value = details[field.dataset.budgetDetail] ?? '');
    };

    const setDefaultAllotment = () => {
        if (allotmentWasChangedManually || !rateField?.value || !targetField?.value) return;

        allotmentField.value = (Number(rateField.value) * Number(targetField.value)).toFixed(2);
    };

    budgetCodeSelect?.addEventListener('change', showBudgetDetails);
    rateField?.addEventListener('input', setDefaultAllotment);
    targetField?.addEventListener('input', setDefaultAllotment);
    allotmentField?.addEventListener('input', () => allotmentWasChangedManually = true);
    setDefaultAllotment();
}

const allotmentFromCircleSearch = document.querySelector('[data-allotment-from-circle-search]');
allotmentFromCircleSearch?.addEventListener('input', () => { const query = allotmentFromCircleSearch.value.toLowerCase(); document.querySelectorAll('[data-allotment-from-circle-row]').forEach((row) => row.hidden = query !== '' && !row.textContent.toLowerCase().includes(query)); });

const allotmentToRangeForm = document.querySelector('[data-allotment-to-range-form]');

if (allotmentToRangeForm) {
    const codeSelect = allotmentToRangeForm.querySelector('[data-range-budget-code]');
    const rows = allotmentToRangeForm.querySelector('[data-range-allocation-rows]');
    const value = (selector, input) => { const field = allotmentToRangeForm.querySelector(selector); if (field) field.value = input ?? ''; };
    const number = (input) => Number(input || 0);
    const money = (input) => number(input).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let budget = null;

    const refreshRow = (row) => {
        const existingTarget = number(row.dataset.existingTarget);
        const existingAllotment = number(row.dataset.existingAllotment);
        const target = number(row.querySelector('[data-row-target]').value);
        const allotment = number(row.querySelector('[data-row-allotment]').value);
        row.querySelector('[data-new-target]').value = money(existingTarget + target);
        row.querySelector('[data-new-allotment]').value = money(existingAllotment + allotment);
    };

    const setTargetFromAllotment = (row) => {
        const rate = number(budget?.rate);
        row.querySelector('[data-row-target]').value = rate > 0 ? (number(row.querySelector('[data-row-allotment]').value) / rate).toFixed(2) : '0';
    };

    const renderRows = (rangeData) => {
        rows.innerHTML = rangeData.map((range, index) => `<tr data-allocation-row data-existing-target="${range.existing_target}" data-existing-allotment="${range.existing_allotment}">
            <td>${range.name}<input type="hidden" name="allocations[${index}][range_id]" value="${range.id}"></td><td>${money(range.existing_target)}</td><td>${money(range.existing_allotment)}</td><td>${money(range.expenditure)}</td><td>${money(range.vouchers_entered)}</td><td>${money(range.remaining_allotment)}</td>
            <td><input class="form-input min-w-28" name="allocations[${index}][target]" type="number" step="0.01" value="0" data-row-target></td><td><input class="form-input min-w-28" name="allocations[${index}][allotment]" type="number" step="0.01" value="0" data-row-allotment></td><td><input class="form-input min-w-28 bg-slate-50" readonly data-new-target></td><td><input class="form-input min-w-28 bg-slate-50" readonly data-new-allotment></td></tr>`).join('');
        rows.querySelectorAll('[data-allocation-row]').forEach((row) => {
            const target = row.querySelector('[data-row-target]'); const allotment = row.querySelector('[data-row-allotment]');
            [target, allotment].forEach((input) => input.addEventListener('input', () => refreshRow(row)));
            refreshRow(row);
        });
    };

    codeSelect?.addEventListener('change', async () => {
        rows.innerHTML = '<tr><td colspan="10" class="text-center">Loading budget details...</td></tr>';
        try {
            const response = await fetch(`${allotmentToRangeForm.dataset.detailsUrl}/${codeSelect.value}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const data = await response.json(); budget = data.budget;
            value('[data-budget-rate]', budget.rate); value('[data-budget-target]', budget.target); value('[data-budget-allotment]', money(budget.allotment_from_circle)); value('[data-budget-adjusted]', money(budget.adjusted_allotment)); value('[data-budget-pending-target]', budget.pending_target); value('[data-budget-scheme]', budget.scheme); value('[data-budget-model]', budget.model);
            renderRows(data.ranges);
        } catch (error) { budget = null; rows.innerHTML = '<tr><td colspan="10" class="text-center text-red-700">No Allotment from Circle is available for this budget code.</td></tr>'; }
    });

    allotmentToRangeForm.querySelector('[data-distribute-percent]')?.addEventListener('click', () => {
        const percent = number(allotmentToRangeForm.querySelector('[data-distribution-percent]').value);
        const allocationRows = [...rows.querySelectorAll('[data-allocation-row]')];
        if (!budget || !allocationRows.length || percent <= 0) return;
        const amountEach = ((number(budget.adjusted_allotment) * percent / 100) / allocationRows.length).toFixed(2);
        allocationRows.forEach((row) => { row.querySelector('[data-row-allotment]').value = amountEach; setTargetFromAllotment(row); refreshRow(row); });
    });
}

const adjustmentSearch = document.querySelector('[data-adjustment-search]');
adjustmentSearch?.addEventListener('input', () => { const q = adjustmentSearch.value.toLowerCase(); document.querySelectorAll('[data-adjustment-row]').forEach((row) => row.hidden = q !== '' && !row.textContent.toLowerCase().includes(q)); });

const adjustmentForm = document.querySelector('[data-adjustment-form]');
if (adjustmentForm) {
    const amount = adjustmentForm.querySelector('[data-adjustment-amount]');
    const codes = [...adjustmentForm.querySelectorAll('[data-adjustment-code]')];
    const details = {};
    const money = (value) => Number(value || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const display = (side) => {
        const data = details[side] || {};
        ['scheme', 'class', 'model', 'allotment_from_circle', 'adjusted_allotment', 'pending_allotment'].forEach((key) => {
            const field = adjustmentForm.querySelector(`[data-adjustment-detail="${side}-${key}"]`);
            if (field) field.value = ['allotment_from_circle', 'adjusted_allotment', 'pending_allotment'].includes(key) ? money(data[key]) : (data[key] ?? '');
        });
        const newPending = Number(data.pending_allotment || 0) + (side === 'to' ? Number(amount.value || 0) : -Number(amount.value || 0));
        const newField = adjustmentForm.querySelector(`[data-adjustment-detail="${side}-new_pending"]`);
        if (newField) newField.value = money(newPending);
    };
    const load = async (select) => {
        if (!select.value) return;
        const side = select.dataset.adjustmentCode;
        try {
            const query = adjustmentForm.dataset.exclude ? `?exclude=${adjustmentForm.dataset.exclude}` : '';
            const response = await fetch(`${adjustmentForm.dataset.detailsUrl}/${select.value}${query}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            details[side] = await response.json(); display(side);
        } catch (error) { details[side] = {}; display(side); }
    };
    codes.forEach((select) => { select.addEventListener('change', () => load(select)); if (select.value) load(select); });
    amount.addEventListener('input', () => { display('from'); display('to'); });
}

const lcEntrySearch = document.querySelector('[data-lc-entry-search]');
lcEntrySearch?.addEventListener('input', () => { const q = lcEntrySearch.value.toLowerCase(); document.querySelectorAll('[data-lc-entry-row]').forEach((row) => row.hidden = q !== '' && !row.textContent.toLowerCase().includes(q)); });

const divisionPartyForm = document.querySelector('[data-division-party-form]');

if (divisionPartyForm) {
    const alert = document.getElementById('divisionPartyFormAlert');
    const copyInput = document.getElementById('copy_division_party_sr_no');
    const copyButton = divisionPartyForm.querySelector('[data-copy-party-entry]');
    const editToggle = divisionPartyForm.querySelector('[data-edit-copied-entry]');
    const fields = [...divisionPartyForm.querySelectorAll('[data-party-field]')];
    const serialField = document.getElementById('party_sr_no');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    let copiedMode = false;

    const fieldKey = (field) => {
        const match = field.name.match(/^data\[(.+)\]$/);
        return match ? match[1] : field.name;
    };

    let roundsByRange = {};
    try {
        roundsByRange = JSON.parse(divisionPartyForm.dataset.roundsByRange || '{}');
    } catch (error) {
        roundsByRange = {};
    }

    const rangeSelect = divisionPartyForm.querySelector('[data-range-select]');
    const roundSelect = divisionPartyForm.querySelector('[data-round-select]');
    const tenderTypeField = divisionPartyForm.querySelector('[data-tender-type]');
    const tenderModeField = divisionPartyForm.querySelector('[data-tender-mode]');
    const tenderNoField = divisionPartyForm.querySelector('[data-tender-no]');
    const tenderCodeField = divisionPartyForm.querySelector('[data-tender-code]');
    const partyCodeField = divisionPartyForm.querySelector('[data-party-code]');

    const tenderTypeInitials = (type) => {
        if (!type) return '';
        if (type === 'SOR') return 'SOR';

        return type.split(' ').map((word) => word.charAt(0)).join('').toUpperCase();
    };

    const refreshRoundOptions = (selectedRound = '') => {
        if (!rangeSelect || !roundSelect) return;

        const rounds = roundsByRange[rangeSelect.value] || [];
        if (selectedRound && !rounds.includes(selectedRound)) {
            rounds.push(selectedRound);
        }

        roundSelect.innerHTML = '<option value="" disabled>Choose...</option>'
            + rounds.map((round) => `<option ${round === selectedRound ? 'selected' : ''}>${round}</option>`).join('');
    };

    const refreshTenderAndPartyCode = () => {
        if (!tenderCodeField) return;

        const prefix = tenderTypeInitials(tenderTypeField?.value) + (tenderModeField?.value?.charAt(0).toUpperCase() || '');
        const tenderCode = tenderTypeField?.value && tenderModeField?.value && tenderNoField?.value
            ? `${prefix}${tenderNoField.value}`
            : '';

        tenderCodeField.value = tenderCode;

        if (partyCodeField) {
            partyCodeField.value = tenderCode && serialField?.value ? `${tenderCode}/${serialField.value}` : '';
        }
    };

    rangeSelect?.addEventListener('change', () => refreshRoundOptions());
    [tenderTypeField, tenderModeField, tenderNoField].forEach((field) => {
        field?.addEventListener('input', refreshTenderAndPartyCode);
        field?.addEventListener('change', refreshTenderAndPartyCode);
    });

    refreshRoundOptions(roundSelect?.value);
    refreshTenderAndPartyCode();

    const showAlert = (message, type = 'success') => {
        alert.textContent = message;
        alert.className = type === 'success'
            ? 'rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800'
            : 'rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800';
    };

    const setValue = (field, value) => {
        if (field.type === 'radio') {
            field.checked = field.value === value;
            return;
        }

        field.value = value ?? '';
    };

    const setCopiedFieldState = () => {
        if (!copiedMode) {
            fields.forEach((field) => field.disabled = false);
            return;
        }

        fields.forEach((field) => {
            field.disabled = field !== serialField && !editToggle.checked;
        });
    };

    const clearForm = (nextSerial = serialField.value) => {
        fields.forEach((field) => {
            field.disabled = false;

            if (field.type === 'radio') {
                field.checked = field.value === 'Active';
                return;
            }

            if (field.tagName === 'SELECT' && field.options[0]?.value === '') {
                field.selectedIndex = 0;
                return;
            }

            field.value = '';
        });

        serialField.value = nextSerial;
        copiedMode = false;
        if (editToggle) editToggle.checked = false;
        refreshRoundOptions();
        refreshTenderAndPartyCode();
    };

    editToggle?.addEventListener('change', setCopiedFieldState);

    copyButton?.addEventListener('click', async () => {
        const copyId = copyInput.value.trim();

        if (!copyId) {
            showAlert('Enter Sr. No. before copying entry.', 'error');
            return;
        }

        try {
            const response = await fetch(`${divisionPartyForm.dataset.copyUrl}/${encodeURIComponent(copyId)}`, {
                headers: {
                    Accept: 'application/json',
                },
            });

            if (!response.ok) {
                showAlert('No party found in database for this Sr. No.', 'error');
                return;
            }

            const { party } = await response.json();

            fields.forEach((field) => {
                if (field === roundSelect) return;
                setValue(field, party[fieldKey(field)]);
            });

            refreshRoundOptions(party.round);
            refreshTenderAndPartyCode();

            copiedMode = true;
            setCopiedFieldState();
            showAlert('Copied entry loaded from database. Turn on Edit copied entry to modify fields.');
        } catch (error) {
            showAlert('Copy failed. Please try again.', 'error');
        }
    });

    divisionPartyForm.addEventListener('reset', (event) => {
        event.preventDefault();
        clearForm();
        alert.className = 'hidden rounded-lg border px-4 py-3 text-sm font-semibold';
        alert.textContent = '';
    });

    divisionPartyForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        fields.forEach((field) => field.disabled = false);

        try {
            const response = await fetch(divisionPartyForm.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: new FormData(divisionPartyForm),
            });

            const result = await response.json();

            if (!response.ok) {
                const message = result.message || Object.values(result.errors || {})[0]?.[0] || 'Please check the form and try again.';
                showAlert(message, 'error');
                return;
            }

            if (result.redirect_url) {
                window.location.href = result.redirect_url;
                return;
            }

            clearForm(result.next_serial);
            showAlert(`Success: Notification - ${result.message}`);
        } catch (error) {
            showAlert('Submit failed. Please try again.', 'error');
        }
    });
}

function initEntrySearch(searchSelector, rowSelector) {
    const search = document.querySelector(searchSelector);
    search?.addEventListener('input', () => {
        const query = search.value.toLowerCase();
        document.querySelectorAll(rowSelector).forEach((row) => {
            row.hidden = query !== '' && !row.textContent.toLowerCase().includes(query);
        });
    });
}

function initVoucherForm(form, options) {
    if (!form) return;

    const { alertId, serialFieldId, copyInputId, buildItemRow, deductionSelector } = options;
    const alert = document.getElementById(alertId);
    const copyInput = document.getElementById(copyInputId);
    const copyButton = form.querySelector('[data-copy-entry]');
    const editToggle = form.querySelector('[data-edit-copied-entry]');
    const fields = [...form.querySelectorAll('[data-entry-field]')];
    const serialField = document.getElementById(serialFieldId);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    let copiedMode = false;

    let budgetCodes = {};
    let beatsByRound = {};
    let placesByBeat = {};
    try { budgetCodes = JSON.parse(form.dataset.budgetCodes || '{}'); } catch (e) { budgetCodes = {}; }
    try { beatsByRound = JSON.parse(form.dataset.beatsByRound || '{}'); } catch (e) { beatsByRound = {}; }
    try { placesByBeat = JSON.parse(form.dataset.placesByBeat || '{}'); } catch (e) { placesByBeat = {}; }

    const budgetCodeSelect = form.querySelector('[data-budget-code-select]');
    const schemeField = form.querySelector('[data-scheme-field]');
    const modelField = form.querySelector('[data-model-field]');
    const schemeYearField = form.querySelector('[data-scheme-year-field]');
    const roundSelect = form.querySelector('[data-round-select]');
    const beatSelect = form.querySelector('[data-beat-select]');
    const placeSelect = form.querySelector('[data-place-select]');

    const fieldKey = (field) => {
        const match = field.name.match(/^data\[(.+)\]$/);
        return match ? match[1] : field.name;
    };

    const showAlert = (message, type = 'success') => {
        alert.textContent = message;
        alert.className = type === 'success'
            ? 'rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800'
            : 'rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800';
    };

    const setValue = (field, value) => {
        if (field.type === 'radio') {
            field.checked = field.value === value;
            return;
        }

        field.value = value ?? '';
    };

    const applyBudgetCode = () => {
        const details = budgetCodes[budgetCodeSelect?.value];
        if (schemeField) schemeField.value = details?.scheme ?? '';
        if (modelField) modelField.value = details?.model ?? '';
        if (schemeYearField) schemeYearField.value = details?.scheme_year ?? '';
    };

    const refreshBeatOptions = (selectedBeat = '') => {
        if (!roundSelect || !beatSelect) return;

        const beats = [...(beatsByRound[roundSelect.value] || [])];
        if (selectedBeat && !beats.includes(selectedBeat)) beats.push(selectedBeat);

        beatSelect.innerHTML = '<option value="" disabled>Choose...</option>'
            + beats.map((beat) => `<option ${beat === selectedBeat ? 'selected' : ''}>${beat}</option>`).join('');
    };

    const refreshPlaceOptions = (selectedPlace = '') => {
        if (!beatSelect || !placeSelect) return;

        const places = [...(placesByBeat[beatSelect.value] || [])];
        if (selectedPlace && !places.includes(selectedPlace)) places.push(selectedPlace);

        placeSelect.innerHTML = '<option value="" disabled>Choose...</option>'
            + places.map((place) => `<option ${place === selectedPlace ? 'selected' : ''}>${place}</option>`).join('');
    };

    budgetCodeSelect?.addEventListener('change', applyBudgetCode);
    roundSelect?.addEventListener('change', () => { refreshBeatOptions(); refreshPlaceOptions(); });
    beatSelect?.addEventListener('change', () => refreshPlaceOptions());

    refreshBeatOptions(beatSelect?.value);
    refreshPlaceOptions(placeSelect?.value);

    const num = (value) => parseFloat(value) || 0;

    const recalculateTotals = () => {
        const itemRows = [...form.querySelectorAll('[data-item-row]')];
        let subTotal = 0;

        itemRows.forEach((row) => {
            const qty = num(row.querySelector('[data-item-qty]')?.value);
            const rate = num(row.querySelector('[data-item-rate]')?.value);
            const amount = qty * rate;
            const amountField = row.querySelector('[data-item-amount]');
            if (amountField) amountField.value = amount.toFixed(2);
            subTotal += amount;
        });

        const subTotalField = form.querySelector('[data-sub-total]');
        if (subTotalField) subTotalField.value = subTotal.toFixed(2);

        const approvedPercentField = form.querySelector('[data-approved-percent]');
        const approvedPercent = approvedPercentField ? num(approvedPercentField.value) : 100;
        const approvedAmount = subTotal * (approvedPercent / 100);
        const approvedAmountField = form.querySelector('[data-approved-amount]');
        if (approvedAmountField) approvedAmountField.value = approvedAmount.toFixed(2);

        const additions = [...form.querySelectorAll('[data-total-input]')]
            .reduce((sum, field) => sum + num(field.value), 0);
        const totalAmount = approvedAmount + additions;
        const totalAmountField = form.querySelector('[data-total-amount]');
        if (totalAmountField) totalAmountField.value = totalAmount.toFixed(2);

        const deductionFields = [...form.querySelectorAll(deductionSelector)];
        const totalDeduction = deductionFields.reduce((sum, field) => sum + num(field.value), 0);
        const totalDeductionField = form.querySelector('[data-total-deduction]');
        if (totalDeductionField) totalDeductionField.value = totalDeduction.toFixed(2);

        const netAmountField = form.querySelector('[data-net-amount]');
        if (netAmountField) netAmountField.value = (totalAmount - totalDeduction).toFixed(2);
    };

    form.addEventListener('input', (event) => {
        if (event.target.matches('[data-item-qty], [data-item-rate], [data-approved-percent], [data-total-input]') || event.target.matches(deductionSelector)) {
            recalculateTotals();
        }
    });

    let itemIndex = form.querySelectorAll('[data-item-row]').length;

    const renumberItems = () => {
        [...form.querySelectorAll('[data-item-row]')].forEach((row, index) => {
            row.setAttribute('data-item-index', String(index));
            const title = row.querySelector('[data-item-title]');
            if (title) title.textContent = `${index + 1}. Work item`;
            row.querySelectorAll('[name]').forEach((field) => {
                field.name = field.name.replace(/data\[items\]\[\d+\]/, `data[items][${index}]`);
            });
        });
    };

    form.querySelector('[data-add-item]')?.addEventListener('click', () => {
        const rowsContainer = form.querySelector('[data-item-rows]');
        rowsContainer?.appendChild(buildItemRow(itemIndex));
        itemIndex += 1;
        renumberItems();
    });

    form.addEventListener('click', (event) => {
        if (event.target.matches('[data-remove-item]')) {
            event.target.closest('[data-item-row]')?.remove();
            renumberItems();
            recalculateTotals();
        }
    });

    const salaryToggle = form.querySelector('[data-toggle-salary-deductions]');
    salaryToggle?.addEventListener('change', () => {
        form.querySelectorAll('[data-salary-deduction]').forEach((el) => {
            el.hidden = !salaryToggle.checked;
        });
        recalculateTotals();
    });

    const setCopiedFieldState = () => {
        if (!copiedMode) {
            fields.forEach((field) => field.disabled = false);
            return;
        }

        fields.forEach((field) => {
            field.disabled = field !== serialField && !editToggle.checked;
        });
    };

    const clearForm = (nextSerial = serialField.value) => {
        fields.forEach((field) => {
            field.disabled = false;
            if (field.tagName === 'SELECT' && field.options[0]?.value === '') {
                field.selectedIndex = 0;
                return;
            }

            field.value = '';
        });

        serialField.value = nextSerial;
        copiedMode = false;
        if (editToggle) editToggle.checked = false;
        refreshBeatOptions();
        refreshPlaceOptions();
        recalculateTotals();
    };

    editToggle?.addEventListener('change', setCopiedFieldState);

    copyButton?.addEventListener('click', async () => {
        const copyId = copyInput.value.trim();

        if (!copyId) {
            showAlert('Enter Sr. No. before copying entry.', 'error');
            return;
        }

        try {
            const response = await fetch(`${form.dataset.copyUrl}/${encodeURIComponent(copyId)}`, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                showAlert('No entry found in database for this Sr. No.', 'error');
                return;
            }

            const { entry } = await response.json();

            fields.forEach((field) => {
                if (field === beatSelect || field === placeSelect) return;
                setValue(field, entry[fieldKey(field)]);
            });

            refreshBeatOptions(entry.beat);
            refreshPlaceOptions(entry.place);
            recalculateTotals();

            copiedMode = true;
            setCopiedFieldState();
            showAlert('Copied entry loaded from database. Turn on Edit copied entry to modify fields.');
        } catch (error) {
            showAlert('Copy failed. Please try again.', 'error');
        }
    });

    form.addEventListener('reset', (event) => {
        event.preventDefault();
        clearForm();
        alert.className = 'hidden rounded-lg border px-4 py-3 text-sm font-semibold';
        alert.textContent = '';
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        fields.forEach((field) => field.disabled = false);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: new FormData(form),
            });

            const result = await response.json();

            if (!response.ok) {
                const message = result.message || Object.values(result.errors || {})[0]?.[0] || 'Please check the form and try again.';
                showAlert(message, 'error');
                return;
            }

            if (result.redirect_url) {
                window.location.href = result.redirect_url;
                return;
            }

            clearForm(result.next_serial);
            showAlert(`Success: Notification - ${result.message}`);
        } catch (error) {
            showAlert('Submit failed. Please try again.', 'error');
        }
    });

    recalculateTotals();
}

initEntrySearch('[data-tender-entry-search]', '[data-tender-entry-row]');

initVoucherForm(document.querySelector('[data-tender-entry-form]'), {
    alertId: 'tenderEntryFormAlert',
    serialFieldId: 'entry_sr_no',
    copyInputId: 'copy_entry_sr_no',
    deductionSelector: '[id^="deduction_"], #deposit_deduction_amount, #tds, #labour_cess',
    buildItemRow: (index) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'border-b border-emerald-100 p-5 last:border-b-0';
        wrapper.setAttribute('data-item-row', '');
        wrapper.setAttribute('data-item-index', String(index));
        wrapper.innerHTML = `
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-950" data-item-title>${index + 1}. Work item</h3>
                <button class="secondary-button min-h-7 border-red-200 bg-red-50 px-1.5 py-0.5 text-[10px] text-red-700" type="button" data-remove-item>Remove</button>
            </div>
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div><label class="form-label">SOR Code</label><input class="form-input" name="data[items][${index}][sor_code]" data-item-field></div>
                <div class="md:col-span-2 xl:col-span-3"><label class="form-label">Work Description</label><input class="form-input" name="data[items][${index}][work_description]" data-item-field></div>
                <div><label class="form-label">Work Order No.</label><input class="form-input" name="data[items][${index}][work_order_no]" data-item-field></div>
                <div><label class="form-label">Work Order Date</label><input class="form-input" name="data[items][${index}][work_order_date]" type="date" data-item-field></div>
                <div><label class="form-label">Work Start Date</label><input class="form-input" name="data[items][${index}][work_start_date]" type="date" data-item-field></div>
                <div><label class="form-label">Work End Date</label><input class="form-input" name="data[items][${index}][work_end_date]" type="date" data-item-field></div>
                <div><label class="form-label">No. of Unit</label><input class="form-input" name="data[items][${index}][no_of_unit]" value="0.00000" type="number" min="0" step="any" data-item-field data-item-qty></div>
                <div><label class="form-label">Unit</label><input class="form-input" name="data[items][${index}][unit]" data-item-field></div>
                <div><label class="form-label">SOR Rate</label><input class="form-input" name="data[items][${index}][sor_rate]" type="number" min="0" step="any" data-item-field data-item-rate></div>
                <div><label class="form-label">Amount</label><input class="form-input bg-stone-50" name="data[items][${index}][amount]" readonly data-item-field data-item-amount></div>
            </div>
            <p class="mt-2 text-xs text-slate-500" data-item-remaining-limit>Remaining Limit = -</p>
        `;

        return wrapper;
    },
});

initEntrySearch('[data-free-entry-search]', '[data-free-entry-row]');

initVoucherForm(document.querySelector('[data-free-entry-form]'), {
    alertId: 'freeEntryFormAlert',
    serialFieldId: 'entry_sr_no',
    copyInputId: 'copy_entry_sr_no',
    deductionSelector: '[id^="deduction_"], #tds, #labour_cess',
    buildItemRow: (index) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'border-b border-emerald-100 p-5 last:border-b-0';
        wrapper.setAttribute('data-item-row', '');
        wrapper.setAttribute('data-item-index', String(index));
        wrapper.innerHTML = `
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-950" data-item-title>${index + 1}. Work item</h3>
                <button class="secondary-button min-h-7 border-red-200 bg-red-50 px-1.5 py-0.5 text-[10px] text-red-700" type="button" data-remove-item>Remove</button>
            </div>
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div class="md:col-span-2 xl:col-span-2"><label class="form-label">Work Description</label><input class="form-input" name="data[items][${index}][work_description]" data-item-field></div>
                <div><label class="form-label">No. of Unit</label><input class="form-input" name="data[items][${index}][no_of_unit]" value="0.00000" type="number" min="0" step="any" data-item-field data-item-qty></div>
                <div><label class="form-label">Rate</label><input class="form-input" name="data[items][${index}][rate]" value="0.00000" type="number" min="0" step="any" data-item-field data-item-rate></div>
                <div><label class="form-label">Amount</label><input class="form-input bg-stone-50" name="data[items][${index}][amount]" readonly data-item-field data-item-amount></div>
            </div>
        `;

        return wrapper;
    },
});

initEntrySearch('[data-d-wager-salary-search]', '[data-d-wager-salary-row]');

initVoucherForm(document.querySelector('[data-d-wager-salary-form]'), {
    alertId: 'dWagerSalaryFormAlert',
    serialFieldId: 'entry_sr_no',
    copyInputId: 'copy_entry_sr_no',
    deductionSelector: '[data-deduction-input]',
    buildItemRow: () => null,
});

initEntrySearch('[data-d-wager-arrears-search]', '[data-d-wager-arrears-row]');

initVoucherForm(document.querySelector('[data-d-wager-arrears-form]'), {
    alertId: 'dWagerArrearsFormAlert',
    serialFieldId: 'entry_sr_no',
    copyInputId: 'copy_entry_sr_no',
    deductionSelector: '[data-deduction-input]',
    buildItemRow: () => null,
});

function initBeneficiaryEntryForm(form, options) {
    if (!form) return;

    const { alertId, beneCodeKey, recalculate: customRecalculate } = options;
    const alert = document.getElementById(alertId);
    const copyInput = document.getElementById('copy_entry_sr_no');
    const copyButton = form.querySelector('[data-copy-entry]');
    const editToggle = form.querySelector('[data-edit-copied-entry]');
    const fields = [...form.querySelectorAll('[data-entry-field]')];
    const serialField = document.getElementById('entry_sr_no');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    let copiedMode = false;

    let budgetCodes = {};
    let beatsByRound = {};
    let beneficiariesByRoundBeat = {};
    let beneficiaryDetails = {};
    try { budgetCodes = JSON.parse(form.dataset.budgetCodes || '{}'); } catch (e) { budgetCodes = {}; }
    try { beatsByRound = JSON.parse(form.dataset.beatsByRound || '{}'); } catch (e) { beatsByRound = {}; }
    try { beneficiariesByRoundBeat = JSON.parse(form.dataset.beneficiariesByRoundBeat || '{}'); } catch (e) { beneficiariesByRoundBeat = {}; }
    try { beneficiaryDetails = JSON.parse(form.dataset.beneficiaryDetails || '{}'); } catch (e) { beneficiaryDetails = {}; }

    const budgetCodeSelect = form.querySelector('[data-budget-code-select]');
    const schemeField = form.querySelector('[data-scheme-field]');
    const modelField = form.querySelector('[data-model-field]');
    const schemeYearField = form.querySelector('[data-scheme-year-field]');
    const roundSelect = form.querySelector('[data-round-select]');
    const beatSelect = form.querySelector('[data-beat-select]');
    const beneCodeSelect = form.querySelector('[data-bene-code-select]');

    const fieldKey = (field) => {
        const match = field.name.match(/^data\[(.+)\]$/);
        return match ? match[1] : field.name;
    };

    const showAlert = (message, type = 'success') => {
        alert.textContent = message;
        alert.className = type === 'success'
            ? 'rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800'
            : 'rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800';
    };

    const setValue = (field, value) => {
        if (field.type === 'radio') {
            field.checked = field.value === value;
            return;
        }

        field.value = value ?? '';
    };

    const applyBudgetCode = () => {
        const details = budgetCodes[budgetCodeSelect?.value];
        if (schemeField) schemeField.value = details?.scheme ?? '';
        if (modelField) modelField.value = details?.model ?? '';
        if (schemeYearField) schemeYearField.value = details?.scheme_year ?? '';
    };

    const refreshBeatOptions = (selectedBeat = '') => {
        if (!roundSelect || !beatSelect) return;

        const beats = [...(beatsByRound[roundSelect.value] || [])];
        if (selectedBeat && !beats.includes(selectedBeat)) beats.push(selectedBeat);

        beatSelect.innerHTML = '<option value="" disabled>Choose...</option>'
            + beats.map((beat) => `<option ${beat === selectedBeat ? 'selected' : ''}>${beat}</option>`).join('');
    };

    const refreshBeneCodeOptions = (selectedCode = '') => {
        if (!roundSelect || !beatSelect || !beneCodeSelect) return;

        const key = `${roundSelect.value}|${beatSelect.value}`;
        const codes = [...(beneficiariesByRoundBeat[key] || [])];
        if (selectedCode && !codes.includes(selectedCode)) codes.push(selectedCode);

        beneCodeSelect.innerHTML = '<option value="" disabled>Choose...</option>'
            + codes.map((code) => `<option ${code === selectedCode ? 'selected' : ''}>${code}</option>`).join('');
    };

    const applyBeneficiaryDetails = () => {
        const details = beneficiaryDetails[beneCodeSelect?.value] || {};
        form.querySelectorAll('[data-bene-field]').forEach((field) => {
            field.value = details[field.dataset.beneField] ?? '';
        });
    };

    budgetCodeSelect?.addEventListener('change', applyBudgetCode);
    roundSelect?.addEventListener('change', () => { refreshBeatOptions(); refreshBeneCodeOptions(); });
    beatSelect?.addEventListener('change', () => refreshBeneCodeOptions());
    beneCodeSelect?.addEventListener('change', applyBeneficiaryDetails);

    refreshBeatOptions(beatSelect?.value);
    refreshBeneCodeOptions(beneCodeSelect?.value);

    const recalculate = customRecalculate ? () => customRecalculate(form) : () => {};

    if (customRecalculate) {
        form.addEventListener('input', (event) => {
            if (event.target.matches('#total_no_of_plants, [data-plants-survived], [data-rate-per-plant]')) {
                recalculate();
            }
        });
    }

    const setCopiedFieldState = () => {
        if (!copiedMode) {
            fields.forEach((field) => field.disabled = false);
            return;
        }

        fields.forEach((field) => {
            field.disabled = field !== serialField && !editToggle.checked;
        });
    };

    const clearForm = (nextSerial = serialField.value) => {
        fields.forEach((field) => {
            field.disabled = false;
            if (field.tagName === 'SELECT' && field.options[0]?.value === '') {
                field.selectedIndex = 0;
                return;
            }

            field.value = '';
        });

        serialField.value = nextSerial;
        copiedMode = false;
        if (editToggle) editToggle.checked = false;
        refreshBeatOptions();
        refreshBeneCodeOptions();
        recalculate();
    };

    editToggle?.addEventListener('change', setCopiedFieldState);

    copyButton?.addEventListener('click', async () => {
        const copyId = copyInput.value.trim();

        if (!copyId) {
            showAlert('Enter Sr. No. before copying entry.', 'error');
            return;
        }

        try {
            const response = await fetch(`${form.dataset.copyUrl}/${encodeURIComponent(copyId)}`, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                showAlert('No entry found in database for this Sr. No.', 'error');
                return;
            }

            const { entry } = await response.json();

            fields.forEach((field) => {
                if (field === beatSelect || field === beneCodeSelect) return;
                setValue(field, entry[fieldKey(field)]);
            });

            refreshBeatOptions(entry.beat);
            refreshBeneCodeOptions(entry[beneCodeKey]);
            recalculate();

            copiedMode = true;
            setCopiedFieldState();
            showAlert('Copied entry loaded from database. Turn on Edit copied entry to modify fields.');
        } catch (error) {
            showAlert('Copy failed. Please try again.', 'error');
        }
    });

    form.addEventListener('reset', (event) => {
        event.preventDefault();
        clearForm();
        alert.className = 'hidden rounded-lg border px-4 py-3 text-sm font-semibold';
        alert.textContent = '';
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        fields.forEach((field) => field.disabled = false);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: new FormData(form),
            });

            const result = await response.json();

            if (!response.ok) {
                const message = result.message || Object.values(result.errors || {})[0]?.[0] || 'Please check the form and try again.';
                showAlert(message, 'error');
                return;
            }

            if (result.redirect_url) {
                window.location.href = result.redirect_url;
                return;
            }

            clearForm(result.next_serial);
            showAlert(`Success: Notification - ${result.message}`);
        } catch (error) {
            showAlert('Submit failed. Please try again.', 'error');
        }
    });

    recalculate();
}

initEntrySearch('[data-sf-bene-entry-search]', '[data-sf-bene-entry-row]');

initBeneficiaryEntryForm(document.querySelector('[data-sf-bene-entry-form]'), {
    alertId: 'sfBeneficiaryEntryFormAlert',
    beneCodeKey: 'sf_bene_code',
    recalculate: (form) => {
        const num = (value) => parseFloat(value) || 0;
        const totalPlantsField = document.getElementById('total_no_of_plants');
        const survivedField = form.querySelector('[data-plants-survived]');
        const survivalPercentField = form.querySelector('[data-survival-percent]');
        const ratePerPlantField = form.querySelector('[data-rate-per-plant]');
        const totalAmountField = form.querySelector('[data-total-amount]');

        const totalPlants = num(totalPlantsField?.value);
        const survived = num(survivedField?.value);
        const survivalPercent = totalPlants > 0 ? (survived / totalPlants) * 100 : 0;
        if (survivalPercentField) survivalPercentField.value = survivalPercent.toFixed(2);

        const amount = survived * num(ratePerPlantField?.value);
        if (totalAmountField) totalAmountField.value = amount.toFixed(2);
    },
});

initEntrySearch('[data-wl-bene-entry-search]', '[data-wl-bene-entry-row]');

initBeneficiaryEntryForm(document.querySelector('[data-wl-bene-entry-form]'), {
    alertId: 'wlBeneficiaryEntryFormAlert',
    beneCodeKey: 'wl_bene_code',
});
