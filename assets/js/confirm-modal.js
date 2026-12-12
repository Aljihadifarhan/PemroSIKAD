(function () {
    var WARNING_ICON = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        + 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        + '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 9.5v4.5"/><path d="M12 17.2h.01"/></svg>';

    function buildOverlay() {
        var overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        overlay.innerHTML =
            '<div class="modal-box" role="alertdialog" aria-modal="true">' +
            '  <div class="modal-icon">' + WARNING_ICON + '</div>' +
            '  <div class="modal-tag">Tindakan Permanen</div>' +
            '  <h3 class="modal-title"></h3>' +
            '  <p class="modal-message"></p>' +
            '  <div class="modal-actions">' +
            '    <button type="button" class="btn modal-cancel">Batal</button>' +
            '    <button type="button" class="btn btn-danger modal-confirm">Ya, Hapus</button>' +
            '  </div>' +
            '</div>';
        document.body.appendChild(overlay);
        return overlay;
    }

    document.addEventListener('DOMContentLoaded', function () {
        var overlay = null;
        var pendingForm = null;

        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (!overlay) {
                    overlay = buildOverlay();
                    overlay.querySelector('.modal-cancel').addEventListener('click', closeModal);
                    overlay.addEventListener('click', function (e) {
                        if (e.target === overlay) closeModal();
                    });
                    overlay.querySelector('.modal-confirm').addEventListener('click', function () {
                        var formToSubmit = pendingForm;
                        closeModal();
                        if (formToSubmit) formToSubmit.submit();
                    });
                }
                pendingForm = form;
                overlay.querySelector('.modal-title').textContent = form.dataset.confirmTitle || 'Konfirmasi Hapus Data';
                overlay.querySelector('.modal-message').textContent = form.dataset.confirm;
                overlay.classList.add('open');
            });
        });

        function closeModal() {
            if (overlay) overlay.classList.remove('open');
            pendingForm = null;
        }
    });
})();
