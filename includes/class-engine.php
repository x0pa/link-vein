<?php
/**
 * Link Vein core engine: indexing, orphans, local BM25/SEO suggestions, broken link checks,
 * URL changer (dry-run + batch apply), auto-link rules, PageRank equity, cannibalization, and undo snapshots.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Link_Vein_Engine {

    private const STOPWORDS = array(
        'the', 'and', 'for', 'that', 'this', 'with', 'from', 'your', 'are', 'have', 'will', 'into',
        'more', 'when', 'what', 'which', 'their', 'there', 'about', 'then', 'than', 'them', 'they',
        'been', 'were', 'some', 'each', 'only', 'also', 'most', 'does', 'over', 'like', 'just',
        'make', 'using', 'used', 'can', 'not', 'but', 'all', 'any', 'you',
    );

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
        $wpdb->delete( $wpdb->prefix . 'lv_links', array( 'source_post_id' => $post_id ), array( '%d' ) );
    }

    public static function index_post( int $post_id, string $html ): void {
        global $wpdb;
        $table    = $wpdb->prefix . 'lv_links';
        $site_url = home_url();
        $now      = current_time( 'mysql' );

        $wpdb->delete( $table, array( 'source_post_id' => $post_id ), array( '%d' ) );
        $raw_links = Link_Vein_Html_Mutator::extract_links( $html );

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

    public static function reindex_all( int $batch_size = 500 ): int {
        $posts = get_posts(
            array(
                'post_type'      => array( 'post', 'page' ),
                'post_status'    => 'publish',
                'posts_per_page' => $batch_size,
            )
        );
        foreach ( $posts as $p ) {
            self::index_post( $p->ID, $p->post_content );
        }
        return count( $posts );
    }

    public static function get_orphans(): array {
        global $wpdb;
        $links = $wpdb->prefix . 'lv_links';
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

    public static function tokenize( string $text ): array {
        $clean = strtolower( wp_strip_all_tags( strip_shortcodes( $text ) ) );
        $words = preg_split( '/[^a-z0-9]+/', $clean ) ?: array();
        $out   = array();
        foreach ( $words as $w ) {
            if ( strlen( $w ) >= 3 && ! in_array( $w, self::STOPWORDS, true ) ) {
                $out[] = $w;
            }
        }
        return $out;
    }

    /**
     * Local BM25/term-overlap + focus keyword suggestions (zero AI credits).
     */
    public static function get_suggestions( int $limit = 20 ): array {
        global $wpdb;
        $links_table = $wpdb->prefix . 'lv_links';
        $posts       = get_posts(
            array(
                'post_type'      => array( 'post', 'page' ),
                'post_status'    => 'publish',
                'posts_per_page' => 150,
            )
        );
        if ( count( $posts ) < 2 ) {
            return array();
        }

        $existing_pairs = array();
        $edges          = $wpdb->get_results( "SELECT source_post_id, target_post_id FROM {$links_table} WHERE target_post_id IS NOT NULL", ARRAY_A ) ?: array();
        foreach ( $edges as $e ) {
            $existing_pairs[ $e['source_post_id'] . ':' . $e['target_post_id'] ] = true;
        }

        $tokens   = array();
        $keywords = array();
        foreach ( $posts as $p ) {
            $kw                  = self::get_focus_keyword( $p->ID );
            $keywords[ $p->ID ]  = $kw;
            $tokens[ $p->ID ]    = array_flip( self::tokenize( $p->post_title . ' ' . $kw . ' ' . $p->post_content ) );
        }

        $suggestions = array();
        foreach ( $posts as $src ) {
            foreach ( $posts as $tgt ) {
                if ( $src->ID === $tgt->ID || isset( $existing_pairs[ $src->ID . ':' . $tgt->ID ] ) ) {
                    continue;
                }
                $overlap = count( array_intersect_key( $tokens[ $src->ID ], $tokens[ $tgt->ID ] ) );
                $denom   = count( $tokens[ $tgt->ID ] ) + 4;
                $base    = ( $overlap / $denom ) * 40.0;

                $phrases = array_filter( array( $keywords[ $tgt->ID ], $tgt->post_title ) );
                foreach ( $phrases as $idx => $phrase ) {
                    $probe = Link_Vein_Html_Mutator::insert_link( $src->post_content, $phrase, '/__probe__', 1, true );
                    if ( $probe['inserted'] > 0 ) {
                        $score         = min( 100, (int) round( $base + ( $idx === 0 ? 35 : 18 ) ) );
                        $suggestions[] = array(
                            'source_id'    => $src->ID,
                            'source_title' => $src->post_title,
                            'target_id'    => $tgt->ID,
                            'target_title' => $tgt->post_title,
                            'target_url'   => get_permalink( $tgt->ID ),
                            'anchor'       => $phrase,
                            'context'      => $probe['context'],
                            'score'        => $score,
                        );
                        break;
                    }
                }
            }
        }

        usort( $suggestions, static fn( $a, $b ) => $b['score'] <=> $a['score'] );
        return array_slice( $suggestions, 0, $limit );
    }

    public static function insert_suggestion( int $source_id, int $target_id, string $anchor ): bool {
        if ( $source_id === $target_id || trim( $anchor ) === '' ) {
            return false;
        }
        $post = get_post( $source_id );
        if ( ! $post ) {
            return false;
        }
        $target_url = get_permalink( $target_id );
        if ( ! $target_url ) {
            return false;
        }
        $res = Link_Vein_Html_Mutator::insert_link( $post->post_content, $anchor, $target_url, 1, true );
        if ( $res['inserted'] === 0 ) {
            return false;
        }
        $batch = wp_generate_uuid4();
        self::save_snapshot( $batch, $source_id, 'insert_link', $post->post_content, 'Linked "' . $post->post_title . '" -> "' . get_the_title( $target_id ) . '"' );
        wp_update_post( array( 'ID' => $source_id, 'post_content' => $res['html'] ) );
        self::index_post( $source_id, $res['html'] );
        return true;
    }

    public static function run_broken_check_batch( int $limit = 15 ): int {
        global $wpdb;
        $links  = $wpdb->prefix . 'lv_links';
        $checks = $wpdb->prefix . 'lv_url_checks';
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
        ) ?: array();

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

    public static function get_equity_report(): array {
        global $wpdb;
        $links_table = $wpdb->prefix . 'lv_links';
        $posts       = get_posts(
            array(
                'post_type'      => array( 'post', 'page' ),
                'post_status'    => 'publish',
                'posts_per_page' => 250,
            )
        );
        $ids = array_map( static fn( $p ) => $p->ID, $posts );
        $n   = count( $ids );
        if ( $n === 0 ) {
            return array();
        }
        $inbound  = array_fill_keys( $ids, 0 );
        $outbound = array_fill_keys( $ids, 0 );
        $edges    = $wpdb->get_results( "SELECT source_post_id, target_post_id, is_nofollow FROM {$links_table} WHERE is_internal = 1 AND target_post_id IS NOT NULL", ARRAY_A ) ?: array();

        $valid = array();
        foreach ( $edges as $e ) {
            $s = (int) $e['source_post_id'];
            $t = (int) $e['target_post_id'];
            if ( $s !== $t && isset( $inbound[ $s ], $inbound[ $t ] ) ) {
                $inbound[ $t ]++;
                $outbound[ $s ]++;
                if ( ! (int) $e['is_nofollow'] ) {
                    $valid[] = array( $s, $t );
                }
            }
        }

        $scores = array_fill_keys( $ids, 1.0 / $n );
        $base   = 0.15 / $n;
        for ( $iter = 0; $iter < 20; $iter++ ) {
            $next = array_fill_keys( $ids, $base );
            foreach ( $valid as [ $s, $t ] ) {
                if ( $outbound[ $s ] > 0 ) {
                    $next[ $t ] += 0.85 * ( $scores[ $s ] / $outbound[ $s ] );
                }
            }
            $scores = $next;
        }
        $max = max( 0.0001, max( $scores ) );
        $out = array();
        foreach ( $posts as $p ) {
            $out[] = array(
                'id'       => $p->ID,
                'title'    => $p->post_title,
                'slug'     => $p->post_name,
                'inbound'  => $inbound[ $p->ID ],
                'outbound' => $outbound[ $p->ID ],
                'score'    => (int) round( ( $scores[ $p->ID ] / $max ) * 100 ),
            );
        }
        usort( $out, static fn( $a, $b ) => $b['score'] <=> $a['score'] );
        return $out;
    }

    public static function get_cannibalization_report(): array {
        global $wpdb;
        $links = $wpdb->prefix . 'lv_links';
        $rows  = $wpdb->get_results(
            "SELECT anchor_text, COUNT(DISTINCT url_hash) AS target_count, COUNT(*) AS uses, GROUP_CONCAT(DISTINCT url SEPARATOR ', ') AS urls
             FROM {$links}
             WHERE is_internal = 1 AND CHAR_LENGTH(TRIM(anchor_text)) >= 3
             GROUP BY anchor_hash, anchor_text
             HAVING COUNT(DISTINCT url_hash) >= 2
             ORDER BY uses DESC
             LIMIT 30",
            ARRAY_A
        ) ?: array();
        return $rows;
    }

    public static function preview_url_replace( string $old_url, string $new_url ): array {
        $old_u = trim( $old_url );
        $new_u = trim( $new_url );
        if ( $old_u === '' || $new_u === '' || $old_u === $new_u ) {
            return array( 'posts' => 0, 'links' => 0 );
        }
        $posts     = get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'posts_per_page' => 500 ) );
        $post_hits = 0;
        $link_hits = 0;
        foreach ( $posts as $p ) {
            $res = Link_Vein_Html_Mutator::replace_url( $p->post_content, $old_u, $new_u );
            if ( $res['changed'] > 0 ) {
                $post_hits++;
                $link_hits += $res['changed'];
            }
        }
        return array( 'posts' => $post_hits, 'links' => $link_hits );
    }

    public static function run_autolink_rule( int $rule_id ): array {
        global $wpdb;
        $table = $wpdb->prefix . 'lv_autolinks';
        $rule  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $rule_id ), ARRAY_A );
        if ( ! $rule || ! (int) $rule['enabled'] ) {
            return array( 'posts' => 0, 'links' => 0 );
        }
        $batch = wp_generate_uuid4();
        $posts = get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'posts_per_page' => 500 ) );
        $p_hit = 0;
        $l_hit = 0;
        foreach ( $posts as $p ) {
            if ( $p->ID === (int) $rule['target_post_id'] ) {
                continue;
            }
            $res = Link_Vein_Html_Mutator::insert_link( $p->post_content, $rule['keyword'], $rule['target_url'], (int) $rule['max_per_post'], (bool) $rule['skip_headings'] );
            if ( $res['inserted'] > 0 ) {
                self::save_snapshot( $batch, $p->ID, 'autolink', $p->post_content, 'Auto-linked "' . $rule['keyword'] . '"' );
                wp_update_post( array( 'ID' => $p->ID, 'post_content' => $res['html'] ) );
                self::index_post( $p->ID, $res['html'] );
                $p_hit++;
                $l_hit += $res['inserted'];
            }
        }
        return array( 'posts' => $p_hit, 'links' => $l_hit );
    }

    public static function save_snapshot( string $batch_id, int $post_id, string $action, string $prev_html, string $summary ): void {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'lv_snapshots',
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
        $table = $wpdb->prefix . 'lv_snapshots';
        $rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE batch_id = %s", $batch_id ), ARRAY_A ) ?: array();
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
}
