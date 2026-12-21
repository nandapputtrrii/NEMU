(() => {
    const tokenKey = 'nemu-api-token';
    const userKey = 'nemu-api-user';
    const manager = document.getElementById('reportApiManager');
    const itemForm = document.querySelector('[data-api-form]');
    const source = manager || itemForm;

    if (!source) {
        return;
    }

    const apiUrl = manager?.dataset.apiUrl || itemForm?.dataset.apiUrl;
    const apiNim = source.dataset.apiNim;
    const fallbackToken = source.dataset.apiToken;
    const storedToken = sessionStorage.getItem(tokenKey);
    const storedNim = sessionStorage.getItem(userKey);
    let token = storedToken && storedNim === apiNim ? storedToken : fallbackToken;

    if (token) {
        sessionStorage.setItem(tokenKey, token);
        sessionStorage.setItem(userKey, apiNim);
    }

    class ApiError extends Error {
        constructor(status, message) {
            super(message);
            this.status = status;
        }
    }

    async function request(url, options = {}) {
        const send = (accessToken) => {
            const headers = { Accept: 'application/json' };

            if (accessToken) {
                headers.Authorization = `Bearer ${accessToken}`;
            }

            return fetch(url, { ...options, headers });
        };

        let response = await send(token);

        if (response.status === 401 && fallbackToken && token !== fallbackToken) {
            token = fallbackToken;
            sessionStorage.setItem(tokenKey, token);
            sessionStorage.setItem(userKey, apiNim);
            response = await send(token);
        }

        const responseText = await response.text();
        let payload = {};

        if (responseText) {
            try {
                payload = JSON.parse(responseText);
            } catch {
                throw new Error(`Respons API bukan JSON yang valid (HTTP ${response.status}).`);
            }
        }

        if (!response.ok) {
            const validationErrors = Object.values(payload.errors || {}).flat();
            throw new ApiError(
                response.status,
                validationErrors.join(' ') || payload.message || `Request gagal (HTTP ${response.status}).`
            );
        }

        return payload;
    }

    function setNotice(element, message, isError = false) {
        element.textContent = message;
        element.classList.toggle('error-notice', isError);
        element.hidden = false;
    }

    function hideNotice(element) {
        element.textContent = '';
        element.hidden = true;
    }

    function appendCell(row, value) {
        const cell = row.insertCell();
        cell.textContent = value || '';
        return cell;
    }

    function appendHidden(form, name, value) {
        const field = document.createElement('input');
        field.type = 'hidden';
        field.name = name;
        field.value = value;
        form.append(field);
    }

    function renderRow(item) {
        const row = document.createElement('tr');
        row.dataset.itemId = item.id;

        const name = row.insertCell();
        const strong = document.createElement('strong');
        strong.textContent = item.nama || '';
        name.append(strong, document.createElement('br'), document.createTextNode(item.nama_pelapor || ''));

        appendCell(row, item.status);
        appendCell(row, item.kategori);
        appendCell(row, item.lokasi);
        const date = item.tanggal ? new Date(`${item.tanggal}T00:00:00`) : null;
        appendCell(row, date && !Number.isNaN(date.valueOf())
            ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(date)
            : item.tanggal);

        const actions = appendCell(row, '');
        const actionGroup = document.createElement('div');
        actionGroup.className = 'table-actions';

        const edit = document.createElement('a');
        edit.className = 'button secondary';
        edit.href = `${manager.dataset.editBase}/${encodeURIComponent(item.id)}/edit`;
        edit.textContent = 'Edit';

        const deleteForm = document.createElement('form');
        deleteForm.action = `${manager.dataset.editBase}/${encodeURIComponent(item.id)}`;
        deleteForm.method = 'POST';
        deleteForm.dataset.apiDeleteForm = '';
        deleteForm.dataset.itemId = item.id;
        const csrf = document.querySelector('meta[name="csrf-token"]');
        appendHidden(deleteForm, '_token', csrf ? csrf.content : '');
        appendHidden(deleteForm, '_method', 'DELETE');

        const deleteButton = document.createElement('button');
        deleteButton.className = 'button danger';
        deleteButton.type = 'submit';
        deleteButton.textContent = 'Hapus';
        deleteForm.append(deleteButton);
        actionGroup.append(edit, deleteForm);
        actions.append(actionGroup);

        return row;
    }

    async function loadReports() {
        const filters = document.getElementById('reportApiFilters');
        const rows = document.getElementById('reportApiRows');
        const table = document.getElementById('reportApiTable');
        const empty = document.getElementById('reportApiEmpty');
        const status = document.getElementById('reportApiStatus');
        const query = new URLSearchParams(new FormData(filters));
        const queryString = query.toString();
        status.textContent = 'Memuat laporan dari REST API...';

        try {
            const result = await request(`${apiUrl}${queryString ? `?${queryString}` : ''}`);

            if (!Array.isArray(result.data)) {
                throw new Error('Format data laporan dari API tidak valid.');
            }

            rows.replaceChildren(...result.data.map(renderRow));
            table.hidden = result.data.length === 0;
            empty.hidden = result.data.length !== 0;
            status.textContent = `${result.data.length} laporan dimuat dari GET /api/items.`;
        } catch (error) {
            status.textContent = 'Data awal ditampilkan; pemuatan terbaru dari API gagal.';
            setNotice(document.getElementById('reportApiError'), `Gagal memuat laporan: ${error.message}`, true);
        }
    }

    if (manager) {
        const errorNotice = document.getElementById('reportApiError');
        const successNotice = document.getElementById('reportApiNotice');
        const status = new URLSearchParams(window.location.search).get('api_status');

        if (status === 'created' || status === 'updated') {
            setNotice(successNotice, status === 'created'
                ? 'Laporan berhasil dibuat melalui API.'
                : 'Laporan berhasil diperbarui melalui API.');
            window.history.replaceState({}, '', window.location.pathname);
        }

        document.getElementById('reportApiFilters').addEventListener('submit', (event) => {
            event.preventDefault();
            hideNotice(errorNotice);
            loadReports();
        });

        document.getElementById('reportApiRows').addEventListener('submit', async (event) => {
            const form = event.target.closest('form[data-api-delete-form]');

            if (!form) {
                return;
            }

            event.preventDefault();

            if (!window.confirm('Hapus laporan ini? Tindakan ini tidak dapat dibatalkan.')) {
                return;
            }

            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;

            try {
                await request(`${apiUrl}/${encodeURIComponent(form.dataset.itemId)}`, { method: 'DELETE' });
                hideNotice(errorNotice);
                setNotice(successNotice, 'Laporan berhasil dihapus melalui API.');
                await loadReports();
            } catch (error) {
                setNotice(errorNotice, `Gagal menghapus laporan: ${error.message}`, true);
            } finally {
                button.disabled = false;
            }
        });

        loadReports();
    }

    if (itemForm) {
        const errorNotice = document.getElementById('barangApiError');

        itemForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            hideNotice(errorNotice);

            const button = itemForm.querySelector('button[type="submit"]');
            const body = new FormData(itemForm);
            const mode = itemForm.dataset.apiMode;
            button.disabled = true;

            if (mode === 'update') {
                body.set('_method', 'PUT');
            }

            try {
                await request(itemForm.dataset.apiUrl, { method: 'POST', body });
                window.location.assign(`${itemForm.dataset.returnUrl}?api_status=${mode === 'update' ? 'updated' : 'created'}`);
            } catch (error) {
                setNotice(errorNotice, `Laporan gagal disimpan melalui API: ${error.message}`, true);
                button.disabled = false;
            }
        });
    }
})();
