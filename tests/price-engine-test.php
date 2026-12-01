<?php
require __DIR__ . '/../wp-content/plugins/jewel-pricing/includes/class-price-engine.php';

$failed = 0;
$count  = 0;
function check( $name, $expected, $actual ) {
	global $failed, $count;
	$count++;
	if ( $expected !== $actual ) {
		$failed++;
		echo "FAIL $name: expected " . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n";
	}
}

$E    = 'Jewel_Price_Engine';
$item = array( 'net_weight' => '8', 'making_type' => 'percent', 'making_value' => '10', 'stone_value' => '0' );

// 8 g x 10,000 = 80,000; +10% = 88,000; +3% = 90,640.
$b = $E::breakup( $item, 10000 );
check( 'metal', 8000000, $b['metal'] );
check( 'percent making', 800000, $b['making'] );
check( 'gst', 264000, $b['gst'] );
check( 'total', 9064000, $b['total'] );

$b = $E::breakup( array_merge( $item, array( 'making_type' => 'fixed', 'making_value' => '2500', 'stone_value' => '1500.50' ) ), 10000 );
check( 'fixed making + stone total', 8652052, $b['total'] ); // 84,000.50 + 2,520.02 (rounded)
check( 'lines add up', $b['total'], $b['metal'] + $b['making'] + $b['stone'] + $b['gst'] );

$b = $E::breakup( array_merge( $item, array( 'net_weight' => '8.245' ) ), '9123.45' );
check( 'milligram rounding', 7522285, $b['metal'] );

check( 'no rate', null, $E::breakup( $item, '' ) );
check( 'zero rate', null, $E::breakup( $item, 0 ) );
check( 'no weight', null, $E::breakup( array_merge( $item, array( 'net_weight' => '' ) ), 10000 ) );
check( 'negative stone', null, $E::breakup( array_merge( $item, array( 'stone_value' => '-1' ) ), 10000 ) );
check( 'blank making', null, $E::breakup( array_merge( $item, array( 'making_value' => '' ) ), 10000 ) );
check( 'unknown making type', null, $E::breakup( array_merge( $item, array( 'making_type' => 'x' ) ), 10000 ) );

check( 'pan at limit', false, $E::needs_pan( 200000 ) );
check( 'pan above limit', true, $E::needs_pan( 200000.01 ) );
check( 'pan good', true, $E::valid_pan( 'ABCDE1234F' ) );
check( 'pan short', false, $E::valid_pan( 'ABCDE1234' ) );
check( 'pan trailing newline', false, $E::valid_pan( "ABCDE1234F\n" ) );

check( 'inr small', '₹950', $E::format_inr( 95000 ) );
check( 'inr lakh', '₹1,23,456', $E::format_inr( 12345600 ) );
check( 'inr crore with paise', '₹1,23,45,678.05', $E::format_inr( 1234567805 ) );

echo ( $count - $failed ) . "/$count passed\n";
exit( $failed ? 1 : 0 );
