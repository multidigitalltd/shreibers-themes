<?php
/**
 * Tests of the deal calculation. Run on a site with the theme active:
 * wp eval-file tests/deals.php
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

$failed = 0;
$ran    = 0;

/**
 * A cart line of a product with a made-up ID. Price in shekels.
 */
$line = static function ( int $id, float $price, int $qty, int $parent = 0 ): array {
	$product = $parent ? new WC_Product_Variation() : new WC_Product_Simple();
	$product->set_id( $id );
	if ( $parent ) {
		$product->set_parent_id( $parent );
	}
	$product->set_regular_price( (string) $price );
	$product->set_price( (string) $price );
	return array(
		'product' => $product,
		'id'      => $id,
		'parent'  => $parent,
		'price'   => (int) round( $price * 100 ),
		'qty'     => $qty,
	);
};

/**
 * A deal on products 900001 to 900009, with the given values over the defaults.
 */
$deal = static function ( string $type, array $values = array() ): array {
	static $count = 0;
	++$count;
	return shreiber_clean_deals( array( $values + array( 'id' => "t{$count}", 'type' => $type, 'enabled' => true, 'products' => range( 900001, 900009 ) ) ) )[0];
};

/**
 * Compare the total discount, in shekels, and other parts of the result.
 */
$check = static function ( string $name, array $deals, array $lines, float $expected, array $more = array(), string $mode = 'order' ) use ( &$failed, &$ran ): void {
	++$ran;
	$keyed = array();
	foreach ( $lines as $index => $item ) {
		$keyed[ "line{$index}" ] = $item;
	}
	$results = shreiber_calculate_deals( $deals, $keyed, $mode );
	$total   = array_sum( array_column( $results, 'total' ) ) / 100;
	$first   = reset( $results );
	$right   = abs( $total - $expected ) < 0.001;
	foreach ( $results as $result ) {
		$right = $right && array_sum( $result['discounts'] ) === $result['total'];
	}
	foreach ( $more as $key => $value ) {
		$right = $right && $first[ $key ] === $value;
	}
	if ( ! $right ) {
		++$failed;
		echo "FAIL {$name}: {$total}, expected {$expected} " . wp_json_encode( array_map( static fn( $r ) => array_diff_key( $r, array( 'deal' => 0 ) ), $results ) ) . "\n";
	}
};

$pack  = static fn( ...$pairs ) => array( 'packs' => array_map( static fn( $pair ) => array( 'qty' => $pair[0], 'price' => $pair[1] ), $pairs ) );
$steps = static fn( ...$percents ) => array( 'steps' => array_map( static fn( $percent ) => array( 'percent' => $percent ), $percents ) );

// Packs. The first four repeat what the previous plugin gave on the live site.
$check( '2 for 160', array( $deal( 'bundle', $pack( array( 2, 160 ) ) ) ), array( $line( 900001, 85, 2 ) ), 10 );
$check( '3 for 70, five towels', array( $deal( 'bundle', $pack( array( 3, 70 ) ) ) ), array( $line( 900001, 28, 2 ), $line( 900002, 28, 3 ) ), 14, array( 'missing' => 1 ) );
$check( '3 for 100 once, three', array( $deal( 'bundle', $pack( array( 3, 100 ) ) + array( 'limit' => 1 ) ) ), array( $line( 900001, 45, 3 ) ), 35 );
$check( '3 for 100 once, four', array( $deal( 'bundle', $pack( array( 3, 100 ) ) + array( 'limit' => 1 ) ) ), array( $line( 900001, 45, 4 ) ), 35, array( 'missing' => 0 ) );
$check( '3 for 100 repeats', array( $deal( 'bundle', $pack( array( 3, 100 ) ) ) ), array( $line( 900001, 45, 6 ) ), 70 );
$check( '4 for 100, five', array( $deal( 'bundle', $pack( array( 4, 100 ) ) ) ), array( $line( 900001, 26, 5 ) ), 4 );
$check( 'one item, one missing', array( $deal( 'bundle', $pack( array( 2, 160 ) ) ) ), array( $line( 900001, 85, 1 ) ), 0, array( 'missing' => 1 ) );
$check( 'two packs in one deal', array( $deal( 'bundle', $pack( array( 2, 160 ), array( 4, 300 ) ) ) ), array( $line( 900001, 85, 6 ) ), 50 );
$check( 'cheapest split, not largest pack', array( $deal( 'bundle', $pack( array( 3, 100 ), array( 2, 60 ) ) ) ), array( $line( 900001, 40, 4 ) ), 40 );
$check( 'pack dearer than normal', array( $deal( 'bundle', $pack( array( 2, 200 ) ) ) ), array( $line( 900001, 85, 2 ) ), 0 );
$check( 'mixed prices, dear items in the pack', array( $deal( 'bundle', $pack( array( 2, 100 ) ) ) ), array( $line( 900001, 30, 1 ), $line( 900002, 90, 2 ) ), 80 );
$check( 'uneven agorot', array( $deal( 'bundle', $pack( array( 3, 100 ) ) ) ), array( $line( 900001, 33.35, 1 ), $line( 900002, 41.27, 1 ), $line( 900003, 39.99, 1 ) ), 14.61 );
$check( 'large quantity', array( $deal( 'bundle', $pack( array( 2, 160 ) ) ) ), array( $line( 900001, 85, 601 ) ), 3000 );
$check( 'other product not covered', array( $deal( 'bundle', $pack( array( 2, 160 ) ) ) ), array( $line( 900001, 85, 1 ), $line( 900050, 85, 1 ) ), 0 );
$check( 'same product only', array( $deal( 'bundle', $pack( array( 2, 160 ) ) + array( 'scope' => 'product' ) ) ), array( $line( 900001, 85, 1 ), $line( 900002, 85, 1 ) ), 0 );
$check( 'same product, two sizes', array( $deal( 'bundle', $pack( array( 2, 160 ) ) + array( 'scope' => 'product' ) ) ), array( $line( 900101, 85, 1, 900001 ), $line( 900102, 85, 1, 900001 ) ), 10 );
$check( 'same size only', array( $deal( 'bundle', $pack( array( 2, 160 ) ) + array( 'scope' => 'variation' ) ) ), array( $line( 900101, 85, 1, 900001 ), $line( 900102, 85, 1, 900001 ) ), 0 );
$check( 'one variation covered', array( $deal( 'bundle', $pack( array( 2, 160 ) ) + array( 'products' => array( 900101 ) ) ) ), array( $line( 900101, 85, 2, 900001 ), $line( 900102, 85, 2, 900001 ) ), 10 );
$check( 'excluded product', array( $deal( 'bundle', $pack( array( 2, 160 ) ) + array( 'target' => 'all', 'not_products' => array( 900001 ) ) ) ), array( $line( 900001, 85, 2 ) ), 0 );

// Buy and get.
$check( '1+1', array( $deal( 'gift' ) ), array( $line( 900001, 60, 2 ) ), 60 );
$check( '1+1, one item', array( $deal( 'gift' ) ), array( $line( 900001, 60, 1 ) ), 0, array( 'choose' => 1 ) );
$check( '1+1, three items', array( $deal( 'gift' ) ), array( $line( 900001, 60, 3 ) ), 60, array( 'choose' => 1 ) );
$check( '1+1, the cheaper is free', array( $deal( 'gift' ) ), array( $line( 900001, 30, 1 ), $line( 900002, 60, 1 ) ), 30 );
$check( '1+1 once', array( $deal( 'gift', array( 'limit' => 1 ) ) ), array( $line( 900001, 60, 4 ) ), 60, array( 'choose' => 0 ) );
$check( '2+1, two items', array( $deal( 'gift', array( 'buy' => 2 ) ) ), array( $line( 900001, 60, 2 ) ), 0, array( 'choose' => 1 ) );
$check( '2+1, one item', array( $deal( 'gift', array( 'buy' => 2 ) ) ), array( $line( 900001, 60, 1 ) ), 0, array( 'missing' => 2 ) );
$check( 'second at 50%', array( $deal( 'gift', array( 'percent' => 50 ) ) ), array( $line( 900001, 60, 1 ), $line( 900002, 40, 1 ) ), 20 );
$choice = array( 'source' => 'other', 'reward_products' => array( 900020, 900021 ) );
$check( 'gift from a choice, not taken yet', array( $deal( 'gift', $choice ) ), array( $line( 900001, 60, 1 ) ), 0, array( 'choose' => 1 ) );
$check( 'gift from a choice', array( $deal( 'gift', $choice ) ), array( $line( 900001, 60, 1 ), $line( 900020, 25, 1 ) ), 25, array( 'choose' => 0 ) );
$check( 'one gift only', array( $deal( 'gift', $choice ) ), array( $line( 900001, 60, 1 ), $line( 900020, 25, 1 ), $line( 900021, 15, 1 ) ), 15 );
$check( 'gift without buying', array( $deal( 'gift', $choice ) ), array( $line( 900020, 25, 1 ) ), 0, array( 'choose' => 0 ) );
$check( 'choice at 50%', array( $deal( 'gift', array( 'percent' => 50 ) + $choice ) ), array( $line( 900001, 60, 1 ), $line( 900020, 25, 1 ) ), 12.5 );
$check( 'choice inside the bought products', array( $deal( 'gift', array( 'source' => 'other', 'reward_products' => array( 900002 ) ) ) ), array( $line( 900001, 60, 1 ), $line( 900002, 25, 1 ) ), 25 );
$check( 'the same item is not its own gift', array( $deal( 'gift', array( 'source' => 'other', 'reward_products' => array( 900001 ) ) ) ), array( $line( 900001, 60, 1 ) ), 0, array( 'choose' => 1 ) );
$check( 'choice of the same product, two', array( $deal( 'gift', array( 'source' => 'other', 'reward_products' => array( 900001 ) ) ) ), array( $line( 900001, 60, 2 ) ), 60 );

// Rising discount.
$check( 'full, 50%, 70%', array( $deal( 'ladder', $steps( 0, 50, 70 ) ) ), array( $line( 900001, 100, 3 ) ), 120 );
$check( 'two of three', array( $deal( 'ladder', $steps( 0, 50, 70 ) ) ), array( $line( 900001, 100, 2 ) ), 50, array( 'choose' => 1 ) );
$check( 'starts again', array( $deal( 'ladder', $steps( 0, 50, 70 ) ) ), array( $line( 900001, 100, 5 ) ), 170 );
$check( 'all at full price', array( $deal( 'ladder', $steps( 0, 0 ) ) ), array( $line( 900001, 100, 5 ) ), 0 );
$check( 'no steps', array( $deal( 'ladder', array( 'steps' => array() ) ) ), array( $line( 900001, 100, 5 ) ), 0 );

// By quantity.
$tiers = array( 'steps' => array( array( 'qty' => 5, 'kind' => 'percent', 'value' => 15 ), array( 'qty' => 3, 'kind' => 'percent', 'value' => 10 ) ) );
$check( 'below the first step', array( $deal( 'tiers', $tiers ) ), array( $line( 900001, 100, 2 ) ), 0, array( 'missing' => 1 ) );
$check( 'first step', array( $deal( 'tiers', $tiers ) ), array( $line( 900001, 100, 4 ) ), 40, array( 'missing' => 1 ) );
$check( 'highest step', array( $deal( 'tiers', $tiers ) ), array( $line( 900001, 100, 6 ) ), 90, array( 'missing' => 0 ) );
$check( 'fixed price for each', array( $deal( 'tiers', array( 'steps' => array( array( 'qty' => 2, 'kind' => 'price', 'value' => 70 ) ) ) ) ), array( $line( 900001, 100, 2 ), $line( 900002, 50, 1 ) ), 60 );

// Simple, with a condition.
$check( 'percent', array( $deal( 'simple', array( 'kind' => 'percent', 'value' => 12 ) ) ), array( $line( 900001, 49.9, 1 ) ), 5.99 );
$check( 'amount above the price', array( $deal( 'simple', array( 'kind' => 'amount', 'value' => 80 ) ) ), array( $line( 900001, 50, 2 ) ), 100 );

// From a sum.
$sum = static fn( $values ) => $deal( 'cart', $values + array( 'min' => 200, 'target' => 'all' ) );
$check( 'below the sum', array( $sum( array( 'reward' => 'percent', 'value' => 10 ) ) ), array( $line( 900001, 85, 2 ) ), 0, array( 'short' => 3000 ) );
$check( '10% from 200', array( $sum( array( 'reward' => 'percent', 'value' => 10 ) ) ), array( $line( 900001, 100, 3 ) ), 30 );
$check( '50 off, exact split', array( $sum( array( 'reward' => 'amount', 'value' => 50 ) ) ), array( $line( 900001, 99.9, 1 ), $line( 900002, 66.6, 1 ), $line( 900003, 77.7, 1 ) ), 50 );
$check( 'free shipping', array( $sum( array( 'reward' => 'shipping' ) ) ), array( $line( 900001, 100, 2 ) ), 0, array( 'shipping' => true ) );
$gift = array( 'reward' => 'gift', 'reward_products' => array( 900020 ) );
$check( 'gift waits', array( $sum( $gift ) ), array( $line( 900001, 100, 2 ) ), 0, array( 'choose' => 1 ) );
$check( 'gift given', array( $sum( $gift ) ), array( $line( 900001, 100, 2 ), $line( 900020, 40, 1 ) ), 40 );
$check( 'the gift does not reach the sum', array( $sum( $gift ) ), array( $line( 900001, 90, 2 ), $line( 900020, 40, 1 ) ), 0 );

// Several deals.
$two = $deal( 'bundle', $pack( array( 2, 160 ) ) );
$half = $deal( 'gift', array( 'percent' => 50 ) );
$check( 'an item joins one deal', array( $two, $half ), array( $line( 900001, 85, 2 ) ), 10 );
$check( 'what is left goes to the next', array( $two, $half ), array( $line( 900001, 85, 3 ) ), 10 );
$check( 'best for the customer', array( $two, $half ), array( $line( 900001, 85, 2 ) ), 42.5, array(), 'best' );
$check( 'double deal', array( $two, $deal( 'simple', array( 'kind' => 'percent', 'value' => 10, 'combine' => '1' ) ) ), array( $line( 900001, 85, 2 ) ), 26 );
$check( 'a deal that saves nothing frees its items', array( $deal( 'bundle', $pack( array( 2, 500 ) ) ), $half ), array( $line( 900001, 85, 2 ) ), 42.5 );
$check( 'the sum counts after other deals', array( $sum( array( 'min' => 165, 'reward' => 'percent', 'value' => 10, 'combine' => '1' ) ), $two ), array( $line( 900001, 85, 2 ) ), 10 );
$check( 'never below zero', array( $deal( 'simple', array( 'kind' => 'percent', 'value' => 100 ) ), $deal( 'simple', array( 'kind' => 'amount', 'value' => 50, 'combine' => '1' ) ) ), array( $line( 900001, 30, 2 ) ), 60 );
$check( 'empty cart', array( $two ), array(), 0 );

echo $failed ? "{$failed} of {$ran} failed\n" : "all {$ran} passed\n";
