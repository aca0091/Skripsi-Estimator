(() => {
    const modal = document.getElementById('carpet-modal');
    const form = document.getElementById('carpet-form');
    const add = document.getElementById('add-carpet');
    if (!modal || !form || !add) return;
    const open = () => {
        modal.showModal();
        document.body.classList.add('carpet-modal-open');
        form.elements.kode_karpet.focus();
    };
    add.addEventListener('click', () => {
        form.reset();
        const defaults = {id_karpet: '0', kode_karpet: '', nama_karpet: '', lebar_roll: '4', motif: 'Polos', harga_per_m_lari: '', stok_meter_lari: '0'};
        for (const [name, value] of Object.entries(defaults)) form.elements[name].value = value;
        document.getElementById('carpet-modal-title').textContent = 'Tambah Karpet';
        modal.querySelector('[role="alert"]')?.remove();
        open();
    });
    modal.querySelectorAll('[data-close-modal]').forEach(button => button.addEventListener('click', () => modal.close()));
    modal.addEventListener('click', event => {
        const box = modal.getBoundingClientRect();
        if (event.target === modal && (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom)) modal.close();
    });
    modal.addEventListener('close', () => {
        document.body.classList.remove('carpet-modal-open');
        const url = new URL(location.href);
        url.searchParams.delete('edit');
        history.replaceState(null, '', url);
        add.focus();
    });
    if (modal.dataset.autoOpen === '1') open();
})();
