/**
 * Halaman Penugasan Panel: slot pengguna per panel (tambah/hapus), status baris, penghitung,
 * serta Prepared/Verified/Approved By yang diturunkan dari pilihan panel: CVE menjadi Verified By,
 * AWO menjadi Approved By. Server menyimpan turunan yang sama saat penugasan disimpan.
 */
import { showToast } from './toasts';

const form = document.getElementById('assignForm');

if (form) {
    const kindByAffiliation = { cve: 'verified', awo: 'approved' };
    const template = document.getElementById('person-template');
    const rows = () => [...form.querySelectorAll('tr[data-crit]')];

    const badge = (assigned) =>
        assigned
            ? '<span class="badge badge-dot badge-green">Ditugaskan</span>'
            : '<span class="badge badge-dot badge-gray">Belum Ditugaskan</span>';

    const rowIsAssigned = (row) => [...row.querySelectorAll('select')].some((select) => select.value);

    const setCount = (count, total) => {
        count.textContent = `${total} personel`;
        count.classList.toggle('badge-blue', total > 0);
        count.classList.toggle('badge-gray', total === 0);
    };

    // Pengguna terpilih per kelompok sign-off, urut panel, beserta nomor panel asalnya
    const signoffPeople = () => {
        const people = { verified: new Map(), approved: new Map() };

        rows().forEach((row) => {
            row.querySelectorAll('select').forEach((select) => {
                const option = select.selectedOptions[0];
                const kind = kindByAffiliation[option?.dataset.aff];

                if (!select.value || !kind) {
                    return;
                }

                const person = people[kind].get(select.value) ?? { name: option.dataset.name, panels: [] };

                if (!person.panels.includes(row.dataset.panel)) {
                    person.panels.push(row.dataset.panel);
                }

                people[kind].set(select.value, person);
            });
        });

        return people;
    };

    const renderSignoff = (kind, people) => {
        const box = form.querySelector(`.signoff[data-kind="${kind}"]`);
        const list = box.querySelector('.people');
        const empty = list.querySelector('.person-empty');

        list.querySelectorAll('.person').forEach((person) => person.remove());
        people.forEach(({ name, panels }) => {
            const person = template.content.firstElementChild.cloneNode(true);
            person.querySelector('[data-person-initial]').textContent = name.charAt(0).toUpperCase();
            person.querySelector('[data-person-name]').textContent = name;
            person.querySelector('[data-person-source]').textContent = `Panel ${panels.join(', ')}`;
            list.insertBefore(person, empty);
        });

        empty.hidden = people.size > 0;
        setCount(box.querySelector('.cnt'), people.size);
    };

    const setSummary = (key, text) => {
        const target = form.querySelector(`[data-summary="${key}"]`);

        if (target) {
            target.textContent = text;
        }
    };

    const refresh = () => {
        rows().forEach((row) => {
            row.querySelector('.st').innerHTML = badge(rowIsAssigned(row));
        });

        document.querySelectorAll('[data-counter]').forEach((counter) => {
            const section = [...form.querySelectorAll(`tr[data-section="${counter.dataset.counter}"]`)];
            const done = section.filter(rowIsAssigned).length;
            const total = Number(counter.dataset.total) || section.length;

            counter.querySelector('[data-counter-value]').textContent = String(done);
            counter.querySelector('[data-counter-bar]').style.width = `${total ? Math.round((done / total) * 100) : 0}%`;
        });

        const people = signoffPeople();
        const names = (group) => [...group.values()].map((person) => person.name).join(', ');
        const all = rows();
        const missing = all.filter((row) => !rowIsAssigned(row)).map((row) => row.dataset.label);
        const done = all.length - missing.length;
        const complete = missing.length === 0 && people.verified.size > 0 && people.approved.size > 0;
        const status = form.querySelector('[data-summary="status"]');

        renderSignoff('verified', people.verified);
        renderSignoff('approved', people.approved);
        setSummary('verified', names(people.verified) || 'Belum ditentukan');
        setSummary('approved', names(people.approved) || 'Belum ditentukan');
        setSummary('panels-done', done ? `${done} dari ${all.length} panel ditugaskan` : 'Belum ditugaskan');
        setSummary('panels-missing', missing.join(', ') || '–');

        if (status) {
            status.textContent = complete ? 'Lengkap' : 'Belum Lengkap';
            status.classList.toggle('badge-green', complete);
            status.classList.toggle('badge-amber', !complete);
        }
    };

    // Nomor slot, label aksesibilitas, dan tombol hapus (tampil bila slot panel lebih dari satu;
    // ruangnya tetap disediakan agar lebar dropdown sama di setiap baris)
    const renumber = (slots) => {
        const items = [...slots.querySelectorAll('.slot')];

        items.forEach((slot, index) => {
            const number = String(index + 1);
            const select = slot.querySelector('select');
            const remove = slot.querySelector('.slot-rm');

            select.options[0].text = `Pilih User ${number}…`;
            select.setAttribute('aria-label', select.getAttribute('aria-label').replace(/\d+/, number));
            remove.setAttribute('aria-label', remove.getAttribute('aria-label').replace(/\d+/, number));
            remove.classList.toggle('invisible', items.length < 2);
        });
    };

    form.addEventListener('change', (event) => {
        if (event.target.classList.contains('crit-select')) {
            refresh();
        }
    });

    // + Tambah Pengguna pada panel: tambah slot baru (maks. sesuai batas)
    form.querySelectorAll('.add-slot').forEach((button) => {
        button.addEventListener('click', () => {
            const slots = button.closest('td').querySelector('.slots');
            const max = Number(button.dataset.max);

            if (slots.querySelectorAll('.slot').length >= max) {
                showToast(`Maksimal ${max} personel per panel.`);

                return;
            }

            const slot = slots.querySelector('.slot').cloneNode(true);
            const select = slot.querySelector('select');
            select.value = '';
            slots.append(slot);
            renumber(slots);
            select.focus();
        });
    });

    // Hapus slot yang tidak jadi dipakai; pengguna di slot itu ikut dilepas dari panel dan sign-off
    form.addEventListener('click', (event) => {
        const remove = event.target.closest('.slot-rm');

        if (!remove) {
            return;
        }

        const slots = remove.closest('.slots');
        const slot = remove.closest('.slot');

        if (slots.querySelectorAll('.slot').length < 2) {
            return;
        }

        const neighbour = slot.previousElementSibling ?? slot.nextElementSibling;
        slot.remove();
        renumber(slots);
        refresh();
        form.dispatchEvent(new Event('change', { bubbles: true }));
        neighbour.querySelector('select').focus();
    });

    // Browser bisa memulihkan pilihan lama saat kembali ke halaman; samakan tampilan dengan pilihan itu
    refresh();
}
