<?php
/**
 * Tests of the abilities that agents use. Run on a test site with the theme active:
 * wp eval-file tests/agent.php
 * Saved deals and labels are put back at the end.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

$failed = 0;
$ran    = 0;
$is     = static function ( string $what, bool $ok, $got = '' ) use ( &$failed, &$ran ): void {
	++$ran;
	if ( ! $ok ) {
		++$failed;
		echo "FAILED: {$what} ", wp_json_encode( $got, JSON_UNESCAPED_UNICODE ), "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Command line.
	}
};
$run    = static fn( string $name, $input = null ) => wp_get_ability( 'shreiber/' . $name )->execute( $input );
$bad    = static function ( string $what, $result, string $part = '' ) use ( $is ): void {
	$is( $what, is_wp_error( $result ) && ( '' === $part || str_contains( $result->get_error_message(), $part ) ), is_wp_error( $result ) ? $result->get_error_message() : $result );
};

$deals  = get_option( SHREIBER_DEALS );
$labels = get_option( SHREIBER_LABELS );
$undos  = get_option( SHREIBER_AGENT_UNDO );
$ids    = wc_get_products(
	array(
		'limit'  => 2,
		'status' => 'publish',
		'return' => 'ids',
		'type'   => 'simple',
	)
);
$named  = shreiber_agent_named( $ids, 'products' );
$terms  = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'number'     => 1,
		'hide_empty' => true,
	)
);
$term   = reset( $terms );
$count  = count( shreiber_deals() );

wp_set_current_user( 0 );
$bad( 'a visitor may not read', $run( 'list-deals' ) );
$bad( 'a visitor may not save', $run( 'save-deal', array( 'name' => 'בדיקה' ) ) );
wp_set_current_user( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.

$new = array(
	'name'        => 'בדיקת סוכן 2 ב-10',
	'kind'        => 'bundle',
	'quantity'    => 2,
	'total_price' => 10,
	'products'    => $named,
	'ends'        => '2099-01-01 10:00',
);
$is( 'the list reads', is_array( $run( 'list-deals' ) ) );
$got = $run( 'check-deal', $new );
$is( 'a check passes', ! is_wp_error( $got ) && true === $got['ok'] && 'add' === $got['action'] && 2 === $got['covers'], $got );
$is( 'a check saves nothing', count( shreiber_deals() ) === $count );
$is( 'a deal is added', is_array( $run( 'save-deal', $new ) ) && count( shreiber_deals() ) === $count + 1 );
$deal = shreiber_deals()[ $count ] ?? array();
$is( 'as asked', 'bundle' === $deal['type'] && 10.0 === (float) $deal['packs'][0]['price'] && $ids === $deal['products'] && 'chosen' === $deal['target'] && '2099-01-01T10:00' === $deal['to'] && $deal['enabled'], $deal );
$got = $run( 'get-deal', array( 'name' => $new['name'] ) );
$is( 'and reads back the same', array_intersect_key( $got, $new ) == $new, $got ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- 10 and 10.0.
$run( 'save-deal', array( 'name' => "בדיקת  סוכן 2 ב-10 ", 'active' => false ) ); // phpcs:ignore
$off = shreiber_deals()[ $count ];
$is( 'switching off changes only that', false === $off['enabled'] && $off['packs'] === $deal['packs'] && $off['products'] === $deal['products'] && count( shreiber_deals() ) === $count + 1, $off );
$is( 'undo puts it on', is_array( $run( 'undo-deal', array( 'name' => $new['name'] ) ) ) && shreiber_deals()[ $count ] == $deal ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Any order.
$bad( 'undo runs once', $run( 'undo-deal', array( 'name' => $new['name'] ) ) );

$other = array( 'name' => 'בדיקת סוכן אחרת' ) + $new;
$run( 'save-deal', $other );
$is( 'undo of a new deal removes it', is_array( $run( 'undo-deal', array( 'name' => $other['name'] ) ) ) && count( shreiber_deals() ) === $count + 1 );
$run( 'save-deal', $other );
$edited                     = shreiber_deals();
$edited[ $count + 1 ]['to'] = '2098-01-01T10:00';
update_option( SHREIBER_DEALS, $edited );
$bad( 'undo never overwrites a later edit', $run( 'undo-deal', array( 'name' => $other['name'] ) ) );

$no = static fn( array $change ) => $run( 'save-deal', $change + array( 'name' => 'בדיקת טעות' ) + $new );
$bad( 'a wrong product name', $no( array( 'products' => array( array( 'id' => $ids[0], 'name' => 'משהו אחר' ) ) ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
$bad( 'a product that is not there', $no( array( 'products' => array( array( 'id' => 99999999, 'name' => 'x' ) ) ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
$bad( 'no products', $no( array( 'products' => array() ) ) );
$bad( 'products and all of them', $no( array( 'all_products' => true ) ) );
$bad( 'a date that has passed', $no( array( 'ends' => '2020-01-01 10:00' ) ) );
$bad( 'a date that does not exist', $no( array( 'ends' => '2099-02-31 10:00' ) ) );
$bad( 'a field of another kind', $no( array( 'buy' => 1 ) ) );
$bad( 'a field nobody knows', $no( array( 'nonsense' => 1 ) ) );
$bad( 'an unknown kind', $no( array( 'kind' => 'nonsense' ) ) );
$bad( 'a price of nothing', $no( array( 'total_price' => 0 ) ) );
$single = array(
	'name'     => 'בדיקת יחיד',
	'products' => $named,
);
$bad( '100 percent', $run( 'save-deal', $single + array( 'kind' => 'percent', 'value' => 100 ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
$bad( 'an amount above the price', $run( 'save-deal', $single + array( 'kind' => 'amount', 'value' => 90000 ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
$bad( 'a price above the price', $run( 'save-deal', $single + array( 'kind' => 'price', 'value' => 90000 ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
$bad( 'a new deal without a kind', $run( 'save-deal', $single ) );
$is( 'none of these were saved', count( shreiber_deals() ) === $count + 2 );

$kinds = array(
	'gift'          => array( 'buy' => 1, 'get' => 1, 'get_percent' => 50 ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
	'percent'       => array( 'value' => 10 ),
	'amount'        => array( 'value' => 1 ),
	'price'         => array( 'value' => 1 ),
	'cart-percent'  => array( 'min_cart_total' => 400, 'value' => 10 ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
	'cart-amount'   => array( 'min_cart_total' => 400, 'value' => 50 ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
	'cart-shipping' => array( 'min_cart_total' => 400 ),
);
foreach ( $kinds as $kind => $values ) {
	$values = array( 'name' => "בדיקת {$kind}", 'kind' => $kind ) + $values + ( str_starts_with( $kind, 'cart' ) ? array( 'all_products' => true ) : array( 'products' => $named ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
	$saved  = $run( 'save-deal', $values );
	$got    = $run( 'get-deal', array( 'name' => $values['name'] ) );
	$is( "{$kind} saves and reads back", is_array( $saved ) && array_intersect_key( $got, $values ) == $values, array( $saved, $got ) ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- 10 and 10.0.
}

$label = array(
	'name'        => 'בדיקת תווית',
	'rule'        => 'manual',
	'categories'  => array( array( 'id' => (int) $term->term_id, 'name' => html_entity_decode( $term->name ) ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
	'label_color' => '#284835',
);
$saved = $run( 'save-label', $label );
$got   = $run( 'get-label', array( 'name' => $label['name'] ) );
$is( 'a label saves and reads back', is_array( $saved ) && array_intersect_key( $got, $label ) == $label, array( $saved, $got ) ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Any order.
$bad( 'a label of no products', $run( 'save-label', array( 'name' => 'בדיקה ריקה', 'rule' => 'manual' ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
$is( 'a label is undone', is_array( $run( 'undo-label', array( 'name' => $label['name'] ) ) ) && false === $run( 'get-label', array( 'name' => $label['name'] ) )['exists'] );

foreach ( array( SHREIBER_DEALS => $deals, SHREIBER_LABELS => $labels, SHREIBER_AGENT_UNDO => $undos ) as $option => $value ) { // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
	false === $value ? delete_option( $option ) : update_option( $option, $value );
}
echo (int) ( $ran - $failed ), ' passed, ', (int) $failed, " failed\n";
exit( $failed ? 1 : 0 );
