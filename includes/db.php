<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function mi_kakebo_create_table() {
    global $wpdb;

    $entries_table   = $wpdb->prefix . 'kakebo_entries';
    $goals_table     = $wpdb->prefix . 'kakebo_monthly_goals';
    $charset_collate = $wpdb->get_charset_collate();

    $sql_entries = "CREATE TABLE {$entries_table} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        entry_type varchar(20) NOT NULL,
        category varchar(30) NOT NULL,
        amount decimal(12,2) NOT NULL,
        entry_date date NOT NULL,
        note varchar(255) DEFAULT '',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY user_date_idx (user_id, entry_date)
    ) {$charset_collate};";

    $sql_goals = "CREATE TABLE {$goals_table} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        month_key char(7) NOT NULL,
        savings_goal decimal(12,2) NOT NULL DEFAULT 0.00,
        reflection_note text,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY user_month_idx (user_id, month_key)
    ) {$charset_collate};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql_entries );
    dbDelta( $sql_goals );
}