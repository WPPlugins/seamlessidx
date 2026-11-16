/**
 * All of this plugin's client-side behavior in one enqueued file (see
 * includes/class-assets.php) — each init*() below guards on its own root
 * element existing, so this file works unmodified on both the search route
 * (filter dropdowns, search map) and the listing route (gallery, listing
 * map, mortgage calculator, lead modal); whichever elements aren't on the
 * current page are simply skipped. `SeamlessIDXData` is localized by
 * class-assets.php (mapbox token, map style, ajax URL, lead nonce, status
 * colors).
 */
( function () {
	"use strict";

	document.addEventListener( "DOMContentLoaded", function () {
		initFilterDropdowns();
		initSearchMap();
		initListingMap();
		initGallery();
		initMortgageCalculator();
		initLeadModal();
		initSaveModal();
		initSaveSearchModal();
		initShareButton();
		initChatWidget();
		initAiInsights();
		initAskAi();
	} );

	// ---------------------------------------------------------------------
	// Filter bar dropdowns (templates/partials/search-bar.php)
	// ---------------------------------------------------------------------
	function initFilterDropdowns() {
		var bar = document.querySelector( ".seamlessidx-filterbar" );
		if ( ! bar ) return;

		var dropdowns = Array.prototype.slice.call( bar.querySelectorAll( ".seamlessidx-dd" ) );

		dropdowns.forEach( function ( dd ) {
			dd.addEventListener( "toggle", function () {
				if ( ! dd.open ) return;
				dropdowns.forEach( function ( other ) {
					if ( other !== dd ) other.open = false;
				} );
			} );
		} );

		document.addEventListener( "click", function ( e ) {
			if ( bar.contains( e.target ) ) return;
			dropdowns.forEach( function ( dd ) {
				dd.open = false;
			} );
		} );

		document.addEventListener( "keydown", function ( e ) {
			if ( e.key !== "Escape" ) return;
			dropdowns.forEach( function ( dd ) {
				dd.open = false;
			} );
		} );
	}

	// ---------------------------------------------------------------------
	// Shared helpers
	// ---------------------------------------------------------------------
	function formatPrice( n ) {
		return new Intl.NumberFormat( "en-US", { style: "currency", currency: "USD", maximumFractionDigits: 0 } ).format( n );
	}

	function sidxData() {
		return window.SeamlessIDXData || {};
	}

	// Mapbox GL is loaded on demand (class-assets.php doesn't enqueue it):
	// script + stylesheet once, the first time a map is about to be seen.
	var mapboxLoading = null;
	function loadMapbox() {
		if ( window.mapboxgl ) return Promise.resolve();
		if ( mapboxLoading ) return mapboxLoading;
		var data = sidxData();
		mapboxLoading = new Promise( function ( resolve, reject ) {
			var css = document.createElement( "link" );
			css.rel = "stylesheet";
			css.href = data.mapboxCss;
			document.head.appendChild( css );
			var script = document.createElement( "script" );
			script.src = data.mapboxJs;
			script.async = true;
			script.onload = function () { resolve(); };
			script.onerror = function () { mapboxLoading = null; reject(); };
			document.head.appendChild( script );
		} );
		return mapboxLoading;
	}

	// Runs fn once el comes within 300px of the viewport. A hidden map
	// (display:none, e.g. grid view) never intersects, so it never loads
	// Mapbox until it's actually shown.
	function whenNearViewport( el, fn ) {
		if ( ! ( "IntersectionObserver" in window ) ) {
			fn();
			return;
		}
		var io = new IntersectionObserver( function ( entries ) {
			for ( var i = 0; i < entries.length; i++ ) {
				if ( entries[ i ].isIntersecting ) {
					io.disconnect();
					fn();
					return;
				}
			}
		}, { rootMargin: "300px" } );
		io.observe( el );
	}

	function withMapbox( el, build ) {
		whenNearViewport( el, function () {
			loadMapbox().then( function () { build( el ); }, function () {} );
		} );
	}

	// ---------------------------------------------------------------------
	// Search results map (templates/search-results.php) — plots the current
	// page of listings as price-pill markers, mirroring ListingsMapPanel.tsx.
	// ---------------------------------------------------------------------
	function initSearchMap() {
		var el = document.getElementById( "seamlessidx-search-map" );
		if ( el ) withMapbox( el, buildSearchMap );
	}

	function buildSearchMap( el ) {

		var points;
		try {
			points = JSON.parse( el.dataset.points || "[]" );
		} catch ( e ) {
			return;
		}
		if ( ! points.length ) return;

		var data = sidxData();
		window.mapboxgl.accessToken = data.mapboxToken;

		var map = new window.mapboxgl.Map( {
			container: el,
			style: data.mapStyle || "mapbox://styles/mapbox/streets-v12",
			center: [ points[ 0 ].lng, points[ 0 ].lat ],
			zoom: 10,
		} );
		map.addControl( new window.mapboxgl.NavigationControl(), "top-right" );

		var popup = null;

		map.on( "load", function () {
			var bounds = new window.mapboxgl.LngLatBounds();

			points.forEach( function ( p ) {
				var color = ( data.statusColors && data.statusColors[ p.status ] ) || "#6b7280";

				var pin = document.createElement( "div" );
				pin.className = "seamlessidx-map-pin";
				pin.style.backgroundColor = color;
				pin.textContent = p.pin;

				var marker = new window.mapboxgl.Marker( { element: pin, anchor: "bottom" } )
					.setLngLat( [ p.lng, p.lat ] )
					.addTo( map );

				pin.addEventListener( "click", function ( e ) {
					e.stopPropagation();
					if ( popup ) popup.remove();
					popup = new window.mapboxgl.Popup( { offset: 24, closeButton: true, maxWidth: "240px" } )
						.setLngLat( [ p.lng, p.lat ] )
						.setHTML(
							'<div class="seamlessidx-map-popup">' +
								( p.photo ? '<img src="' + p.photo + '" alt="" />' : "" ) +
								'<div class="seamlessidx-map-popup-body">' +
									'<p class="seamlessidx-map-popup-price">' + p.price + "</p>" +
									'<p class="seamlessidx-map-popup-street">' + p.street + "</p>" +
									'<p class="seamlessidx-map-popup-stats">' + p.beds + "bd &middot; " + p.baths + "ba &middot; " + p.sqft + " sqft</p>" +
									'<a href="' + p.url + '" class="seamlessidx-map-popup-link">View Details</a>' +
								"</div>" +
							"</div>"
						)
						.addTo( map );
				} );

				bounds.extend( [ p.lng, p.lat ] );
			} );

			if ( points.length === 1 ) {
				map.setCenter( [ points[ 0 ].lng, points[ 0 ].lat ] );
				map.setZoom( 13 );
			} else {
				map.fitBounds( bounds, { padding: 60, maxZoom: 15 } );
			}
		} );
	}

	// ---------------------------------------------------------------------
	// Listing detail location map (templates/partials/listing-map.php)
	// ---------------------------------------------------------------------
	function initListingMap() {
		var el = document.getElementById( "seamlessidx-listing-map" );
		if ( el ) withMapbox( el, buildListingMap );
	}

	function buildListingMap( el ) {

		var lat = parseFloat( el.dataset.lat );
		var lng = parseFloat( el.dataset.lng );
		if ( isNaN( lat ) || isNaN( lng ) ) return;

		var data = sidxData();
		window.mapboxgl.accessToken = data.mapboxToken;

		var map = new window.mapboxgl.Map( {
			container: el,
			style: data.mapStyle || "mapbox://styles/mapbox/streets-v12",
			center: [ lng, lat ],
			zoom: 15,
		} );
		map.addControl( new window.mapboxgl.NavigationControl(), "top-right" );
		new window.mapboxgl.Marker( { color: "#2563eb" } ).setLngLat( [ lng, lat ] ).addTo( map );
	}

	// ---------------------------------------------------------------------
	// Photo gallery lightbox (templates/partials/listing-gallery.php)
	// ---------------------------------------------------------------------
	function initGallery() {
		var root = document.querySelector( ".seamlessidx-gallery-mosaic" );
		var box = document.getElementById( "seamlessidx-lightbox" );
		if ( ! root || ! box ) return;

		var photos;
		try {
			photos = JSON.parse( root.dataset.photos || "[]" );
		} catch ( e ) {
			return;
		}
		if ( ! photos.length ) return;

		var image = box.querySelector( ".seamlessidx-lightbox-image" );
		var count = box.querySelector( ".seamlessidx-lightbox-count" );
		var thumbs = box.querySelector( ".seamlessidx-lightbox-thumbs" );
		var current = 0;

		thumbs.innerHTML = "";
		photos.forEach( function ( url, i ) {
			var btn = document.createElement( "button" );
			btn.type = "button";
			btn.className = "seamlessidx-lightbox-thumb";
			var img = document.createElement( "img" );
			img.src = url;
			img.alt = "";
			btn.appendChild( img );
			btn.addEventListener( "click", function () {
				show( i );
			} );
			thumbs.appendChild( btn );
		} );
		var thumbEls = Array.prototype.slice.call( thumbs.children );

		function show( index ) {
			current = ( index + photos.length ) % photos.length;
			image.src = photos[ current ];
			count.textContent = ( current + 1 ) + " / " + photos.length;
			thumbEls.forEach( function ( t, i ) {
				t.classList.toggle( "is-active", i === current );
			} );
		}

		function open( index ) {
			show( index );
			box.hidden = false;
			document.body.style.overflow = "hidden";
		}

		function close() {
			box.hidden = true;
			document.body.style.overflow = "";
		}

		Array.prototype.slice.call( document.querySelectorAll( "[data-gallery-open]" ) ).forEach( function ( trigger ) {
			trigger.addEventListener( "click", function () {
				open( parseInt( trigger.dataset.galleryOpen, 10 ) || 0 );
			} );
		} );

		box.querySelector( ".seamlessidx-lightbox-close" ).addEventListener( "click", close );
		box.querySelector( ".seamlessidx-lightbox-prev" ).addEventListener( "click", function () {
			show( current - 1 );
		} );
		box.querySelector( ".seamlessidx-lightbox-next" ).addEventListener( "click", function () {
			show( current + 1 );
		} );
		box.addEventListener( "click", function ( e ) {
			if ( e.target === box ) close();
		} );
		document.addEventListener( "keydown", function ( e ) {
			if ( box.hidden ) return;
			if ( e.key === "Escape" ) close();
			if ( e.key === "ArrowLeft" ) show( current - 1 );
			if ( e.key === "ArrowRight" ) show( current + 1 );
		} );
	}

	// ---------------------------------------------------------------------
	// Mortgage calculator (templates/partials/mortgage-calculator.php) —
	// mirrors MortgageCalculator.tsx's amortization formula exactly.
	// ---------------------------------------------------------------------
	function initMortgageCalculator() {
		var root = document.querySelector( ".seamlessidx-mortgage" );
		if ( ! root ) return;

		var priceInput = root.querySelector( "#sidx-m-price" );
		var downInput = root.querySelector( "#sidx-m-down" );
		var rateInput = root.querySelector( "#sidx-m-rate" );
		var yearButtons = Array.prototype.slice.call( root.querySelectorAll( ".seamlessidx-mortgage-year-btn" ) );
		var activeYearBtn = root.querySelector( ".seamlessidx-mortgage-year-btn.is-active" );
		var years = parseInt( ( activeYearBtn && activeYearBtn.dataset.years ) || "30", 10 );

		function recompute() {
			var price = parseFloat( priceInput.value );
			var down = parseFloat( downInput.value );
			var rate = parseFloat( rateInput.value );

			var principal = price * ( 1 - down / 100 );
			var r = rate / 100 / 12;
			var n = years * 12;
			var monthly = r === 0 ? principal / n : ( principal * r * Math.pow( 1 + r, n ) ) / ( Math.pow( 1 + r, n ) - 1 );

			setOut( "price", formatPrice( price ) );
			setOut( "down", down + "% (" + formatPrice( price * down / 100 ) + ")" );
			setOut( "rate", rate.toFixed( 1 ) + "%" );
			setOut( "years", years + " years" );
			setOut( "monthly", formatPrice( monthly ) + "/mo" );
		}

		function setOut( key, text ) {
			var el = root.querySelector( '[data-out="' + key + '"]' );
			if ( el ) el.textContent = text;
		}

		[ priceInput, downInput, rateInput ].forEach( function ( input ) {
			input.addEventListener( "input", recompute );
		} );
		yearButtons.forEach( function ( btn ) {
			btn.addEventListener( "click", function () {
				years = parseInt( btn.dataset.years, 10 );
				yearButtons.forEach( function ( b ) {
					b.classList.toggle( "is-active", b === btn );
				} );
				recompute();
			} );
		} );

		recompute();
	}

	// ---------------------------------------------------------------------
	// Lead modal (templates/partials/lead-modal.php) — POSTs to
	// admin-ajax.php, handled server-side by includes/class-leads.php. The
	// SeamlessIDX API key never reaches this file; WordPress relays the
	// request using its own server-side stored key.
	// ---------------------------------------------------------------------
	function initLeadModal() {
		var modal = document.getElementById( "seamlessidx-lead-modal" );
		var form = document.getElementById( "seamlessidx-lead-form" );
		if ( ! modal || ! form ) return;

		var title = modal.querySelector( ".seamlessidx-modal-title" );
		var typeField = form.querySelector( 'input[name="type"]' );
		var messageField = form.querySelector( "#seamlessidx-lead-message" );
		var statusEl = form.querySelector( ".seamlessidx-lead-status" );
		var successEl = modal.querySelector( ".seamlessidx-lead-success" );
		var submitBtn = form.querySelector( ".seamlessidx-lead-submit" );

		var COPY = {
			question: {
				title: "Ask a Question",
				placeholder: "Hi, I have a question about this listing.",
			},
			tour: {
				title: "Schedule a Showing",
				placeholder: "Hi, I'd like to schedule a showing. Please let me know your available times.",
			},
		};

		function open( type ) {
			// Always a fresh form on open (mirrors ContactForm.tsx, which
			// remounts — and so resets its own useState — every time the
			// modal opens) rather than leaving a previous session's typed
			// values sitting in the fields.
			form.reset();

			var copy = COPY[ type ] || COPY.question;
			title.textContent = copy.title;
			typeField.value = type;
			messageField.placeholder = copy.placeholder;
			form.hidden = false;
			successEl.hidden = true;
			statusEl.textContent = "";
			modal.hidden = false;
			document.body.style.overflow = "hidden";
		}

		function close() {
			modal.hidden = true;
			document.body.style.overflow = "";
		}

		Array.prototype.slice.call( document.querySelectorAll( "[data-lead-open]" ) ).forEach( function ( trigger ) {
			trigger.addEventListener( "click", function () {
				open( trigger.dataset.leadOpen );
			} );
		} );

		Array.prototype.slice.call( modal.querySelectorAll( "[data-lead-close]" ) ).forEach( function ( trigger ) {
			trigger.addEventListener( "click", close );
		} );
		modal.addEventListener( "click", function ( e ) {
			if ( e.target === modal ) close();
		} );
		document.addEventListener( "keydown", function ( e ) {
			if ( ! modal.hidden && e.key === "Escape" ) close();
		} );

		form.addEventListener( "submit", function ( e ) {
			e.preventDefault();

			if ( ! messageField.value.trim() ) {
				messageField.value = messageField.placeholder;
			}

			var data = sidxData();
			var formData = new FormData( form );
			formData.set( "nonce", data.leadNonce || formData.get( "nonce" ) );

			submitBtn.disabled = true;
			statusEl.textContent = "";

			fetch( data.ajaxUrl, { method: "POST", body: formData, credentials: "same-origin" } )
				.then( function ( res ) {
					return res.json();
				} )
				.then( function ( json ) {
					submitBtn.disabled = false;
					if ( json && json.success ) {
						form.hidden = true;
						successEl.hidden = false;
					} else {
						statusEl.textContent = ( json && json.data && json.data.message ) || "Something went wrong. Please try again.";
					}
				} )
				.catch( function () {
					submitBtn.disabled = false;
					statusEl.textContent = "Something went wrong. Please try again.";
				} );
		} );
	}

	// ---------------------------------------------------------------------
	// Save modal (templates/partials/save-login-modal.php) — every
	// [data-save-trigger] heart button on the page (search cards, the
	// listing stats card) opens this one shared modal. There's no local
	// saved/unsaved toggle state here at all: this page has no session for
	// the client's buyer-account system (see save-login-modal.php's
	// docblock), so every click always opens the same login/signup prompt,
	// same as what an anonymous visitor sees on the hosted site.
	// ---------------------------------------------------------------------
	function initSaveModal() {
		var modal = document.getElementById( "seamlessidx-save-modal" );
		var triggers = Array.prototype.slice.call( document.querySelectorAll( "[data-save-trigger]" ) );
		if ( ! modal || ! triggers.length ) return;

		function open() {
			modal.hidden = false;
			document.body.style.overflow = "hidden";
		}

		function close() {
			modal.hidden = true;
			document.body.style.overflow = "";
		}

		triggers.forEach( function ( trigger ) {
			trigger.addEventListener( "click", open );
		} );

		Array.prototype.slice.call( modal.querySelectorAll( "[data-save-close]" ) ).forEach( function ( trigger ) {
			trigger.addEventListener( "click", close );
		} );
		modal.addEventListener( "click", function ( e ) {
			if ( e.target === modal ) close();
		} );
		document.addEventListener( "keydown", function ( e ) {
			if ( ! modal.hidden && e.key === "Escape" ) close();
		} );
	}

	// ---------------------------------------------------------------------
	// Share button (templates/partials/listing-stats-card.php) — plain
	// clipboard copy, no account/login needed.
	// ---------------------------------------------------------------------
	function initShareButton() {
		Array.prototype.slice.call( document.querySelectorAll( "[data-share-url]" ) ).forEach( function ( btn ) {
			var label = btn.querySelector( ".seamlessidx-share-label" );
			btn.addEventListener( "click", function () {
				var url = btn.dataset.shareUrl;
				var restore = label ? label.textContent : null;
				var done = function () {
					if ( label ) {
						label.textContent = "Copied!";
						setTimeout( function () {
							label.textContent = restore;
						}, 2000 );
					}
				};
				if ( navigator.clipboard && navigator.clipboard.writeText ) {
					navigator.clipboard.writeText( url ).then( done ).catch( function () {} );
				}
			} );
		} );
	}

	// ---------------------------------------------------------------------
	// Save Search modal (templates/partials/save-search-modal.php) — unlike
	// the listing-save heart, this needs no account at all (just an email),
	// so it's a real form submit via admin-ajax.php (includes/
	// class-saved-searches.php), not another login-prompt redirect.
	// ---------------------------------------------------------------------
	function initSaveSearchModal() {
		var modal = document.getElementById( "seamlessidx-save-search-modal" );
		var form = document.getElementById( "seamlessidx-save-search-form" );
		var triggers = Array.prototype.slice.call( document.querySelectorAll( "[data-save-search-open]" ) );
		if ( ! modal || ! form || ! triggers.length ) return;

		var formView = modal.querySelector( ".seamlessidx-save-search-form-view" );
		var successView = modal.querySelector( ".seamlessidx-save-search-success" );
		var statusEl = form.querySelector( ".seamlessidx-lead-status" );
		var submitBtn = form.querySelector( ".seamlessidx-lead-submit" );
		var successLabel = modal.querySelector( ".seamlessidx-save-search-success-label" );
		var labelField = form.querySelector( "#seamlessidx-search-label" );
		var defaultLabel = labelField ? labelField.value : "";

		function open() {
			formView.hidden = false;
			successView.hidden = true;
			statusEl.textContent = "";
			modal.hidden = false;
			document.body.style.overflow = "hidden";
		}

		function close() {
			modal.hidden = true;
			document.body.style.overflow = "";
		}

		triggers.forEach( function ( trigger ) {
			trigger.addEventListener( "click", open );
		} );
		Array.prototype.slice.call( modal.querySelectorAll( "[data-save-search-close]" ) ).forEach( function ( trigger ) {
			trigger.addEventListener( "click", close );
		} );
		modal.addEventListener( "click", function ( e ) {
			if ( e.target === modal ) close();
		} );
		document.addEventListener( "keydown", function ( e ) {
			if ( ! modal.hidden && e.key === "Escape" ) close();
		} );

		form.addEventListener( "submit", function ( e ) {
			e.preventDefault();

			// No nonce override here (unlike initLeadModal()'s handler) — this
			// form's hidden nonce field already carries the correct value for
			// SavedSearches::NONCE_ACTION from PHP; leadNonce is for a
			// different action (Leads::NONCE_ACTION) and check_ajax_referer()
			// rejects it with a 403 if substituted in.
			var data = sidxData();
			var formData = new FormData( form );

			submitBtn.disabled = true;
			statusEl.textContent = "";

			fetch( data.ajaxUrl, { method: "POST", body: formData, credentials: "same-origin" } )
				.then( function ( res ) {
					return res.json();
				} )
				.then( function ( json ) {
					submitBtn.disabled = false;
					if ( json && json.success ) {
						if ( successLabel ) successLabel.textContent = labelField && labelField.value ? labelField.value : defaultLabel;
						formView.hidden = true;
						successView.hidden = false;
					} else {
						statusEl.textContent = ( json && json.data && json.data.message ) || "Something went wrong. Please try again.";
					}
				} )
				.catch( function () {
					submitBtn.disabled = false;
					statusEl.textContent = "Something went wrong. Please try again.";
				} );
		} );
	}

	// ---------------------------------------------------------------------
	// Chat widget (templates/partials/listing-chat-widget.php) — resizes
	// the iframe wrapper on open/close, mirroring Waypointe Group's own
	// SeamlessIdxChatWidget.tsx exactly (same sizes, same postMessage
	// contract): the embed page can't resize itself since it's cross-origin,
	// so it posts a message instead and this listens for it.
	// ---------------------------------------------------------------------
	function initChatWidget() {
		var wrap = document.getElementById( "seamlessidx-chat-embed" );
		if ( ! wrap ) return;

		var CLOSED = { width: "96px", height: "96px" };

		// Computed fresh on every open (not a fixed constant) — the wrapper
		// is position:fixed, anchored to the right edge, so a flat 440x620
		// would run off the left side of any viewport narrower than that
		// (i.e. every phone). Capping against window.innerWidth/Height minus
		// a small margin keeps the full panel reachable on any screen size
		// while leaving desktop's actual 440x620 untouched.
		function openSize() {
			return {
				width: Math.min( 440, window.innerWidth - 16 ) + "px",
				height: Math.min( 620, window.innerHeight - 16 ) + "px",
			};
		}

		window.addEventListener( "message", function ( e ) {
			if ( e.origin !== "https://seamlessidx.com" ) return;
			if ( ! e.data || e.data.type !== "seamlessidx-chat-resize" ) return;
			var size = e.data.open ? openSize() : CLOSED;
			wrap.style.width = size.width;
			wrap.style.height = size.height;
		} );
	}
	// ---------------------------------------------------------------------
	// AI Insights (templates/partials/ai-insights.php): loads on the click.
	// ---------------------------------------------------------------------
	function initAiInsights() {
		var root = document.querySelector( "[data-ai-insights]" );
		var settings = window.SeamlessIDXData;
		if ( ! root || ! settings || ! settings.ajaxUrl ) {
			return;
		}

		var prompt = root.querySelector( "[data-ai-insights-prompt]" );
		var loading = root.querySelector( "[data-ai-insights-loading]" );
		var error = root.querySelector( "[data-ai-insights-error]" );
		var list = root.querySelector( "[data-ai-insights-list]" );
		var load = root.querySelector( "[data-ai-insights-load]" );
		if ( ! load ) return; // This plan has Ask AI without insights.

		load.addEventListener( "click", function () {
			prompt.hidden = true;
			loading.hidden = false;

			var body = new URLSearchParams();
			body.set( "action", "seamlessidx_ai_insights" );
			body.set( "nonce", settings.aiNonce || "" );
			body.set( "mls_id", root.getAttribute( "data-mls-id" ) );

			fetch( settings.ajaxUrl, { method: "POST", body: body, credentials: "same-origin" } )
				.then( function ( res ) {
					return res.json();
				} )
				.then( function ( json ) {
					if ( ! json.success ) {
						throw new Error( "unavailable" );
					}
					json.data.bullets.forEach( function ( bullet ) {
						var item = document.createElement( "li" );
						item.textContent = bullet;
						list.appendChild( item );
					} );
					list.hidden = false;
				} )
				.catch( function () {
					error.hidden = false;
				} )
				.then( function () {
					loading.hidden = true;
				} );
		} );
	}

	// ---------------------------------------------------------------------
	// Ask AI (templates/partials/ai-insights.php). The conversation lives only
	// in this variable and is sent with each question; nothing is stored.
	// ---------------------------------------------------------------------
	function initAskAi() {
		var root = document.querySelector( "[data-ask-ai]" );
		var card = document.querySelector( "[data-ai-insights]" );
		var settings = sidxData();
		if ( ! root || ! card || ! settings.ajaxUrl ) return;

		var turnsEl = root.querySelector( "[data-ask-ai-turns]" );
		var suggestions = root.querySelector( "[data-ask-ai-suggestions]" );
		var form = root.querySelector( "[data-ask-ai-form]" );
		var input = root.querySelector( "[data-ask-ai-input]" );
		var send = root.querySelector( "[data-ask-ai-send]" );
		var errorEl = root.querySelector( "[data-ask-ai-error]" );
		var turns = [];
		var busy = false;

		function addBubble( role, text ) {
			var bubble = document.createElement( "p" );
			bubble.className = "seamlessidx-ask-ai-bubble is-" + role;
			bubble.textContent = text;
			turnsEl.appendChild( bubble );
			turnsEl.hidden = false;
			turnsEl.scrollTop = turnsEl.scrollHeight;
			return bubble;
		}

		function ask( question ) {
			var q = question.trim().slice( 0, 500 );
			if ( ! q || busy ) return;

			var next = turns.concat( [ { role: "user", content: q } ] ).slice( -10 );
			var userBubble = addBubble( "user", q );
			var thinking = addBubble( "assistant", "…" );
			suggestions.hidden = true;
			errorEl.hidden = true;
			input.value = "";
			busy = true;
			send.disabled = true;

			var body = new URLSearchParams();
			body.set( "action", "seamlessidx_ask_ai" );
			body.set( "nonce", settings.aiNonce || "" );
			body.set( "mls_id", card.getAttribute( "data-mls-id" ) );
			body.set( "messages", JSON.stringify( next ) );

			fetch( settings.ajaxUrl, { method: "POST", body: body, credentials: "same-origin" } )
				.then( function ( res ) {
					return res.json();
				} )
				.then( function ( json ) {
					if ( ! json.success ) {
						throw new Error( ( json.data && json.data.message ) || "" );
					}
					thinking.textContent = json.data.answer;
					turns = next.concat( [ { role: "assistant", content: json.data.answer } ] );
					turnsEl.scrollTop = turnsEl.scrollHeight;
				} )
				.catch( function ( e ) {
					// Put the question back so the buyer can try again.
					turnsEl.removeChild( thinking );
					turnsEl.removeChild( userBubble );
					turnsEl.hidden = ! turns.length;
					suggestions.hidden = turns.length > 0;
					input.value = q;
					errorEl.textContent = e.message || "The assistant isn't available right now.";
					errorEl.hidden = false;
				} )
				.then( function () {
					busy = false;
					send.disabled = false;
				} );
		}

		form.addEventListener( "submit", function ( e ) {
			e.preventDefault();
			ask( input.value );
		} );
		Array.prototype.slice.call( root.querySelectorAll( "[data-ask-ai-suggestion]" ) ).forEach( function ( button ) {
			button.addEventListener( "click", function () {
				ask( button.textContent );
			} );
		} );
	}
} )();
