<?php
/**
 * Uninstall cleanup for Link Vein.
 * Only drops custom tables; never alters your posts or content.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;
$tables = array(
    $wpdb->prefix . 'lv_links',
    $wpdb->prefix . 'lv_url_checks',
    $wpdb->prefix . 'lv_autolinks',
    $wpdb->prefix . 'lv_snapshots',
);

foreach ( $tables as $table ) {
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $wpdb->query( "DROP TABLE IF EXISTS {$table}" );
}

wp_clear_scheduled_hook( 'link_vein_cron_check' );
