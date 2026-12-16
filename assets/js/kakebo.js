document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('kakebo-entry-form');
    const goalForm = document.getElementById('kakebo-goal-form');
    const tbody = document.getElementById('kakebo-entries-body');
    const dateInput = document.getElementById('kakebo-date');
    const monthFilter = document.getElementById('kakebo-month-filter');
    const statusEl = document.getElementById('kakebo-status');

    const fallbackCategoryLabels = {
        survival: 'Survival',
        optional: 'Leisure / Optional',
        culture: 'Culture',
        extra: 'Extras / Unforeseen',
        income_main: 'Main income',
    };

    function getLocalDateString(date = new Date()) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    function getLocalMonthString(date = new Date()) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        return `${year}-${month}`;
    }

    function setStatus(message, isError = false) {
        if (!statusEl) {
            return;
        }
        statusEl.textContent = message || '';
        statusEl.classList.toggle('is-error', Boolean(isError));
    }

    if (dateInput && !dateInput.value) {
        dateInput.value = getLocalDateString();
    }

    if (monthFilter && !monthFilter.value) {
        monthFilter.value = getLocalMonthString();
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

    function renderGoal(goal) {
        const goalInput = document.getElementById('kakebo-savings-goal');
        const reflectionInput = document.getElementById('kakebo-reflection-note');
        const goalStatusEl = document.getElementById('kakebo-goal-status');

        if (!goal) {
            return;
        }

        if (goalInput && typeof goal.savingsGoal !== 'undefined') {
            goalInput.value = goal.savingsGoal;
        }

        if (reflectionInput && typeof goal.reflectionNote !== 'undefined') {
            reflectionInput.value = goal.reflectionNote;
        }

        if (goalStatusEl) {
            const goalNum = Number(goal.savingsGoal || 0);
            const cleanDiff = String(goal.differenceFormatted || '$0.00').replace(/^-/, '');

            if (goalNum <= 0) {
                goalStatusEl.textContent = 'No goal set';
            } else if (goal.goalReached) {
                goalStatusEl.textContent = `Goal ${goal.savingsGoalFormatted} reached (${cleanDiff} left over)`;
            } else {
                goalStatusEl.textContent = `Goal ${goal.savingsGoalFormatted} · ${cleanDiff} to go`;
            }
        }
    }

    function renderRows(entries) {
        if (!tbody) {
            return;
        }

        tbody.innerHTML = '';

        if (!entries.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="kakebo-empty">No entries recorded for this month.</td></tr>';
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
        const selectedMonth = monthFilter ? monthFilter.value : '';
        const url = new URL(`${miKakeboConfig.restUrl}/entries`);

        if (selectedMonth) {
            url.searchParams.set('month', selectedMonth);
        }

        try {
            const res = await fetch(url.toString(), {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'X-WP-Nonce': miKakeboConfig.restNonce,
                },
            });
            const data = await res.json();

            if (!res.ok) {
                setStatus(data?.message || 'Could not load entries.', true);
                return;
            }

            renderRows(data.entries || []);
            renderSummary(data.summary);
            renderCategories(data.categories);
            renderGoal(data.goal);
            setStatus('');
        } catch (err) {
            setStatus('Network error while loading entries.', true);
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
            const submitBtn = document.getElementById('kakebo-submit-btn');
            const formData = new FormData(form);
            const submittedDate = String(formData.get('entry_date') || '');

            const payload = {
                entry_type: String(formData.get('entry_type') || 'expense'),
                category: String(formData.get('category') || 'survival'),
                amount: Number(formData.get('amount') || 0),
                entry_date: submittedDate,
                note: String(formData.get('note') || ''),
            };

            if (submitBtn) {
                submitBtn.disabled = true;
            }
            setStatus('Guardando movimiento...');

            try {
                const res = await fetch(`${miKakeboConfig.restUrl}/entries`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': miKakeboConfig.restNonce,
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();

                if (res.ok) {
                    if (monthFilter && /^\d{4}-\d{2}-\d{2}$/.test(submittedDate)) {
                        monthFilter.value = submittedDate.slice(0, 7);
                    }
                    form.reset();
                    if (dateInput) {
                        dateInput.value = getLocalDateString();
                    }
                    await loadEntries();
                    setStatus(data?.message || 'Movimiento guardado.');
                } else {
                    setStatus(data?.message || 'No se pudo guardar el movimiento.', true);
                }
            } catch (err) {
                setStatus('Error de red al guardar.', true);
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
            }
        });
    }

    if (goalForm) {
        goalForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = document.getElementById('kakebo-goal-submit-btn');
            const goalInput = document.getElementById('kakebo-savings-goal');
            const reflectionInput = document.getElementById('kakebo-reflection-note');

            const payload = {
                month: monthFilter ? monthFilter.value : '',
                savings_goal: Number(goalInput ? goalInput.value : 0),
                reflection_note: reflectionInput ? reflectionInput.value : '',
            };

            if (submitBtn) {
                submitBtn.disabled = true;
            }
            setStatus('Guardando meta y reflexión...');

            try {
                const res = await fetch(`${miKakeboConfig.restUrl}/goal`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': miKakeboConfig.restNonce,
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();

                if (res.ok) {
                    await loadEntries();
                    setStatus(data?.message || 'Meta y reflexión guardadas.');
                } else {
                    setStatus(data?.message || 'No se pudo guardar la meta.', true);
                }
            } catch (err) {
                setStatus('Error de red al guardar meta y reflexión.', true);
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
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

            const entryId = Number(btn.dataset.id);
            btn.disabled = true;
            setStatus('Eliminando movimiento...');

            try {
                const res = await fetch(`${miKakeboConfig.restUrl}/entries/${entryId}`, {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    headers: {
                        'X-WP-Nonce': miKakeboConfig.restNonce,
                    },
                });
                const data = await res.json();

                if (res.ok) {
                    await loadEntries();
                    setStatus(data?.message || 'Movimiento eliminado.');
                } else {
                    btn.disabled = false;
                    setStatus(data?.message || 'No se pudo eliminar.', true);
                }
            } catch (err) {
                btn.disabled = false;
                setStatus('Error de red al eliminar.', true);
            }
        });
    }

    loadEntries();
});