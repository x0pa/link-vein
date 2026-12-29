<?php
/**
 * WordPress Admin UI for OpenLinks.
 * Zero external assets, zero paid keys, 100% local PHP + MySQL.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class OpenLinks_Admin {

    public static function register_menu(): void {
        add_menu_page(
            __( 'OpenLinks', 'openlinks' ),
            __( 'OpenLinks', 'openlinks' ),
            'manage_options',
            'openlinks',
            array( self::class, 'render_page' ),
            'dashicons-admin-links',
            81
        );
    }

    public static function render_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $notice = '';
        if ( isset( $_POST['openlinks_action'] ) && check_admin_referer( 'openlinks_admin_action' ) ) {
            $action = sanitize_key( wp_unslash( $_POST['openlinks_action'] ) );
            if ( $action === 'reindex' ) {
                $count  = OpenLinks_Engine::reindex_all();
                $notice = sprintf( __( 'Indexed %d published posts/pages.', 'openlinks' ), $count );
            } elseif ( $action === 'check_links' ) {
                $count  = OpenLinks_Engine::run_broken_check_batch( 25 );
                $notice = sprintf( __( 'Checked %d unique URLs.', 'openlinks' ), $count );
            } elseif ( $action === 'replace_url' ) {
                $old_u = isset( $_POST['old_url'] ) ? esc_url_raw( wp_unslash( $_POST['old_url'] ) ) : '';
                $new_u = isset( $_POST['new_url'] ) ? esc_url_raw( wp_unslash( $_POST['new_url'] ) ) : '';
                if ( $old_u && $new_u && $old_u !== $new_u ) {
                    $batch = wp_generate_uuid4();
                    $posts = get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'posts_per_page' => 500 ) );
                    $hits  = 0;
                    foreach ( $posts as $p ) {
                        $res = OpenLinks_Html_Mutator::replace_url( $p->post_content, $old_u, $new_u );
                        if ( $res['changed'] > 0 ) {
                            OpenLinks_Engine::save_snapshot( $batch, $p->ID, 'replace_url', $p->post_content, "Replaced {$old_u} -> {$new_u}" );
                            wp_update_post( array( 'ID' => $p->ID, 'post_content' => $res['html'] ) );
                            OpenLinks_Engine::index_post( $p->ID, $res['html'] );
                            $hits += $res['changed'];
                        }
                    }
                    $notice = sprintf( __( 'Replaced %d link(s). Undo batch: %s', 'openlinks' ), $hits, $batch );
                }
            } elseif ( $action === 'undo' && ! empty( $_POST['batch_id'] ) ) {
                $batch_id = sanitize_text_field( wp_unslash( $_POST['batch_id'] ) );
                $restored = OpenLinks_Engine::undo_batch( $batch_id );
                $notice   = sprintf( __( 'Restored %d post(s) to exact pre-edit HTML.', 'openlinks' ), $restored );
            }
        }

        global $wpdb;
        $links_table  = $wpdb->prefix . 'ol_links';
        $checks_table = $wpdb->prefix . 'ol_url_checks';
        $snaps_table  = $wpdb->prefix . 'ol_snapshots';

        $internal_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$links_table} WHERE is_internal = 1" );
        $external_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$links_table} WHERE is_internal = 0" );
        $broken_rows    = $wpdb->get_results( "SELECT * FROM {$checks_table} WHERE http_status >= 400 AND ignored = 0 LIMIT 25", ARRAY_A ) ?: array();
        $orphans        = OpenLinks_Engine::get_orphans();
        $recent_snaps   = $wpdb->get_results( "SELECT batch_id, action, summary, COUNT(*) AS cnt, MAX(created_at) AS created_at FROM {$snaps_table} GROUP BY batch_id, action, summary ORDER BY created_at DESC LIMIT 10", ARRAY_A ) ?: array();
        $export_url     = wp_nonce_url( rest_url( 'openlinks/v1/export' ), 'wp_rest' );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'OpenLinks — Free Internal Linking Studio', 'openlinks' ); ?></h1>
            <p><?php esc_html_e( '100% local PHP/MySQL · Zero subscriptions · Zero required AI credits.', 'openlinks' ); ?></p>

            <?php if ( $notice ) : ?>
                <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
            <?php endif; ?>

            <div style="display:flex;gap:12px;margin:16px 0;">
                <div class="card" style="min-width:140px;padding:12px 16px;"><strong><?php echo esc_html( (string) $internal_count ); ?></strong><br><?php esc_html_e( 'Internal Links', 'openlinks' ); ?></div>
                <div class="card" style="min-width:140px;padding:12px 16px;"><strong><?php echo esc_html( (string) $external_count ); ?></strong><br><?php esc_html_e( 'External Links', 'openlinks' ); ?></div>
                <div class="card" style="min-width:140px;padding:12px 16px;"><strong><?php echo esc_html( (string) count( $orphans ) ); ?></strong><br><?php esc_html_e( 'Orphan Pages', 'openlinks' ); ?></div>
                <div class="card" style="min-width:140px;padding:12px 16px;"><strong><?php echo esc_html( (string) count( $broken_rows ) ); ?></strong><br><?php esc_html_e( 'Broken URLs', 'openlinks' ); ?></div>
            </div>

            <form method="post" style="display:flex;gap:8px;margin-bottom:20px;">
                <?php wp_nonce_field( 'openlinks_admin_action' ); ?>
                <button class="button button-primary" name="openlinks_action" value="reindex"><?php esc_html_e( 'Re-Index All Posts', 'openlinks' ); ?></button>
                <button class="button" name="openlinks_action" value="check_links"><?php esc_html_e( 'Check Broken Links (Batch)', 'openlinks' ); ?></button>
                <a class="button" href="<?php echo esc_url( $export_url ); ?>" target="_blank"><?php esc_html_e( 'Export JSON for OpenLinks Desktop (Blood + Pora.UI)', 'openlinks' ); ?></a>
            </form>

            <h2><?php esc_html_e( 'Orphan Pages', 'openlinks' ); ?></h2>
            <table class="widefat striped">
                <thead><tr><th><?php esc_html_e( 'Title', 'openlinks' ); ?></th><th><?php esc_html_e( 'Slug', 'openlinks' ); ?></th><th><?php esc_html_e( 'Action', 'openlinks' ); ?></th></tr></thead>
                <tbody>
                <?php if ( empty( $orphans ) ) : ?>
                    <tr><td colspan="3"><?php esc_html_e( 'Zero orphan pages found.', 'openlinks' ); ?></td></tr>
                <?php else : ?>
                    <?php foreach ( $orphans as $o ) : ?>
                        <tr>
                            <td><?php echo esc_html( $o['post_title'] ); ?></td>
                            <td><code>/<?php echo esc_html( $o['post_name'] ); ?></code></td>
                            <td><a href="<?php echo esc_url( get_edit_post_link( (int) $o['ID'] ) ); ?>"><?php esc_html_e( 'Edit', 'openlinks' ); ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>

            <h2 style="margin-top:24px;"><?php esc_html_e( 'Site-Wide URL Changer (with Undo Snapshot)', 'openlinks' ); ?></h2>
            <form method="post" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <?php wp_nonce_field( 'openlinks_admin_action' ); ?>
                <input type="text" name="old_url" placeholder="/old-slug" class="regular-text" required>
                <input type="text" name="new_url" placeholder="/new-slug" class="regular-text" required>
                <button class="button button-secondary" name="openlinks_action" value="replace_url"><?php esc_html_e( 'Replace All', 'openlinks' ); ?></button>
            </form>

            <h2 style="margin-top:24px;"><?php esc_html_e( 'Undo Snapshots', 'openlinks' ); ?></h2>
            <table class="widefat striped">
                <thead><tr><th><?php esc_html_e( 'Summary', 'openlinks' ); ?></th><th><?php esc_html_e( 'Posts', 'openlinks' ); ?></th><th><?php esc_html_e( 'Action', 'openlinks' ); ?></th></tr></thead>
                <tbody>
                <?php if ( empty( $recent_snaps ) ) : ?>
                    <tr><td colspan="3"><?php esc_html_e( 'No mutation snapshots yet.', 'openlinks' ); ?></td></tr>
                <?php else : ?>
                    <?php foreach ( $recent_snaps as $sn ) : ?>
                        <tr>
                            <td><?php echo esc_html( $sn['summary'] ); ?></td>
                            <td><?php echo esc_html( (string) $sn['cnt'] ); ?></td>
                            <td>
                                <form method="post">
                                    <?php wp_nonce_field( 'openlinks_admin_action' ); ?>
                                    <input type="hidden" name="batch_id" value="<?php echo esc_attr( $sn['batch_id'] ); ?>">
                                    <button class="button button-small" name="openlinks_action" value="undo"><?php esc_html_e( 'Undo', 'openlinks' ); ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}
