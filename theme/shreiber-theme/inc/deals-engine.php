<?php
/**
 * Deal calculation. Plain functions over a list of units, with no cart, session or database.
 *
 * A unit is one piece of a cart line, so three shirts are three units. Prices are whole agorot.
 * Every type function returns the discount of each unit by its position in the list, with 0 for
 * a unit that took part at full price. Units that did not take part are left out.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Calculate all the deals of a cart.
 *
 * @param array<int, array<string, mixed>>                                                      $deals Live deals, in order.
 * @param array<string, array{product: WC_Product, id: int, parent: int, price: int, qty: int}> $lines Cart lines by key.
 * @param string                                                                                $mode  Setting "mode": order or best.
 * @return array<string, array{deal: array, discounts: array<string, int>, total: int, shipping: bool, missing: int, choose: int, short: int}>
 *         Results by deal ID. "missing" is how many more items start the benefit, "choose" how many
 *         more may be taken with the benefit now, and "short" how many agorot are missing.
 */
function shreiber_calculate_deals( array $deals, array $lines, string $mode = 'order' ): array {
	if ( ! $lines ) {
		return array();
	}
	$units = array();
	foreach ( $lines as $key => $line ) {
		$pieces = min( 1000, $line['qty'] );
		for ( $i = 0; $i < $pieces; $i++ ) {
			$units[] = array(
				'key'    => (string) $key,
				'id'     => $line['id'],
				'parent' => $line['parent'],
				'price'  => $line['price'],
				'used'   => false,
			);
		}
	}
	$covers = array();
	foreach ( $deals as $deal ) {
		foreach ( $lines as $key => $line ) {
			$covers[ $deal['id'] ][ $key ] = array(
				'buy'    => shreiber_deal_covers( $deal, $line['product'] ),
				'reward' => shreiber_deal_has_choice( $deal ) && shreiber_in_group( $line['product'], $deal['reward_products'], $deal['reward_categories'] ),
			);
		}
	}

	if ( 'best' === $mode ) {
		$worth = array();
		foreach ( $deals as $deal ) {
			$worth[ $deal['id'] ] = shreiber_apply_deal( $deal, $units, $covers[ $deal['id'] ] )['total'];
		}
		usort( $deals, static fn( $a, $b ) => $worth[ $b['id'] ] <=> $worth[ $a['id'] ] );
	}
	// A deal on the sum of the cart waits for the prices the other deals leave.
	usort( $deals, static fn( $a, $b ) => ( 'cart' === $a['type'] ) <=> ( 'cart' === $b['type'] ) );

	$results = array();
	foreach ( $deals as $deal ) {
		$result                 = shreiber_apply_deal( $deal, $units, $covers[ $deal['id'] ] );
		$units                  = $result['units'];
		$results[ $deal['id'] ] = array( 'deal' => $deal ) + array_diff_key( $result, array( 'units' => 0 ) );
	}
	return $results;
}

/**
 * Calculate one deal over the units, and mark the units it used.
 *
 * @param array<string, mixed>             $deal   Deal.
 * @param array<int, array<string, mixed>> $units  Units.
 * @param array<string, array>             $covers Which lines the deal covers.
 * @return array<string, mixed>
 */
function shreiber_apply_deal( array $deal, array $units, array $covers ): array {
	$free   = static fn( $unit ) => ! $unit['used'] || '1' === $deal['combine'];
	$buy    = array_filter( $units, static fn( $unit ) => $free( $unit ) && $covers[ $unit['key'] ]['buy'] );
	$reward = array_filter( $units, static fn( $unit ) => $free( $unit ) && $covers[ $unit['key'] ]['reward'] );
	$empty  = array(
		'discounts' => array(),
		'missing'   => 0,
		'choose'    => 0,
		'short'     => 0,
		'shipping'  => false,
	);

	if ( 'cart' === $deal['type'] ) {
		$sum    = array_sum( array_column( array_filter( $units, static fn( $unit ) => $covers[ $unit['key'] ]['buy'] ), 'price' ) );
		$result = shreiber_apply_cart( $deal, $buy, $reward, $sum ) + $empty;
	} else {
		$result = $empty;
		$left   = $deal['limit'] ?? 0;
		$groups = array();
		foreach ( $buy as $index => $unit ) {
			$scope                      = $deal['scope'] ?? 'mix';
			$group                      = 'mix' === $scope ? 0 : ( 'product' === $scope && $unit['parent'] ? $unit['parent'] : $unit['id'] );
			$groups[ $group ][ $index ] = $unit;
		}
		foreach ( $groups as $group ) {
			// The most expensive first. Equal prices keep the order of the cart.
			uasort( $group, static fn( $a, $b ) => $b['price'] <=> $a['price'] );
			$part = shreiber_apply_group( $deal, $group, $reward, $left );
			if ( ! empty( $deal['limit'] ) ) {
				$left -= $part['times'];
			}
			$reward               = array_diff_key( $reward, $part['discounts'] );
			$result['discounts'] += $part['discounts'];
			$result['choose']    += $part['choose'];
			// The group closest to its benefit is the one worth mentioning.
			if ( $part['missing'] && ( ! $result['missing'] || $part['missing'] < $result['missing'] ) ) {
				$result['missing'] = $part['missing'];
			}
			if ( ! empty( $deal['limit'] ) && $left <= 0 ) {
				$result['missing'] = 0;
				break;
			}
		}
	}

	$by_line = array();
	$total   = 0;
	foreach ( $result['discounts'] as $index => $discount ) {
		$discount                  = max( 0, min( $discount, $units[ $index ]['price'] ) );
		$units[ $index ]['price'] -= $discount;
		$total                    += $discount;
		$key                       = $units[ $index ]['key'];
		$by_line[ $key ]           = ( $by_line[ $key ] ?? 0 ) + $discount;
	}
	// A deal that saved nothing leaves its units to the next deals.
	foreach ( $total ? array_keys( $result['discounts'] ) : array() as $index ) {
		$units[ $index ]['used'] = true;
	}
	return array(
		'discounts' => array_filter( $by_line ),
		'total'     => $total,
		'units'     => $units,
	) + $result;
}

/**
 * Calculate a deal over units that count together.
 *
 * @param array<string, mixed>             $deal   Deal.
 * @param array<int, array<string, mixed>> $group  Units, the most expensive first.
 * @param array<int, array<string, mixed>> $reward Units that may be the benefit.
 * @param int                              $limit  Times left, or 0 for no limit.
 * @return array{discounts: array<int, int>, times: int, missing: int, choose: int}
 */
function shreiber_apply_group( array $deal, array $group, array $reward, int $limit ): array {
	switch ( $deal['type'] ) {
		case 'bundle':
			return shreiber_apply_bundle( $deal['packs'], $group, $limit );
		case 'gift':
			if ( 'other' === $deal['source'] ) {
				return shreiber_apply_choice( $deal, $group, $reward, $limit );
			}
			return shreiber_apply_ladder( array_merge( array_fill( 0, $deal['buy'], 0 ), array_fill( 0, $deal['get'], $deal['percent'] ) ), $group, $limit );
		case 'ladder':
			return shreiber_apply_ladder( array_column( $deal['steps'], 'percent' ), $group, $limit );
		case 'tiers':
			return shreiber_apply_tiers( $deal['steps'], $group );
		default:
			return array(
				'discounts' => array_map( static fn( $unit ) => shreiber_unit_discount( $unit['price'], $deal['kind'], $deal['value'] ), $group ),
				'times'     => 1,
				'missing'   => 0,
				'choose'    => 0,
			);
	}
}

/**
 * Discount of one unit.
 *
 * @param int    $price Price, in agorot.
 * @param string $kind  Kind of discount.
 * @param float  $value Percent, or shekels.
 */
function shreiber_unit_discount( int $price, string $kind, float $value ): int {
	switch ( $kind ) {
		case 'percent':
			return (int) round( $price * min( 100, $value ) / 100 );
		case 'amount':
			return min( $price, (int) round( $value * 100 ) );
		default:
			return max( 0, $price - (int) round( $value * 100 ) );
	}
}

/**
 * Packs at a fixed price: the cheapest way to split the units into packs and single items.
 *
 * @param array<int, array{qty: int, price: float}> $packs Packs.
 * @param array<int, array<string, mixed>>          $group Units, the most expensive first.
 * @param int                                       $limit Most packs, or 0.
 */
function shreiber_apply_bundle( array $packs, array $group, int $limit ): array {
	$indexes = array_keys( $group );
	$prices  = array_column( $group, 'price' );
	$count   = count( $prices );
	$layers  = $limit ? $limit : 1;
	// $cost[ packs allowed ][ units ] is the lowest price, and $step how it was reached.
	$cost = array( array( 0 ) );
	foreach ( $prices as $i => $price ) {
		$cost[0][ $i + 1 ] = $cost[0][ $i ] + $price;
	}
	$step = array();
	for ( $layer = 1; $layer <= $layers; $layer++ ) {
		$cost[ $layer ][0] = 0;
		$from              = $limit ? $layer - 1 : $layer;
		for ( $i = 1; $i <= $count; $i++ ) {
			$best = $cost[ $layer ][ $i - 1 ] + $prices[ $i - 1 ];
			$pick = null;
			foreach ( $packs as $pack ) {
				if ( $pack['qty'] <= $i ) {
					$sum = $cost[ $from ][ $i - $pack['qty'] ] + (int) round( $pack['price'] * 100 );
					if ( $sum < $best ) {
						$best = $sum;
						$pick = $pack['qty'];
					}
				}
			}
			$cost[ $layer ][ $i ] = $best;
			$step[ $layer ][ $i ] = $pick;
		}
	}

	$discounts = array();
	$times     = 0;
	$single    = 0;
	$layer     = $layers;
	for ( $i = $count; $i > 0; ) {
		$size = $step[ $layer ][ $i ];
		if ( ! $size ) {
			--$i;
			++$single;
			continue;
		}
		$from       = $limit ? $layer - 1 : $layer;
		$members    = array_slice( $indexes, $i - $size, $size );
		$pack_price = $cost[ $layer ][ $i ] - $cost[ $from ][ $i - $size ];
		$full       = array_sum( array_slice( $prices, $i - $size, $size ) );
		$weights    = array();
		foreach ( $members as $index ) {
			$weights[ $index ] = $group[ $index ]['price'];
		}
		$discounts += shreiber_spread( $full - $pack_price, $weights );
		$i         -= $size;
		$layer      = $from;
		++$times;
	}

	// How many more items complete another pack.
	$missing = 0;
	foreach ( $packs as $pack ) {
		$more = $pack['qty'] - $single;
		if ( $single && $more > 0 && ( ! $missing || $more < $missing ) && ( ! $limit || $times < $limit ) ) {
			$missing = $more;
		}
	}
	return array(
		'discounts' => $discounts,
		'times'     => $times,
		'missing'   => $missing,
		'choose'    => 0,
	);
}

/**
 * A discount by the position of the unit: 1+1 is 0% and then 100%.
 *
 * @param int[]                            $percents Discount of each position.
 * @param array<int, array<string, mixed>> $group    Units, the most expensive first.
 * @param int                              $limit    Most rounds, or 0.
 */
function shreiber_apply_ladder( array $percents, array $group, int $limit ): array {
	$size   = count( $percents );
	$result = array(
		'discounts' => array(),
		'times'     => 0,
		'missing'   => 0,
		'choose'    => 0,
	);
	// Position of the first discounted unit.
	$first = 0;
	while ( $first < $size && 0 === $percents[ $first ] ) {
		++$first;
	}
	if ( $first === $size ) {
		return $result;
	}
	foreach ( array_chunk( $group, $size, true ) as $round ) {
		$here = count( $round );
		if ( $limit && $result['times'] >= $limit ) {
			break;
		}
		if ( $here <= $first ) {
			$result['missing'] = $here === $first ? 0 : $first + 1 - $here;
			$result['choose']  = $here === $first ? $size - $here : 0;
			break;
		}
		++$result['times'];
		$position = 0;
		foreach ( $round as $index => $unit ) {
			$result['discounts'][ $index ] = shreiber_unit_discount( $unit['price'], 'percent', $percents[ $position ] );
			++$position;
		}
		$result['choose'] = $size - $here;
	}
	return $result;
}

/**
 * Buy some products and choose the benefit from others.
 *
 * @param array<string, mixed>             $deal   Deal.
 * @param array<int, array<string, mixed>> $group  Units bought, the most expensive first.
 * @param array<int, array<string, mixed>> $reward Units that may be the benefit.
 * @param int                              $limit  Most rounds, or 0.
 */
function shreiber_apply_choice( array $deal, array $group, array $reward, int $limit ): array {
	// A product may be on both sides. What can only be bought is counted first.
	uksort( $group, static fn( $a, $b ) => array( isset( $reward[ $a ] ), -$group[ $a ]['price'] ) <=> array( isset( $reward[ $b ] ), -$group[ $b ]['price'] ) );
	uasort( $reward, static fn( $a, $b ) => $a['price'] <=> $b['price'] );

	$most = min( 200, intdiv( count( $group ), $deal['buy'] ) );
	$most = $limit ? min( $most, $limit ) : $most;
	$best = array(
		'discounts' => array(),
		'times'     => 0,
		'missing'   => 0 === $most ? $deal['buy'] - count( $group ) : 0,
		'choose'    => 0,
	);
	$high = -1;
	for ( $times = $most; $times > 0; $times-- ) {
		$bought = array_slice( $group, 0, $times * $deal['buy'], true );
		$gifts  = array_slice( array_diff_key( $reward, $bought ), 0, $times * $deal['get'], true );
		$given  = array_map( static fn( $unit ) => shreiber_unit_discount( $unit['price'], 'percent', $deal['percent'] ), $gifts );
		if ( array_sum( $given ) > $high ) {
			$high = array_sum( $given );
			$best = array(
				'discounts' => $given ? $given + array_fill_keys( array_keys( $bought ), 0 ) : array(),
				'times'     => $times,
				'missing'   => 0,
				'choose'    => $times * $deal['get'] - count( $gifts ),
			);
		}
	}
	return $best;
}

/**
 * One discount for all the units, by how many there are.
 *
 * @param array<int, array{qty: int, kind: string, value: float}> $steps Steps.
 * @param array<int, array<string, mixed>>                        $group Units.
 */
function shreiber_apply_tiers( array $steps, array $group ): array {
	usort( $steps, static fn( $a, $b ) => $a['qty'] <=> $b['qty'] );
	$count   = count( $group );
	$reached = null;
	$missing = 0;
	foreach ( $steps as $step ) {
		if ( $step['qty'] <= $count ) {
			$reached = $step;
		} else {
			$missing = $step['qty'] - $count;
			break;
		}
	}
	return array(
		'discounts' => $reached ? array_map( static fn( $unit ) => shreiber_unit_discount( $unit['price'], $reached['kind'], $reached['value'] ), $group ) : array(),
		'times'     => $reached ? 1 : 0,
		'missing'   => $missing,
		'choose'    => 0,
	);
}

/**
 * A benefit from a sum.
 *
 * @param array<string, mixed>             $deal   Deal.
 * @param array<int, array<string, mixed>> $buy    Units that may be discounted.
 * @param array<int, array<string, mixed>> $reward Units that may be the gift.
 * @param int                              $sum    Sum of the units the deal covers, after other deals.
 * @return array<string, mixed>
 */
function shreiber_apply_cart( array $deal, array $buy, array $reward, int $sum ): array {
	$min = (int) round( $deal['min'] * 100 );
	if ( $sum < $min || 0 === $sum ) {
		return array( 'short' => $sum ? $min - $sum : 0 );
	}
	switch ( $deal['reward'] ) {
		case 'shipping':
			return array( 'shipping' => true );
		case 'percent':
			return array( 'discounts' => array_map( static fn( $unit ) => shreiber_unit_discount( $unit['price'], 'percent', $deal['value'] ), $buy ) );
		case 'amount':
			$weights = array_column( $buy, 'price' );
			$weights = $buy ? array_combine( array_keys( $buy ), $weights ) : array();
			return array( 'discounts' => shreiber_spread( min( array_sum( $weights ), (int) round( $deal['value'] * 100 ) ), $weights ) );
	}
	// The gift itself does not help to reach the sum.
	uasort( $reward, static fn( $a, $b ) => $a['price'] <=> $b['price'] );
	$gifts = array();
	foreach ( array_slice( $reward, 0, $deal['get'], true ) as $index => $unit ) {
		$rest = isset( $buy[ $index ] ) ? $sum - $unit['price'] : $sum;
		if ( $rest < $min ) {
			break;
		}
		$sum             = $rest;
		$gifts[ $index ] = $unit['price'];
	}
	return array(
		'discounts' => $gifts,
		'choose'    => $deal['get'] - count( $gifts ),
	);
}

/**
 * Split an amount by weights, to the last agora.
 *
 * @param int             $amount  Amount, in agorot.
 * @param array<int, int> $weights Weight of each position.
 * @return array<int, int>
 */
function shreiber_spread( int $amount, array $weights ): array {
	$total = array_sum( $weights );
	$parts = array();
	$given = 0;
	$sum   = 0;
	foreach ( $weights as $index => $weight ) {
		$sum            += $weight;
		$until           = $total ? (int) round( $amount * $sum / $total ) : 0;
		$parts[ $index ] = $until - $given;
		$given           = $until;
	}
	return $parts;
}
