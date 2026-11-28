/**
 * Hotel: Pay via Revolut – Gutenberg Block
 *
 * @param blocks
 * @param element
 * @param blockEditor
 * @package
 * @since   2.3.0
 */
( function ( blocks, element, blockEditor ) {
	'use strict';

	const el = element.createElement;
	const registerBlockType = blocks.registerBlockType;
	const InspectorControls = blockEditor.InspectorControls;
	const useBlockProps = blockEditor.useBlockProps;
	const PanelBody = wp.components.PanelBody;
	const ToggleControl = wp.components.ToggleControl;
	const SelectControl = wp.components.SelectControl;
	const __ = wp.i18n.__;
	const ServerSideRender = wp.serverSideRender;

	registerBlockType( 'modern-hotel-booking/revolut-details', {
		title: __( 'Hotel: Pay via Revolut', 'modern-hotel-booking' ),
		icon: 'money',
		category: 'hotel-booking',
		attributes: {
			showQR: { type: 'boolean', default: true },
			showLink: { type: 'boolean', default: true },
			layout: { type: 'string', default: 'card' },
		},
		edit( props ) {
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					{ key: 'inspector' },
					el(
						PanelBody,
						{
							title: __(
								'Display Settings',
								'modern-hotel-booking'
							),
						},
						el( ToggleControl, {
							label: __( 'Show QR Code', 'modern-hotel-booking' ),
							help: __(
								'Display the Revolut.me payment QR code.',
								'modern-hotel-booking'
							),
							checked: props.attributes.showQR,
							onChange( val ) {
								props.setAttributes( { showQR: val } );
							},
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __( 'Show Link', 'modern-hotel-booking' ),
							help: __(
								'Display the Revolut.me text link.',
								'modern-hotel-booking'
							),
							checked: props.attributes.showLink,
							onChange( val ) {
								props.setAttributes( { showLink: val } );
							},
							__nextHasNoMarginBottom: true,
						} ),
						el( SelectControl, {
							label: __( 'Layout', 'modern-hotel-booking' ),
							value: props.attributes.layout,
							options: [
								{
									label: __( 'Card', 'modern-hotel-booking' ),
									value: 'card',
								},
								{
									label: __(
										'Inline',
										'modern-hotel-booking'
									),
									value: 'inline',
								},
							],
							onChange( val ) {
								props.setAttributes( { layout: val } );
							},
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el( ServerSideRender, {
					block: 'modern-hotel-booking/revolut-details',
					attributes: props.attributes,
					key: 'preview',
				} )
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor );
