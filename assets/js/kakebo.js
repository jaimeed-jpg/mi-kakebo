document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('kakebo-entry-form');
    const goalForm = document.getElementById('kakebo-goal-form');
    const tbody = document.getElementById('kakebo-entries-body');
    const dateInput = document.getElementById('kakebo-date');
    const monthFilter = document.getElementById('kakebo-month-filter');
    const statusEl = document.getElementById('kakebo-status');

    const fallbackCategoryLabels = {
        survival: 'Supervivencia',
        optional: 'Ocio / Opcionales',
        culture: 'Cultura',
        extra: 'Extras / Imprevistos',
        income_main: 'Ingreso principal',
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
                goalStatusEl.textContent = 'Sin meta definida';
            } else if (goal.goalReached) {
                goalStatusEl.textContent = `Meta ${goal.savingsGoalFormatted} alcanzada (${cleanDiff} de margen)`;
            } else {
                goalStatusEl.textContent = `Meta ${goal.savingsGoalFormatted} · Faltan ${cleanDiff}`;
            }
        }
    }

    function renderRows(entries) {
        if (!tbody) {
            return;
        }

        tbody.innerHTML = '';

        if (!entries.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="kakebo-empty">No hay movimientos registrados para este mes.</td></tr>';
            return;
        }

        entries.forEach((item) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${escapeHtml(item.entry_date)}</td>
                <td>${item.entry_type === 'income' ? 'Ingreso' : 'Gasto'}</td>
                <td>${escapeHtml(getCategoryLabel(item))}</td>
                <td>${escapeHtml(item.note)}</td>
                <td class="kakebo-num">${escapeHtml(item.amount_formatted)}</td>
                <td>
                    <button
                        type="button"
                        class="kakebo-delete-btn"
                        data-id="${Number(item.id)}"
                    >
                        Eliminar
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
                setStatus(data?.message || 'No se pudieron cargar los movimientos.', true);
                return;
            }

            renderRows(data.entries || []);
            renderSummary(data.summary);
            renderCategories(data.categories);
            renderGoal(data.goal);
            setStatus('');
        } catch (err) {
            setStatus('Error de red al cargar movimientos.', true);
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
            formData.append('action', 'mi_kakebo_add_entry');
            formData.append('nonce', miKakeboConfig.nonce);

            if (submitBtn) {
                submitBtn.disabled = true;
            }
            setStatus('Guardando movimiento...');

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
                        dateInput.value = getLocalDateString();
                    }
                    await loadEntries();
                    setStatus('Movimiento guardado.');
                } else {
                    setStatus(data.data?.message || 'No se pudo guardar el movimiento.', true);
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

            const body = new URLSearchParams({
                action: 'mi_kakebo_save_goal',
                nonce: miKakeboConfig.nonce,
                month: monthFilter ? monthFilter.value : '',
                savings_goal: goalInput ? goalInput.value : '0',
                reflection_note: reflectionInput ? reflectionInput.value : '',
            });

            if (submitBtn) {
                submitBtn.disabled = true;
            }
            setStatus('Guardando meta y reflexión...');

            try {
                const res = await fetch(miKakeboConfig.ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString(),
                });
                const data = await res.json();

                if (data.success) {
                    await loadEntries();
                    setStatus(data.data?.message || 'Meta y reflexión guardadas.');
                } else {
                    setStatus(data.data?.message || 'No se pudo guardar la meta.', true);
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

            const entryId = btn.dataset.id;

            const body = new URLSearchParams({
                action: 'mi_kakebo_delete_entry',
                nonce: miKakeboConfig.nonce,
                entry_id: entryId,
            });

            btn.disabled = true;
            setStatus('Eliminando movimiento...');

            try {
                const res = await fetch(miKakeboConfig.ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString(),
                });
                const data = await res.json();

                if (data.success) {
                    await loadEntries();
                    setStatus('Movimiento eliminado.');
                } else {
                    btn.disabled = false;
                    setStatus(data.data?.message || 'No se pudo eliminar.', true);
                }
            } catch (err) {
                btn.disabled = false;
                setStatus('Error de red al eliminar.', true);
            }
        });
    }

    loadEntries();
});