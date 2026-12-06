{{-- Bank details are required for a normal bank; "Party Cheque" / "D.D." need none. Pass bank / account / ifsc / branch = element ids. --}}
<script>
(() => {
    const special = @json(\App\Models\Bank::specialNames());
    const bank = document.getElementById(@json($bank));
    if (!bank) return;
    const fields = [@json($account), @json($ifsc), @json($branch)].map((id) => document.getElementById(id)).filter(Boolean);
    const apply = () => {
        const need = bank.value !== '' && !special.includes(bank.value);
        fields.forEach((f) => {
            f.required = need;
            let note = f.parentElement.querySelector('[data-bank-note]');
            if (!note) { note = document.createElement('p'); note.dataset.bankNote = '1'; note.className = 'mt-1 text-xs text-slate-500'; f.after(note); }
            note.textContent = bank.value === '' ? '' : (need ? 'Required for this bank.' : 'Not needed for ' + bank.value + '.');
        });
    };
    bank.addEventListener('change', apply);
    apply();
})();
</script>
