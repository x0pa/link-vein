<?php
/**
 * Plugin Name:       Link Vein — Free Internal Linking Studio
 * Plugin URI:        https://github.com/x0pa/link-vein
 * Description:       100% free, local-first internal linking plugin: orphan page finder, local BM25 link suggestions, safe DOM insertion with undo snapshots, broken link tracker, URL changer, auto-link rules, link equity scoring, and anchor cannibalization reports. Zero AI credits required.
 * Version:           0.1.0
 * Requires at least: 6.2
 * Requires PHP:      8.0
 * Author:            Link Vein Contributors
 * Author URI:        https://x0pa.github.io/link-vein/
 * License:           GPL-2.0-or-later
 * Text Domain:       openlinks
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'OPENLINKS_VERSION', '0.1.0' );
define( 'OPENLINKS_DIR', plugin_dir_path( __FILE__ ) );
define( 'OPENLINKS_URL', plugin_dir_url( __FILE__ ) );

require_once OPENLINKS_DIR . 'includes/class-html-mutator.php';
require_once OPENLINKS_DIR . 'includes/class-engine.php';
require_once OPENLINKS_DIR . 'includes/class-admin.php';

/**
 * Create custom database tables on activation.
 */
function openlinks_activate(): void {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $links_table = $wpdb->prefix . 'ol_links';
    $sql_links   = "CREATE TABLE {$links_table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        source_post_id BIGINT UNSIGNED NOT NULL,
        target_post_id BIGINT UNSIGNED NULL,
        url VARCHAR(2048) NOT NULL,
        url_hash CHAR(32) NOT NULL,
        anchor_text VARCHAR(512) NOT NULL,
        anchor_hash CHAR(32) NOT NULL,
        is_internal TINYINT(1) NOT NULL DEFAULT 0,
        is_nofollow TINYINT(1) NOT NULL DEFAULT 0,
        origin VARCHAR(20) NOT NULL DEFAULT 'manual',
        created_at DATETIME NOT NULL,
        PRIMARY KEY  (id),
        KEY source_post_id (source_post_id),
        KEY target_post_id (target_post_id),
        KEY url_hash (url_hash),
        KEY anchor_hash (anchor_hash),
        KEY is_internal (is_internal)
    ) {$charset};";

    $checks_table = $wpdb->prefix . 'ol_url_checks';
    $sql_checks   = "CREATE TABLE {$checks_table} (
        url_hash CHAR(32) NOT NULL,
        url VARCHAR(2048) NOT NULL,
        is_internal TINYINT(1) NOT NULL DEFAULT 0,
        http_status SMALLINT UNSIGNED NULL,
        final_url VARCHAR(2048) NULL,
        redirect_hops TINYINT UNSIGNED NOT NULL DEFAULT 0,
        fail_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
        ignored TINYINT(1) NOT NULL DEFAULT 0,
        checked_at DATETIME NOT NULL,
        PRIMARY KEY  (url_hash),
        KEY http_status (http_status),
        KEY is_internal (is_internal)
    ) {$charset};";

    $rules_table = $wpdb->prefix . 'ol_autolinks';
    $sql_rules   = "CREATE TABLE {$rules_table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        keyword VARCHAR(191) NOT NULL,
        target_post_id BIGINT UNSIGNED NOT NULL,
        target_url VARCHAR(2048) NOT NULL,
        max_per_post TINYINT UNSIGNED NOT NULL DEFAULT 1,
        skip_headings TINYINT(1) NOT NULL DEFAULT 1,
        enabled TINYINT(1) NOT NULL DEFAULT 1,
        exclude_post_ids TEXT NULL,
        PRIMARY KEY  (id)
    ) {$charset};";

    $snaps_table = $wpdb->prefix . 'ol_snapshots';
    $sql_snaps   = "CREATE TABLE {$snaps_table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        batch_id CHAR(36) NOT NULL,
        post_id BIGINT UNSIGNED NOT NULL,
        action VARCHAR(64) NOT NULL,
        previous_content LONGTEXT NOT NULL,
        summary VARCHAR(255) NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        PRIMARY KEY  (id),
        KEY batch_id (batch_id),
        KEY post_id (post_id)
    ) {$charset};";

    dbDelta( $sql_links );
    dbDelta( $sql_checks );
    dbDelta( $sql_rules );
    dbDelta( $sql_snaps );

    if ( ! wp_next_scheduled( 'openlinks_cron_check' ) ) {
        wp_schedule_event( time() + 300, 'hourly', 'openlinks_cron_check' );
    }
}
register_activation_hook( __FILE__, 'openlinks_activate' );

function openlinks_deactivate(): void {
    wp_clear_scheduled_hook( 'openlinks_cron_check' );
}
register_deactivation_hook( __FILE__, 'openlinks_deactivate' );

add_action( 'save_post', array( 'OpenLinks_Engine', 'on_save_post' ), 20, 2 );
add_action( 'trashed_post', array( 'OpenLinks_Engine', 'on_delete_post' ), 10, 1 );
add_action( 'deleted_post', array( 'OpenLinks_Engine', 'on_delete_post' ), 10, 1 );
add_action( 'openlinks_cron_check', array( 'OpenLinks_Engine', 'run_broken_check_batch' ) );
add_action( 'rest_api_init', array( 'OpenLinks_Engine', 'register_rest_routes' ) );
add_action( 'admin_menu', array( 'OpenLinks_Admin', 'register_menu' ) );
