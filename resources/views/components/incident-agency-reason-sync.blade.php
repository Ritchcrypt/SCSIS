@verbatim
<script>
(() => {
    const select = document.getElementById('reason');
    const preview = document.getElementById('tnEscalationReasonPreview');
    if (!select || !preview || !select.form || select.dataset.tnAgencySync) return;
    select.dataset.tnAgencySync = '1';
    const form = select.form;
    let generated = null;
    const updatePreview = () => {
        select.setCustomValidity(Array.from(select.value).length > 3000 ? 'The combined reason exceeds 3,000 characters. Select a shorter reason before escalating.' : '');
        preview.textContent = select.value;
    };
    function syncAgencies() {
        const selected = Array.from(form.querySelectorAll('input[name="agencies[]"]:checked'))
            .sort((a,b) => a.value < b.value ? -1 : a.value > b.value ? 1 : 0);
        const reasons = Array.from(new Set(selected.map(box => box.dataset.tnAgencyReason).filter(Boolean)));
        if (generated) { generated.remove(); generated = null; }
        const value = reasons.join('\n\n');
        if (!value) select.value = '';
        else {
            const existing = Array.from(select.options).find(option => option.value === value);
            if (!existing) {
                generated = new Option(selected.length > 1 ? 'Selected agencies — combined reasons' : selected[0].value + ' — recommended reason', value);
                select.add(generated);
            }
            select.value = value;
        }
        select.dispatchEvent(new Event('change', {bubbles:true}));
    }
    form.addEventListener('change', event => {
        if (event.target instanceof HTMLInputElement && event.target.name === 'agencies[]') syncAgencies();
    });
    select.addEventListener('change', updatePreview);
    // Preserve submitted values after validation failure; only initialize empty reasons.
    if (!select.value && form.querySelector('input[name="agencies[]"]:checked')) syncAgencies();
    else updatePreview();
})();
</script>
@endverbatim
