<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function mi_kakebo_create_table() {
    global $wpdb;

    $table_name      = $wpdb->prefix . 'kakebo_entries';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE {$table_name} (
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

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
}