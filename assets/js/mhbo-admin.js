/**
 * Modern Hotel Booking — Admin JavaScript
 *
 * Provides admin UI enhancements: confirm dialogs for status changes,
 * copy-to-clipboard for iCal URLs, and tabbed interface support.
 *
 * @package
 * @since   2.0.1
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		initConfirmDialogs();
		initCopyButtons();
		initTabs();
		initBulkActions();
	} );

	/**
	 * Confirm dialogs for destructive actions.
	 */
	function initConfirmDialogs() {
		// Booking status changes (confirm/cancel)
		document
			.querySelectorAll( '.mhbo-confirm-action' )
			.forEach( function ( el ) {
				el.addEventListener( 'click', function ( e ) {
					const message =
						el.getAttribute( 'data-confirm' ) || 'Are you sure?';
					if ( ! confirm( message ) ) {
						e.preventDefault();
					}
				} );
			} );

		// Delete confirmations
		document
			.querySelectorAll( '.mhbo-delete-action' )
			.forEach( function ( el ) {
				el.addEventListener( 'click', function ( e ) {
					if (
						! confirm(
							'Are you sure you want to delete this item? This action cannot be undone.'
						)
					) {
						e.preventDefault();
					}
				} );
			} );
	}

	/**
	 * Copy-to-clipboard for iCal URLs and API keys.
	 */
	function writeClipboardText( text, fallbackEl ) {
		const execFallback = function () {
			if ( fallbackEl && fallbackEl.select ) {
				fallbackEl.select();
				if ( fallbackEl.setSelectionRange ) {
					fallbackEl.setSelectionRange( 0, 99999 );
				}
				try {
					document.execCommand( 'copy' );
				} catch ( _err ) {}
				return;
			}
			const ta = document.createElement( 'textarea' );
			ta.value = text;
			ta.setAttribute( 'readonly', '' );
			ta.style.position = 'fixed';
			ta.style.top = '-9999px';
			document.body.appendChild( ta );
			ta.select();
			try {
				document.execCommand( 'copy' );
			} catch ( _err ) {}
			document.body.removeChild( ta );
		};

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			return navigator.clipboard.writeText( text ).catch( execFallback );
		}
		execFallback();
		return Promise.resolve();
	}

	function initCopyButtons() {
		document
			.querySelectorAll( '.mhbo-copy-btn' )
			.forEach( function ( btn ) {
				btn.addEventListener( 'click', function () {
					const targetId = btn.getAttribute( 'data-copy-target' );
					const target = document.getElementById( targetId );

					if ( ! target ) {
						return;
					}

					const text = target.value || target.textContent;
					writeClipboardText( text, target ).then( function () {
						showCopyFeedback( btn, true );
					} );
				} );
			} );
	}

	/**
	 * Toast Notification Engine for modern WP Admin UX (2026 Edition).
	 */
	window.MHBO = window.MHBO || {};

	/**
	 * Display a floating glassmorphic toast notification.
	 *
	 * @param {string} message  - Message text or HTML.
	 * @param {string} type     - 'success' | 'error' | 'warning' | 'info'
	 * @param {number} duration - Display time in ms (default 3500)
	 */
	window.MHBO.toast = function ( message, type, duration ) {
		type = type || 'success';
		duration = duration || 3500;

		let container = document.querySelector( '.mhbo-toast-container' );
		if ( ! container ) {
			container = document.createElement( 'div' );
			container.className = 'mhbo-toast-container';
			document.body.appendChild( container );
		}

		const toast = document.createElement( 'div' );
		toast.className = 'mhbo-toast mhbo-toast-' + type;

		const icons = {
			success:
				'<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" /></svg>',
			error: '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" /></svg>',
			warning:
				'<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" /></svg>',
			info: '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.247.25v3.25a.75.75 0 001.5 0v-3.5A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd" /></svg>',
		};

		const iconWrap = document.createElement( 'div' );
		iconWrap.className = 'mhbo-toast-icon';
		iconWrap.innerHTML = icons[ type ] || icons.info;

		const contentWrap = document.createElement( 'div' );
		contentWrap.className = 'mhbo-toast-content';
		contentWrap.textContent = String( message == null ? '' : message );

		toast.appendChild( iconWrap );
		toast.appendChild( contentWrap );

		container.appendChild( toast );

		// Trigger entrance animation
		requestAnimationFrame( function () {
			toast.classList.add( 'mhbo-toast-visible' );
		} );

		// Auto dismiss
		setTimeout( function () {
			toast.classList.remove( 'mhbo-toast-visible' );
			toast.classList.add( 'mhbo-toast-hiding' );
			setTimeout( function () {
				if ( toast.parentNode ) {
					toast.parentNode.removeChild( toast );
				}
			}, 300 );
		}, duration );
	};

	/**
	 * Show visual feedback after copy action.
	 * @param btn
	 * @param success
	 */
	function showCopyFeedback( btn, success ) {
		const originalText = btn.textContent;
		btn.textContent = success ? '✓ Copied!' : '✗ Failed';
		btn.disabled = true;

		if ( window.MHBO && window.MHBO.toast ) {
			if ( success ) {
				window.MHBO.toast( 'Copied to clipboard!', 'success', 2500 );
			} else {
				window.MHBO.toast(
					'Failed to copy to clipboard',
					'error',
					3000
				);
			}
		}

		setTimeout( function () {
			btn.textContent = originalText;
			btn.disabled = false;
		}, 2000 );
	}

	/**
	 * Tabbed interface for Settings page.
	 */
	function initTabs() {
		const tabNav = document.querySelectorAll(
			'.mhbo-tab-nav a, .mhbo-tab-nav button'
		);
		if ( tabNav.length === 0 ) {
			return;
		}

		tabNav.forEach( function ( tab ) {
			tab.addEventListener( 'click', function ( e ) {
				e.preventDefault();

				let targetId =
					tab.getAttribute( 'data-tab' ) ||
					tab.getAttribute( 'href' );
				if ( targetId && targetId.startsWith( '#' ) ) {
					targetId = targetId.substring( 1 );
				}

				// Remove active states
				tabNav.forEach( function ( t ) {
					t.classList.remove( 'mhbo-tab-active' );
				} );
				document
					.querySelectorAll( '.mhbo-tab-content' )
					.forEach( function ( panel ) {
						panel.style.display = 'none';
					} );

				// Activate clicked tab
				tab.classList.add( 'mhbo-tab-active' );
				const targetPanel = document.getElementById( targetId );
				if ( targetPanel ) {
					targetPanel.style.display = 'block';
				}
			} );
		} );
	}

	/**
	 * Bulk action select-all checkboxes.
	 */
	function initBulkActions() {
		const selectAll = document.getElementById( 'mhbo-select-all' );
		if ( ! selectAll ) {
			return;
		}

		selectAll.addEventListener( 'change', function () {
			const checkboxes =
				document.querySelectorAll( '.mhbo-row-checkbox' );
			checkboxes.forEach( function ( cb ) {
				cb.checked = selectAll.checked;
			} );
		} );
	}

/**
	 * Guest CRM Search
	 * Powers both the WP Dashboard Widget and the Executive Command Center.
	 */
	function initFastGuestSearch() {
		const containers = document.querySelectorAll(
			'.mhbo-fast-guest-search'
		);
		if ( ! containers.length ) {
			return;
		}

		function escapeHtml( str ) {
			return String( str == null ? '' : str )
				.replace( /&/g, '&amp;' )
				.replace( /</g, '&lt;' )
				.replace( />/g, '&gt;' )
				.replace( /"/g, '&quot;' )
				.replace( /'/g, '&#039;' );
		}

		const adminData = window.mhboAdminData || {};
		const nonce = adminData.nonce || '';
		const guestsUrl =
			adminData.guestsAdminUrl || 'admin.php?page=mhbo-guests';
		const currency = adminData.currencySymbol || '$';
		const i18n = adminData.i18n || {
			searching: 'Searching guests…',
			noGuests: 'No matching guests found.',
			newBooking: 'Create New Booking →',
			stays: 'stays',
			stay: 'stay',
			vip: 'VIP',
			caution: 'Caution',
			viewDossier: 'Open Guest Dossier →',
		};

		containers.forEach( function ( container ) {
			const input = container.querySelector( '.mhbo-fast-search-input' );
			const clearBtn = container.querySelector(
				'.mhbo-fast-search-clear'
			);
			const spinner = container.querySelector(
				'.mhbo-fast-search-spinner'
			);
			const dropdown = container.querySelector(
				'.mhbo-fast-search-dropdown'
			);

			if ( ! input || ! dropdown ) {
				return;
			}

			let debounceTimer = null;
			let activeIndex = -1;
			let currentQuery = '';

			function showSpinner( show ) {
				if ( spinner ) {
					spinner.style.display = show ? 'inline-block' : 'none';
				}
				if ( clearBtn ) {
					clearBtn.style.display =
						show || ! input.value.trim() ? 'none' : 'flex';
				}
			}

			function hideDropdown() {
				dropdown.style.display = 'none';
				activeIndex = -1;
			}

			function resetDropdown() {
				dropdown.style.display = 'none';
				dropdown.innerHTML = '';
				activeIndex = -1;
			}

			function highlightActiveItem( items ) {
				items.forEach( function ( item, idx ) {
					if ( idx === activeIndex ) {
						item.classList.add( 'mhbo-item-active' );
						item.scrollIntoView( { block: 'nearest' } );
					} else {
						item.classList.remove( 'mhbo-item-active' );
					}
				} );
			}

			function renderResults( results ) {
				activeIndex = -1;

				if ( ! results || ! results.length ) {
					dropdown.innerHTML =
						'<div class="mhbo-fast-search-empty">' +
						'<span>' +
						escapeHtml( i18n.noGuests ) +
						'</span><br>' +
						'<a href="admin.php?page=mhbo-bookings&action=add" class="mhbo-fast-search-empty-action">' +
						escapeHtml( i18n.newBooking ) +
						'</a>' +
						'</div>';
					dropdown.style.display = 'block';
					return;
				}

				let html = '';
				results.forEach( function ( guest, idx ) {
					const name =
						(
							( guest.first_name || '' ) +
							' ' +
							( guest.last_name || '' )
						).trim() || 'Guest #' + guest.id;
					const isVip = guest.vip_status === 'vip';
					const hasCaution = Number( guest.caution_flag ) === 1;
					const stays = Number( guest.total_stays || 0 );
					const spend = Number(
						parseFloat( guest.total_spend || 0 )
					);
					const formattedSpend = currency + spend.toFixed( 2 );
					const email = guest.email || '';
					const phone = guest.phone || '';
					const metaContact =
						email + ( email && phone ? ' • ' : '' ) + phone;

					const linkUrl =
						guestsUrl +
						'&guest_id=' +
						encodeURIComponent( guest.id );

					html +=
						'<a href="' +
						escapeHtml( linkUrl ) +
						'" class="mhbo-fast-search-item" data-index="' +
						idx +
						'">';
					html += '<div class="mhbo-fast-search-guest-main">';
					html += '<div class="mhbo-fast-search-guest-name-row">';
					html +=
						'<span class="mhbo-fast-search-guest-name">' +
						escapeHtml( name ) +
						'</span>';
					if ( isVip ) {
						html +=
							'<span class="mhbo-fast-pill mhbo-fast-pill-vip">★ ' +
							escapeHtml( i18n.vip ) +
							'</span>';
					}
					if ( hasCaution ) {
						html +=
							'<span class="mhbo-fast-pill mhbo-fast-pill-caution">⚠️ ' +
							escapeHtml( i18n.caution ) +
							'</span>';
					}
					html += '</div>';
					if ( metaContact ) {
						html +=
							'<span class="mhbo-fast-search-guest-meta">' +
							escapeHtml( metaContact ) +
							'</span>';
					}
					html += '</div>';

					html += '<div class="mhbo-fast-search-guest-stats">';
					html +=
						'<span class="mhbo-fast-search-stays">' +
						stays +
						' ' +
						( stays === 1 ? i18n.stay : i18n.stays ) +
						'</span>';
					if ( spend > 0 ) {
						html +=
							'<span class="mhbo-fast-search-spend">' +
							escapeHtml( formattedSpend ) +
							'</span>';
					}
					html += '</div>';
					html += '</a>';
				} );

				html += '<div class="mhbo-fast-search-footer">';
				html +=
					'<span>' +
					results.length +
					' ' +
					( results.length === 1
						? escapeHtml( i18n.match || 'match' )
						: escapeHtml( i18n.matches || 'matches' ) ) +
					'</span>';
				html +=
					'<span>' +
					escapeHtml(
						i18n.keyboardNav || 'Press ↑↓ to choose, Enter to open'
					) +
					'</span>';
				html += '</div>';

				dropdown.innerHTML = html;
				dropdown.style.display = 'block';
			}

			function executeSearch( query ) {
				currentQuery = query;
				showSpinner( true );

				const fetchPromise =
					window.wp && window.wp.apiFetch
						? window.wp.apiFetch( {
								path:
									'/mhbo/v1/guests?search=' +
									encodeURIComponent( query ) +
									'&per_page=6',
						  } )
						: fetch(
								( adminData.restUrl || '/wp-json/' ) +
									'mhbo/v1/guests?search=' +
									encodeURIComponent( query ) +
									'&per_page=6',
								{
									headers: {
										'X-WP-Nonce': nonce,
										'Content-Type': 'application/json',
									},
								}
						  ).then( function ( r ) {
								return r.json();
						  } );

				fetchPromise
					.then( function ( response ) {
						if ( query !== currentQuery ) {
							return; // Discard stale response
						}
						const items =
							response && response.items
								? response.items
								: Array.isArray( response )
								? response
								: [];
						renderResults( items );
					} )
					.catch( function ( err ) {
						if ( query === currentQuery ) {
							dropdown.innerHTML =
								'<div class="mhbo-fast-search-empty"><span style="color:#dc2626;">Search error: ' +
								escapeHtml(
									err.message || 'Failed to query guests'
								) +
								'</span></div>';
							dropdown.style.display = 'block';
						}
					} )
					.finally( function () {
						if ( query === currentQuery ) {
							showSpinner( false );
						}
					} );
			}

			input.addEventListener( 'input', function () {
				const query = input.value.trim();
				clearTimeout( debounceTimer );

				if ( ! query ) {
					showSpinner( false );
					resetDropdown();
					return;
				}

				if ( clearBtn ) {
					clearBtn.style.display = 'flex';
				}

				debounceTimer = setTimeout( function () {
					executeSearch( query );
				}, 150 );
			} );

			input.addEventListener( 'keydown', function ( e ) {
				const items = dropdown.querySelectorAll(
					'.mhbo-fast-search-item'
				);

				if ( e.key === 'ArrowDown' ) {
					if ( dropdown.style.display === 'none' || ! items.length ) {
						return;
					}
					e.preventDefault();
					activeIndex = ( activeIndex + 1 ) % items.length;
					highlightActiveItem( items );
				} else if ( e.key === 'ArrowUp' ) {
					if ( dropdown.style.display === 'none' || ! items.length ) {
						return;
					}
					e.preventDefault();
					activeIndex =
						( activeIndex - 1 + items.length ) % items.length;
					highlightActiveItem( items );
				} else if ( e.key === 'Enter' ) {
					if (
						dropdown.style.display !== 'none' &&
						items.length > 0
					) {
						e.preventDefault();
						const targetItem =
							activeIndex >= 0
								? items[ activeIndex ]
								: items[ 0 ];
						if ( targetItem && targetItem.href ) {
							window.location.href = targetItem.href;
						}
					}
				} else if ( e.key === 'Escape' ) {
					hideDropdown();
					input.blur();
				}
			} );

			input.addEventListener( 'focus', function () {
				const query = input.value.trim();
				if ( query ) {
					if ( dropdown.children.length > 0 ) {
						dropdown.style.display = 'block';
					} else {
						executeSearch( query );
					}
				}
			} );

			if ( clearBtn ) {
				clearBtn.addEventListener( 'click', function () {
					input.value = '';
					clearBtn.style.display = 'none';
					resetDropdown();
					input.focus();
				} );
			}

			// Dismiss on outside click
			document.addEventListener( 'click', function ( e ) {
				if ( ! container.contains( e.target ) ) {
					hideDropdown();
				}
			} );
		} );
	}

	/**
	 * Email Delivery Health & Diagnostic Inspector.
	 */
	function initEmailDiagnostic() {
		const card = document.getElementById( 'mhbo-email-health-card' );
		if ( ! card ) {
			return;
		}

		function escapeHtml( str ) {
			return String( str == null ? '' : str )
				.replace( /&/g, '&amp;' )
				.replace( /</g, '&lt;' )
				.replace( />/g, '&gt;' )
				.replace( /"/g, '&quot;' )
				.replace( /'/g, '&#039;' );
		}

		const tileMailer = document.getElementById( 'mhbo-tile-mailer' );
		const tileDomain = document.getElementById( 'mhbo-tile-domain' );
		const tileSpf = document.getElementById( 'mhbo-tile-spf' );
		const tileDmarc = document.getElementById( 'mhbo-tile-dmarc' );
		const alertsContainer = document.getElementById( 'mhbo-diagnostic-alerts' );
		const failureBanner = document.getElementById( 'mhbo-diagnostic-failure-banner' );
		const rescanBtn = document.getElementById( 'mhbo-btn-rescan-email' );
		const sendBtn = document.getElementById( 'mhbo-btn-send-test-email' );
		const recipientInput = document.getElementById( 'mhbo-test-email-recipient' );
		const spinner = document.getElementById( 'mhbo-test-email-spinner' );
		const resultBox = document.getElementById( 'mhbo-test-email-result' );

		function renderDiagnostic( data ) {
			// 1. Mailer Tile
			if ( tileMailer ) {
				if ( data.is_smtp ) {
					tileMailer.innerHTML = '<span style="color: #166534; display: inline-flex; align-items: center; gap: 4px;">✓ ' + escapeHtml( data.mailer_name ) + '</span>';
				} else {
					tileMailer.innerHTML = '<span style="color: #b45309; display: inline-flex; align-items: center; gap: 4px;">⚠️ ' + escapeHtml( data.mailer_name ) + '</span>';
				}
			}

			// 2. Domain Tile
			if ( tileDomain ) {
				if ( data.is_free_webmail ) {
					tileDomain.innerHTML = '<span style="color: #dc2626; display: inline-flex; align-items: center; gap: 4px;">⚠️ @' + escapeHtml( data.sender_domain ) + ' (Webmail)</span>';
				} else if ( data.domain_matches_site ) {
					tileDomain.innerHTML = '<span style="color: #166534; display: inline-flex; align-items: center; gap: 4px;">✓ @' + escapeHtml( data.sender_domain ) + '</span>';
				} else {
					tileDomain.innerHTML = '<span style="color: #b45309; display: inline-flex; align-items: center; gap: 4px;">ℹ️ @' + escapeHtml( data.sender_domain ) + '</span>';
				}
			}

			// 3. SPF Tile
			if ( tileSpf ) {
				if ( data.is_free_webmail ) {
					tileSpf.innerHTML = '<span style="color: #64748b;">N/A (Provider Managed)</span>';
				} else if ( data.spf_status === 'valid' ) {
					tileSpf.innerHTML = '<span style="color: #166534;">✓ Detected</span>';
				} else if ( data.spf_status === 'missing' ) {
					tileSpf.innerHTML = '<span style="color: #dc2626;">⚠️ Missing</span>';
				} else {
					tileSpf.innerHTML = '<span style="color: #64748b;">Unknown / Unchecked</span>';
				}
			}

			// 4. DMARC Tile
			if ( tileDmarc ) {
				if ( data.is_free_webmail ) {
					tileDmarc.innerHTML = '<span style="color: #dc2626;">Strict (p=reject)</span>';
				} else if ( data.dmarc_status === 'valid' ) {
					const pol = data.dmarc_policy ? ' (p=' + escapeHtml( data.dmarc_policy ) + ')' : '';
					tileDmarc.innerHTML = '<span style="color: #166534;">✓ Detected' + pol + '</span>';
				} else if ( data.dmarc_status === 'missing' ) {
					tileDmarc.innerHTML = '<span style="color: #dc2626;">⚠️ Missing</span>';
				} else {
					tileDmarc.innerHTML = '<span style="color: #64748b;">Unknown / Unchecked</span>';
				}
			}

			// 5. Dynamic Alerts
			if ( alertsContainer ) {
				let alertsHtml = '';
				if ( data.is_free_webmail ) {
					alertsHtml += '<div style="padding: 12px 16px; background: #fef2f2; border-left: 4px solid #ef4444; border-radius: 4px; color: #991b1b; font-size: 13px; line-height: 1.5; margin-bottom: 10px;">' +
						'<strong>⚠️ Free Webmail Address Risk:</strong> You are sending from <code>' + escapeHtml( data.sender_email ) + '</code>. Google and Yahoo DMARC policies (p=reject) require all emails from @' + escapeHtml( data.sender_domain ) + ' to originate from official servers. Since your web server is not authorized by ' + escapeHtml( data.sender_domain ) + ', recipient mailboxes like Gmail and Outlook will reject your booking emails. <strong>Solution:</strong> Change your sender email to an address on your domain (e.g. <code>info@' + escapeHtml( data.site_domain || 'yourdomain.com' ) + '</code>).' +
						'</div>';
				}

				if ( ! data.is_smtp ) {
					alertsHtml += '<div style="padding: 12px 16px; background: #fffbeb; border-left: 4px solid #f59e0b; border-radius: 4px; color: #92400e; font-size: 13px; line-height: 1.5; margin-bottom: 10px;">' +
						'<strong>⚠️ Unauthenticated PHP mail() in use:</strong> Modern email services (Gmail, Yahoo, Outlook) flag emails sent directly via PHP mail() as spam or reject them. <strong>Recommendation:</strong> Install a free dedicated SMTP plugin like <strong>FluentSMTP</strong> or <strong>WP Mail SMTP</strong> to send authenticated emails via Brevo, SendGrid, Amazon SES, or Google Workspace.' +
						'</div>';
				}

				if ( ! data.is_free_webmail && data.dmarc_status === 'missing' ) {
					alertsHtml += '<div style="padding: 12px 16px; background: #eff6ff; border-left: 4px solid #3b82f6; border-radius: 4px; color: #1e40af; font-size: 13px; line-height: 1.5; margin-bottom: 10px;">' +
						'<strong>ℹ️ DMARC Record Recommended:</strong> As of 2024, Google and Yahoo require custom domains to publish a DMARC policy. Add a TXT record to your DNS for <code>_dmarc.' + escapeHtml( data.sender_domain ) + '</code> with value <code>v=DMARC1; p=none;</code>.' +
						'</div>';
				}

				if ( alertsHtml ) {
					alertsContainer.innerHTML = alertsHtml;
					alertsContainer.style.display = 'block';
				} else {
					alertsContainer.style.display = 'none';
				}
			}

			// 6. Last Recorded Failure
			if ( failureBanner ) {
				if ( data.last_failure && data.last_failure.timestamp ) {
					const subj = data.last_failure.subject ? ' &bull; Subject: <em>' + escapeHtml( data.last_failure.subject ) + '</em>' : '';
					failureBanner.innerHTML = '<div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; flex-wrap: wrap;">' +
						'<div>' +
						'<strong>⚠️ Recent Email Delivery Failure Recorded (' + escapeHtml( data.last_failure.timestamp ) + '):</strong><br>' +
						'Recipient: <code>' + escapeHtml( data.last_failure.recipient || 'N/A' ) + '</code>' + subj + '<br>' +
						'Error: <strong style="color: #b91c1c;">' + escapeHtml( data.last_failure.message || 'Unknown error' ) + '</strong>' +
						'</div>' +
						'<button type="button" id="mhbo-btn-clear-mail-failure" class="button button-small" style="background: #ffffff; border-color: #fca5a5; color: #991b1b;">Clear Log</button>' +
						'</div>';
					failureBanner.style.display = 'block';

					const clearBtn = document.getElementById( 'mhbo-btn-clear-mail-failure' );
					if ( clearBtn ) {
						clearBtn.addEventListener( 'click', function () {
							clearBtn.disabled = true;
							window.wp.apiFetch( { path: '/mhbo/v1/admin/email/clear-failure', method: 'POST' } )
								.then( function () {
									failureBanner.style.display = 'none';
								} );
						} );
					}
				} else {
					failureBanner.style.display = 'none';
				}
			}
		}

		function loadDiagnostic() {
			if ( rescanBtn ) {
				rescanBtn.disabled = true;
				const icon = rescanBtn.querySelector( '.dashicons' );
				if ( icon ) {
					icon.classList.add( 'mhbo-spin' );
				}
			}

			if ( window.wp && window.wp.apiFetch ) {
				window.wp.apiFetch( { path: '/mhbo/v1/admin/email/diagnostic' } )
					.then( function ( res ) {
						const data = res && res.data ? res.data : res || {};
						renderDiagnostic( data );
					} )
					.catch( function () {
						// Fail gracefully
					} )
					.finally( function () {
						if ( rescanBtn ) {
							rescanBtn.disabled = false;
							const icon = rescanBtn.querySelector( '.dashicons' );
							if ( icon ) {
								icon.classList.remove( 'mhbo-spin' );
							}
						}
					} );
			}
		}

		// Initial load
		loadDiagnostic();

		if ( rescanBtn ) {
			rescanBtn.addEventListener( 'click', loadDiagnostic );
		}

		// Test Email Dispatcher
		if ( sendBtn && recipientInput ) {
			sendBtn.addEventListener( 'click', function () {
				const recipient = recipientInput.value.trim();
				if ( ! recipient ) {
					recipientInput.focus();
					return;
				}

				sendBtn.disabled = true;
				if ( spinner ) {
					spinner.style.display = 'inline-block';
				}
				if ( resultBox ) {
					resultBox.style.display = 'none';
				}

				window.wp.apiFetch( {
					path: '/mhbo/v1/admin/email/test',
					method: 'POST',
					data: { recipient: recipient },
				} )
					.then( function ( res ) {
						const payload = res && res.data ? res.data : res || {};
						if ( resultBox ) {
							resultBox.innerHTML = '<div style="padding: 14px 16px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; color: #166534; font-size: 13px;">' +
								'<div style="font-weight: 700; font-size: 14px; margin-bottom: 4px;">✓ ' + escapeHtml( payload.message || 'Test email dispatched successfully!' ) + '</div>' +
								'<div>Recipient: <code>' + escapeHtml( payload.recipient || recipient ) + '</code> &bull; Mailer Engine: <strong>' + escapeHtml( payload.mailer_name || 'Active' ) + '</strong> &bull; Probe: <code>' + escapeHtml( payload.probe_id || '' ) + '</code></div>' +
								'<div style="margin-top: 6px; font-size: 12px; color: #15803d;">If you do not see it in a few moments, be sure to inspect your recipient Spam/Junk folder.</div>' +
								'</div>';
							resultBox.style.display = 'block';
						}
					} )
					.catch( function ( err ) {
						const errMessage = ( err && err.message ) ? err.message : 'Unknown dispatch error';
						const suggestion = ( err && err.data && err.data.suggestion ) ? err.data.suggestion : 'We recommend installing FluentSMTP or WP Mail SMTP to resolve server mail delivery issues.';
						if ( resultBox ) {
							resultBox.innerHTML = '<div style="padding: 14px 16px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; color: #991b1b; font-size: 13px;">' +
								'<div style="font-weight: 700; font-size: 14px; margin-bottom: 4px;">✕ Dispatch Failed: ' + escapeHtml( errMessage ) + '</div>' +
								'<div style="line-height: 1.5; margin-top: 6px;">' + escapeHtml( suggestion ) + '</div>' +
								'</div>';
							resultBox.style.display = 'block';
						}
					} )
					.finally( function () {
						sendBtn.disabled = false;
						if ( spinner ) {
							spinner.style.display = 'none';
						}
						// Refresh failure record if one was saved
						loadDiagnostic();
					} );
			} );
		}
	}

	/**
	 * BroadcastChannel sync when settings or pricing rules are saved.
	 * Instantly notifies live front desk tablets without waiting for polling cycle.
	 */
	function initBroadcastSync() {
		if ( typeof BroadcastChannel === 'undefined' ) {
			return;
		}
		const search = window.location.search || '';
		const isUpdated =
			search.indexOf( 'settings-updated=true' ) !== -1 ||
			search.indexOf( 'updated=true' ) !== -1 ||
			document.querySelector(
				'#setting-error-rule_added, #setting-error-rule_deleted, .mhbo-settings-updated, .notice-success.settings-error'
			) !== null;

		if ( isUpdated ) {
			try {
				const bc = new BroadcastChannel( 'mhbo_tablet_sync' );
				bc.postMessage( {
					type: 'BOARD_MUTATION',
					scope: 'admin_settings',
				} );
				bc.close();
			} catch ( _err ) {}
		}
	}

	/**
	 * Copy arbitrary text to clipboard and show temporary feedback on a trigger button.
	 *
	 * @param {HTMLElement|null} btn  Button element that triggered the copy.
	 * @param {string}           text Text to place on the clipboard.
	 */
	function copyTextToClipboard( btn, text ) {
		if ( ! text ) {
			return;
		}
		const cfg = window.mhboAdminSetupConfig || {};
		const copiedText = ( cfg.i18n && cfg.i18n.copied ) || 'Copied!';
		const finish = function () {
			if ( ! btn ) {
				return;
			}
			const origHtml = btn.getAttribute( 'data-orig-html' ) || btn.innerHTML;
			if ( ! btn.getAttribute( 'data-orig-html' ) ) {
				btn.setAttribute( 'data-orig-html', origHtml );
			}
			btn.textContent = '\u2713 ' + copiedText;
			btn.classList.add( 'is-copied' );
			setTimeout( function () {
				btn.innerHTML = origHtml;
				btn.classList.remove( 'is-copied' );
			}, 1500 );
		};

		writeClipboardText( text, null ).then( finish );
	}

	window.MHBO.copyText = copyTextToClipboard;
	window.mhboCopyCode = copyTextToClipboard;

	/**
	 * Send a REST POST request to /mhbo/v1/admin/system/setup/<endpoint>.
	 *
	 * @param {string} endpoint Route suffix (e.g. 'guide-state').
	 * @param {Object} payload  JSON body payload.
	 * @return {Promise<Object>}
	 */
	function postSetupAction( endpoint, payload ) {
		const cfg = window.mhboAdminSetupConfig || {};
		const restBase = cfg.restBase || '';
		const restNonce = cfg.restNonce || '';
		const path = '/mhbo/v1/admin/system/setup/' + endpoint;

		if ( window.wp && typeof window.wp.apiFetch === 'function' ) {
			return window.wp.apiFetch( {
				path,
				method: 'POST',
				headers: {
					'X-WP-Nonce': restNonce,
				},
				data: payload,
			} );
		}

		const url = restBase
			? restBase.replace( /\/+$/, '' ) + '/' + endpoint
			: '/wp-json' + path;

		return window
			.fetch( url, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': restNonce,
				},
				body: JSON.stringify( payload ),
			} )
			.then( function ( res ) {
				return res.json().then( function ( json ) {
					if ( ! res.ok ) {
						throw new Error( ( json && json.message ) || 'Request failed' );
					}
					return json;
				} );
			} );
	}

	function setOnboardingGuideVisibility( dismissed ) {
		const dashCard = document.getElementById( 'mhbo-dash-setup-card' );
		const dashPill = document.getElementById( 'mhbo-dash-setup-pill-wrap' );
		const genBanner = document.getElementById( 'mhbo-general-onboarding-banner' );
		const genPill = document.getElementById( 'mhbo-guide-pill-wrapper' );

		if ( dashCard ) {
			dashCard.classList.toggle( 'is-hidden', dismissed );
		}
		if ( dashPill ) {
			dashPill.classList.toggle( 'is-hidden', ! dismissed );
		}
		if ( genBanner ) {
			genBanner.classList.toggle( 'is-hidden', dismissed );
		}
		if ( genPill ) {
			genPill.classList.toggle( 'is-hidden', ! dismissed );
		}
	}

	window.mhboDismissOnboardingGuide = function () {
		setOnboardingGuideVisibility( true );
		postSetupAction( 'guide-state', { dismissed: true } ).catch( function () {} );
	};

	window.mhboShowOnboardingGuide = function () {
		setOnboardingGuideVisibility( false );
		postSetupAction( 'guide-state', { dismissed: false } ).catch( function () {} );
	};

	/**
	 * Wire onboarding checklist, 1-click page creation, sample data, and shortcode copy handlers.
	 */
	function initOnboardingSetup() {
		const cfg = window.mhboAdminSetupConfig || {};
		const i18n = cfg.i18n || {};

		document.addEventListener( 'click', function ( event ) {
			const dismissBtn = event.target.closest( '.mhbo-onboarding-dismiss-btn[data-mhbo-guide-scope]' );
			if ( dismissBtn ) {
				event.preventDefault();
				window.mhboDismissOnboardingGuide();
				return;
			}

			const reopenBtn = event.target.closest( '.mhbo-guide-reopen-btn[data-mhbo-guide-scope]' );
			if ( reopenBtn ) {
				event.preventDefault();
				window.mhboShowOnboardingGuide();
				return;
			}

			const copyBtn = event.target.closest( '[data-mhbo-copy]' );
			if ( copyBtn ) {
				event.preventDefault();
				copyTextToClipboard( copyBtn, copyBtn.getAttribute( 'data-mhbo-copy' ) || '' );
				return;
			}

			const createBtn = event.target.closest( '.mhbo-create-page-btn' );
			if ( createBtn ) {
				event.preventDefault();
				const pageType = createBtn.getAttribute( 'data-page-type' ) || '';
				if ( ! pageType || createBtn.disabled ) {
					return;
				}
				const origLabel = createBtn.textContent;
				createBtn.disabled = true;
				createBtn.setAttribute( 'aria-busy', 'true' );
				createBtn.classList.add( 'is-busy' );
				createBtn.textContent = i18n.creating || 'Creating\u2026';

				const defaultSelectByType = {
					booking: 'mhbo_booking_page',
					guest_portal: 'mhbo_guest_portal_page',
					balance_payment: 'mhbo_balance_payment_page_id',
				};
				const defaultStatusByType = {
					booking: 'mhbo-booking-page-status',
					guest_portal: 'mhbo-portal-page-status',
					balance_payment: 'mhbo-balance-page-status',
				};
				const isSafeUrl = function ( url ) {
					const val = String( url || '' );
					return /^https?:\/\//i.test( val ) || /^\/wp-admin\//i.test( val );
				};
				const buildReadyChip = function ( title, permalink, editUrl, compact ) {
					const chip = document.createElement( 'div' );
					chip.className = compact ? 'mhbo-page-ready-chip mhbo-page-ready-chip-compact' : 'mhbo-page-ready-chip';
					chip.setAttribute( 'tabindex', '-1' );

					const label = document.createElement( 'span' );
					label.className = 'mhbo-page-ready-label';
					const check = document.createElement( 'span' );
					check.className = 'mhbo-page-ready-check';
					check.setAttribute( 'aria-hidden', 'true' );
					check.textContent = '\u2713';
					const txt = document.createElement( 'span' );
					txt.textContent = compact
						? String( title || '' )
						: ( String( title || '' ) + ' ' + ( i18n.readySuffix || 'Ready' ) ).trim();
					label.appendChild( check );
					label.appendChild( txt );
					chip.appendChild( label );

					const links = document.createElement( 'span' );
					links.className = 'mhbo-page-ready-links';
					let hasLink = false;
					if ( isSafeUrl( permalink ) ) {
						const viewLink = document.createElement( 'a' );
						viewLink.href = String( permalink );
						viewLink.target = '_blank';
						viewLink.rel = 'noopener noreferrer';
						viewLink.textContent = i18n.viewShort || 'View \u2197';
						links.appendChild( viewLink );
						hasLink = true;
					}
					if ( isSafeUrl( editUrl ) ) {
						if ( hasLink ) {
							const sep = document.createElement( 'span' );
							sep.className = 'mhbo-page-ready-sep';
							sep.setAttribute( 'aria-hidden', 'true' );
							sep.textContent = '\u00b7';
							links.appendChild( sep );
						}
						const editLink = document.createElement( 'a' );
						editLink.href = String( editUrl );
						editLink.textContent = i18n.editPage || 'Edit';
						links.appendChild( editLink );
						hasLink = true;
					}
					if ( hasLink ) {
						chip.appendChild( links );
					}
					return chip;
				};
				const buildInlineStatus = function ( badgeText, permalink, editUrl ) {
					const wrap = document.createElement( 'div' );
					wrap.className = 'mhbo-page-status-inline is-ready';
					const badge = document.createElement( 'span' );
					badge.className = 'mhbo-page-status-badge is-ready';
					badge.textContent = badgeText;
					wrap.appendChild( badge );
					if ( isSafeUrl( permalink ) ) {
						const viewLink = document.createElement( 'a' );
						viewLink.href = String( permalink );
						viewLink.target = '_blank';
						viewLink.rel = 'noopener noreferrer';
						viewLink.textContent = i18n.viewShort || 'View \u2197';
						wrap.appendChild( viewLink );
					}
					if ( isSafeUrl( editUrl ) ) {
						const editLink = document.createElement( 'a' );
						editLink.href = String( editUrl );
						editLink.textContent = i18n.editPage || 'Edit';
						wrap.appendChild( editLink );
					}
					return wrap;
				};
				const announce = function ( msg ) {
					const region = document.getElementById( 'mhbo-setup-live-region' );
					if ( region && msg ) {
						region.textContent = '';
						setTimeout( function () {
							region.textContent = msg;
						}, 20 );
					}
				};

				postSetupAction( 'create-page', { page_type: pageType } )
					.then( function ( resp ) {
						const data = ( resp && resp.data ) || resp || {};
						const pageTitle = String( data.title || pageType );
						const permalink = String( data.permalink || '' );
						const editUrl = String( data.edit_url || '' );
						const selectId = createBtn.getAttribute( 'data-select-id' ) || defaultSelectByType[ pageType ] || '';
						const statusId = createBtn.getAttribute( 'data-status-id' ) || defaultStatusByType[ pageType ] || '';
						const parentSlot = createBtn.closest( '.mhbo-page-slot' );

						if ( selectId && data.page_id ) {
							const sel = document.getElementById( selectId );
							if ( sel ) {
								const valStr = String( data.page_id );
								let foundOpt = Array.from( sel.options ).find( function ( opt ) {
									return opt.value === valStr;
								} );
								if ( ! foundOpt ) {
									foundOpt = document.createElement( 'option' );
									foundOpt.value = valStr;
									foundOpt.textContent = pageTitle;
									sel.appendChild( foundOpt );
								}
								sel.value = valStr;
								sel.dataset.mhboInitialValue = valStr;
								if ( statusId ) {
									const statusElForEvt = document.getElementById( statusId );
									if ( statusElForEvt ) {
										statusElForEvt.textContent = '';
										statusElForEvt.appendChild( buildInlineStatus( i18n.activeBadge || '\u2713 Page active', permalink, editUrl ) );
									}
								}
								sel.dispatchEvent( new CustomEvent( 'mhbo:page-linked', { detail: { pageId: valStr } } ) );
							}
						} else if ( statusId ) {
							const statusEl = document.getElementById( statusId );
							if ( statusEl ) {
								statusEl.textContent = '';
								statusEl.appendChild( buildInlineStatus( i18n.activeBadge || '\u2713 Page active', permalink, editUrl ) );
							}
						}

						// Sync every matching .mhbo-page-slot on screen.
						let focusTarget = null;
						const matchingSlots = document.querySelectorAll( '.mhbo-page-slot[data-page-type="' + pageType + '"]' );
						matchingSlots.forEach( function ( slot ) {
							const isCompact = slot.classList.contains( 'mhbo-page-slot-compact' );
							const secondaryLink = slot.querySelector( '.mhbo-setup-secondary-link' );
							const preservedHref = secondaryLink ? secondaryLink.getAttribute( 'href' ) : '';
							const chip = buildReadyChip( pageTitle, permalink, editUrl, isCompact );
							slot.textContent = '';
							slot.appendChild( chip );
							if ( ! isCompact && preservedHref ) {
								const subLink = document.createElement( 'a' );
								subLink.href = preservedHref;
								subLink.className = 'mhbo-setup-secondary-link';
								subLink.textContent = 'booking' === pageType
									? ( i18n.bookingFlowLink || 'Booking Flow \u2193' )
									: ( secondaryLink.textContent || '' );
								slot.appendChild( subLink );
							}
							slot.classList.add( 'is-ready' );
							if ( parentSlot === slot ) {
								focusTarget = chip.querySelector( 'a' ) || chip;
							}
						} );

						// Hide every duplicate create button for this page type.
						document.querySelectorAll( '.mhbo-create-page-btn[data-page-type="' + pageType + '"]' ).forEach( function ( btn ) {
							btn.classList.add( 'is-hidden' );
						} );

						// Live-update onboarding step progress when main booking page is linked.
						if ( 'booking' === pageType ) {
							const allStepCards = Array.from( document.querySelectorAll( '[data-setup-step]' ) );
							if ( allStepCards.length > 0 ) {
								const bookingCard = document.querySelector( '[data-setup-step="booking_page"]' );
								if ( bookingCard ) {
									bookingCard.classList.remove( 'is-current', 'is-upcoming' );
									bookingCard.classList.add( 'is-done' );
									const numEl = bookingCard.querySelector( '.mhbo-setup-step-num' );
									if ( numEl ) {
										numEl.textContent = '\u2713';
									}
									const tagEl = bookingCard.querySelector( '.mhbo-setup-step-tag' );
									if ( tagEl ) {
										tagEl.textContent = i18n.liveBadge || 'Live \u2713';
									}
								}
								let doneCount = 0;
								let assignedCurrent = false;
								allStepCards.forEach( function ( card ) {
									if ( card.classList.contains( 'is-done' ) ) {
										doneCount++;
									} else if ( ! assignedCurrent ) {
										card.classList.remove( 'is-upcoming' );
										card.classList.add( 'is-current' );
										assignedCurrent = true;
									}
								} );
								const totalCount = allStepCards.length;
								const pct = Math.round( ( doneCount / Math.max( 1, totalCount ) ) * 100 );
								const labelEl = document.getElementById( 'mhbo-general-setup-progress-label' );
								if ( labelEl ) {
									labelEl.textContent = doneCount === totalCount
										? ( i18n.allDone || 'All 4 steps done \u2713' )
										: ( i18n.ofComplete || '%1$d of %2$d done' )
											.replace( '%1$d', String( doneCount ) )
											.replace( '%2$d', String( totalCount ) );
								}
								const banner = document.getElementById( 'mhbo-general-onboarding-banner' );
								if ( banner ) {
									const bar = banner.querySelector( '.mhbo-dash-setup-progress[role="progressbar"]' );
									if ( bar ) {
										bar.setAttribute( 'aria-valuenow', String( pct ) );
									}
									const fill = banner.querySelector( '.mhbo-dash-setup-progress-fill' );
									if ( fill ) {
										fill.style.width = pct + '%';
									}
									if ( doneCount === totalCount ) {
										const titleEl = banner.querySelector( '.mhbo-onboarding-title' );
										if ( titleEl && i18n.readyBannerTitle ) {
											titleEl.textContent = i18n.readyBannerTitle;
										}
										const subEl = banner.querySelector( '.mhbo-onboarding-subtitle' );
										if ( subEl && i18n.readyBannerSub ) {
											subEl.textContent = i18n.readyBannerSub;
										}
									}
								}
								const reopenBadge = document.querySelector( '#mhbo-guide-pill-wrapper .mhbo-guide-reopen-badge' );
								if ( reopenBadge ) {
									reopenBadge.textContent = doneCount === totalCount
										? ( i18n.setupComplete || 'Setup Complete' )
										: ( i18n.shortProgress || '%1$d/%2$d done' )
											.replace( '%1$d', String( doneCount ) )
											.replace( '%2$d', String( totalCount ) );
								}
							}
						}

						const announceTemplate = i18n.pageCreatedAnnounce || '%s page created and linked. View and Edit links are now available.';
						announce( announceTemplate.replace( '%s', pageTitle ) );

						if ( ! focusTarget && statusId ) {
							const statusEl = document.getElementById( statusId );
							if ( statusEl ) {
								focusTarget = statusEl.querySelector( 'a' );
							}
						}
						if ( focusTarget && typeof focusTarget.focus === 'function' ) {
							focusTarget.focus();
						}

						if ( window.MHBO && window.MHBO.toast ) {
							window.MHBO.toast(
								data.created ? ( i18n.created || 'Page created and linked!' ) : ( i18n.reused || 'Existing page linked.' ),
								'success'
							);
						}

						if ( '1' === createBtn.getAttribute( 'data-reload' ) ) {
							setTimeout( function () {
								window.location.reload();
							}, 650 );
						}
					} )
					.catch( function ( err ) {
						createBtn.disabled = false;
						createBtn.removeAttribute( 'aria-busy' );
						createBtn.classList.remove( 'is-busy' );
						createBtn.textContent = origLabel;
						const errMsg = ( err && err.message ) || i18n.errorGeneric || 'Action failed.';
						announce( errMsg );
						if ( window.MHBO && window.MHBO.toast ) {
							window.MHBO.toast( errMsg, 'error' );
						}
					} );
				return;
			}

			const sampleBtn = event.target.closest( '.mhbo-sample-data-btn' );
			if ( sampleBtn ) {
				event.preventDefault();
				const sampleAction = sampleBtn.getAttribute( 'data-sample-action' ) || 'seed';
				if ( sampleBtn.disabled ) {
					return;
				}
				if ( 'remove' === sampleAction && ! window.confirm( i18n.confirmRemove || 'Remove sample room types and physical rooms?' ) ) {
					return;
				}
				const origText = sampleBtn.textContent;
				sampleBtn.disabled = true;
				sampleBtn.textContent = 'remove' === sampleAction
					? ( i18n.removingSample || 'Removing\u2026' )
					: ( 'demo' === sampleAction
						? ( i18n.creatingDemo || 'Setting up demo\u2026' )
						: ( i18n.loadingSample || 'Loading\u2026' ) );

				postSetupAction( 'sample-data', { action: sampleAction } )
					.then( function ( resp ) {
						const data = ( resp && resp.data ) || resp || {};
						if ( window.MHBO && window.MHBO.toast && data.message ) {
							window.MHBO.toast( String( data.message ), 'success' );
						}
						setTimeout( function () {
							window.location.reload();
						}, 450 );
					} )
					.catch( function ( err ) {
						sampleBtn.disabled = false;
						sampleBtn.textContent = origText;
						if ( window.MHBO && window.MHBO.toast ) {
							window.MHBO.toast( ( err && err.message ) || i18n.errorGeneric || 'Action failed.', 'error' );
						}
					} );
			}
		} );
	}

	function initGeneralSettingsDensity() {
		const jumpNav   = document.querySelector( '.mhbo-general-jump-nav' );
		const container = document.getElementById( 'mhbo-general-settings-cards' );
		if ( ! jumpNav || ! container ) {
			return;
		}

		const storageKey = 'mhbo_general_view_mode';
		const refCards   = [
			document.getElementById( 'mhbo-sec-shortcodes' ),
			document.getElementById( 'mhbo-sec-rooms-table' ),
		].filter( Boolean );
		const modeBtns   = Array.from( jumpNav.querySelectorAll( '.mhbo-view-mode-btn' ) );

		function applyMode( mode, persist ) {
			const nextMode = 'essentials' === mode ? 'essentials' : 'all';
			jumpNav.setAttribute( 'data-view-mode', nextMode );
			container.setAttribute( 'data-view-mode', nextMode );
			refCards.forEach( function ( card ) {
				card.setAttribute( 'data-view-mode', nextMode );
			} );
			modeBtns.forEach( function ( btn ) {
				const isActive = btn.getAttribute( 'data-settings-mode' ) === nextMode;
				btn.classList.toggle( 'is-active', isActive );
				btn.setAttribute( 'aria-pressed', isActive ? 'true' : 'false' );
			} );
			if ( persist ) {
				try {
					window.localStorage.setItem( storageKey, nextMode );
				} catch ( e ) {
					// Ignore storage quota or private-mode errors.
				}
			}
		}

		function hashTargetsAdvanced( hash ) {
			if ( ! hash || hash.length < 2 ) {
				return false;
			}
			let target = null;
			try {
				target = document.getElementById( decodeURIComponent( hash.slice( 1 ) ) );
			} catch ( e ) {
				target = null;
			}
			if ( ! target ) {
				return false;
			}
			return Boolean( target.closest( '[data-setting-tier="advanced"]' ) );
		}

		if ( hashTargetsAdvanced( window.location.hash ) ) {
			applyMode( 'all', false );
		} else {
			let stored = null;
			try {
				stored = window.localStorage.getItem( storageKey );
			} catch ( e ) {
				stored = null;
			}
			if ( 'essentials' === stored || 'all' === stored ) {
				applyMode( stored, false );
			}
		}

		document.addEventListener( 'click', function ( event ) {
			const modeBtn = event.target.closest( '.mhbo-view-mode-btn, .mhbo-show-all-settings-btn' );
			if ( modeBtn ) {
				const requested = modeBtn.getAttribute( 'data-settings-mode' );
				if ( requested ) {
					applyMode( requested, true );
				}
				return;
			}

			const anchor = event.target.closest( 'a[href^="#"]' );
			if ( anchor ) {
				const href = anchor.getAttribute( 'href' ) || '';
				if ( hashTargetsAdvanced( href ) && 'essentials' === container.getAttribute( 'data-view-mode' ) ) {
					event.preventDefault();
					applyMode( 'all', false );
					let targetEl = null;
					try {
						targetEl = document.getElementById( decodeURIComponent( href.slice( 1 ) ) );
					} catch ( e ) {
						targetEl = null;
					}
					if ( targetEl ) {
						const highlightEl = targetEl.closest( '.mhbo-settings-section-card' ) || targetEl;
						window.requestAnimationFrame( function () {
							const reducedMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
							targetEl.scrollIntoView( {
								behavior: reducedMotion ? 'auto' : 'smooth',
								block: 'start',
							} );
							highlightEl.classList.add( 'is-just-revealed' );
							window.setTimeout( function () {
								highlightEl.classList.remove( 'is-just-revealed' );
							}, 1400 );
						} );
					}
					if ( window.history && typeof window.history.replaceState === 'function' ) {
						window.history.replaceState( null, '', href );
					}
				}
			}
		} );
	}

	function onReady() {
		initFastGuestSearch();
		initEmailDiagnostic();
		initOnboardingSetup();
		initGeneralSettingsDensity();
		
		initBroadcastSync();
	}

if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', onReady );
	} else {
		onReady();
	}
} )();
