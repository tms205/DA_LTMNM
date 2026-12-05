const lookupCard = document.getElementById('externalBookLookupCard');

if (lookupCard) {
    const queryInput = document.getElementById('externalBookQuery');
    const searchBtn = document.getElementById('externalBookSearchBtn');
    const statusBox = document.getElementById('externalBookStatus');
    const resultsBox = document.getElementById('externalBookResults');

    const titleInput = document.getElementById('ten_sach');
    const yearInput = document.getElementById('nam_xuat_ban');
    const publisherInput = document.getElementById('nha_xuat_ban');
    const descriptionInput = document.getElementById('mo_ta');

    function setStatus(message, tone = 'muted') {
        if (!statusBox) {
            return;
        }

        statusBox.className = 'small mt-2';
        if (tone === 'error') {
            statusBox.classList.add('text-danger', 'fw-medium');
        } else if (tone === 'success') {
            statusBox.classList.add('text-success', 'fw-medium');
        } else {
            statusBox.classList.add('text-muted');
        }

        statusBox.textContent = message;
        statusBox.classList.remove('d-none');
    }

    function fillForm(item) {
        if (titleInput && item.ten_sach) {
            titleInput.value = item.ten_sach;
        }
        if (yearInput && item.nam_xuat_ban) {
            yearInput.value = String(item.nam_xuat_ban);
        }
        if (publisherInput && item.nha_xuat_ban) {
            publisherInput.value = item.nha_xuat_ban;
        }
        if (descriptionInput && item.mo_ta) {
            descriptionInput.value = item.mo_ta;
        }

        const authorHint = item.tac_gia
            ? ` Gợi ý tác giả từ API: "${item.tac_gia}" — bạn nhớ chọn tác giả tương ứng ở mục Tác giả bên dưới.`
            : '';

        setStatus(`Đã điền thông tin "${item.ten_sach}" vào biểu mẫu.${authorHint}`, 'success');
        titleInput?.focus();
    }

    function renderResults(items) {
        if (!resultsBox) {
            return;
        }

        resultsBox.replaceChildren();

        if (!Array.isArray(items) || items.length === 0) {
            resultsBox.classList.add('d-none');
            setStatus('Không tìm thấy đầu sách phù hợp trên Open Library.', 'muted');
            return;
        }

        const list = document.createElement('div');
        list.className = 'd-flex flex-column gap-2';

        items.forEach((item) => {
            const card = document.createElement('div');
            card.className = 'external-lookup-item d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 p-3 rounded-3 border';

            const left = document.createElement('div');
            left.className = 'd-flex align-items-start gap-3 min-w-0';

            if (item.cover_url) {
                const img = document.createElement('img');
                img.src = item.cover_url;
                img.alt = item.ten_sach || 'Bìa sách';
                img.className = 'external-lookup-cover rounded border flex-shrink-0';
                img.width = 44;
                img.height = 60;
                img.loading = 'lazy';
                img.addEventListener('error', () => {
                    img.classList.add('d-none');
                });
                left.append(img);
            } else {
                const iconBox = document.createElement('span');
                iconBox.className = 'external-lookup-cover-fallback rounded border d-inline-flex align-items-center justify-content-center flex-shrink-0';
                iconBox.innerHTML = '<i class="bi bi-book" aria-hidden="true"></i>';
                left.append(iconBox);
            }

            const meta = document.createElement('div');
            meta.className = 'min-w-0';

            const titleEl = document.createElement('div');
            titleEl.className = 'fw-semibold text-dark text-break';
            titleEl.textContent = item.ten_sach || 'Không rõ tiêu đề';
            meta.append(titleEl);

            const details = [];
            if (item.tac_gia) details.push(`Tác giả: ${item.tac_gia}`);
            if (item.nam_xuat_ban) details.push(`Năm XB: ${item.nam_xuat_ban}`);
            if (item.nha_xuat_ban) details.push(`NXB: ${item.nha_xuat_ban}`);
            if (item.isbn) details.push(`ISBN: ${item.isbn}`);

            if (details.length > 0) {
                const subEl = document.createElement('div');
                subEl.className = 'small text-secondary text-break mt-1';
                subEl.textContent = details.join(' · ');
                meta.append(subEl);
            }

            if (item.mo_ta) {
                const descEl = document.createElement('div');
                descEl.className = 'small text-muted text-break mt-1';
                descEl.textContent = item.mo_ta.length > 140 ? `${item.mo_ta.slice(0, 140)}...` : item.mo_ta;
                meta.append(descEl);
            }

            left.append(meta);

            const actionBtn = document.createElement('button');
            actionBtn.type = 'button';
            actionBtn.className = 'btn btn-primary btn-sm flex-shrink-0 align-self-start align-self-sm-center';
            actionBtn.innerHTML = '<i class="bi bi-box-arrow-in-down me-1" aria-hidden="true"></i> Điền vào form';
            actionBtn.addEventListener('click', () => fillForm(item));

            card.append(left, actionBtn);
            list.append(card);
        });

        resultsBox.append(list);
        resultsBox.classList.remove('d-none');
        setStatus(`Tìm thấy ${items.length} kết quả từ Open Library.`, 'success');
    }

    async function runLookup() {
        const query = (queryInput?.value || '').trim();
        if (query.length < 2) {
            setStatus('Vui lòng nhập ít nhất 2 ký tự để tra cứu.', 'error');
            queryInput?.focus();
            return;
        }

        const baseUrl = searchBtn?.dataset.lookupUrl;
        if (!baseUrl) {
            return;
        }

        const originalHtml = searchBtn.innerHTML;
        searchBtn.disabled = true;
        searchBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Đang tra cứu...';
        setStatus('Đang kết nối Open Library API...', 'muted');

        try {
            const url = new URL(baseUrl, window.location.origin);
            url.searchParams.set('q', query);

            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const msg = data?.errors?.q?.[0] || data?.message || 'Không thể tra cứu thông tin sách lúc này.';
                resultsBox?.classList.add('d-none');
                setStatus(msg, 'error');
                return;
            }

            renderResults(data.items || []);
        } catch {
            resultsBox?.classList.add('d-none');
            setStatus('Lỗi kết nối mạng khi gọi Open Library API. Vui lòng thử lại.', 'error');
        } finally {
            searchBtn.disabled = false;
            searchBtn.innerHTML = originalHtml;
        }
    }

    searchBtn?.addEventListener('click', runLookup);
    queryInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            void runLookup();
        }
    });
}
