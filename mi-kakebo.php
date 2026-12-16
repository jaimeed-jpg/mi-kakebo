<?php
/**
 * Plugin Name: Mi Kakebo
 * Description: Personal income and expense tracking by category with monthly Kakebo-style reflection, rendered on the frontend.
 * Version: 0.4.0
 * Author: Jaime Alvarez
 * Text Domain: mi-kakebo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MI_KAKEBO_VERSION', '0.4.0' );
define( 'MI_KAKEBO_PATH', plugin_dir_path( __FILE__ ) );
define( 'MI_KAKEBO_URL', plugin_dir_url( __FILE__ ) );

require_once MI_KAKEBO_PATH . 'includes/db.php';

function mi_kakebo_activate() {
    mi_kakebo_create_table();
    update_option( 'mi_kakebo_version', MI_KAKEBO_VERSION );
}
register_activation_hook( __FILE__, 'mi_kakebo_activate' );

/**
 * Runs the table installer again when the plugin files are updated, so new
 * tables and columns are created without requiring a manual reactivation.
 */
function mi_kakebo_maybe_upgrade() {
    if ( MI_KAKEBO_VERSION === get_option( 'mi_kakebo_version' ) ) {
        return;
    }

    mi_kakebo_create_table();
    update_option( 'mi_kakebo_version', MI_KAKEBO_VERSION );
}
add_action( 'plugins_loaded', 'mi_kakebo_maybe_upgrade' );

function mi_kakebo_get_category_labels() {
    return array(
        'survival'    => 'Survival',
        'optional'    => 'Leisure / Optional',
        'culture'     => 'Culture',
        'extra'       => 'Extras / Unforeseen',
        'income_main' => 'Main income',
    );
}

function mi_kakebo_normalize_month( $raw_month ) {
    $month = sanitize_text_field( (string) $raw_month );
    if ( ! preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $month ) ) {
        return current_time( 'Y-m' );
    }
    return $month;
}

function mi_kakebo_build_month_payload( $user_id, $raw_month ) {
    global $wpdb;

    $table_name = $wpdb->prefix . 'kakebo_entries';
    $user_id    = (int) $user_id;
    $month      = mi_kakebo_normalize_month( $raw_month );

    $start_date = $month . '-01';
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
        return new WP_Error( 'db_error', 'Could not load entries', array( 'status' => 500 ) );
    }

    $category_labels = mi_kakebo_get_category_labels();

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

    $goals_table = $wpdb->prefix . 'kakebo_monthly_goals';
    $goal_row    = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT savings_goal, reflection_note
             FROM {$goals_table}
             WHERE user_id = %d
               AND month_key = %s
             LIMIT 1",
            $user_id,
            $month
        ),
        ARRAY_A
    );

    $savings_goal    = $goal_row ? (float) $goal_row['savings_goal'] : 0.0;
    $reflection_note = $goal_row ? (string) $goal_row['reflection_note'] : '';
    $goal_diff       = $balance - $savings_goal;

    return array(
        'month'      => $month,
        'entries'    => $entries,
        'summary'    => array(
            'incomeFormatted'  => '$' . number_format( $income, 2 ),
            'expenseFormatted' => '$' . number_format( $expense, 2 ),
            'balanceFormatted' => '$' . number_format( $balance, 2 ),
        ),
        'categories' => $categories_formatted,
        'goal'       => array(
            'monthKey'             => $month,
            'savingsGoal'          => number_format( $savings_goal, 2, '.', '' ),
            'savingsGoalFormatted' => '$' . number_format( $savings_goal, 2 ),
            'reflectionNote'       => $reflection_note,
            'differenceAmount'     => $goal_diff,
            'differenceFormatted'  => ( $goal_diff < 0 ? '-' : '' ) . '$' . number_format( abs( $goal_diff ), 2 ),
            'goalReached'          => $balance >= $savings_goal,
        ),
    );
}

function mi_kakebo_enqueue_public_assets() {
    if ( ! is_singular() ) {
        return;
    }

    $post = get_post();
    if ( ! $post || ! has_shortcode( $post->post_content, 'mi_kakebo' ) ) {
        return;
    }

    $css_path = MI_KAKEBO_PATH . 'assets/css/kakebo.css';
    $js_path  = MI_KAKEBO_PATH . 'assets/js/kakebo.js';

    $css_ver = file_exists( $css_path ) ? (string) filemtime( $css_path ) : MI_KAKEBO_VERSION;
    $js_ver  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : MI_KAKEBO_VERSION;

    wp_enqueue_style(
        'mi-kakebo-css',
        MI_KAKEBO_URL . 'assets/css/kakebo.css',
        array(),
        $css_ver
    );

    wp_enqueue_script(
        'mi-kakebo-js',
        MI_KAKEBO_URL . 'assets/js/kakebo.js',
        array(),
        $js_ver,
        true
    );

    wp_localize_script(
        'mi-kakebo-js',
        'miKakeboConfig',
        array(
            'restUrl'   => esc_url_raw( rest_url( 'mi-kakebo/v1' ) ),
            'restNonce' => wp_create_nonce( 'wp_rest' ),
        )
    );
}
add_action( 'wp_enqueue_scripts', 'mi_kakebo_enqueue_public_assets' );

function mi_kakebo_shortcode_handler() {
    if ( ! is_user_logged_in() ) {
        $login_url = wp_login_url( get_permalink() );
        return '<div class="kakebo-notice"><p>You need to <a href="' . esc_url( $login_url ) . '">log in</a> to use your personal Kakebo.</p></div>';
    }

    ob_start();
    require MI_KAKEBO_PATH . 'public/kakebo-view.php';
    return ob_get_clean();
}
add_shortcode( 'mi_kakebo', 'mi_kakebo_shortcode_handler' );

function mi_kakebo_register_rest_routes() {
    register_rest_route(
        'mi-kakebo/v1',
        '/entries',
        array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => 'mi_kakebo_rest_get_entries',
                'permission_callback' => 'mi_kakebo_rest_can_access_user_data',
                'args'                => array(
                    'month' => array(
                        'required'          => false,
                        'default'           => current_time( 'Y-m' ),
                        'sanitize_callback' => 'sanitize_text_field',
                        'validate_callback' => function ( $param ) {
                            return is_string( $param ) && preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $param );
                        },
                    ),
                ),
            ),
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => 'mi_kakebo_rest_add_entry',
                'permission_callback' => 'mi_kakebo_rest_can_access_user_data',
                'args'                => array(
                    'entry_type' => array(
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                        'validate_callback' => function ( $param ) {
                            return in_array( $param, array( 'income', 'expense' ), true );
                        },
                    ),
                    'category'   => array(
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_key',
                        'validate_callback' => function ( $param ) {
                            return array_key_exists( $param, mi_kakebo_get_category_labels() );
                        },
                    ),
                    'amount'     => array(
                        'required'          => true,
                        'validate_callback' => function ( $param ) {
                            return is_numeric( $param ) && floatval( $param ) > 0;
                        },
                    ),
                    'entry_date' => array(
                        'required'          => false,
                        'default'           => current_time( 'Y-m-d' ),
                        'sanitize_callback' => 'sanitize_text_field',
                        'validate_callback' => function ( $param ) {
                            return is_string( $param ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $param );
                        },
                    ),
                    'note'       => array(
                        'required'          => false,
                        'default'           => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
            ),
        )
    );

    register_rest_route(
        'mi-kakebo/v1',
        '/entries/(?P<id>\d+)',
        array(
            'methods'             => WP_REST_Server::DELETABLE,
            'callback'            => 'mi_kakebo_rest_delete_entry',
            'permission_callback' => 'mi_kakebo_rest_can_access_user_data',
            'args'                => array(
                'id' => array(
                    'required'          => true,
                    'validate_callback' => function ( $param ) {
                        return is_numeric( $param ) && (int) $param > 0;
                    },
                ),
            ),
        )
    );

    register_rest_route(
        'mi-kakebo/v1',
        '/goal',
        array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => 'mi_kakebo_rest_save_goal',
            'permission_callback' => 'mi_kakebo_rest_can_access_user_data',
            'args'                => array(
                'month'           => array(
                    'required'          => false,
                    'default'           => current_time( 'Y-m' ),
                    'sanitize_callback' => 'sanitize_text_field',
                    'validate_callback' => function ( $param ) {
                        return is_string( $param ) && preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $param );
                    },
                ),
                'savings_goal'    => array(
                    'required'          => true,
                    'validate_callback' => function ( $param ) {
                        return is_numeric( $param ) && floatval( $param ) >= 0;
                    },
                ),
                'reflection_note' => array(
                    'required'          => false,
                    'default'           => '',
                    'sanitize_callback' => 'sanitize_textarea_field',
                ),
            ),
        )
    );
}
add_action( 'rest_api_init', 'mi_kakebo_register_rest_routes' );

function mi_kakebo_rest_can_access_user_data() {
    if ( ! is_user_logged_in() ) {
        return new WP_Error(
            'rest_forbidden',
            'You must be logged in to view your entries.',
            array( 'status' => 401 )
        );
    }

    return true;
}

function mi_kakebo_rest_get_entries( WP_REST_Request $request ) {
    $payload = mi_kakebo_build_month_payload( get_current_user_id(), $request->get_param( 'month' ) );

    if ( is_wp_error( $payload ) ) {
        return $payload;
    }

    return new WP_REST_Response( $payload, 200 );
}

function mi_kakebo_rest_add_entry( WP_REST_Request $request ) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'kakebo_entries';

    $inserted = $wpdb->insert(
        $table_name,
        array(
            'user_id'    => get_current_user_id(),
            'entry_type' => $request->get_param( 'entry_type' ),
            'category'   => $request->get_param( 'category' ),
            'amount'     => floatval( $request->get_param( 'amount' ) ),
            'entry_date' => $request->get_param( 'entry_date' ),
            'note'       => $request->get_param( 'note' ),
        ),
        array( '%d', '%s', '%s', '%f', '%s', '%s' )
    );

    if ( false === $inserted ) {
        return new WP_Error( 'db_error', 'Could not save the entry.', array( 'status' => 500 ) );
    }

    return new WP_REST_Response(
        array(
            'id'      => (int) $wpdb->insert_id,
            'message' => 'Entry saved.',
        ),
        201
    );
}

function mi_kakebo_rest_delete_entry( WP_REST_Request $request ) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'kakebo_entries';
    $user_id    = get_current_user_id();
    $entry_id   = (int) $request->get_param( 'id' );

    $deleted = $wpdb->delete(
        $table_name,
        array(
            'id'      => $entry_id,
            'user_id' => $user_id,
        ),
        array( '%d', '%d' )
    );

    if ( false === $deleted ) {
        return new WP_Error( 'db_error', 'Could not delete the entry.', array( 'status' => 500 ) );
    }

    if ( 0 === $deleted ) {
        return new WP_Error( 'not_found', 'Entry not found.', array( 'status' => 404 ) );
    }

    return new WP_REST_Response(
        array(
            'deleted_id' => $entry_id,
            'message'    => 'Entry deleted.',
        ),
        200
    );
}

function mi_kakebo_rest_save_goal( WP_REST_Request $request ) {
    global $wpdb;
    $goals_table = $wpdb->prefix . 'kakebo_monthly_goals';
    $user_id     = get_current_user_id();

    $raw_month       = mi_kakebo_normalize_month( $request->get_param( 'month' ) );
    $savings_goal    = floatval( $request->get_param( 'savings_goal' ) );
    $reflection_note = $request->get_param( 'reflection_note' );

    $existing_id = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT id
             FROM {$goals_table}
             WHERE user_id = %d
               AND month_key = %s
             LIMIT 1",
            $user_id,
            $raw_month
        )
    );

    if ( $existing_id ) {
        $saved = $wpdb->update(
            $goals_table,
            array(
                'savings_goal'    => $savings_goal,
                'reflection_note' => $reflection_note,
            ),
            array(
                'id'        => (int) $existing_id,
                'user_id'   => $user_id,
                'month_key' => $raw_month,
            ),
            array( '%f', '%s' ),
            array( '%d', '%d', '%s' )
        );
    } else {
        $saved = $wpdb->insert(
            $goals_table,
            array(
                'user_id'         => $user_id,
                'month_key'       => $raw_month,
                'savings_goal'    => $savings_goal,
                'reflection_note' => $reflection_note,
            ),
            array( '%d', '%s', '%f', '%s' )
        );
    }

    if ( false === $saved ) {
        return new WP_Error( 'db_error', 'Could not save the goal and reflection.', array( 'status' => 500 ) );
    }

    return new WP_REST_Response(
        array(
            'message' => 'Goal and reflection saved.',
            'month'   => $raw_month,
        ),
        200
    );
}