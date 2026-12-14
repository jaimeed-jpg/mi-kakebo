<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_user  = wp_get_current_user();
$current_month = current_time( 'Y-m' );
?>
<div class="kakebo-app">
    <header class="kakebo-header">
        <div>
            <h2 class="kakebo-title">Mi Kakebo</h2>
            <p class="kakebo-subtitle">
                Daily income and expense log for <?php echo esc_html( $current_user->display_name ); ?>
            </p>
        </div>
        <span id="kakebo-status" class="kakebo-status" aria-live="polite"></span>
    </header>

    <section class="kakebo-summary" aria-label="Entries summary">
        <article class="kakebo-card kakebo-card--income">
            <span class="kakebo-card__label">Income</span>
            <strong id="kakebo-total-income" class="kakebo-card__value">$0.00</strong>
        </article>

        <article class="kakebo-card kakebo-card--expense">
            <span class="kakebo-card__label">Expenses</span>
            <strong id="kakebo-total-expense" class="kakebo-card__value">$0.00</strong>
        </article>

        <article class="kakebo-card kakebo-card--balance">
            <span class="kakebo-card__label">Available balance</span>
            <strong id="kakebo-balance" class="kakebo-card__value">$0.00</strong>
        </article>
    </section>

    <section class="kakebo-categories" aria-label="Expenses by Kakebo category">
        <div class="kakebo-cat-item">
            <span>Survival</span>
            <strong id="kakebo-cat-survival">$0.00</strong>
        </div>
        <div class="kakebo-cat-item">
            <span>Leisure / Optional</span>
            <strong id="kakebo-cat-optional">$0.00</strong>
        </div>
        <div class="kakebo-cat-item">
            <span>Culture</span>
            <strong id="kakebo-cat-culture">$0.00</strong>
        </div>
        <div class="kakebo-cat-item">
            <span>Extras</span>
            <strong id="kakebo-cat-extra">$0.00</strong>
        </div>
    </section>

    <section class="kakebo-panel" aria-label="New entry">
        <h3 class="kakebo-panel__title">Record an entry</h3>

        <form id="kakebo-entry-form" class="kakebo-form">
            <div class="kakebo-field">
                <label for="kakebo-type">Type</label>
                <select id="kakebo-type" name="entry_type" required>
                    <option value="expense">Expense</option>
                    <option value="income">Income</option>
                </select>
            </div>

            <div class="kakebo-field">
                <label for="kakebo-category">Kakebo category</label>
                <select id="kakebo-category" name="category" required>
                    <option value="survival">Survival (home, food, health)</option>
                    <option value="optional">Leisure / Optional</option>
                    <option value="culture">Culture (books, courses, training)</option>
                    <option value="extra">Extras / Unforeseen</option>
                    <option value="income_main">Main income</option>
                </select>
            </div>

            <div class="kakebo-field">
                <label for="kakebo-amount">Amount</label>
                <input
                    type="number"
                    id="kakebo-amount"
                    name="amount"
                    step="0.01"
                    min="0.01"
                    placeholder="0.00"
                    required
                >
            </div>

            <div class="kakebo-field">
                <label for="kakebo-date">Date</label>
                <input
                    type="date"
                    id="kakebo-date"
                    name="entry_date"
                    required
                >
            </div>

            <div class="kakebo-field kakebo-field--wide">
                <label for="kakebo-note">Description or note</label>
                <input
                    type="text"
                    id="kakebo-note"
                    name="note"
                    maxlength="255"
                    placeholder="e.g. Weekly groceries, transport, a book..."
                >
            </div>

            <div class="kakebo-actions">
                <button type="submit" id="kakebo-submit-btn" class="kakebo-btn">
                    Save entry
                </button>
            </div>
        </form>
    </section>

    <section class="kakebo-panel" aria-label="Entry history">
        <div class="kakebo-panel__header">
            <h3 class="kakebo-panel__title">Recorded entries</h3>

            <div class="kakebo-filter">
                <label for="kakebo-month-filter">Month:</label>
                <input
                    type="month"
                    id="kakebo-month-filter"
                    name="month"
                    value="<?php echo esc_attr( $current_month ); ?>"
                >
            </div>
        </div>

        <div class="kakebo-table-wrap">
            <table class="kakebo-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Category</th>
                        <th>Note</th>
                        <th class="kakebo-num">Amount</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="kakebo-entries-body">
                    <tr>
                        <td colspan="6" class="kakebo-empty">Loading entries...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="kakebo-panel" aria-label="Monthly goal and reflection">
        <div class="kakebo-panel__header">
            <h3 class="kakebo-panel__title">Monthly savings goal and reflection</h3>
            <span id="kakebo-goal-status" class="kakebo-goal-status">$0.00 goal</span>
        </div>

        <form id="kakebo-goal-form" class="kakebo-form">
            <div class="kakebo-field">
                <label for="kakebo-savings-goal">Monthly savings goal</label>
                <input
                    type="number"
                    id="kakebo-savings-goal"
                    name="savings_goal"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                >
            </div>

            <div class="kakebo-field kakebo-field--wide">
                <label for="kakebo-reflection-note">Monthly reflection (what worked, what would you adjust?)</label>
                <textarea
                    id="kakebo-reflection-note"
                    name="reflection_note"
                    rows="3"
                    maxlength="2000"
                    placeholder="e.g. I kept leisure spending in check, but I should plan extras better..."
                ></textarea>
            </div>

            <div class="kakebo-actions">
                <button type="submit" id="kakebo-goal-submit-btn" class="kakebo-btn">
                    Save goal and reflection
                </button>
            </div>
        </form>
    </section>
</div>