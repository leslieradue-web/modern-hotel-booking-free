( function ( blocks, element, blockEditor ) {
	const el = element.createElement;
	const Fragment = element.Fragment;
	const registerBlockType = blocks.registerBlockType;
	const InspectorControls = blockEditor.InspectorControls;
	const useBlockProps = blockEditor.useBlockProps;
	const PanelBody = wp.components.PanelBody;
	const RangeControl = wp.components.RangeControl;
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

	registerBlockType( 'modern-hotel-booking/rooms-grid', {
		title: wp.i18n.__( 'Hotel: Rooms Grid', 'modern-hotel-booking' ),
		icon: 'grid-view',
		category: 'hotel-booking',
		transforms: {
			from: [
				{
					type: 'shortcode',
					tag: [ 'mhbo_rooms' ],
					attributes: {
						columns: {
							type: 'number',
							shortcode( attributes ) {
								return attributes.named.columns
									? parseInt( attributes.named.columns, 10 )
									: 3;
							},
						},
						limit: {
							type: 'number',
							shortcode( attributes ) {
								return attributes.named.limit
									? parseInt( attributes.named.limit, 10 )
									: 6;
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
						showCardTitle: {
							type: 'boolean',
							shortcode( attributes ) {
								return parseBoolAttr(
									attributes.named.show_card_title,
									true
								);
							},
						},
						showCardBadge: {
							type: 'boolean',
							shortcode( attributes ) {
								return parseBoolAttr(
									attributes.named.show_card_badge,
									true
								);
							},
						},
					},
				},
			],
		},
		attributes: {
			columns: {
				type: 'number',
				default: 3,
			},
			limit: {
				type: 'number',
				default: 6,
			},
			showTitle: {
				type: 'boolean',
				default: true,
			},
			showBadge: {
				type: 'boolean',
				default: true,
			},
			showCardTitle: {
				type: 'boolean',
				default: true,
			},
			showCardBadge: {
				type: 'boolean',
				default: true,
			},
		},
		edit( props ) {
			const attributes = props.attributes;
			const cols = Math.min(
				6,
				Math.max( 1, parseInt( attributes.columns, 10 ) || 3 )
			);
			const lim = Math.min(
				20,
				Math.max( 1, parseInt( attributes.limit, 10 ) || 6 )
			);
			const editorData = window.mhboBlockEditorData || {};
			const currency = editorData.currencySymbol || '$';
			const blockProps = useBlockProps( {
				className: 'mhbo-rooms-grid-preview',
				style: {
					border: '1px solid #dcdcde',
					borderRadius: '10px',
					padding: '18px',
					background: '#f8fafc',
				},
			} );

			const sampleCards = [];
			const previewCount = Math.min( cols, 3 );
			for ( let i = 0; i < previewCount; i++ ) {
				sampleCards.push(
					el(
						'div',
						{
							key: 'card-' + i,
							style: {
								background: '#ffffff',
								border: '1px solid #e2e8f0',
								borderRadius: '8px',
								padding: '12px',
							},
						},
						el( 'div', {
							style: {
								height: '54px',
								borderRadius: '6px',
								background:
									'linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%)',
								marginBottom: '10px',
							},
						} ),
						attributes.showCardTitle &&
							el(
								'div',
								{
									style: {
										fontWeight: '600',
										fontSize: '13px',
										color: '#1e293b',
										marginBottom: '4px',
									},
								},
								wp.i18n.sprintf(
									/* translators: %d: sample room index */
									wp.i18n.__(
										'Room Type %d',
										'modern-hotel-booking'
									),
									i + 1
								)
							),
						attributes.showCardBadge &&
							el(
								'div',
								{
									style: {
										fontSize: '12px',
										color: '#0f766e',
										fontWeight: '600',
									},
								},
								wp.i18n.sprintf(
									/* translators: %s: currency symbol */
									wp.i18n.__(
										'From %s150 / night',
										'modern-hotel-booking'
									),
									currency
								)
							)
					)
				);
			}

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
								justifyContent: 'space-between',
								marginBottom: '14px',
							},
						},
						el(
							'div',
							{
								style: {
									display: 'flex',
									alignItems: 'center',
									gap: '8px',
									fontWeight: '700',
									fontSize: '14px',
									color: '#0f172a',
								},
							},
							el(
								'svg',
								{
									width: 18,
									height: 18,
									viewBox: '0 0 24 24',
									fill: 'none',
									stroke: 'currentColor',
									strokeWidth: 2,
									strokeLinecap: 'round',
									strokeLinejoin: 'round',
									'aria-hidden': 'true',
								},
								el( 'rect', {
									x: 3,
									y: 3,
									width: 7,
									height: 7,
									rx: 1,
								} ),
								el( 'rect', {
									x: 14,
									y: 3,
									width: 7,
									height: 7,
									rx: 1,
								} ),
								el( 'rect', {
									x: 3,
									y: 14,
									width: 7,
									height: 7,
									rx: 1,
								} ),
								el( 'rect', {
									x: 14,
									y: 14,
									width: 7,
									height: 7,
									rx: 1,
								} )
							),
							el(
								'span',
								{},
								wp.i18n.__(
									'Hotel: Rooms Grid',
									'modern-hotel-booking'
								)
							)
						),
						el(
							'span',
							{
								style: {
									fontSize: '12px',
									color: '#475569',
									background: '#e2e8f0',
									padding: '3px 8px',
									borderRadius: '999px',
								},
							},
							wp.i18n.sprintf(
								/* translators: 1: number of columns, 2: max rooms shown */
								wp.i18n.__(
									'%1$d Columns | Max %2$d Rooms',
									'modern-hotel-booking'
								),
								cols,
								lim
							)
						)
					),
					el(
						'div',
						{
							style: {
								display: 'grid',
								gridTemplateColumns:
									'repeat(' +
									previewCount +
									', minmax(0, 1fr))',
								gap: '12px',
							},
						},
						sampleCards
					)
				),
				el(
					InspectorControls,
					{ key: 'controls' },
					el(
						PanelBody,
						{
							title: wp.i18n.__(
								'Showcase Settings',
								'modern-hotel-booking'
							),
							initialOpen: true,
						},
						el( RangeControl, {
							label: wp.i18n.__(
								'Grid Columns',
								'modern-hotel-booking'
							),
							value: cols,
							onChange( newCols ) {
								props.setAttributes( {
									columns: newCols || 3,
								} );
							},
							min: 1,
							max: 6,
							step: 1,
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( RangeControl, {
							label: wp.i18n.__(
								'Maximum Rooms to Display',
								'modern-hotel-booking'
							),
							value: lim,
							onChange( newLimit ) {
								props.setAttributes( {
									limit: newLimit || 6,
								} );
							},
							min: 1,
							max: 20,
							step: 1,
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: wp.i18n.__(
								'Show Section Title',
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
								'Show Section Badge',
								'modern-hotel-booking'
							),
							checked: !! attributes.showBadge,
							onChange( newVal ) {
								props.setAttributes( { showBadge: newVal } );
							},
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: wp.i18n.__(
								'Show Card Title',
								'modern-hotel-booking'
							),
							checked: !! attributes.showCardTitle,
							onChange( newVal ) {
								props.setAttributes( {
									showCardTitle: newVal,
								} );
							},
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: wp.i18n.__(
								'Show Card Rate Badge',
								'modern-hotel-booking'
							),
							checked: !! attributes.showCardBadge,
							onChange( newVal ) {
								props.setAttributes( {
									showCardBadge: newVal,
								} );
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
