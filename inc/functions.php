<?php
 /**
  * Main function of the plugin
  *
  * Checks whether title contains Chinese characters
  * and return the slug in Pinyin when true
  *
  * since version 2.0.0
  * @modified 2.3.2
  * @modified 2.3.7
  */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Convert Chinese (Han) characters in a title to Pinyin for the slug.
 *
 * - Titles without Han characters are returned unchanged, so WordPress
 *   makes its own slug (Russian, Korean, accents, en dashes and so on).
 * - Titles with Japanese kana are returned unchanged.
 * - In mixed titles, non-Han characters are kept and core cleans them later.
 * - Slug Length counts the letters of the slug, not of the title. The loop
 *   stops before the syllable that would cross the limit, so the slug can
 *   end a few letters short of it, but the last syllable is always whole.
 * Replaces sops_getPinyinSlug() in inc/functions.php.
 */
function sops_getPinyinSlug( $strTitle, $rawTitle = '', $context = 'save' ) {
    if ( 'query' === $context ) {
        return $strTitle;
    }

    global $sops_dictPinyin;
    static $map = null;

    if ( ! is_string( $strTitle ) || ! preg_match( '/\p{Han}/u', $strTitle ) ) {
        return $strTitle;
    }

    if ( preg_match( '/[\p{Hiragana}\p{Katakana}]/u', $strTitle ) ) {
        return $strTitle;
    }

    // Build a character => pinyin lookup once per request (first match wins).
    if ( null === $map ) {
        $map = array();
        if ( ! empty( $sops_dictPinyin ) && is_array( $sops_dictPinyin ) ) {
            foreach ( $sops_dictPinyin as $pinyin => $chars ) {
                foreach ( preg_split( '//u', $chars, -1, PREG_SPLIT_NO_EMPTY ) as $char ) {
                    if ( ! isset( $map[ $char ] ) ) {
                        $map[ $char ] = $pinyin;
                    }
                }
            }
        }
    }

    $options = get_option( 'sops_options' );
    if ( ! is_array( $options ) ) {
        sops_add_default();
        $options = get_option( 'sops_options' );
    }
    $PSL = isset( $options['slug_length'] ) ? (int) $options['slug_length'] : 0;

    /**
     * Final loop of sops_getPinyinSlug(): builds the slug piece by piece.
     * Replaces everything from $strRet = ''; down to and including return $strRet;
     * The early-return checks at the top of the function stay unchanged.
     */
    $strRet = '';
    foreach ( preg_split( '//u', $strTitle, -1, PREG_SPLIT_NO_EMPTY ) as $char ) {
        if ( preg_match( '/\p{Han}/u', $char ) ) {
            // Han character: its Pinyin, or nothing when it is not in the dictionary.
            $piece = isset( $map[ $char ] ) ? $map[ $char ] : '';
        } elseif ( preg_match( '/^[\x{FF10}-\x{FF19}\x{FF21}-\x{FF3A}\x{FF41}-\x{FF5A}]$/u', $char ) ) {
            // Full-width digit or letter: subtract 0xFEE0 from its code point to get plain ASCII.
            $cp    = ( ( ord( $char[0] ) & 0x0F ) << 12 ) | ( ( ord( $char[1] ) & 0x3F ) << 6 ) | ( ord( $char[2] ) & 0x3F );
            $piece = chr( $cp - 0xFEE0 );
        } elseif ( preg_match( '/(?![\x00-\x7F])[\p{P}\p{S}\p{Z}\p{C}]/u', $char ) ) {
            // Non-ASCII punctuation, symbols, spaces, control characters and emoji: erased.
            $piece = '';
        } else {
            // ASCII and letters of other scripts: kept for core to clean.
            $piece = $char;
        }

        // Stop before the piece that would cross the limit (0 means no limit).
        if ( $PSL > 0 && mb_strlen( $strRet . $piece, 'UTF-8' ) > $PSL ) {
            break;
        }

        $strRet .= $piece;
    }

    return $strRet;
}
