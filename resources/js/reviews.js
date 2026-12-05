const reviewsSection = document.getElementById('danh-gia-sach');

if (reviewsSection) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const reviewForm = document.getElementById('book-review-form');
    const reviewContent = document.getElementById('review-content');
    const reviewError = document.getElementById('review-form-error');
    const reviewFeedback = document.getElementById('review-form-feedback');
    const reviewSubmitBtn = document.getElementById('review-submit-btn');
    const reviewList = document.getElementById('review-list');
    const emptyState = document.getElementById('review-empty-state');
    const avgScoreEl = document.getElementById('review-average-score');
    const avgStarsEl = document.getElementById('review-average-stars');
    const totalCountEl = document.getElementById('review-total-count');

    function renderAverageStars(average) {
        if (!avgStarsEl) {
            return;
        }

        const rounded = Math.round(Number(average) || 0);
        avgStarsEl.replaceChildren();
        for (let i = 1; i <= 5; i++) {
            const icon = document.createElement('i');
            icon.className = i <= rounded ? 'bi bi-star-fill is-filled' : 'bi bi-star';
            avgStarsEl.append(icon);
        }
    }

    function updateStats(stats) {
        if (!stats) {
            return;
        }

        const count = Number(stats.count) || 0;
        if (avgScoreEl) {
            avgScoreEl.textContent = stats.average_formatted || '0.0';
        }
        if (totalCountEl) {
            totalCountEl.textContent = `${count} đánh giá`;
        }
        renderAverageStars(stats.average);

        if (emptyState) {
            emptyState.classList.toggle('d-none', count > 0);
        }
    }

    function showError(message) {
        if (reviewContent) {
            reviewContent.classList.add('is-invalid');
        }
        if (reviewError) {
            reviewError.textContent = message;
            reviewError.classList.remove('d-none');
            reviewError.classList.add('d-block');
        }
    }

    function clearError() {
        if (reviewContent) {
            reviewContent.classList.remove('is-invalid');
        }
        if (reviewError) {
            reviewError.textContent = '';
            reviewError.classList.add('d-none');
            reviewError.classList.remove('d-block');
        }
    }

    function showFeedback(message, isError = false) {
        if (!reviewFeedback) {
            return;
        }

        reviewFeedback.className = 'small';
        reviewFeedback.classList.add(isError ? 'text-danger' : 'text-success', 'fw-medium');
        reviewFeedback.textContent = message;
        reviewFeedback.classList.remove('d-none');
    }

    reviewForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearError();
        reviewFeedback?.classList.add('d-none');

        const selectedStar = reviewForm.querySelector('input[name="so_sao"]:checked')?.value;
        const contentValue = (reviewContent?.value || '').trim();

        if (!selectedStar) {
            showError('Vui lòng chọn số sao đánh giá từ 1 đến 5.');
            return;
        }
        if (contentValue.length < 5) {
            showError('Nội dung nhận xét phải có tối thiểu 5 ký tự.');
            reviewContent?.focus();
            return;
        }

        const originalBtnHtml = reviewSubmitBtn ? reviewSubmitBtn.innerHTML : '';
        if (reviewSubmitBtn) {
            reviewSubmitBtn.disabled = true;
            reviewSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Đang gửi...';
        }

        let succeeded = false;

        try {
            const response = await fetch(reviewForm.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(reviewForm),
            });

            const data = await response.json().catch(() => ({}));

            if (response.status === 401) {
                window.location.assign('/login');
                return;
            }

            if (response.status === 422) {
                const msg = data?.errors?.noi_dung?.[0] || data?.errors?.so_sao?.[0] || data?.message || 'Dữ liệu đánh giá chưa hợp lệ.';
                showError(msg);
                return;
            }

            if (!response.ok) {
                showFeedback(data?.message || 'Không thể gửi đánh giá lúc này. Vui lòng thử lại.', true);
                return;
            }

            if (reviewList && data.html) {
                const temp = document.createElement('div');
                temp.innerHTML = data.html.trim();
                const newItem = temp.firstElementChild;
                const existingItem = data.danh_gia_id
                    ? reviewList.querySelector(`[data-review-id="${data.danh_gia_id}"]`)
                    : null;

                if (newItem) {
                    if (existingItem) {
                        existingItem.replaceWith(newItem);
                    } else {
                        reviewList.prepend(newItem);
                    }
                }
            }

            updateStats(data.stats);
            showFeedback(data.message || 'Đã lưu đánh giá của bạn.');
            succeeded = true;

            if (reviewSubmitBtn) {
                reviewSubmitBtn.innerHTML = '<i class="bi bi-send me-1" aria-hidden="true"></i><span>Cập nhật đánh giá</span>';
            }
        } catch {
            showFeedback('Lỗi kết nối mạng khi gửi đánh giá. Vui lòng thử lại.', true);
        } finally {
            if (reviewSubmitBtn) {
                reviewSubmitBtn.disabled = false;
                if (!succeeded) {
                    reviewSubmitBtn.innerHTML = originalBtnHtml;
                }
            }
        }
    });

    reviewList?.addEventListener('submit', async (event) => {
        const deleteForm = event.target.closest('[data-delete-review-form]');
        if (!deleteForm) {
            return;
        }

        event.preventDefault();

        if (!window.confirm('Bạn có chắc chắn muốn xóa đánh giá này?')) {
            return;
        }

        const submitBtn = deleteForm.querySelector('button[type="submit"]');
        const item = deleteForm.closest('[data-review-id]');
        const ownerId = item?.dataset.reviewOwnerId;

        if (submitBtn) {
            submitBtn.disabled = true;
        }

        try {
            const response = await fetch(deleteForm.action, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                showFeedback(data?.message || 'Không thể xóa đánh giá này.', true);
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
                return;
            }

            item?.remove();
            updateStats(data.stats);

            if (reviewForm && ownerId && reviewForm.dataset.currentUserId === ownerId) {
                if (reviewContent) {
                    reviewContent.value = '';
                }
                const defaultFiveStar = reviewForm.querySelector('#review-star-5');
                if (defaultFiveStar) {
                    defaultFiveStar.checked = true;
                }
                if (reviewSubmitBtn) {
                    reviewSubmitBtn.innerHTML = '<i class="bi bi-send me-1" aria-hidden="true"></i><span>Gửi đánh giá</span>';
                }
            }

            showFeedback(data.message || 'Đã xóa đánh giá thành công.');
        } catch {
            showFeedback('Lỗi kết nối mạng khi xóa đánh giá.', true);
            if (submitBtn) {
                submitBtn.disabled = false;
            }
        }
    });
}
