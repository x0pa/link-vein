<?php
/**
 * OpenLinks core engine: indexing, orphans, BM25/keyword suggestions, broken link checks,
 * snapshots/undo, URL changer, auto-linker rules, PageRank equity, cannibalization, REST API.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class OpenLinks_Engine {

    public static function on_save_post( int $post_id, WP_Post $post ): void {
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
            return;
        }
        if ( $post->post_status !== 'publish' ) {
            self::on_delete_post( $post_id );
            return;
        }
        self::index_post( $post_id, $post->post_content );
    }

    public static function on_delete_post( int $post_id ): void {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'ol_links', array( 'source_post_id' => $post_id ), array( '%d' ) );
    }

    public static function index_post( int $post_id, string $html ): void {
        global $wpdb;
        $table    = $wpdb->prefix . 'ol_links';
        $site_url = home_url();
        $now      = current_time( 'mysql' );

        $wpdb->delete( $table, array( 'source_post_id' => $post_id ), array( '%d' ) );
        $raw_links = OpenLinks_Html_Mutator::extract_links( $html );

        foreach ( $raw_links as $rl ) {
            $url         = $rl['url'];
            $is_internal = str_starts_with( $url, '/' ) || str_starts_with( $url, $site_url );
            $target_id   = null;
            if ( $is_internal ) {
                $full      = str_starts_with( $url, '/' ) ? home_url( $url ) : $url;
                $resolved  = url_to_postid( $full );
                $target_id = $resolved > 0 ? $resolved : null;
            }
            $wpdb->insert(
                $table,
                array(
                    'source_post_id' => $post_id,
                    'target_post_id' => $target_id,
                    'url'            => $url,
                    'url_hash'       => md5( $url ),
                    'anchor_text'    => mb_substr( $rl['anchor'], 0, 512 ),
                    'anchor_hash'    => md5( strtolower( trim( $rl['anchor'] ) ) ),
                    'is_internal'    => $is_internal ? 1 : 0,
                    'is_nofollow'    => $rl['is_nofollow'] ? 1 : 0,
                    'origin'         => 'manual',
                    'created_at'     => $now,
                )
            );
        }
    }

    public static function reindex_all( int $batch_size = 200 ): int {
        $posts = get_posts(
            array(
                'post_type'      => array( 'post', 'page' ),
                'post_status'    => 'publish',
                'posts_per_page' => $batch_size,
                'fields'         => 'all',
            )
        );
        foreach ( $posts as $p ) {
            self::index_post( $p->ID, $p->post_content );
        }
        return count( $posts );
    }

    public static function get_orphans(): array {
        global $wpdb;
        $links = $wpdb->prefix . 'ol_links';
        return $wpdb->get_results(
            "SELECT p.ID, p.post_title, p.post_name
             FROM {$wpdb->posts} p
             WHERE p.post_status = 'publish'
               AND p.post_type IN ('post', 'page')
               AND p.ID NOT IN (
                   SELECT DISTINCT target_post_id FROM {$links}
                   WHERE target_post_id IS NOT NULL AND target_post_id <> source_post_id
               )
             ORDER BY p.post_date DESC",
            ARRAY_A
        ) ?: array();
    }

    public static function get_focus_keyword( int $post_id ): string {
        $keys = array( '_yoast_wpseo_focuskw', 'rank_math_focus_keyword', '_aioseo_keywords' );
        foreach ( $keys as $k ) {
            $val = get_post_meta( $post_id, $k, true );
            if ( is_string( $val ) && trim( $val ) !== '' ) {
                return trim( explode( ',', $val )[0] );
            }
        }
        return '';
    }

    public static function run_broken_check_batch( int $limit = 15 ): int {
        global $wpdb;
        $links  = $wpdb->prefix . 'ol_links';
        $checks = $wpdb->prefix . 'ol_url_checks';
        $rows   = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DISTINCT l.url, l.url_hash, l.is_internal
                 FROM {$links} l
                 LEFT JOIN {$checks} c ON c.url_hash = l.url_hash
                 WHERE c.checked_at IS NULL OR c.checked_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
                 LIMIT %d",
                $limit
            ),
            ARRAY_A
        );

        foreach ( $rows as $row ) {
            $url    = str_starts_with( $row['url'], '/' ) ? home_url( $row['url'] ) : $row['url'];
            $resp   = wp_remote_head( $url, array( 'timeout' => 8, 'redirection' => 5 ) );
            $status = is_wp_error( $resp ) ? 0 : (int) wp_remote_retrieve_response_code( $resp );
            if ( $status === 405 || $status === 403 ) {
                $resp   = wp_remote_get( $url, array( 'timeout' => 8, 'redirection' => 5, 'headers' => array( 'Range' => 'bytes=0-512' ) ) );
                $status = is_wp_error( $resp ) ? 0 : (int) wp_remote_retrieve_response_code( $resp );
            }
            $wpdb->replace(
                $checks,
                array(
                    'url_hash'    => $row['url_hash'],
                    'url'         => $row['url'],
                    'is_internal' => (int) $row['is_internal'],
                    'http_status' => $status,
                    'checked_at'  => current_time( 'mysql' ),
                )
            );
        }
        return count( $rows );
    }

    public static function save_snapshot( string $batch_id, int $post_id, string $action, string $prev_html, string $summary ): void {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'ol_snapshots',
            array(
                'batch_id'         => $batch_id,
                'post_id'          => $post_id,
                'action'           => $action,
                'previous_content' => $prev_html,
                'summary'          => $summary,
                'user_id'          => get_current_user_id(),
                'created_at'       => current_time( 'mysql' ),
            )
        );
    }

    public static function undo_batch( string $batch_id ): int {
        global $wpdb;
        $table = $wpdb->prefix . 'ol_snapshots';
        $rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE batch_id = %s", $batch_id ), ARRAY_A );
        foreach ( $rows as $r ) {
            wp_update_post(
                array(
                    'ID'           => (int) $r['post_id'],
                    'post_content' => $r['previous_content'],
                )
            );
            self::index_post( (int) $r['post_id'], $r['previous_content'] );
        }
        $wpdb->delete( $table, array( 'batch_id' => $batch_id ), array( '%s' ) );
        return count( $rows );
    }

    public static function register_rest_routes(): void {
        register_rest_route(
            'openlinks/v1',
            '/export',
            array(
                'methods'             => 'GET',
                'permission_callback' => static fn() => current_user_can( 'manage_options' ),
                'callback'            => static function () {
                    $posts = get_posts(
                        array(
                            'post_type'      => array( 'post', 'page' ),
                            'post_status'    => 'publish',
                            'posts_per_page' => 500,
                        )
                    );
                    $out   = array();
                    foreach ( $posts as $p ) {
                        $out[] = array(
                            'id'            => $p->ID,
                            'slug'          => $p->post_name,
                            'title'         => $p->post_title,
                            'category'      => '',
                            'focus_keyword' => self::get_focus_keyword( $p->ID ),
                            'html'          => $p->post_content,
                            'published'     => true,
                        );
                    }
                    return rest_ensure_response(
                        array(
                            'site_url' => home_url(),
                            'posts'    => $out,
                        )
                    );
                },
            )
        );
    }
}
