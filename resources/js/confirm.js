/**
 * Konfirmasi bergaya (<dialog> native) pengganti window.confirm().
 * Pakai data-confirm="Pesan" pada tombol submit atau pada <form>.
 * Opsional: data-confirm-ok="Label tombol" dan data-confirm-tone="danger".
 */
const dialog = document.getElementById('confirm-dialog');

if (dialog) {
    const message = dialog.querySelector('[data-confirm-message]');
    const okButton = dialog.querySelector('[data-confirm-ok]');
    let pending = null;

    document.addEventListener(
        'submit',
        (event) => {
            const form = event.target;
            const submitter = event.submitter;
            const text = submitter?.dataset.confirm ?? form.dataset.confirm;

            if (form.dataset.confirmed === '1') {
                delete form.dataset.confirmed;

                return;
            }

            if (!text) {
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

            pending = { form, submitter };
            message.textContent = text;
            okButton.textContent = submitter?.dataset.confirmOk ?? form.dataset.confirmOk ?? 'Ya, lanjutkan';
            okButton.classList.toggle('btn-danger', (submitter?.dataset.confirmTone ?? form.dataset.confirmTone) === 'danger');
            okButton.classList.toggle('btn-primary', (submitter?.dataset.confirmTone ?? form.dataset.confirmTone) !== 'danger');
            dialog.returnValue = '';
            dialog.showModal();
        },
        true,
    );

    dialog.addEventListener('close', () => {
        if (dialog.returnValue === 'ok' && pending) {
            const { form, submitter } = pending;
            form.dataset.confirmed = '1';
            form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
        }

        pending = null;
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close('cancel');
        }
    });
}
