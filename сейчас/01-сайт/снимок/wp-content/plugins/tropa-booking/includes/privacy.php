<?php
/**
 * Персональные данные в бронях и индивидуальных запросах: экспорт, удаление, срок хранения.
 */
defined( 'ABSPATH' ) || exit;

add_filter(
	'tropa_privacy_post_types',
	fn( $types ) => array_merge( $types, array( 'tropa_booking', 'tropa_custom' ) )
);

add_action(
	'tropa_retention_run',
	function ( $before ) {
		$ids = get_posts(
			array(
				'post_type'      => array( 'tropa_booking', 'tropa_custom' ),
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'date_query'     => array( array( 'before' => $before, 'column' => 'post_date_gmt' ) ),
				'meta_query'     => array( array( 'key' => 'tropa_anonymized', 'compare' => 'NOT EXISTS' ) ),
			)
		);
		foreach ( $ids as $id ) {
			$type = get_post_type( $id );
			if ( 'tropa_booking' === $type ) {
				$status = (string) get_post_meta( $id, 'tropa_status', true );
				if ( in_array( $status, array( 'preliminary', 'awaiting_payment', 'prepaid', 'paid', 'waitlist' ), true ) ) {
					continue; // Действующая бронь: данные ещё нужны для исполнения договора.
				}
			}
			tropa_anonymize_record( $id, ( 'tropa_booking' === $type ? 'Бронь №' : 'Запрос №' ) . $id );
		}
	}
);
