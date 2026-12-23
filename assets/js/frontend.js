/* Product safety (GPSR): show the data of the chosen variation when it differs from the product. */
jQuery( function ( $ ) {
	function boxes( form ) {
		return $( '.wtyg-info[data-product="' + $( form ).data( 'product_id' ) + '"]' );
	}
	$( document.body )
		.on( 'found_variation', '.variations_form', function ( event, variation ) {
			boxes( this ).each( function () {
				var box = $( this );
				if ( undefined === box.data( 'wtygOriginal' ) ) {
					box.data( 'wtygOriginal', box.html() );
				}
				box.html( variation && variation.wtyg_html ? variation.wtyg_html : box.data( 'wtygOriginal' ) );
			} );
		} )
		.on( 'reset_data', '.variations_form', function () {
			boxes( this ).each( function () {
				var box = $( this );
				if ( undefined !== box.data( 'wtygOriginal' ) ) {
					box.html( box.data( 'wtygOriginal' ) );
				}
			} );
		} );
} );
