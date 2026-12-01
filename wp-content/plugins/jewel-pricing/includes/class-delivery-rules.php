<?php
/** PIN code, insured value and pickup date rules. Pure PHP, tested on its own. */

class Jewel_Delivery_Rules {

	/** "680 001" becomes "680001". Returns null if it is not an Indian PIN code. */
	public static function normalise_pin( $pin ) {
		$pin = preg_replace( '/\s+/', '', (string) $pin );
		return preg_match( '/^[1-9][0-9]{5}$/D', $pin ) ? $pin : null;
	}

	/**
	 * Reads the admin's list. An entry is a full PIN (680001) or a prefix with a star (680*).
	 * @return array{entries:string[],invalid:string[]}
	 */
	public static function parse_list( $text ) {
		$entries = array();
		$invalid = array();
		foreach ( preg_split( '/[\s,;]+/', (string) $text, -1, PREG_SPLIT_NO_EMPTY ) as $item ) {
			// A prefix needs at least two digits, so one typo cannot open a whole postal region.
			if ( preg_match( '/^[1-9][0-9]{5}$/D', $item ) || preg_match( '/^[1-9][0-9]{1,4}\*$/D', $item ) ) {
				$entries[] = $item;
			} else {
				$invalid[] = $item;
			}
		}
		return array( 'entries' => array_values( array_unique( $entries ) ), 'invalid' => $invalid );
	}

	/** An empty list serves nowhere. */
	public static function serves( $pin, array $entries ) {
		$pin = self::normalise_pin( $pin );
		if ( null === $pin ) {
			return false;
		}
		foreach ( $entries as $entry ) {
			if ( str_ends_with( $entry, '*' ) ? str_starts_with( $pin, substr( $entry, 0, -1 ) ) : $pin === $entry ) {
				return true;
			}
		}
		return false;
	}

	/** True when the parcel is within the courier's insured limit. No limit set means no delivery. */
	public static function insurable( $value, $limit ) {
		return $limit > 0 && round( (float) $value, 2 ) <= (float) $limit;
	}

	/**
	 * Dates a customer may choose, as Y-m-d strings.
	 * @param string $today         Today in the showroom's time zone, Y-m-d.
	 * @param int[]  $closed_days   ISO weekdays the showroom is closed, 1 (Monday) to 7 (Sunday).
	 */
	public static function pickup_dates( $today, $first_after, $last_after, array $closed_days ) {
		$dates = array();
		$base  = DateTimeImmutable::createFromFormat( '!Y-m-d', $today, new DateTimeZone( 'UTC' ) );
		for ( $i = max( 0, (int) $first_after ); $base && $i <= min( 60, (int) $last_after ); $i++ ) {
			$day = $base->modify( "+$i days" );
			if ( ! in_array( (int) $day->format( 'N' ), $closed_days, true ) ) {
				$dates[] = $day->format( 'Y-m-d' );
			}
		}
		return $dates;
	}
}
