/* Block "Product safety (GPSR)": shown in the editor as the shop will show it. */
( function ( blocks, element, blockEditor, components, ServerSideRender, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'wtyczkownia/gpsr', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var context = props.context || {};
			var postId = attributes.productId || ( 'product' === context.postType ? context.postId : 0 ) || 0;
			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Settings', 'wtyczkownia-gpsr' ) },
						el( components.ToggleControl, {
							label: __( 'Show the title', 'wtyczkownia-gpsr' ),
							checked: !! attributes.showTitle,
							onChange: function ( value ) {
								props.setAttributes( { showTitle: value } );
							},
						} ),
						el( components.TextControl, {
							label: __( 'Product ID', 'wtyczkownia-gpsr' ),
							help: __( 'Empty = the product of the page.', 'wtyczkownia-gpsr' ),
							type: 'number',
							value: attributes.productId || '',
							onChange: function ( value ) {
								props.setAttributes( { productId: parseInt( value, 10 ) || 0 } );
							},
						} )
					)
				),
				el( ServerSideRender, {
					block: 'wtyczkownia/gpsr',
					attributes: attributes,
					urlQueryArgs: postId ? { post_id: postId } : {},
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.serverSideRender, window.wp.i18n );
