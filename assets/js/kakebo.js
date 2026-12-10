document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('kakebo-entry-form');
    const tbody = document.getElementById('kakebo-entries-body');
    const dateInput = document.getElementById('kakebo-date');
    const monthFilter = document.getElementById('kakebo-month-filter');

    const fallbackCategoryLabels = {
        survival: 'Survival',
        optional: 'Leisure / Optional',
        culture: 'Culture',
        extra: 'Extras / Unforeseen',
        income_main: 'Main income',
    };

    if (dateInput && !dateInput.value) {
        dateInput.value = new Date().toISOString().split('T')[0];
    }

    if (monthFilter && !monthFilter.value) {
        monthFilter.value = new Date().toISOString().slice(0, 7);
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function getCategoryLabel(item) {
        if (item.category_label) {
            return item.category_label;
        }
        return fallbackCategoryLabels[item.category] || item.category || '';
    }

    function renderSummary(summary) {
        if (!summary) {
            return;
        }

        const incomeEl = document.getElementById('kakebo-total-income');
        const expenseEl = document.getElementById('kakebo-total-expense');
        const balanceEl = document.getElementById('kakebo-balance');

        if (incomeEl && summary.incomeFormatted) {
            incomeEl.textContent = summary.incomeFormatted;
        }
        if (expenseEl && summary.expenseFormatted) {
            expenseEl.textContent = summary.expenseFormatted;
        }
        if (balanceEl && summary.balanceFormatted) {
            balanceEl.textContent = summary.balanceFormatted;
        }
    }

    function renderCategories(categories) {
        if (!categories) {
            return;
        }

        const map = {
            'kakebo-cat-survival': categories.survival,
            'kakebo-cat-optional': categories.optional,
            'kakebo-cat-culture': categories.culture,
            'kakebo-cat-extra': categories.extra,
        };

        Object.entries(map).forEach(([id, val]) => {
            const el = document.getElementById(id);
            if (el && typeof val === 'string') {
                el.textContent = val;
            }
        });
    }

    function renderRows(entries) {
        if (!tbody) {
            return;
        }

        tbody.innerHTML = '';

        if (!entries.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="kakebo-empty">No entries recorded yet.</td></tr>';
            return;
        }

        entries.forEach((item) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${escapeHtml(item.entry_date)}</td>
                <td>${item.entry_type === 'income' ? 'Income' : 'Expense'}</td>
                <td>${escapeHtml(getCategoryLabel(item))}</td>
                <td>${escapeHtml(item.note)}</td>
                <td class="kakebo-num">${escapeHtml(item.amount_formatted)}</td>
                <td>
                    <button
                        type="button"
                        class="kakebo-delete-btn"
                        data-id="${Number(item.id)}"
                    >
                        Delete
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    async function loadEntries() {
        const statusEl = document.getElementById('kakebo-status');
        const body = new URLSearchParams({
            action: 'mi_kakebo_get_entries',
            nonce: miKakeboConfig.nonce,
            month: monthFilter ? monthFilter.value : '',
        });

        try {
            const res = await fetch(miKakeboConfig.ajaxUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString(),
            });
            const data = await res.json();

            if (data.success) {
                renderRows(data.data.entries || []);
                renderSummary(data.data.summary);
                renderCategories(data.data.categories);
            } else if (statusEl) {
                statusEl.textContent = data.data?.message || 'Could not load entries.';
            }
        } catch (err) {
            if (statusEl) {
                statusEl.textContent = 'Network error while loading entries.';
            }
        }
    }

    if (monthFilter) {
        monthFilter.addEventListener('change', () => {
            loadEntries();
        });
    }

    if (form) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const statusEl = document.getElementById('kakebo-status');
            const formData = new FormData(form);
            const submittedDate = String(formData.get('entry_date') || '');
            formData.append('action', 'mi_kakebo_add_entry');
            formData.append('nonce', miKakeboConfig.nonce);

            try {
                const res = await fetch(miKakeboConfig.ajaxUrl, {
                    method: 'POST',
                    body: formData,
                });
                const data = await res.json();

                if (data.success) {
                    if (monthFilter && /^\d{4}-\d{2}-\d{2}$/.test(submittedDate)) {
                        monthFilter.value = submittedDate.slice(0, 7);
                    }
                    form.reset();
                    if (dateInput) {
                        dateInput.value = new Date().toISOString().split('T')[0];
                    }
                    await loadEntries();
                    if (statusEl) {
                        statusEl.textContent = 'Entry saved.';
                    }
                } else if (statusEl) {
                    statusEl.textContent = data.data?.message || 'Could not save the entry.';
                }
            } catch (err) {
                if (statusEl) {
                    statusEl.textContent = 'Network error while saving.';
                }
            }
        });
    }

    if (tbody) {
        tbody.addEventListener('click', async (e) => {
            const btn = e.target.closest('.kakebo-delete-btn');
            if (!btn) {
                return;
            }

            const entryId = btn.dataset.id;
            const statusEl = document.getElementById('kakebo-status');

            const body = new URLSearchParams({
                action: 'mi_kakebo_delete_entry',
                nonce: miKakeboConfig.nonce,
                entry_id: entryId,
            });

            btn.disabled = true;
            if (statusEl) {
                statusEl.textContent = 'Deleting entry...';
            }

            try {
                const res = await fetch(miKakeboConfig.ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString(),
                });
                const data = await res.json();

                if (data.success) {
                    await loadEntries();
                    if (statusEl) {
                        statusEl.textContent = 'Entry deleted.';
                    }
                } else {
                    btn.disabled = false;
                    if (statusEl) {
                        statusEl.textContent = data.data?.message || 'Could not delete.';
                    }
                }
            } catch (err) {
                btn.disabled = false;
                if (statusEl) {
                    statusEl.textContent = 'Network error while deleting.';
                }
            }
        });
    }

    loadEntries();
});
