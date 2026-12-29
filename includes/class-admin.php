<?php
/**
 * WordPress Admin UI for Link Vein.
 * Clean tabbed interface styled with Gallery White + Crimson accents scoped strictly to .lv-wrap.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Link_Vein_Admin {

    public static function register_menu(): void {
        add_menu_page(
            __( 'Link Vein', 'link-vein' ),
            __( 'Link Vein', 'link-vein' ),
            'manage_options',
            'link-vein',
            array( self::class, 'render_page' ),
            'dashicons-admin-links',
            81
        );
    }

    public static function enqueue_assets( string $hook ): void {
        if ( $hook !== 'toplevel_page_link-vein' ) {
            return;
        }
        wp_enqueue_style( 'link-vein-admin', LINK_VEIN_URL . 'assets/admin.css', array(), LINK_VEIN_VERSION );
    }

    public static function render_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        global $wpdb;

        $tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
        $notice  = '';
        $preview = null;

        if ( isset( $_POST['lv_action'] ) && check_admin_referer( 'lv_admin_action' ) ) {
            $action = sanitize_key( wp_unslash( $_POST['lv_action'] ) );
            if ( $action === 'reindex' ) {
                $count  = Link_Vein_Engine::reindex_all();
                $notice = sprintf( __( 'Indexed %d published posts/pages.', 'link-vein' ), $count );
            } elseif ( $action === 'check_links' ) {
                $count  = Link_Vein_Engine::run_broken_check_batch( 25 );
                $notice = sprintf( __( 'Checked %d unique URLs.', 'link-vein' ), $count );
            } elseif ( $action === 'insert_suggestion' ) {
                $src = isset( $_POST['source_id'] ) ? (int) $_POST['source_id'] : 0;
                $tgt = isset( $_POST['target_id'] ) ? (int) $_POST['target_id'] : 0;
                $anc = isset( $_POST['anchor'] ) ? sanitize_text_field( wp_unslash( $_POST['anchor'] ) ) : '';
                $ok  = Link_Vein_Engine::insert_suggestion( $src, $tgt, $anc );
                $notice = $ok ? __( 'Inserted internal link with Undo snapshot saved.', 'link-vein' ) : __( 'No safe match found outside headings, code, links, or shortcodes.', 'link-vein' );
            } elseif ( $action === 'ignore_url' && ! empty( $_POST['url_hash'] ) ) {
                $wpdb->update( $wpdb->prefix . 'lv_url_checks', array( 'ignored' => 1 ), array( 'url_hash' => sanitize_text_field( wp_unslash( $_POST['url_hash'] ) ) ) );
                $notice = __( 'Ignored URL from broken link counts.', 'link-vein' );
            } elseif ( $action === 'unlink_url' && ! empty( $_POST['url'] ) ) {
                $target_url = esc_url_raw( wp_unslash( $_POST['url'] ) );
                $batch      = wp_generate_uuid4();
                $posts      = get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'posts_per_page' => 500 ) );
                $hits       = 0;
                foreach ( $posts as $p ) {
                    $res = Link_Vein_Html_Mutator::unlink_url( $p->post_content, $target_url );
                    if ( $res['changed'] > 0 ) {
                        Link_Vein_Engine::save_snapshot( $batch, $p->ID, 'unlink_broken', $p->post_content, 'Unlinked ' . $target_url );
                        wp_update_post( array( 'ID' => $p->ID, 'post_content' => $res['html'] ) );
                        Link_Vein_Engine::index_post( $p->ID, $res['html'] );
                        $hits += $res['changed'];
                    }
                }
                $notice = sprintf( __( 'Unlinked %d broken link(s) while preserving anchor text. Undo snapshot saved.', 'link-vein' ), $hits );
            } elseif ( $action === 'preview_url' ) {
                $old_u   = isset( $_POST['old_url'] ) ? sanitize_text_field( wp_unslash( $_POST['old_url'] ) ) : '';
                $new_u   = isset( $_POST['new_url'] ) ? sanitize_text_field( wp_unslash( $_POST['new_url'] ) ) : '';
                $preview = array_merge( array( 'old' => $old_u, 'new' => $new_u ), Link_Vein_Engine::preview_url_replace( $old_u, $new_u ) );
            } elseif ( $action === 'replace_url' ) {
                $old_u = isset( $_POST['old_url'] ) ? sanitize_text_field( wp_unslash( $_POST['old_url'] ) ) : '';
                $new_u = isset( $_POST['new_url'] ) ? sanitize_text_field( wp_unslash( $_POST['new_url'] ) ) : '';
                if ( $old_u && $new_u && $old_u !== $new_u ) {
                    $batch = wp_generate_uuid4();
                    $posts = get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'posts_per_page' => 500 ) );
                    $hits  = 0;
                    foreach ( $posts as $p ) {
                        $res = Link_Vein_Html_Mutator::replace_url( $p->post_content, $old_u, $new_u );
                        if ( $res['changed'] > 0 ) {
                            Link_Vein_Engine::save_snapshot( $batch, $p->ID, 'replace_url', $p->post_content, "Replaced {$old_u} -> {$new_u}" );
                            wp_update_post( array( 'ID' => $p->ID, 'post_content' => $res['html'] ) );
                            Link_Vein_Engine::index_post( $p->ID, $res['html'] );
                            $hits += $res['changed'];
                        }
                    }
                    $notice = sprintf( __( 'Replaced %d link(s). Undo snapshot saved.', 'link-vein' ), $hits );
                }
            } elseif ( $action === 'add_rule' ) {
                $kw   = isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : '';
                $tid  = isset( $_POST['target_post_id'] ) ? (int) $_POST['target_post_id'] : 0;
                $max  = max( 1, isset( $_POST['max_per_post'] ) ? (int) $_POST['max_per_post'] : 1 );
                $turl = $tid ? get_permalink( $tid ) : '';
                if ( strlen( $kw ) >= 2 && $turl ) {
                    $wpdb->insert(
                        $wpdb->prefix . 'lv_autolinks',
                        array(
                            'keyword'        => $kw,
                            'target_post_id' => $tid,
                            'target_url'     => $turl,
                            'max_per_post'   => $max,
                            'skip_headings'  => 1,
                            'enabled'        => 1,
                        )
                    );
                    $notice = sprintf( __( 'Added auto-link rule for "%s".', 'link-vein' ), $kw );
                }
            } elseif ( $action === 'run_rule' && ! empty( $_POST['rule_id'] ) ) {
                $res    = Link_Vein_Engine::run_autolink_rule( (int) $_POST['rule_id'] );
                $notice = sprintf( __( 'Auto-linked %d link(s) across %d post(s).', 'link-vein' ), $res['links'], $res['posts'] );
            } elseif ( $action === 'undo' && ! empty( $_POST['batch_id'] ) ) {
                $restored = Link_Vein_Engine::undo_batch( sanitize_text_field( wp_unslash( $_POST['batch_id'] ) ) );
                $notice   = sprintf( __( 'Restored %d post(s) to exact pre-edit HTML.', 'link-vein' ), $restored );
            }
        }

        $links_table  = $wpdb->prefix . 'lv_links';
        $checks_table = $wpdb->prefix . 'lv_url_checks';
        $rules_table  = $wpdb->prefix . 'lv_autolinks';
        $snaps_table  = $wpdb->prefix . 'lv_snapshots';

        $internal_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$links_table} WHERE is_internal = 1" );
        $external_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$links_table} WHERE is_internal = 0" );
        $orphans        = Link_Vein_Engine::get_orphans();
        $broken_rows    = $wpdb->get_results( "SELECT * FROM {$checks_table} WHERE http_status >= 400 AND ignored = 0 LIMIT 50", ARRAY_A ) ?: array();
        $rules          = $wpdb->get_results( "SELECT * FROM {$rules_table} ORDER BY id DESC", ARRAY_A ) ?: array();
        $snaps          = $wpdb->get_results( "SELECT batch_id, action, summary, COUNT(*) AS cnt, MAX(created_at) AS created_at FROM {$snaps_table} GROUP BY batch_id, action, summary ORDER BY created_at DESC LIMIT 20", ARRAY_A ) ?: array();

        $tabs = array(
            'overview'    => __( 'Overview', 'link-vein' ),
            'orphans'     => sprintf( __( 'Orphans (%d)', 'link-vein' ), count( $orphans ) ),
            'suggestions' => __( 'Suggestions', 'link-vein' ),
            'broken'      => sprintf( __( 'Broken (%d)', 'link-vein' ), count( $broken_rows ) ),
            'url-changer' => __( 'URL Changer', 'link-vein' ),
            'autolinks'   => sprintf( __( 'Auto-Links (%d)', 'link-vein' ), count( $rules ) ),
            'equity'      => __( 'Equity & Anchors', 'link-vein' ),
            'snapshots'   => sprintf( __( 'Undo (%d)', 'link-vein' ), count( $snaps ) ),
        );
        ?>
        <div class="wrap lv-wrap">
            <div class="lv-header">
                <div class="lv-brand">
                    <span class="lv-logo">LV</span>
                    <div>
                        <h1><?php esc_html_e( 'Link Vein', 'link-vein' ); ?></h1>
                        <p class="lv-sub"><?php esc_html_e( '100% local PHP/MySQL · Zero subscriptions · Zero required AI credits', 'link-vein' ); ?></p>
                    </div>
                </div>
                <form method="post" class="lv-actions">
                    <?php wp_nonce_field( 'lv_admin_action' ); ?>
                    <button class="lv-btn lv-btn-primary" name="lv_action" value="reindex"><?php esc_html_e( 'Re-Index All Posts', 'link-vein' ); ?></button>
                    <button class="lv-btn lv-btn-outline" name="lv_action" value="check_links"><?php esc_html_e( 'Check Broken Links', 'link-vein' ); ?></button>
                </form>
            </div>

            <?php if ( $notice ) : ?>
                <div class="lv-alert lv-alert-success"><?php echo esc_html( $notice ); ?></div>
            <?php endif; ?>

            <nav class="lv-tabs" aria-label="<?php esc_attr_e( 'Link Vein sections', 'link-vein' ); ?>">
                <?php foreach ( $tabs as $slug => $label ) : ?>
                    <a class="lv-tab <?php echo $tab === $slug ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=link-vein&tab=' . $slug ) ); ?>">
                        <?php echo esc_html( $label ); ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if ( $tab === 'overview' ) : ?>
                <div class="lv-kpis">
                    <div class="lv-card"><span class="lv-kpi-label"><?php esc_html_e( 'Internal Links', 'link-vein' ); ?></span><strong class="lv-kpi-num"><?php echo esc_html( (string) $internal_count ); ?></strong></div>
                    <div class="lv-card"><span class="lv-kpi-label"><?php esc_html_e( 'External Links', 'link-vein' ); ?></span><strong class="lv-kpi-num"><?php echo esc_html( (string) $external_count ); ?></strong></div>
                    <div class="lv-card"><span class="lv-kpi-label"><?php esc_html_e( 'Orphan Pages', 'link-vein' ); ?></span><strong class="lv-kpi-num <?php echo count( $orphans ) > 0 ? 'lv-danger' : ''; ?>"><?php echo esc_html( (string) count( $orphans ) ); ?></strong></div>
                    <div class="lv-card"><span class="lv-kpi-label"><?php esc_html_e( 'Broken URLs', 'link-vein' ); ?></span><strong class="lv-kpi-num <?php echo count( $broken_rows ) > 0 ? 'lv-danger' : ''; ?>"><?php echo esc_html( (string) count( $broken_rows ) ); ?></strong></div>
                    <div class="lv-card"><span class="lv-kpi-label"><?php esc_html_e( 'Undo Batches', 'link-vein' ); ?></span><strong class="lv-kpi-num"><?php echo esc_html( (string) count( $snaps ) ); ?></strong></div>
                </div>
            <?php elseif ( $tab === 'orphans' ) : ?>
                <div class="lv-card">
                    <h2><?php esc_html_e( 'Orphan Pages', 'link-vein' ); ?></h2>
                    <table class="lv-table">
                        <thead><tr><th><?php esc_html_e( 'Title', 'link-vein' ); ?></th><th><?php esc_html_e( 'Slug', 'link-vein' ); ?></th><th><?php esc_html_e( 'Action', 'link-vein' ); ?></th></tr></thead>
                        <tbody>
                        <?php if ( empty( $orphans ) ) : ?>
                            <tr><td colspan="3"><?php esc_html_e( 'Zero orphan pages detected.', 'link-vein' ); ?></td></tr>
                        <?php else : ?>
                            <?php foreach ( $orphans as $o ) : ?>
                                <tr>
                                    <td><strong><?php echo esc_html( $o['post_title'] ); ?></strong></td>
                                    <td><code>/<?php echo esc_html( $o['post_name'] ); ?></code></td>
                                    <td><a class="lv-btn lv-btn-outline lv-btn-sm" href="<?php echo esc_url( get_edit_post_link( (int) $o['ID'] ) ); ?>"><?php esc_html_e( 'Edit Post', 'link-vein' ); ?></a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ( $tab === 'suggestions' ) : ?>
                <?php $suggestions = Link_Vein_Engine::get_suggestions( 25 ); ?>
                <div class="lv-stack">
                    <?php if ( empty( $suggestions ) ) : ?>
                        <div class="lv-card"><?php esc_html_e( 'No new internal link suggestions right now. Publish more posts or click Re-Index All Posts.', 'link-vein' ); ?></div>
                    <?php else : ?>
                        <?php foreach ( $suggestions as $sg ) : ?>
                            <div class="lv-card lv-row">
                                <div>
                                    <strong><?php echo esc_html( $sg['source_title'] . ' → ' . $sg['target_title'] ); ?></strong>
                                    <p class="lv-muted"><?php echo esc_html( $sg['context'] ); ?></p>
                                    <div class="lv-chips">
                                        <span class="lv-chip"><?php echo esc_html( 'Anchor: ' . $sg['anchor'] ); ?></span>
                                        <span class="lv-chip lv-chip-accent"><?php echo esc_html( $sg['score'] . '/100' ); ?></span>
                                    </div>
                                </div>
                                <form method="post">
                                    <?php wp_nonce_field( 'lv_admin_action' ); ?>
                                    <input type="hidden" name="source_id" value="<?php echo esc_attr( (string) $sg['source_id'] ); ?>">
                                    <input type="hidden" name="target_id" value="<?php echo esc_attr( (string) $sg['target_id'] ); ?>">
                                    <input type="hidden" name="anchor" value="<?php echo esc_attr( $sg['anchor'] ); ?>">
                                    <button class="lv-btn lv-btn-primary" name="lv_action" value="insert_suggestion"><?php esc_html_e( '+ Insert Link', 'link-vein' ); ?></button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php elseif ( $tab === 'broken' ) : ?>
                <div class="lv-card">
                    <h2><?php esc_html_e( 'Broken URLs', 'link-vein' ); ?></h2>
                    <table class="lv-table">
                        <thead><tr><th><?php esc_html_e( 'Status', 'link-vein' ); ?></th><th><?php esc_html_e( 'URL', 'link-vein' ); ?></th><th><?php esc_html_e( 'Action', 'link-vein' ); ?></th></tr></thead>
                        <tbody>
                        <?php if ( empty( $broken_rows ) ) : ?>
                            <tr><td colspan="3"><?php esc_html_e( 'No broken URLs recorded. Click Check Broken Links to scan.', 'link-vein' ); ?></td></tr>
                        <?php else : ?>
                            <?php foreach ( $broken_rows as $b ) : ?>
                                <tr>
                                    <td><span class="lv-chip lv-chip-danger">HTTP <?php echo esc_html( (string) $b['http_status'] ); ?></span></td>
                                    <td><?php echo esc_html( $b['url'] ); ?></td>
                                    <td>
                                        <form method="post" style="display:flex;gap:6px;">
                                            <?php wp_nonce_field( 'lv_admin_action' ); ?>
                                            <input type="hidden" name="url_hash" value="<?php echo esc_attr( $b['url_hash'] ); ?>">
                                            <input type="hidden" name="url" value="<?php echo esc_attr( $b['url'] ); ?>">
                                            <button class="lv-btn lv-btn-outline lv-btn-sm" name="lv_action" value="unlink_url"><?php esc_html_e( 'Unlink', 'link-vein' ); ?></button>
                                            <button class="lv-btn lv-btn-outline lv-btn-sm" name="lv_action" value="ignore_url"><?php esc_html_e( 'Ignore', 'link-vein' ); ?></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ( $tab === 'url-changer' ) : ?>
                <div class="lv-card">
                    <h2><?php esc_html_e( 'Site-Wide URL Changer', 'link-vein' ); ?></h2>
                    <p class="lv-muted"><?php esc_html_e( 'Updates matching href values inside <a> tags only, backed by a single batch Undo snapshot.', 'link-vein' ); ?></p>
                    <form method="post" class="lv-form-grid">
                        <?php wp_nonce_field( 'lv_admin_action' ); ?>
                        <input type="text" name="old_url" placeholder="/old-slug" value="<?php echo esc_attr( $preview['old'] ?? '' ); ?>" class="regular-text" required>
                        <input type="text" name="new_url" placeholder="/new-slug" value="<?php echo esc_attr( $preview['new'] ?? '' ); ?>" class="regular-text" required>
                        <button class="lv-btn lv-btn-outline" name="lv_action" value="preview_url"><?php esc_html_e( 'Dry-Run Preview', 'link-vein' ); ?></button>
                        <button class="lv-btn lv-btn-primary" name="lv_action" value="replace_url"><?php esc_html_e( 'Replace All', 'link-vein' ); ?></button>
                    </form>
                    <?php if ( $preview !== null ) : ?>
                        <div class="lv-alert" style="margin-top:12px;">
                            <?php echo esc_html( sprintf( __( 'Preview: %d link(s) across %d post(s) would change.', 'link-vein' ), $preview['links'], $preview['posts'] ) ); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php elseif ( $tab === 'autolinks' ) : ?>
                <div class="lv-card" style="margin-bottom:16px;">
                    <h2><?php esc_html_e( 'Add Keyword Auto-Link Rule', 'link-vein' ); ?></h2>
                    <form method="post" class="lv-form-grid">
                        <?php wp_nonce_field( 'lv_admin_action' ); ?>
                        <input type="text" name="keyword" placeholder="e.g. technical SEO" required>
                        <input type="number" name="target_post_id" placeholder="Target Post ID" min="1" required>
                        <input type="number" name="max_per_post" value="1" min="1" max="5">
                        <button class="lv-btn lv-btn-primary" name="lv_action" value="add_rule"><?php esc_html_e( 'Add Rule', 'link-vein' ); ?></button>
                    </form>
                </div>
                <div class="lv-stack">
                    <?php foreach ( $rules as $r ) : ?>
                        <div class="lv-card lv-row">
                            <div>
                                <strong><?php echo esc_html( '"' . $r['keyword'] . '" → ' . $r['target_url'] ); ?></strong>
                                <p class="lv-muted"><?php echo esc_html( sprintf( __( 'Max %d/post · Skips headings, code, attributes & shortcodes', 'link-vein' ), $r['max_per_post'] ) ); ?></p>
                            </div>
                            <form method="post">
                                <?php wp_nonce_field( 'lv_admin_action' ); ?>
                                <input type="hidden" name="rule_id" value="<?php echo esc_attr( (string) $r['id'] ); ?>">
                                <button class="lv-btn lv-btn-outline" name="lv_action" value="run_rule"><?php esc_html_e( 'Run Rule', 'link-vein' ); ?></button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php elseif ( $tab === 'equity' ) : ?>
                <?php
                $equity = Link_Vein_Engine::get_equity_report();
                $cannib = Link_Vein_Engine::get_cannibalization_report();
                ?>
                <div class="lv-card" style="margin-bottom:16px;">
                    <h2><?php esc_html_e( 'Link Equity (PageRank-style Score)', 'link-vein' ); ?></h2>
                    <table class="lv-table">
                        <thead><tr><th><?php esc_html_e( 'Post', 'link-vein' ); ?></th><th><?php esc_html_e( 'In / Out', 'link-vein' ); ?></th><th><?php esc_html_e( 'Score', 'link-vein' ); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ( $equity as $eq ) : ?>
                            <tr>
                                <td><?php echo esc_html( $eq['title'] ); ?></td>
                                <td><?php echo esc_html( $eq['inbound'] . ' / ' . $eq['outbound'] ); ?></td>
                                <td><span class="lv-chip <?php echo $eq['inbound'] === 0 ? 'lv-chip-danger' : 'lv-chip-accent'; ?>"><?php echo esc_html( $eq['score'] . '/100' ); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="lv-card">
                    <h2><?php esc_html_e( 'Anchor Cannibalization', 'link-vein' ); ?></h2>
                    <?php if ( empty( $cannib ) ) : ?>
                        <p class="lv-muted"><?php esc_html_e( 'Clean! No identical anchor text points to multiple different internal URLs.', 'link-vein' ); ?></p>
                    <?php else : ?>
                        <?php foreach ( $cannib as $c ) : ?>
                            <div class="lv-alert" style="margin-bottom:8px;">
                                <strong><?php echo esc_html( '"' . $c['anchor_text'] . '" → ' . $c['target_count'] . ' URLs (' . $c['uses'] . ' uses)' ); ?></strong><br>
                                <span><?php echo esc_html( $c['urls'] ); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php elseif ( $tab === 'snapshots' ) : ?>
                <div class="lv-card">
                    <h2><?php esc_html_e( 'Undo Snapshots', 'link-vein' ); ?></h2>
                    <table class="lv-table">
                        <thead><tr><th><?php esc_html_e( 'Summary', 'link-vein' ); ?></th><th><?php esc_html_e( 'Posts', 'link-vein' ); ?></th><th><?php esc_html_e( 'Action', 'link-vein' ); ?></th></tr></thead>
                        <tbody>
                        <?php if ( empty( $snaps ) ) : ?>
                            <tr><td colspan="3"><?php esc_html_e( 'No mutation snapshots yet.', 'link-vein' ); ?></td></tr>
                        <?php else : ?>
                            <?php foreach ( $snaps as $sn ) : ?>
                                <tr>
                                    <td><?php echo esc_html( $sn['summary'] ); ?></td>
                                    <td><?php echo esc_html( (string) $sn['cnt'] ); ?></td>
                                    <td>
                                        <form method="post">
                                            <?php wp_nonce_field( 'lv_admin_action' ); ?>
                                            <input type="hidden" name="batch_id" value="<?php echo esc_attr( $sn['batch_id'] ); ?>">
                                            <button class="lv-btn lv-btn-outline lv-btn-sm" name="lv_action" value="undo"><?php esc_html_e( 'Undo', 'link-vein' ); ?></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
}
