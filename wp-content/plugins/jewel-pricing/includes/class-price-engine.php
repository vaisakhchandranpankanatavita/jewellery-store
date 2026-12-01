<?php
/**
 * Price = net weight x rate + making charge + stone value + GST.
 * Pure PHP (no WordPress calls) so it can be tested alone and reused by billing.
 * All money is held in integer paise and all weight in integer milligrams.
 */

class Jewel_Price_Engine {

	const GST_PERCENT = 3; // On the whole value. Confirm with the showroom's accountant.

	/**
	 * @param array $item         net_weight (g), making_type (percent|fixed), making_value, stone_value (Rs).
	 * @param float $rate_per_gram Rate for the item's purity, in rupees.
	 * @return array|null Breakup in paise, or null when the item cannot be priced.
	 */
	public static function breakup( array $item, $rate_per_gram ) {
		$weight_mg = self::scaled( $item['net_weight'] ?? null, 1000 );
		$rate      = self::scaled( $rate_per_gram, 100 );
		$making_in = self::scaled( $item['making_value'] ?? 0, 100 );
		$stone     = self::scaled( $item['stone_value'] ?? 0, 100 );
		$type      = $item['making_type'] ?? '';

		// Refuse to guess: a missing input must never produce a cheap price.
		if ( ! $weight_mg || ! $rate || null === $making_in || null === $stone ) {
			return null;
		}
		if ( 'percent' !== $type && 'fixed' !== $type ) {
			return null;
		}

		$metal  = (int) round( $weight_mg * $rate / 1000 );
		$making = 'percent' === $type
			? (int) round( $metal * $making_in / 10000 )
			: $making_in;

		$subtotal = $metal + $making + $stone;
		$gst      = (int) round( $subtotal * self::GST_PERCENT / 100 );

		return array(
			'metal'    => $metal,
			'making'   => $making,
			'stone'    => $stone,
			'subtotal' => $subtotal,
			'gst'      => $gst,
			'total'    => $subtotal + $gst,
		);
	}

	/** Non-negative number as a scaled integer, or null if invalid. Blank is invalid. */
	private static function scaled( $value, $factor ) {
		if ( ! is_numeric( $value ) || $value < 0 ) {
			return null;
		}
		return (int) round( (float) $value * $factor );
	}

	/** PAN is required above this order total. Confirm against current tax rules. */
	const PAN_LIMIT_RUPEES = 200000;

	public static function needs_pan( $order_total ) {
		return (float) $order_total > self::PAN_LIMIT_RUPEES;
	}

	public static function valid_pan( $pan ) {
		return 1 === preg_match( '/^[A-Z]{5}[0-9]{4}[A-Z]$/D', (string) $pan );
	}

	/** Indian digit grouping: 1234567.5 becomes 12,34,567.50 */
	public static function format_inr( $paise ) {
		$rupees = intdiv( $paise, 100 );
		$rest   = $paise % 100;
		$s      = (string) $rupees;
		if ( strlen( $s ) > 3 ) {
			$head = substr( $s, 0, -3 );
			$s    = preg_replace( '/\B(?=(\d{2})+$)/', ',', $head ) . ',' . substr( $s, -3 );
		}
		return '₹' . $s . ( $rest ? sprintf( '.%02d', $rest ) : '' );
	}
}
