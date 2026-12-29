<?php
/**
 * Safe HTML-aware link extractor, inserter, unlinker, and URL replacer.
 * Preserves Gutenberg block comments, shortcodes, headings, code blocks, attributes, and existing <a> tags.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class OpenLinks_Html_Mutator {

    private const ALWAYS_FORBIDDEN = array( 'a', 'code', 'pre', 'script', 'style', 'textarea', 'button', 'label', 'select', 'option', 'svg' );
    private const HEADING_TAGS     = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' );

    /**
     * Extract all <a href="...">anchor</a> links outside comments/code/pre/script/style.
     *
     * @return array<int, array{url:string, anchor:string, is_nofollow:bool}>
     */
    public static function extract_links( string $html ): array {
        $links      = array();
        $len        = strlen( $html );
        $i          = 0;
        $skip_depth = 0;
        $in_a       = false;
        $cur_url    = '';
        $nofollow   = false;
        $anchor     = '';

        while ( $i < $len ) {
            if ( $html[ $i ] === '<' ) {
                $end = self::find_tag_end( $html, $i );
                $raw = substr( $html, $i, $end - $i );
                if ( ! str_starts_with( $raw, '<!--' ) ) {
                    [ $is_close, $name ] = self::parse_tag_name( $raw );
                    if ( in_array( $name, array( 'script', 'style', 'code', 'pre' ), true ) ) {
                        if ( $is_close ) {
                            $skip_depth = max( 0, $skip_depth - 1 );
                        } elseif ( ! self::is_self_closing( $raw ) ) {
                            $skip_depth++;
                        }
                    } elseif ( $skip_depth === 0 && $name === 'a' ) {
                        if ( $is_close && $in_a ) {
                            $clean_anchor = trim( strip_tags( $anchor ) );
                            if ( $cur_url !== '' ) {
                                $links[] = array(
                                    'url'         => $cur_url,
                                    'anchor'      => $clean_anchor,
                                    'is_nofollow' => $nofollow,
                                );
                            }
                            $in_a     = false;
                            $cur_url  = '';
                            $nofollow = false;
                            $anchor   = '';
                        } elseif ( ! $is_close ) {
                            $href = self::get_attr( $raw, 'href' );
                            if ( $href !== null ) {
                                $in_a     = true;
                                $cur_url  = trim( $href );
                                $rel      = self::get_attr( $raw, 'rel' );
                                $nofollow = $rel !== null && stripos( $rel, 'nofollow' ) !== false;
                                $anchor   = '';
                            }
                        }
                    }
                }
                $i = $end;
            } else {
                if ( $in_a && $skip_depth === 0 ) {
                    $anchor .= $html[ $i ];
                }
                $i++;
            }
        }
        return $links;
    }

    /**
     * Safely insert up to $max_count links for $phrase, skipping forbidden tags, attributes, comments, and [shortcodes].
     *
     * @return array{html:string, inserted:int, context:string}
     */
    public static function insert_link( string $html, string $phrase, string $target_url, int $max_count = 1, bool $skip_headings = true ): array {
        $phrase     = trim( $phrase );
        $target_url = trim( $target_url );
        if ( $phrase === '' || $target_url === '' || $max_count <= 0 ) {
            return array( 'html' => $html, 'inserted' => 0, 'context' => '' );
        }

        $out             = '';
        $len             = strlen( $html );
        $i               = 0;
        $forbidden_depth = 0;
        $heading_depth   = 0;
        $inserted        = 0;
        $context         = '';

        while ( $i < $len ) {
            if ( $html[ $i ] === '<' ) {
                $end = self::find_tag_end( $html, $i );
                $raw = substr( $html, $i, $end - $i );
                if ( ! str_starts_with( $raw, '<!--' ) ) {
                    [ $is_close, $name ] = self::parse_tag_name( $raw );
                    if ( in_array( $name, self::ALWAYS_FORBIDDEN, true ) ) {
                        if ( $is_close ) {
                            $forbidden_depth = max( 0, $forbidden_depth - 1 );
                        } elseif ( ! self::is_self_closing( $raw ) ) {
                            $forbidden_depth++;
                        }
                    } elseif ( $skip_headings && in_array( $name, self::HEADING_TAGS, true ) ) {
                        if ( $is_close ) {
                            $heading_depth = max( 0, $heading_depth - 1 );
                        } elseif ( ! self::is_self_closing( $raw ) ) {
                            $heading_depth++;
                        }
                    }
                }
                $out .= $raw;
                $i    = $end;
            } else {
                $start = $i;
                while ( $i < $len && $html[ $i ] !== '<' ) {
                    $i++;
                }
                $seg = substr( $html, $start, $i - $start );
                if ( $forbidden_depth === 0 && $heading_depth === 0 && $inserted < $max_count ) {
                    [ $rewritten, $done, $ctx ] = self::rewrite_text_segment( $seg, $phrase, $target_url, $max_count - $inserted );
                    $out      .= $rewritten;
                    $inserted += $done;
                    if ( $context === '' && $ctx !== '' ) {
                        $context = $ctx;
                    }
                } else {
                    $out .= $seg;
                }
            }
        }

        return array( 'html' => $out, 'inserted' => $inserted, 'context' => $context );
    }

    /**
     * Remove <a> tags whose href matches $target_url while keeping the inner anchor text intact.
     *
     * @return array{html:string, changed:int}
     */
    public static function unlink_url( string $html, string $target_url ): array {
        $target     = trim( $target_url );
        $out        = '';
        $len        = strlen( $html );
        $i          = 0;
        $drop_close = false;
        $changed    = 0;

        while ( $i < $len ) {
            if ( $html[ $i ] === '<' ) {
                $end = self::find_tag_end( $html, $i );
                $raw = substr( $html, $i, $end - $i );
                if ( ! str_starts_with( $raw, '<!--' ) ) {
                    [ $is_close, $name ] = self::parse_tag_name( $raw );
                    if ( $name === 'a' && ! $is_close && self::get_attr( $raw, 'href' ) === $target ) {
                        $drop_close = true;
                        $changed++;
                        $i = $end;
                        continue;
                    }
                    if ( $name === 'a' && $is_close && $drop_close ) {
                        $drop_close = false;
                        $i          = $end;
                        continue;
                    }
                }
                $out .= $raw;
                $i    = $end;
            } else {
                $out .= $html[ $i ];
                $i++;
            }
        }
        return array( 'html' => $out, 'changed' => $changed );
    }

    /**
     * Replace href values inside <a> tags only.
     *
     * @return array{html:string, changed:int}
     */
    public static function replace_url( string $html, string $old_url, string $new_url ): array {
        $old_u   = trim( $old_url );
        $new_u   = trim( $new_url );
        $out     = '';
        $len     = strlen( $html );
        $i       = 0;
        $changed = 0;

        while ( $i < $len ) {
            if ( $html[ $i ] === '<' ) {
                $end = self::find_tag_end( $html, $i );
                $raw = substr( $html, $i, $end - $i );
                if ( ! str_starts_with( $raw, '<!--' ) ) {
                    [ $is_close, $name ] = self::parse_tag_name( $raw );
                    if ( $name === 'a' && ! $is_close && self::get_attr( $raw, 'href' ) === $old_u ) {
                        $escaped = htmlspecialchars( $new_u, ENT_QUOTES, 'UTF-8' );
                        $raw     = str_replace(
                            array( '"' . $old_u . '"', "'" . $old_u . "'" ),
                            array( '"' . $escaped . '"', "'" . $escaped . "'" ),
                            $raw
                        );
                        $changed++;
                    }
                }
                $out .= $raw;
                $i    = $end;
            } else {
                $out .= $html[ $i ];
                $i++;
            }
        }
        return array( 'html' => $out, 'changed' => $changed );
    }

    private static function rewrite_text_segment( string $seg, string $phrase, string $target_url, int $remaining ): array {
        // Split around [shortcodes] so we never inject inside shortcode syntax.
        $parts    = preg_split( '/(\[[^\]]*\])/', $seg, -1, PREG_SPLIT_DELIM_CAPTURE );
        $out      = '';
        $done     = 0;
        $context  = '';
        $pattern  = '/\b(' . preg_quote( $phrase, '/' ) . ')\b/iu';
        $safe_url = htmlspecialchars( $target_url, ENT_QUOTES, 'UTF-8' );

        foreach ( $parts as $part ) {
            if ( $part === '' ) {
                continue;
            }
            if ( $part[0] === '[' && substr( $part, -1 ) === ']' ) {
                $out .= $part;
                continue;
            }
            if ( $done < $remaining ) {
                $replaced = preg_replace_callback(
                    $pattern,
                    static function ( array $m ) use ( &$done, $remaining, $safe_url, &$context, $part ): string {
                        if ( $done >= $remaining ) {
                            return $m[0];
                        }
                        if ( $context === '' ) {
                            $pos     = stripos( $part, $m[0] );
                            $start   = max( 0, $pos - 36 );
                            $context = trim( substr( $part, $start, strlen( $m[0] ) + 72 ) );
                        }
                        $done++;
                        return '<a href="' . $safe_url . '">' . $m[1] . '</a>';
                    },
                    $part,
                    $remaining - $done
                );
                $out .= $replaced ?? $part;
            } else {
                $out .= $part;
            }
        }
        return array( $out, $done, $context );
    }

    private static function find_tag_end( string $s, int $start ): int {
        $len = strlen( $s );
        if ( substr( $s, $start, 4 ) === '<!--' ) {
            $pos = strpos( $s, '-->', $start + 4 );
            return $pos === false ? $len : $pos + 3;
        }
        $quote = '';
        for ( $i = $start + 1; $i < $len; $i++ ) {
            $ch = $s[ $i ];
            if ( $quote !== '' ) {
                if ( $ch === $quote ) {
                    $quote = '';
                }
            } elseif ( $ch === '"' || $ch === "'" ) {
                $quote = $ch;
            } elseif ( $ch === '>' ) {
                return $i + 1;
            }
        }
        return $len;
    }

    private static function parse_tag_name( string $raw ): array {
        $trimmed  = ltrim( substr( $raw, 1 ) );
        $is_close = str_starts_with( $trimmed, '/' );
        if ( $is_close ) {
            $trimmed = ltrim( substr( $trimmed, 1 ) );
        }
        if ( preg_match( '/^([a-zA-Z0-9-]+)/', $trimmed, $m ) ) {
            return array( $is_close, strtolower( $m[1] ) );
        }
        return array( $is_close, '' );
    }

    private static function is_self_closing( string $raw ): bool {
        return str_ends_with( trim( $raw ), '/>' );
    }

    private static function get_attr( string $raw, string $name ): ?string {
        if ( preg_match( '/\b' . preg_quote( $name, '/' ) . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $raw, $m ) ) {
            return $m[1] !== '' ? $m[1] : ( $m[2] !== '' ? $m[2] : ( $m[3] ?? '' ) );
        }
        return null;
    }
}
