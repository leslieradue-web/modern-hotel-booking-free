( function ( blocks, element, blockEditor ) {
	const el = element.createElement;
	const Fragment = element.Fragment;
	const registerBlockType = blocks.registerBlockType;
	const InspectorControls = blockEditor.InspectorControls;
	const useBlockProps = blockEditor.useBlockProps;
	const PanelBody = wp.components.PanelBody;
	const ToggleControl = wp.components.ToggleControl;

	function parseBoolAttr( val, fallback ) {
		if ( typeof val === 'undefined' || val === null || val === '' ) {
			return fallback;
		}
		const normalized = String( val ).toLowerCase();
		return (
			normalized !== 'no' &&
			normalized !== 'false' &&
			normalized !== '0'
		);
	}

	registerBlockType( 'modern-hotel-booking/guest-portal', {
		title: wp.i18n.__( 'Hotel: Guest Portal', 'modern-hotel-booking' ),
		icon: 'admin-users',
		category: 'hotel-booking',
		transforms: {
			from: [
				{
					type: 'shortcode',
					tag: [ 'mhbo_guest_portal' ],
					attributes: {
						showHeader: {
							type: 'boolean',
							shortcode( attributes ) {
								return parseBoolAttr(
									attributes.named.show_header,
									true
								);
							},
						},
						showTitle: {
							type: 'boolean',
							shortcode( attributes ) {
								return parseBoolAttr(
									attributes.named.show_title,
									true
								);
							},
						},
						showBadge: {
							type: 'boolean',
							shortcode( attributes ) {
								return parseBoolAttr(
									attributes.named.show_badge,
									true
								);
							},
						},
					},
				},
			],
		},
		attributes: {
			showHeader: {
				type: 'boolean',
				default: true,
			},
			showTitle: {
				type: 'boolean',
				default: true,
			},
			showBadge: {
				type: 'boolean',
				default: true,
			},
		},
		edit( props ) {
			const attributes = props.attributes;
			const blockProps = useBlockProps( {
				className: 'mhbo-guest-portal-preview',
				style: {
					border: '1px solid #dcdcde',
					borderRadius: '10px',
					padding: '20px',
					background: '#f8fafc',
				},
			} );

			return el(
				Fragment,
				{},
				el(
					'div',
					Object.assign( { key: 'preview' }, blockProps ),
					el(
						'div',
						{
							style: {
								display: 'flex',
								alignItems: 'center',
								gap: '10px',
								marginBottom: '12px',
							},
						},
						el(
							'svg',
							{
								width: 20,
								height: 20,
								viewBox: '0 0 24 24',
								fill: 'none',
								stroke: '#0f172a',
								strokeWidth: 2,
								strokeLinecap: 'round',
								strokeLinejoin: 'round',
								'aria-hidden': 'true',
							},
							el( 'path', {
								d: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2',
							} ),
							el( 'circle', { cx: 12, cy: 7, r: 4 } )
						),
						el(
							'strong',
							{
								style: {
									fontSize: '15px',
									color: '#0f172a',
								},
							},
							wp.i18n.__(
								'Hotel: Guest Self-Service Portal',
								'modern-hotel-booking'
							)
						),
						attributes.showBadge &&
							el(
								'span',
								{
									style: {
										fontSize: '11px',
										fontWeight: '600',
										padding: '2px 8px',
										borderRadius: '999px',
										background: '#e0f2fe',
										color: '#0369a1',
									},
								},
								wp.i18n.__(
									'My Booking',
									'modern-hotel-booking'
								)
							)
					),
					el(
						'div',
						{
							style: {
								display: 'grid',
								gridTemplateColumns: '1fr 1fr auto',
								gap: '10px',
								background: '#ffffff',
								padding: '12px',
								borderRadius: '8px',
								border: '1px solid #e2e8f0',
							},
						},
						el(
							'div',
							{
								style: {
									border: '1px solid #cbd5e1',
									borderRadius: '6px',
									padding: '8px 10px',
									fontSize: '12px',
									color: '#64748b',
								},
							},
							wp.i18n.__(
								'Booking Reference (e.g. MHBO-1042)',
								'modern-hotel-booking'
							)
						),
						el(
							'div',
							{
								style: {
									border: '1px solid #cbd5e1',
									borderRadius: '6px',
									padding: '8px 10px',
									fontSize: '12px',
									color: '#64748b',
								},
							},
							wp.i18n.__( 'Guest Email', 'modern-hotel-booking' )
						),
						el(
							'div',
							{
								style: {
									background: '#0f172a',
									color: '#ffffff',
									borderRadius: '6px',
									padding: '8px 14px',
									fontSize: '12px',
									fontWeight: '600',
								},
							},
							wp.i18n.__(
								'Find Booking',
								'modern-hotel-booking'
							)
						)
					)
				),
				el(
					InspectorControls,
					{ key: 'controls' },
					el(
						PanelBody,
						{
							title: wp.i18n.__(
								'Portal Display Settings',
								'modern-hotel-booking'
							),
							initialOpen: true,
						},
						el( ToggleControl, {
							label: wp.i18n.__(
								'Show Portal Header',
								'modern-hotel-booking'
							),
							checked: !! attributes.showHeader,
							onChange( newVal ) {
								props.setAttributes( { showHeader: newVal } );
							},
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: wp.i18n.__(
								'Show Portal Title',
								'modern-hotel-booking'
							),
							checked: !! attributes.showTitle,
							onChange( newVal ) {
								props.setAttributes( { showTitle: newVal } );
							},
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: wp.i18n.__(
								'Show Badge',
								'modern-hotel-booking'
							),
							checked: !! attributes.showBadge,
							onChange( newVal ) {
								props.setAttributes( { showBadge: newVal } );
							},
							__nextHasNoMarginBottom: true,
						} )
					)
				)
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor );
