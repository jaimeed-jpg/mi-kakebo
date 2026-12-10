<?php
/**
 * Plugin Name: Mi Kakebo
 * Description: Personal record of income, expenses by category, and monthly reflection in Kakebo style from the frontend.
 * Version: 0.2.0
 * Author: Jaime Alvarez
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 * Text Domain: mi-kakebo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MI_KAKEBO_PATH', plugin_dir_path( __FILE__ ) );
define( 'MI_KAKEBO_URL', plugin_dir_url( __FILE__ ) );

require_once MI_KAKEBO_PATH . 'includes/db.php';
register_activation_hook( __FILE__, 'mi_kakebo_create_table' );

function mi_kakebo_enqueue_public_assets() {
    if ( ! is_singular() ) {
        return;
    }

    $post = get_post();
    if ( ! $post || ! has_shortcode( $post->post_content, 'mi_kakebo' ) ) {
        return;
    }

    wp_enqueue_style(
        'mi-kakebo-css',
        MI_KAKEBO_URL . 'assets/css/kakebo.css',
        array(),
        '0.2.0'
    );

    wp_enqueue_script(
        'mi-kakebo-js',
        MI_KAKEBO_URL . 'assets/js/kakebo.js',
        array(),
        '0.2.0',
        true
    );

    wp_localize_script(
        'mi-kakebo-js',
        'miKakeboConfig',
        array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'mi_kakebo_nonce' ),
        )
    );
}
add_action( 'wp_enqueue_scripts', 'mi_kakebo_enqueue_public_assets' );

function mi_kakebo_shortcode_handler() {
    if ( ! is_user_logged_in() ) {
        $login_url = wp_login_url( get_permalink() );
        return '<div class="kakebo-notice"><p>You must <a href="' . esc_url( $login_url ) . '">log in</a> to use your personal Kakebo.</p></div>';
    }

    ob_start();
    require MI_KAKEBO_PATH . 'public/kakebo-view.php';
    return ob_get_clean();
}
add_shortcode( 'mi_kakebo', 'mi_kakebo_shortcode_handler' );

function mi_kakebo_add_entry() {
    check_ajax_referer( 'mi_kakebo_nonce', 'nonce' );

    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'kakebo_entries';

    $entry_type = sanitize_text_field( wp_unslash( $_POST['entry_type'] ?? 'expense' ) );
    $category   = sanitize_key( wp_unslash( $_POST['category'] ?? 'survival' ) );
    $amount     = floatval( $_POST['amount'] ?? 0 );
    $entry_date = sanitize_text_field( wp_unslash( $_POST['entry_date'] ?? current_time( 'Y-m-d' ) ) );
    $note       = sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) );

    $allowed_types = array( 'income', 'expense' );
    if ( ! in_array( $entry_type, $allowed_types, true ) || $amount <= 0 ) {
        wp_send_json_error( array( 'message' => 'Invalid data' ), 400 );
    }

    $inserted = $wpdb->insert(
        $table_name,
        array(
            'user_id'    => get_current_user_id(),
            'entry_type' => $entry_type,
            'category'   => $category,
            'amount'     => $amount,
            'entry_date' => $entry_date,
            'note'       => $note,
        ),
        array( '%d', '%s', '%s', '%f', '%s', '%s' )
    );

    if ( false === $inserted ) {
        wp_send_json_error( array( 'message' => 'Failed to save' ), 500 );
    }

    wp_send_json_success( array( 'id' => $wpdb->insert_id ) );
}
add_action( 'wp_ajax_mi_kakebo_add_entry', 'mi_kakebo_add_entry' );

function mi_kakebo_get_entries() {
    check_ajax_referer( 'mi_kakebo_nonce', 'nonce' );

    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'kakebo_entries';
    $user_id    = get_current_user_id();

    $raw_month = isset( $_POST['month'] ) ? sanitize_text_field( wp_unslash( $_POST['month'] ) ) : '';

    if ( ! preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $raw_month ) ) {
        $raw_month = current_time( 'Y-m' );
    }

    $start_date = $raw_month . '-01';
    $end_date   = gmdate( 'Y-m-t', strtotime( $start_date . ' UTC' ) );

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id, entry_type, category, amount, entry_date, note
             FROM {$table_name}
             WHERE user_id = %d
               AND entry_date BETWEEN %s AND %s
             ORDER BY entry_date DESC, id DESC
             LIMIT 200",
            $user_id,
            $start_date,
            $end_date
        ),
        ARRAY_A
    );

    if ( false === $rows ) {
        wp_send_json_error( array( 'message' => 'Failed to load entries' ), 500 );
    }

    $category_labels = array(
        'survival'    => 'Survival',
        'optional'    => 'Leisure / Optional',
        'culture'     => 'Culture',
        'extra'       => 'Extras / Unforeseen',
        'income_main' => 'Main income',
    );

    $category_totals = array(
        'survival' => 0.0,
        'optional' => 0.0,
        'culture'  => 0.0,
        'extra'    => 0.0,
    );

    $income  = 0.0;
    $expense = 0.0;
    $entries = array();

    foreach ( $rows as $row ) {
        $amt = (float) $row['amount'];
        $cat = (string) $row['category'];

        if ( 'income' === $row['entry_type'] ) {
            $income += $amt;
        } else {
            $expense += $amt;
            if ( isset( $category_totals[ $cat ] ) ) {
                $category_totals[ $cat ] += $amt;
            }
        }

        $row['category_label']   = isset( $category_labels[ $cat ] ) ? $category_labels[ $cat ] : $cat;
        $row['amount_formatted'] = '$' . number_format( $amt, 2 );
        $entries[]               = $row;
    }

    $balance = $income - $expense;

    $categories_formatted = array();
    foreach ( $category_totals as $key => $sum ) {
        $categories_formatted[ $key ] = '$' . number_format( $sum, 2 );
    }

    wp_send_json_success(
        array(
            'month'      => $raw_month,
            'entries'    => $entries,
            'summary'    => array(
                'incomeFormatted'  => '$' . number_format( $income, 2 ),
                'expenseFormatted' => '$' . number_format( $expense, 2 ),
                'balanceFormatted' => '$' . number_format( $balance, 2 ),
            ),
            'categories' => $categories_formatted,
        )
    );
}
add_action( 'wp_ajax_mi_kakebo_get_entries', 'mi_kakebo_get_entries' );

function mi_kakebo_register_assets() {
    wp_register_style(
        'mi-kakebo-css',
        MI_KAKEBO_URL . 'assets/css/kakebo.css',
        array(),
        '0.2.0'
    );

    wp_register_script(
        'mi-kakebo-js',
        MI_KAKEBO_URL . 'assets/js/kakebo.js',
        array(),
        '0.2.0',
        true
    );

    wp_localize_script(
        'mi-kakebo-js',
        'miKakeboConfig',
        array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'mi_kakebo_nonce' ),
        )
    );
}
add_action( 'wp_enqueue_scripts', 'mi_kakebo_register_assets' );

function mi_kakebo_delete_entry() {
    check_ajax_referer( 'mi_kakebo_nonce', 'nonce' );

    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'kakebo_entries';
    $user_id    = get_current_user_id();
    $entry_id   = isset( $_POST['entry_id'] ) ? absint( $_POST['entry_id'] ) : 0;

    if ( $entry_id <= 0 ) {
        wp_send_json_error( array( 'message' => 'Invalid ID' ), 400 );
    }

    $deleted = $wpdb->delete(
        $table_name,
        array(
            'id'      => $entry_id,
            'user_id' => $user_id,
        ),
        array( '%d', '%d' )
    );

    if ( false === $deleted ) {
        wp_send_json_error( array( 'message' => 'Failed to delete' ), 500 );
    }

    if ( 0 === $deleted ) {
        wp_send_json_error( array( 'message' => 'Entry not found' ), 404 );
    }

    wp_send_json_success( array( 'deleted_id' => $entry_id ) );
}
add_action( 'wp_ajax_mi_kakebo_delete_entry', 'mi_kakebo_delete_entry' );
