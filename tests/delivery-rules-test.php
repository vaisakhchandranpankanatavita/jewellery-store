<?php
require __DIR__ . '/../wp-content/plugins/jewel-pricing/includes/class-delivery-rules.php';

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
$D = 'Jewel_Delivery_Rules';

check( 'pin plain', '680001', $D::normalise_pin( '680001' ) );
check( 'pin with space', '680001', $D::normalise_pin( ' 680 001 ' ) );
check( 'pin leading zero', null, $D::normalise_pin( '080001' ) );
check( 'pin short', null, $D::normalise_pin( '68001' ) );
check( 'pin letters', null, $D::normalise_pin( '68000A' ) );

$list = $D::parse_list( "680*, 682001\n6* ;abc 680*" );
check( 'list entries', array( '680*', '682001' ), $list['entries'] );
check( 'list invalid', array( '6*', 'abc' ), $list['invalid'] );

check( 'prefix match', true, $D::serves( '680555', $list['entries'] ) );
check( 'exact match', true, $D::serves( '682001', $list['entries'] ) );
check( 'near miss', false, $D::serves( '682002', $list['entries'] ) );
check( 'invalid pin', false, $D::serves( '680', $list['entries'] ) );
check( 'empty list', false, $D::serves( '680001', array() ) );

check( 'under limit', true, $D::insurable( 499999.99, 500000 ) );
check( 'at limit', true, $D::insurable( 500000, 500000 ) );
check( 'over limit', false, $D::insurable( 500000.01, 500000 ) );
check( 'no limit set', false, $D::insurable( 1, 0 ) );

// 1 December 2026 is a Tuesday; 6 December is a Sunday.
check( 'pickup window', array( '2026-12-02', '2026-12-03' ), $D::pickup_dates( '2026-12-01', 1, 2, array() ) );
check( 'closed Sunday skipped', array( '2026-12-05', '2026-12-07' ), $D::pickup_dates( '2026-12-01', 4, 6, array( 7 ) ) );
check( 'year end', array( '2027-01-01' ), $D::pickup_dates( '2026-12-31', 1, 1, array() ) );
check( 'all closed', array(), $D::pickup_dates( '2026-12-01', 1, 7, array( 1, 2, 3, 4, 5, 6, 7 ) ) );
check( 'bad today', array(), $D::pickup_dates( 'x', 1, 7, array() ) );

echo ( $count - $failed ) . "/$count passed\n";
exit( $failed ? 1 : 0 );
