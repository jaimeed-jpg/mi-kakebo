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
                Registro diario de ingresos y gastos de <?php echo esc_html( $current_user->display_name ); ?>
            </p>
        </div>
        <span id="kakebo-status" class="kakebo-status" aria-live="polite"></span>
    </header>

    <section class="kakebo-summary" aria-label="Resumen de movimientos">
        <article class="kakebo-card kakebo-card--income">
            <span class="kakebo-card__label">Ingresos</span>
            <strong id="kakebo-total-income" class="kakebo-card__value">$0.00</strong>
        </article>

        <article class="kakebo-card kakebo-card--expense">
            <span class="kakebo-card__label">Gastos</span>
            <strong id="kakebo-total-expense" class="kakebo-card__value">$0.00</strong>
        </article>

        <article class="kakebo-card kakebo-card--balance">
            <span class="kakebo-card__label">Saldo disponible</span>
            <strong id="kakebo-balance" class="kakebo-card__value">$0.00</strong>
        </article>
    </section>

    <section class="kakebo-categories" aria-label="Gastos por categoría Kakebo">
        <div class="kakebo-cat-item">
            <span>Supervivencia</span>
            <strong id="kakebo-cat-survival">$0.00</strong>
        </div>
        <div class="kakebo-cat-item">
            <span>Ocio / Opcionales</span>
            <strong id="kakebo-cat-optional">$0.00</strong>
        </div>
        <div class="kakebo-cat-item">
            <span>Cultura</span>
            <strong id="kakebo-cat-culture">$0.00</strong>
        </div>
        <div class="kakebo-cat-item">
            <span>Extras</span>
            <strong id="kakebo-cat-extra">$0.00</strong>
        </div>
    </section>

    <section class="kakebo-panel" aria-label="Nuevo movimiento">
        <h3 class="kakebo-panel__title">Registrar movimiento</h3>

        <form id="kakebo-entry-form" class="kakebo-form">
            <div class="kakebo-field">
                <label for="kakebo-type">Tipo</label>
                <select id="kakebo-type" name="entry_type" required>
                    <option value="expense">Gasto</option>
                    <option value="income">Ingreso</option>
                </select>
            </div>

            <div class="kakebo-field">
                <label for="kakebo-category">Categoría Kakebo</label>
                <select id="kakebo-category" name="category" required>
                    <option value="survival">Supervivencia (hogar, comida, salud)</option>
                    <option value="optional">Ocio / Opcionales</option>
                    <option value="culture">Cultura (libros, cursos, formación)</option>
                    <option value="extra">Extras / Imprevistos</option>
                    <option value="income_main">Ingreso principal</option>
                </select>
            </div>

            <div class="kakebo-field">
                <label for="kakebo-amount">Monto</label>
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
                <label for="kakebo-date">Fecha</label>
                <input
                    type="date"
                    id="kakebo-date"
                    name="entry_date"
                    required
                >
            </div>

            <div class="kakebo-field kakebo-field--wide">
                <label for="kakebo-note">Concepto o nota</label>
                <input
                    type="text"
                    id="kakebo-note"
                    name="note"
                    maxlength="255"
                    placeholder="Ej. Mercado semanal, transporte, libro..."
                >
            </div>

            <div class="kakebo-actions">
                <button type="submit" id="kakebo-submit-btn" class="kakebo-btn">
                    Guardar registro
                </button>
            </div>
        </form>
    </section>

    <section class="kakebo-panel" aria-label="Historial de movimientos">
        <div class="kakebo-panel__header">
            <h3 class="kakebo-panel__title">Movimientos registrados</h3>

            <div class="kakebo-filter">
                <label for="kakebo-month-filter">Mes:</label>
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
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Categoría</th>
                        <th>Nota</th>
                        <th class="kakebo-num">Monto</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="kakebo-entries-body">
                    <tr>
                        <td colspan="6" class="kakebo-empty">Cargando movimientos...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="kakebo-panel" aria-label="Meta y reflexión mensual">
        <div class="kakebo-panel__header">
            <h3 class="kakebo-panel__title">Meta de ahorro y reflexión mensual</h3>
            <span id="kakebo-goal-status" class="kakebo-goal-status">$0.00 de meta</span>
        </div>

        <form id="kakebo-goal-form" class="kakebo-form">
            <div class="kakebo-field">
                <label for="kakebo-savings-goal">Meta de ahorro del mes</label>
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
                <label for="kakebo-reflection-note">Reflexión mensual (¿qué funcionó, qué ajustarías?)</label>
                <textarea
                    id="kakebo-reflection-note"
                    name="reflection_note"
                    rows="3"
                    maxlength="2000"
                    placeholder="Ej. Controlé bien los gastos de ocio, pero debo planificar mejor los extras..."
                ></textarea>
            </div>

            <div class="kakebo-actions">
                <button type="submit" id="kakebo-goal-submit-btn" class="kakebo-btn">
                    Guardar meta y reflexión
                </button>
            </div>
        </form>
    </section>
</div>