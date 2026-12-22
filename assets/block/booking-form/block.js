( function ( blocks, element, blockEditor ) {
	const el = element.createElement;
	const Fragment = element.Fragment;
	const registerBlockType = blocks.registerBlockType;
	const InspectorControls = blockEditor.InspectorControls;
	const useBlockProps = blockEditor.useBlockProps;
	const SelectControl = wp.components.SelectControl;
	const ToggleControl = wp.components.ToggleControl;
	const PanelBody = wp.components.PanelBody;

	registerBlockType( 'modern-hotel-booking/booking-form', {
		title: wp.i18n.__( 'Hotel: Booking Form', 'modern-hotel-booking' ),
		icon: 'building',
		category: 'hotel-booking',
		transforms: {
			from: [
				{
					type: 'shortcode',
					tag: [ 'modern_hotel_booking', 'mhbo_booking_form' ],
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
				className: 'mhbo-booking-bar-preview',
			} );
			const editorData = window.mhboBlockEditorData || {};
			const rooms = Array.isArray( editorData.rooms )
				? editorData.rooms
				: [];

			const roomOptions = [
				{
					label: wp.i18n.__(
						'All Rooms (Full Search Form)',
						'modern-hotel-booking'
					),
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
						wp.i18n.__( 'Room #%d (Saved)', 'modern-hotel-booking' ),
						attributes.roomId
					),
					value: String( attributes.roomId ),
				} );
			}

			function onChangeRoomId( newRoomId ) {
				props.setAttributes( {
					roomId: parseInt( newRoomId, 10 ) || 0,
				} );
			}

			const overlayLabel = selectedRoom
				? selectedRoom.label
				: attributes.roomId > 0
				? wp.i18n.sprintf(
						/* translators: %d: room ID number */
						wp.i18n.__( 'Room ID: %d', 'modern-hotel-booking' ),
						attributes.roomId
				  )
				: wp.i18n.__(
						'General Booking Form',
						'modern-hotel-booking'
				  );

			return el(
				Fragment,
				{},
				el(
					'div',
					Object.assign( { key: 'preview' }, blockProps ),
					el(
						'div',
						{ className: 'mhbo-bar-item' },
						el(
							'div',
							{ className: 'mhbo-bar-label' },
							wp.i18n.__( 'Check-in', 'modern-hotel-booking' )
						),
						el( 'div', { className: 'mhbo-bar-value' }, '— — —' )
					),
					el(
						'div',
						{ className: 'mhbo-bar-item' },
						el(
							'div',
							{ className: 'mhbo-bar-label' },
							wp.i18n.__( 'Check-out', 'modern-hotel-booking' )
						),
						el( 'div', { className: 'mhbo-bar-value' }, '— — —' )
					),
					el(
						'div',
						{ className: 'mhbo-bar-item' },
						el(
							'div',
							{ className: 'mhbo-bar-label' },
							wp.i18n.__( 'Guests', 'modern-hotel-booking' )
						),
						el(
							'div',
							{ className: 'mhbo-bar-value' },
							wp.i18n.__( '2 Adults', 'modern-hotel-booking' )
						)
					),
					el(
						'div',
						{ className: 'mhbo-bar-button' },
						wp.i18n.__( 'Book Now', 'modern-hotel-booking' )
					),
					el(
						'div',
						{ className: 'mhbo-preview-info-overlay' },
						el(
							'svg',
							{
								className: 'mhbo-preview-icon',
								width: 14,
								height: 14,
								viewBox: '0 0 24 24',
								fill: 'none',
								stroke: 'currentColor',
								strokeWidth: 2,
								strokeLinecap: 'round',
								strokeLinejoin: 'round',
								'aria-hidden': 'true',
							},
							el( 'path', {
								d: 'M3 21h18M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16M9 7h2m4 0h2m-8 4h2m4 0h2m-5 10v-4a1 1 0 0 1 1-1h0a1 1 0 0 1 1 1v4',
							} )
						),
						el( 'span', {}, overlayLabel )
					)
				),
				el(
					InspectorControls,
					{ key: 'controls' },
					el(
						PanelBody,
						{
							title: wp.i18n.__(
								'Booking Settings',
								'modern-hotel-booking'
							),
							initialOpen: true,
						},
						el( SelectControl, {
							label: wp.i18n.__(
								'Target Room (optional)',
								'modern-hotel-booking'
							),
							value: String( attributes.roomId || 0 ),
							options: roomOptions,
							onChange: onChangeRoomId,
							help: wp.i18n.__(
								'Choose All Rooms for the main Booking Page search form, or lock to one physical room.',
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
									wp.i18n.__(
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
										wp.i18n.__(
											'Add rooms →',
											'modern-hotel-booking'
										)
									)
							  )
							: null,
						el( ToggleControl, {
							label: wp.i18n.__(
								'Show Booking Title',
								'modern-hotel-booking'
							),
							checked: attributes.showTitle !== false,
							onChange( val ) {
								props.setAttributes( { showTitle: val } );
							},
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: wp.i18n.__(
								'Show Booking Badge',
								'modern-hotel-booking'
							),
							checked: attributes.showBadge !== false,
							onChange( val ) {
								props.setAttributes( { showBadge: val } );
							},
							__nextHasNoMarginBottom: true,
						} )
					)
				)
			);
		},
		save() {
			return null; // Rendered via PHP
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor );
