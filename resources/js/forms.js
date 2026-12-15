/**
 * Perilaku formulir umum.
 * - data-autosubmit: kirim form filter begitu pilihan berubah.
 * - data-unsaved-guard: peringatkan sebelum meninggalkan halaman bila ada perubahan
 *   yang belum disimpan (NFR-09).
 * - data-answer-progress="<id form>": hitung pertanyaan yang sudah dijawab di halaman ini.
 * - data-password-toggle="<id input>": tampilkan/sembunyikan password.
 * - data-demo-login="<NIK>": isi formulir login dengan akun demo (hanya lingkungan lokal).
 */
document.addEventListener('change', (event) => {
    const field = event.target;

    if (field instanceof HTMLElement && field.matches('[data-autosubmit]') && field.form) {
        field.form.requestSubmit();
    }
});

document.querySelectorAll('form[data-unsaved-guard]').forEach((form) => {
    let dirty = false;

    form.addEventListener('input', () => {
        dirty = true;
    });

    form.addEventListener('change', () => {
        dirty = true;
    });

    form.addEventListener('submit', () => {
        dirty = false;
    });

    window.addEventListener('beforeunload', (event) => {
        if (dirty) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
});

document.querySelectorAll('[data-answer-progress]').forEach((output) => {
    const form = document.getElementById(output.dataset.answerProgress);

    if (!form) {
        return;
    }

    const rows = [...form.querySelectorAll('[data-question]')];
    const update = () => {
        const answered = rows.filter((row) => row.querySelector('input[type="radio"]:checked')).length;
        output.textContent = `${answered}/${rows.length}`;
    };

    form.addEventListener('change', update);
    update();
});

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');

    if (toggle) {
        const input = document.getElementById(toggle.dataset.passwordToggle);
        const visible = input.type === 'password';

        input.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(visible));
        toggle.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
        input.focus();

        return;
    }

    const demo = event.target.closest('[data-demo-login]');

    if (demo) {
        const loginForm = demo.ownerDocument.querySelector('input[name="username"]')?.form;

        if (!loginForm) {
            return;
        }

        loginForm.querySelector(`input[name="role"][value="${demo.dataset.role}"]`).checked = true;
        loginForm.elements.username.value = demo.dataset.demoLogin;
        loginForm.elements.password.value = 'password';
        loginForm.querySelector('button:not([type="button"])').focus();
    }
});
