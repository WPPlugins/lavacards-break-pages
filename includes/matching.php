<?php
/**
 * Matching Whatnot sold-item titles to spot names.
 *
 * Titles look like "<break name> - <spot name>". Spot names are compared at
 * three levels, strictest first; a looser level is used only when it points at
 * exactly one spot.
 * k0: letters and digits only (accents and case ignored).
 * k1: also drops brackets like (RC), Jr/III, and reads "Other X" as "X Others".
 * k2: also ignores Other(s) and The, LA = Los Angeles, Sixers = 76ers.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Comparable key for a spot name.
 *
 * @param string $s   Name.
 * @param string $lvl k0|k1|k2.
 * @return string
 */
function lavabp_spot_key( $s, $lvl = 'k0' ) {
	$s = remove_accents( trim( html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) );
	$s = strtolower( $s );
	if ( 'k0' === $lvl ) {
		return preg_replace( '/[^a-z0-9]+/', '', $s );
	}
	$s = preg_replace( '/\([^)]*\)?|\[[^\]]*\]?/', ' ', $s );
	$s = preg_replace( '/\b(rc|jr|sr|ii|iii|iv)\b\.?/', ' ', $s );
	$s = trim( preg_replace( '/[^a-z0-9]+/', ' ', $s ) );
	$s = preg_replace( '/^others? (.+)$/', '$1 others', $s );
	$s = preg_replace( '/ other$/', ' others', $s );
	if ( 'k2' === $lvl ) {
		$s = preg_replace( '/\b(others?|the)\b/', ' ', $s );
		$s = str_replace( array( 'los angeles', '76ers' ), array( 'la', 'sixers' ), $s );
	}
	return str_replace( ' ', '', $s );
}

/**
 * The first part of a spot name: "Obi-Wan Kenobi - D-O - Dryden Vos" → "Obi-Wan Kenobi".
 *
 * @param string $name Spot name.
 * @return string
 */
function lavabp_spot_label( $name ) {
	$parts = preg_split( '/\s+[-\x{2013}\x{2014}]\s+/u', trim( (string) $name ) );
	return trim( (string) $parts[0] );
}

/**
 * Lookup table: level => key => spot index (false when two spots share a key).
 * Each spot is found by its full name and by its first part (its label).
 *
 * @param array $spots Spots with 'name'.
 * @return array
 */
function lavabp_spot_lookup( $spots ) {
	$table = array(
		'k0'   => array(),
		'k1'   => array(),
		'k2'   => array(),
		'full' => array(),
	);
	foreach ( $spots as $i => $spot ) {
		$names = array_unique( array( (string) $spot['name'], lavabp_spot_label( $spot['name'] ) ) );
		foreach ( array( 'k0', 'k1', 'k2' ) as $lvl ) {
			foreach ( $names as $name ) {
				$k = lavabp_spot_key( $name, $lvl );
				if ( '' === $k ) {
					continue;
				}
				$table[ $lvl ][ $k ] = ( isset( $table[ $lvl ][ $k ] ) && $table[ $lvl ][ $k ] !== $i ) ? false : $i;
			}
		}
		$table['full'][ $i ] = lavabp_spot_key( $spot['name'], 'k1' );
	}
	return $table;
}

/**
 * A random / numbered spot not drawn yet, e.g. "BREAK - #84".
 *
 * @param string $title Sold item title.
 * @return bool
 */
function lavabp_is_pending_title( $title ) {
	return (bool) preg_match( '/\s[-\x{2013}\x{2014}]\s*#\s*\d+\s*$/u', (string) $title );
}

/**
 * Index of the spot a sold item's title lands on, or null.
 *
 * Tries, strictest first: the whole spot part of the title ("<break> - <spot>"), then shorter
 * runs of its parts (so "Break - Jyn Erso - Omega" finds a "Jyn Erso" spot), then a safe
 * partial match for names cut short on either side (24+ letters, one spot only).
 *
 * @param string $title Sold item title.
 * @param array  $table Lookup from lavabp_spot_lookup().
 * @return int|null
 */
function lavabp_match_title( $title, $table ) {
	$title = trim( (string) $title );
	$tries = array_unique( array( $title, trim( preg_replace( '/\s*#\s*\d+\s*$/', '', $title ) ) ) );
	foreach ( array( 'k0', 'k1', 'k2' ) as $lvl ) {
		foreach ( $tries as $t ) {
			$parts = preg_split( '/\s+[-\x{2013}\x{2014}]\s+/u', $t );
			$count = count( $parts );
			for ( $j = ( $count > 1 ? 1 : 0 ); $j < $count; $j++ ) {
				for ( $k = $count; $k > $j; $k-- ) {
					$key = lavabp_spot_key( implode( ' ', array_slice( $parts, $j, $k - $j ) ), $lvl );
					if ( '' !== $key && isset( $table[ $lvl ][ $key ] ) && false !== $table[ $lvl ][ $key ] ) {
						return $table[ $lvl ][ $key ];
					}
				}
			}
		}
	}

	// Names cut short: the title's spot part starts with a spot name, or the other way round.
	if ( ! empty( $table['full'] ) ) {
		$parts = preg_split( '/\s+[-\x{2013}\x{2014}]\s+/u', $title );
		$tail  = lavabp_spot_key( implode( ' ', array_slice( $parts, count( $parts ) > 1 ? 1 : 0 ) ), 'k1' );
		$found = null;
		foreach ( $table['full'] as $i => $full ) {
			$short = min( strlen( $full ), strlen( $tail ) );
			if ( $short < 24 ) {
				continue;
			}
			if ( 0 === strpos( $tail, $full ) || 0 === strpos( $full, $tail ) ) {
				if ( null !== $found ) {
					return null; // More than one: don't guess.
				}
				$found = $i;
			}
		}
		return $found;
	}
	return null;
}

/**
 * The spot part of a sold item's title: "<break> - <spot>" → "<spot>" (all of it, so
 * "Break - Jyn Erso - Omega" gives "Jyn Erso - Omega").
 *
 * @param string $title Sold item title.
 * @return string
 */
function lavabp_spot_name_from_title( $title ) {
	$parts = preg_split( '/\s+[-\x{2013}\x{2014}]\s+/u', trim( (string) $title ) );
	if ( count( $parts ) > 1 ) {
		array_shift( $parts );
	}
	$name = trim( implode( ' - ', $parts ) );
	return '' !== $name ? $name : trim( (string) $title );
}
