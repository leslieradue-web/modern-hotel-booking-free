( function () {
	const registerBlockType = wp.blocks.registerBlockType;
	const el = wp.element.createElement;
	const InspectorControls = wp.blockEditor.InspectorControls;
	const useBlockProps = wp.blockEditor.useBlockProps;
	const PanelBody = wp.components.PanelBody;
	const SelectControl = wp.components.SelectControl;
	const ToggleControl = wp.components.ToggleControl;
	const __ = wp.i18n.__;

	registerBlockType( 'modern-hotel-booking/room-calendar', {
		title: __( 'Hotel: Room Calendar', 'modern-hotel-booking' ),
		icon: 'calendar-alt',
		category: 'hotel-booking',
		transforms: {
			from: [
				{
					type: 'shortcode',
					tag: 'mhbo_room_calendar',
					attributes: {
						roomId: {
							type: 'number',
							shortcode( attributes ) {
								return attributes.named.room_id
									? parseInt( attributes.named.room_id, 10 )
									: 0;
							},
						},
					},
				},
			],
		},
		attributes: {
			roomId: {
				type: 'number',
				default: 0,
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
				className: 'mhbo-block-calendar-preview',
			} );
			const editorData = window.mhboBlockEditorData || {};
			const rooms = Array.isArray( editorData.rooms )
				? editorData.rooms
				: [];
			const currencySymbol = editorData.currencySymbol || '$';

			const roomOptions = [
				{
					label: __( '— Select a Room —', 'modern-hotel-booking' ),
					value: '0',
				},
			];
			let selectedRoom = null;
			rooms.forEach( function ( room ) {
				roomOptions.push( {
					label: room.label,
					value: String( room.id ),
				} );
				if ( room.id === attributes.roomId ) {
					selectedRoom = room;
				}
			} );

			if ( attributes.roomId > 0 && ! selectedRoom ) {
				roomOptions.push( {
					label: wp.i18n.sprintf(
						/* translators: %d: room ID number */
						__( 'Room #%d (Saved)', 'modern-hotel-booking' ),
						attributes.roomId
					),
					value: String( attributes.roomId ),
				} );
			}

			function onChangeRoomId( newId ) {
				props.setAttributes( { roomId: parseInt( newId, 10 ) || 0 } );
			}

			const overlayRoomLabel = selectedRoom
				? selectedRoom.label
				: attributes.roomId > 0
				? wp.i18n.sprintf(
						/* translators: %d: room ID number */
						__( 'Room ID: %d', 'modern-hotel-booking' ),
						attributes.roomId
				  )
				: __( 'Select a Room in Sidebar', 'modern-hotel-booking' );

			return [
				el(
					InspectorControls,
					{ key: 'controls' },
					el(
						PanelBody,
						{
							title: __(
								'Calendar Settings',
								'modern-hotel-booking'
							),
							initialOpen: true,
						},
						el( SelectControl, {
							label: __( 'Room', 'modern-hotel-booking' ),
							value: String( attributes.roomId || 0 ),
							options: roomOptions,
							onChange: onChangeRoomId,
							help: __(
								'Choose the physical room unit whose availability calendar should be shown.',
								'modern-hotel-booking'
							),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						rooms.length === 0
							? el(
									'p',
									{
										style: {
											fontSize: '12px',
											color: '#b45309',
											marginTop: '8px',
											marginBottom: '12px',
										},
									},
									__(
										'No rooms configured yet.',
										'modern-hotel-booking'
									),
									' ',
									el(
										'a',
										{
											href:
												editorData.roomsAdminUrl ||
												'admin.php?page=mhbo-rooms',
											target: '_blank',
											rel: 'noopener noreferrer',
										},
										__(
											'Add rooms →',
											'modern-hotel-booking'
										)
									)
							  )
							: null,
						el( ToggleControl, {
							label: __(
								'Show Room Title',
								'modern-hotel-booking'
							),
							checked: attributes.showTitle !== false,
							onChange( val ) {
								props.setAttributes( { showTitle: val } );
							},
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __(
								'Show Room Badge',
								'modern-hotel-booking'
							),
							checked: attributes.showBadge !== false,
							onChange( val ) {
								props.setAttributes( { showBadge: val } );
							},
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el(
					'div',
					Object.assign( { key: 'preview' }, blockProps ),
					el(
						'div',
						{ className: 'mhbo-preview-header' },
						el( 'div', { className: 'mhbo-preview-month' }, '— —' ),
						el( 'div', { className: 'mhbo-preview-nav' }, '‹ ›' )
					),
					el(
						'div',
						{ className: 'mhbo-preview-grid' },
						[ 1, 2, 3, 4, 5, 6, 7 ].map( function ( d ) {
							return el(
								'div',
								{
									key: 'day-' + d,
									className:
										'mhbo-preview-day' +
										( d === 3 ? ' is-selected' : '' ),
								},
								el( 'span', { className: 'mhbo-day-num' }, d ),
								el(
									'span',
									{ className: 'mhbo-day-price' },
									currencySymbol + '199'
								)
							);
						} )
					),
					el(
						'div',
						{ className: 'mhbo-preview-overlay' },
						el(
							'div',
							{
								className: 'mhbo-block-icon',
								'aria-hidden': 'true',
							},
							el(
								'svg',
								{
									width: 32,
									height: 32,
									viewBox: '0 0 24 24',
									fill: 'none',
									stroke: 'currentColor',
									strokeWidth: 1.75,
									strokeLinecap: 'round',
									strokeLinejoin: 'round',
									'aria-hidden': 'true',
								},
								el( 'rect', {
									x: 3,
									y: 4,
									width: 18,
									height: 18,
									rx: 2,
								} ),
								el( 'path', {
									d: 'M16 2v4M8 2v4M3 10h18',
								} )
							)
						),
						el(
							'p',
							{},
							__(
								'Room Availability Calendar',
								'modern-hotel-booking'
							)
						),
						el(
							'p',
							{ className: 'mhbo-preview-room-id' },
							overlayRoomLabel
						)
					)
				),
			];
		},
		save() {
			return null; // Rendered via PHP
		},
	} );
} )();
