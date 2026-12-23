/* Product safety (GPSR): documents in products, variations, brands and categories. */
jQuery( function ( $ ) {
	$( document ).on( 'click', '.wtyg-files__add', function ( event ) {
		event.preventDefault();
		var box = $( this ).closest( '.wtyg-files' );
		var frame = wp.media( {
			title: wtygAdmin.title,
			button: { text: wtygAdmin.button },
			library: { type: 'application/pdf' },
			multiple: true,
		} );
		frame.on( 'select', function () {
			frame.state().get( 'selection' ).each( function ( file ) {
				var item = $( '<li><input type="hidden"> <span class="dashicons dashicons-media-document" aria-hidden="true"></span> <a target="_blank" rel="noopener"></a> <button type="button" class="button-link wtyg-files__remove"></button></li>' );
				item.find( 'input' ).attr( 'name', box.data( 'name' ) ).val( file.id );
				item.find( 'a' ).attr( 'href', file.get( 'url' ) ).text( file.get( 'title' ) );
				item.find( 'button' ).text( wtygAdmin.remove );
				box.find( '.wtyg-files__list' ).append( item );
			} );
			box.closest( '.woocommerce_variation' ).addClass( 'variation-needs-update' );
			$( 'button.cancel-variation-changes, button.save-variation-changes' ).prop( 'disabled', false );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.wtyg-files__remove', function ( event ) {
		event.preventDefault();
		$( this ).closest( 'li' ).remove();
	} );

	// Variations: our fields mark the variation as changed, like WooCommerce's own.
	$( '#woocommerce-product-data' ).on( 'change', '.wtyg-variation input, .wtyg-variation select, .wtyg-variation textarea', function () {
		$( this ).closest( '.woocommerce_variation' ).addClass( 'variation-needs-update' );
		$( 'button.cancel-variation-changes, button.save-variation-changes' ).prop( 'disabled', false );
	} );

	// A new brand or category was added: empty our fields for the next one.
	$( document ).ajaxComplete( function ( event, xhr, settings ) {
		if ( settings && 'string' === typeof settings.data && -1 !== settings.data.indexOf( 'action=add-tag' ) ) {
			$( '#addtag .wtyg-files__list' ).empty();
			$( '#addtag .wtyg-term-field textarea' ).val( '' );
			$( '#addtag .wtyg-term-field input[type=checkbox]' ).prop( 'checked', false );
		}
	} );
} );
