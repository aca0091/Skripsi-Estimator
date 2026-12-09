(() => {
    const modal = document.getElementById('report-detail-modal');
    const content = document.getElementById('report-detail-content');
    if (!modal || !content) return;
    let trigger;
    document.querySelectorAll('[data-report-detail]').forEach(button => {
        button.addEventListener('click', () => {
            const template = document.getElementById(button.dataset.reportDetail);
            if (!template) return;
            trigger = button;
            content.replaceChildren(template.content.cloneNode(true));
            modal.showModal();
            document.body.classList.add('report-modal-open');
        });
    });
    modal.querySelectorAll('[data-close-report]').forEach(button => button.addEventListener('click', () => modal.close()));
    modal.addEventListener('click', event => {
        const rect = modal.getBoundingClientRect();
        if (event.target === modal && (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom)) modal.close();
    });
    modal.addEventListener('close', () => {
        document.body.classList.remove('report-modal-open');
        trigger?.focus();
    });
})();
