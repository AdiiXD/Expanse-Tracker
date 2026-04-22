document.addEventListener('DOMContentLoaded', () => {
    const fmtIDR = n => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(n);
    document.querySelectorAll('.format-currency').forEach(el => el.textContent = fmtIDR(parseFloat(el.dataset.value)));
    
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', e => {
            if (!confirm('Yakin hapus data ini?')) e.preventDefault();
        });
    });
});