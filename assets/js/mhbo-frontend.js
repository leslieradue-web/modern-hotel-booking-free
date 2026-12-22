( function () {
	let flatpickrUid = 0;

	function assignFlatpickrHeaderIds( instance ) {
		if ( ! instance ) {
			return;
		}
		flatpickrUid += 1;
		const uid = flatpickrUid;
		if (
			instance.monthsDropdownContainer &&
			! instance.monthsDropdownContainer.id
		) {
			instance.monthsDropdownContainer.id = 'mhbo-fp-month-' + uid;
			if ( ! instance.monthsDropdownContainer.name ) {
				instance.monthsDropdownContainer.name = 'mhbo_fp_month_' + uid;
			}
		}
		if (
			instance.currentYearElement &&
			! instance.currentYearElement.id
		) {
			instance.currentYearElement.id = 'mhbo-fp-year-' + uid;
			if ( ! instance.currentYearElement.name ) {
				instance.currentYearElement.name = 'mhbo_fp_year_' + uid;
			}
		}
	}

	function resolveFlatpickrLocale( langCode, localeCode, serverL10n ) {
		const firstDayOfWeek =
			serverL10n && typeof serverL10n.firstDayOfWeek === 'number'
				? serverL10n.firstDayOfWeek
				: 1;
		const rangeSeparator =
			serverL10n && serverL10n.rangeSeparator
				? serverL10n.rangeSeparator
				: ' — ';
		const lang = String( langCode || '' )
			.toLowerCase()
			.split( /[-_]/ )[ 0 ];
		const bcp47 = String(
			localeCode || document.documentElement.lang || lang || 'en'
		).replace( /_/g, '-' );

		if (
			lang &&
			typeof flatpickr !== 'undefined' &&
			flatpickr.l10ns &&
			flatpickr.l10ns[ lang ]
		) {
			return Object.assign( {}, flatpickr.l10ns[ lang ], {
				firstDayOfWeek,
			} );
		}

		if (
			serverL10n &&
			serverL10n.months &&
			Array.isArray( serverL10n.months.longhand ) &&
			serverL10n.months.longhand.length === 12 &&
			serverL10n.weekdays &&
			Array.isArray( serverL10n.weekdays.shorthand ) &&
			serverL10n.weekdays.shorthand.length === 7
		) {
			return serverL10n;
		}

		if (
			lang &&
			lang !== 'en' &&
			typeof Intl !== 'undefined' &&
			typeof Intl.DateTimeFormat === 'function'
		) {
			try {
				const cap = ( s ) =>
					s ? s.charAt( 0 ).toUpperCase() + s.slice( 1 ) : s;
				const wdShortFmt = new Intl.DateTimeFormat( bcp47, {
					weekday: 'short',
					timeZone: 'UTC',
				} );
				const wdLongFmt = new Intl.DateTimeFormat( bcp47, {
					weekday: 'long',
					timeZone: 'UTC',
				} );
				const mShortFmt = new Intl.DateTimeFormat( bcp47, {
					month: 'short',
					timeZone: 'UTC',
				} );
				const mLongFmt = new Intl.DateTimeFormat( bcp47, {
					month: 'long',
					timeZone: 'UTC',
				} );

				const wdShort = [];
				const wdLong = [];
				for ( let d = 0; d < 7; d++ ) {
					const dt = new Date( Date.UTC( 2026, 0, 4 + d, 12 ) );
					wdShort.push(
						cap( wdShortFmt.format( dt ).replace( /\.$/, '' ) )
					);
					wdLong.push( cap( wdLongFmt.format( dt ) ) );
				}

				const mShort = [];
				const mLong = [];
				for ( let m = 0; m < 12; m++ ) {
					const dt = new Date( Date.UTC( 2026, m, 15, 12 ) );
					mShort.push(
						cap( mShortFmt.format( dt ).replace( /\.$/, '' ) )
					);
					mLong.push( cap( mLongFmt.format( dt ) ) );
				}

				return {
					weekdays: { shorthand: wdShort, longhand: wdLong },
					months: { shorthand: mShort, longhand: mLong },
					firstDayOfWeek,
					rangeSeparator,
				};
			} catch ( _e ) {
				// Fall back cleanly to default English locale below.
			}
		}

		return { firstDayOfWeek, rangeSeparator };
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		// Initialize all booking forms (Shortcodes and Widgets)
		initBookingForms();
	} );

	function initBookingForms() {
		// Handle both Shortcode and Widget Forms
		const rangePickers = document.querySelectorAll(
			'.mhbo-range-datepicker'
		);
		rangePickers.forEach( ( pickerInput ) => {
			const form = pickerInput.closest( 'form' );
			if ( ! form ) {
				return;
			}

			const checkInInput = form.querySelector( '[name="check_in"]' );
			const checkOutInput = form.querySelector( '[name="check_out"]' );

			if ( checkInInput && checkOutInput ) {
				initFlatpickrRange( pickerInput, checkInInput, checkOutInput );
			}
		} );
	}

	function initFlatpickrRange( pickerInput, checkInInput, checkOutInput ) {
		const prefix =
			typeof mhbo_vars !== 'undefined' && mhbo_vars.storage_prefix
				? mhbo_vars.storage_prefix
				: 'mhbo_';

		// Restore from localStorage if empty
		if ( ! checkInInput.value ) {
			const savedIn = localStorage.getItem( prefix + 'check_in' );
			const savedOut = localStorage.getItem( prefix + 'check_out' );
			if ( savedIn && savedOut ) {
				checkInInput.value = savedIn;
				checkOutInput.value = savedOut;
				const toLabel =
					typeof mhbo_vars !== 'undefined' && mhbo_vars.to
						? mhbo_vars.to
						: 'to';
				pickerInput.value = savedIn + ' ' + toLabel + ' ' + savedOut;
			}
		}

		// Get room_id from form if available
		const form = pickerInput.closest( 'form' );
		const roomIdInput = form
			? form.querySelector( '[name="mhbo_room_id"]' )
			: null;
		const roomId = roomIdInput ? roomIdInput.value : null;

		// Initialize flatpickr with disabled dates
		if (
			roomId &&
			typeof mhbo_vars !== 'undefined' &&
			mhbo_vars.api_base
		) {
			// Show loading state
			pickerInput.placeholder =
				typeof mhbo_vars !== 'undefined' && mhbo_vars.loading
					? mhbo_vars.loading
					: 'Loading availability...';
			pickerInput.disabled = true;

			fetch(
				mhbo_vars.api_base +
					'/calendar-data?room_id=' +
					encodeURIComponent( roomId )
			)
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( data ) {
					const parsed = extractCalendarConstraints( data );
					initFlatpickrWithDisabled(
						pickerInput,
						checkInInput,
						checkOutInput,
						prefix,
						parsed.disabled,
						parsed.canCheckout
					);
				} )
				.catch( function () {
					// On error, initialize without disabled dates (server-side validation will catch issues)
					initFlatpickrWithDisabled(
						pickerInput,
						checkInInput,
						checkOutInput,
						prefix,
						[],
						{}
					);
				} )
				.finally( function () {
					pickerInput.disabled = false;
					pickerInput.placeholder = '';
				} );
		} else {
			// No room_id available, initialize without disabled dates
			initFlatpickrWithDisabled(
				pickerInput,
				checkInInput,
				checkOutInput,
				prefix,
				[],
				{}
			);
		}
	}

	/**
	 * Extract disabled check-in dates and per-date checkout eligibility from calendar data.
	 *
	 * @param {Array} data Calendar data from REST API.
	 * @return {{disabled: Array<string>, canCheckout: Object<string, boolean>}}
	 */
	function extractCalendarConstraints( data ) {
		if ( ! Array.isArray( data ) ) {
			return { disabled: [], canCheckout: {} };
		}
		const disabled = [];
		const canCheckout = {};
		data.forEach( function ( item ) {
			canCheckout[ item.date ] = item.can_checkout !== false;
			if (
				item.status === 'booked' ||
				item.status === 'unbookable' ||
				item.can_checkin === false
			) {
				disabled.push( item.date );
			}
		} );
		return { disabled, canCheckout };
	}

	/**
	 * Initialize flatpickr with disabled dates.
	 *
	 * @param {HTMLElement} pickerInput   The input element.
	 * @param {HTMLElement} checkInInput  Hidden check-in input.
	 * @param {HTMLElement} checkOutInput Hidden check-out input.
	 * @param {string}      prefix        LocalStorage prefix.
	 * @param {Array}       disabledDates Array of disabled date strings.
	 * @param {Object}      canCheckout   Map of date -> boolean checkout eligibility.
	 */
	function initFlatpickrWithDisabled(
		pickerInput,
		checkInInput,
		checkOutInput,
		prefix,
		disabledDates,
		canCheckout
	) {
		if ( typeof flatpickr === 'undefined' ) {
			console.error( 'Flatpickr library not loaded' );
			// Retry after a short delay
			setTimeout( function () {
				initFlatpickrWithDisabled(
					pickerInput,
					checkInInput,
					checkOutInput,
					prefix,
					disabledDates,
					canCheckout
				);
			}, 100 );
			return;
		}

		function getHotelTodayDate() {
			const todayStr =
				typeof mhbo_vars !== 'undefined' && mhbo_vars.hotel_today
					? mhbo_vars.hotel_today
					: '';
			if ( /^\d{4}-\d{2}-\d{2}$/.test( todayStr ) ) {
				const parts = todayStr.split( '-' ).map( Number );
				return new Date( parts[ 0 ], parts[ 1 ] - 1, parts[ 2 ] );
			}
			const local = new Date();
			local.setHours( 0, 0, 0, 0 );
			return local;
		}

		function addHotelDays( baseDate, days ) {
			return new Date(
				baseDate.getFullYear(),
				baseDate.getMonth(),
				baseDate.getDate() + days
			);
		}

		let pendingCheckIn = null; // Track first date click to detect backwards selection
		const maxDays =
			typeof mhbo_vars !== 'undefined' && mhbo_vars.max_advance_days
				? parseInt( mhbo_vars.max_advance_days, 10 )
				: 365;

		const flatpickrLocale = resolveFlatpickrLocale(
			typeof mhbo_vars !== 'undefined' ? mhbo_vars.language : '',
			typeof mhbo_vars !== 'undefined' ? mhbo_vars.locale : '',
			typeof mhbo_vars !== 'undefined' ? mhbo_vars.flatpickr_l10n : null
		);

		flatpickr( pickerInput, {
			mode: 'range',
			dateFormat: 'Y-m-d',
			minDate: getHotelTodayDate(),
			maxDate: addHotelDays( getHotelTodayDate(), maxDays ),
			disable: disabledDates,
			disableMobile: true,
			locale: flatpickrLocale,
			onReady( _selectedDates, _dateStr, instance ) {
				assignFlatpickrHeaderIds( instance );
			},
			onChange( selectedDates, dateStr, instance ) {
				// Backwards-selection guard: if the user clicks a date before their
				// selected check-in, flatpickr reorders the pair. Detect this and
				// restart selection from the earlier date as a fresh check-in.
				if ( selectedDates.length === 2 && pendingCheckIn ) {
					if (
						selectedDates[ 0 ].getTime() !==
						pendingCheckIn.getTime()
					) {
						pendingCheckIn = selectedDates[ 0 ];
						instance.setDate( [ selectedDates[ 0 ] ], true ); // re-fires onChange with length=1
						return;
					}
				}

				// dynamically allow the next booked date to be a checkout date
				if ( selectedDates.length === 1 ) {
					pendingCheckIn = selectedDates[ 0 ];
					const checkIn = selectedDates[ 0 ];
					let firstBookedAfter = null;
					let minDiff = Infinity;

					for ( let i = 0; i < disabledDates.length; i++ ) {
						const bdParts = disabledDates[ i ].split( '-' );
						const bd = new Date(
							bdParts[ 0 ],
							bdParts[ 1 ] - 1,
							bdParts[ 2 ]
						);

						if ( bd > checkIn ) {
							const diff = bd - checkIn;
							if ( diff < minDiff ) {
								minDiff = diff;
								firstBookedAfter = disabledDates[ i ];
							}
						}
					}

					let newDisabled = [ ...disabledDates ];
					if ( firstBookedAfter ) {
						const checkInStr = instance.formatDate(
							checkIn,
							'Y-m-d'
						);
						const allowCheckout =
							! canCheckout ||
							canCheckout[ firstBookedAfter ] !== false;
						if ( allowCheckout ) {
							newDisabled = disabledDates.filter(
								( d ) =>
									d < checkInStr || d > firstBookedAfter
							);
							instance.set( 'maxDate', firstBookedAfter );
						} else {
							const fParts = firstBookedAfter
								.split( '-' )
								.map( Number );
							const prevMax = new Date(
								fParts[ 0 ],
								fParts[ 1 ] - 1,
								fParts[ 2 ] - 1
							);
							instance.set(
								'maxDate',
								instance.formatDate( prevMax, 'Y-m-d' )
							);
						}
					} else {
						instance.set(
							'maxDate',
							addHotelDays( getHotelTodayDate(), maxDays )
						);
					}
					instance.set( 'disable', newDisabled );
				} else if ( selectedDates.length === 2 ) {
					// If both dates are the same, auto-advance checkout to the next available day (min 1 night)
					if (
						selectedDates[ 0 ].getTime() ===
						selectedDates[ 1 ].getTime()
					) {
						const nextDay = new Date( selectedDates[ 0 ] );
						// Find the next non-disabled date for checkout
						for ( let i = 0; i < 30; i++ ) {
							nextDay.setDate( nextDay.getDate() + 1 );
							const checkStr = instance.formatDate(
								nextDay,
								'Y-m-d'
							);
							if ( disabledDates.indexOf( checkStr ) === -1 ) {
								break;
							}
						}
						// Silently update visual selection
						instance.setDate(
							[ selectedDates[ 0 ], nextDay ],
							false
						);
						selectedDates = [ selectedDates[ 0 ], nextDay ];

						// Keep checkout date un-disabled if turnover is allowed
						const preventTurnover =
							( typeof mhbo_vars !== 'undefined' &&
								mhbo_vars.prevent_turnover ) ||
							false;
						const checkOutStr = instance.formatDate(
							nextDay,
							'Y-m-d'
						);
						let newDisabledFinal = disabledDates;
						if ( ! preventTurnover ) {
							newDisabledFinal = disabledDates.filter(
								( d ) => d !== checkOutStr
							);
						}
						instance.set( 'disable', newDisabledFinal );
					} else {
						// Keep checkout date un-disabled if turnover is allowed
						const preventTurnover =
							( typeof mhbo_vars !== 'undefined' &&
								mhbo_vars.prevent_turnover ) ||
							false;
						const checkOutStr2 = instance.formatDate(
							selectedDates[ 1 ],
							'Y-m-d'
						);
						let newDisabledFinal2 = disabledDates;
						if ( ! preventTurnover ) {
							newDisabledFinal2 = disabledDates.filter(
								( d ) => d !== checkOutStr2
							);
						}
						instance.set( 'disable', newDisabledFinal2 );
					}

					const start = instance.formatDate(
						selectedDates[ 0 ],
						'Y-m-d'
					);
					const end = instance.formatDate(
						selectedDates[ 1 ],
						'Y-m-d'
					);

					checkInInput.value = start;
					checkOutInput.value = end;

					// Persistence
					localStorage.setItem( prefix + 'check_in', start );
					localStorage.setItem( prefix + 'check_out', end );
				} else {
					pendingCheckIn = null;
					instance.set( 'disable', disabledDates );
				}
			},
		} );
	}

	// Self-Gating WP Consent API & Complianz Event Listener (Zero-overhead when absent)
	if (
		typeof window.wp_has_consent === 'function' ||
		typeof window.cmplz_has_consent === 'function'
	) {
		const purgePreferencesStorage = function () {
			const prefix =
				typeof mhbo_vars !== 'undefined' && mhbo_vars.storage_prefix
					? mhbo_vars.storage_prefix
					: 'mhbo_';
			try {
				localStorage.removeItem( prefix + 'check_in' );
				localStorage.removeItem( prefix + 'check_out' );
				localStorage.removeItem( prefix + 'currency' );
			} catch ( err ) {
				// Ignore storage errors
			}
		};

		// 1. WP Consent API standard event listener
		document.addEventListener(
			'wp_listen_for_consent_change',
			function ( e ) {
				const categories = e && e.detail ? e.detail : {};
				if ( categories.preferences === 'deny' || categories.preferences === false ) {
					purgePreferencesStorage();
				}
			}
		);

		// 2. Complianz standalone custom status change event listener
		document.addEventListener(
			'cmplz_status_change',
			function () {
				if (
					typeof window.cmplz_has_consent === 'function' &&
					! window.cmplz_has_consent( 'preferences' )
				) {
					purgePreferencesStorage();
				}
			}
		);
	}
} )();
