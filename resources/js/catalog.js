const form = document.getElementById('catalog-search');
const results = document.getElementById('catalog-results');

if (form && results) {
    const keyword = document.getElementById('q');
    const category = document.getElementById('the_loai_id');
    const total = document.getElementById('catalog-total');
    const selectionForm = document.getElementById('borrow-selection');
    const selected = new Map();
    let timer;
    let activeRequest;

    function updateSelection() {
        if (!selectionForm) {
            return;
        }

        const titleList = document.getElementById('borrow-titles');
        titleList.replaceChildren();
        document.getElementById('borrow-count').textContent = '· ' + selected.size + ' / 10';
        selectionForm.querySelector('button[type="submit"]').disabled = selected.size === 0;

        results.querySelectorAll('[data-book-title]').forEach((checkbox) => {
            checkbox.checked = selected.has(checkbox.value);
            checkbox.disabled = !checkbox.checked && selected.size >= 10;
        });

        for (const [id, title] of selected) {
            const remove = document.createElement('button');
            remove.className = 'borrow-chip';
            remove.type = 'button';
            remove.textContent = title + ' ×';
            remove.setAttribute('aria-label', 'Bỏ chọn ' + title);
            remove.addEventListener('click', () => {
                selected.delete(id);
                updateSelection();
                const checkbox = [...results.querySelectorAll('[data-book-title]')].find((item) => item.value === id);
                (checkbox ?? keyword).focus();
            });
            titleList.append(remove);
        }
    }

    async function loadResults(url, replaceHistory = true) {
        activeRequest?.abort();
        const request = new AbortController();
        activeRequest = request;
        results.setAttribute('aria-busy', 'true');
        results.classList.add('ajax-loading');

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            });

            if (response.status === 503) {
                window.location.assign(url);
                return;
            }

            if (!response.ok) {
                throw new Error('Không thể tải dữ liệu.');
            }

            const data = await response.json();
            if (activeRequest !== request) {
                return;
            }

            results.innerHTML = data.html;
            total.textContent = data.total;
            updateSelection();
            results.dispatchEvent(new CustomEvent('catalog:rendered', { bubbles: true, detail: { total: data.total } }));

            if (replaceHistory) {
                window.history.replaceState({}, '', url);
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                results.innerHTML = '<p class="alert alert-danger" role="alert">Không thể tải danh mục. Vui lòng thử tìm kiếm lại.</p>';
            }
        } finally {
            if (activeRequest === request) {
                activeRequest = undefined;
                results.setAttribute('aria-busy', 'false');
                results.classList.remove('ajax-loading');
            }
        }
    }

    function search() {
        window.clearTimeout(timer);
        const url = new URL(form.action);

        for (const [name, value] of new FormData(form)) {
            if (value.trim()) {
                url.searchParams.set(name, value.trim());
            }
        }

        void loadResults(url);
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        search();
    });
    keyword.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(search, 280);
    });
    category.addEventListener('change', search);
    results.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-reset-catalog], .pagination a');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        if (link.hasAttribute('data-reset-catalog')) {
            keyword.value = '';
            category.value = '';
        }
        window.clearTimeout(timer);
        void loadResults(link.href);
    });

    if (selectionForm) {
        results.addEventListener('change', (event) => {
            const checkbox = event.target.closest('[data-book-title]');
            if (!checkbox) {
                return;
            }

            if (checkbox.checked) {
                selected.set(checkbox.value, checkbox.dataset.bookTitle);
            } else {
                selected.delete(checkbox.value);
            }
            updateSelection();
        });

        selectionForm.addEventListener('submit', (event) => {
            if (selected.size === 0) {
                event.preventDefault();
                return;
            }

            selectionForm.querySelectorAll('[data-offscreen-book]').forEach((input) => input.remove());
            const visible = new Set([...results.querySelectorAll('[data-book-title]:checked')].map((input) => input.value));

            for (const id of selected.keys()) {
                if (!visible.has(id)) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'book_ids[]';
                    input.value = id;
                    input.dataset.offscreenBook = '';
                    selectionForm.append(input);
                }
            }
        });

        updateSelection();
    }
}
