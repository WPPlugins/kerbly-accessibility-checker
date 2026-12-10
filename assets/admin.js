( function () {
	'use strict';

	var cfg = window.kerblyAc;
	var form = document.getElementById( 'kerbly-ac-form' );
	if ( ! cfg || ! form ) {
		return;
	}

	var input = document.getElementById( 'kerbly-ac-url' );
	var button = document.getElementById( 'kerbly-ac-run' );
	var statusEl = document.getElementById( 'kerbly-ac-status' );
	var resultEl = document.getElementById( 'kerbly-ac-result' );
	var MAX_POLLS = 60;
	var POLL_MS = 3000;

	function setStatus( text, isError ) {
		statusEl.textContent = text || '';
		statusEl.className = 'kerbly-ac__status' + ( isError ? ' is-error' : '' );
	}

	function post( action, data ) {
		var body = new URLSearchParams( data );
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce );
		return fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		} ).then( function ( r ) {
			return r.json();
		} );
	}

	function el( tag, className, text ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( text !== undefined ) {
			node.textContent = text;
		}
		return node;
	}

	function render( data ) {
		var t = cfg.i18n;
		resultEl.textContent = '';
		var card = el( 'div', 'kerbly-ac__card' );

		var scoreRow = el( 'div', 'kerbly-ac__score' );
		scoreRow.appendChild( el( 'strong', '', data.score === null ? '–' : String( data.score ) ) );
		scoreRow.appendChild( el( 'span', '', t.outOf + ' · ' + t.score ) );
		card.appendChild( scoreRow );

		var counts = el( 'ul', 'kerbly-ac__counts' );
		counts.appendChild( el( 'li', '', data.totalIssues + ' ' + t.issuesFound ) );
		[ [ 'CRITICAL', t.critical ], [ 'SERIOUS', t.serious ], [ 'MODERATE', t.moderate ], [ 'MINOR', t.minor ] ].forEach( function ( pair ) {
			counts.appendChild( el( 'li', '', pair[ 1 ] + ': ' + ( data.counts[ pair[ 0 ] ] || 0 ) ) );
		} );
		card.appendChild( counts );
		resultEl.appendChild( card );

		var issues = el( 'div', 'kerbly-ac__card' );
		if ( data.issues.length ) {
			issues.appendChild( el( 'h3', '', t.topIssues ) );
			data.issues.slice( 0, 3 ).forEach( function ( issue ) {
				var row = el( 'div', 'kerbly-ac__issue' );
				var title = el( 'h4' );
				title.appendChild( el( 'span', 'kerbly-ac__tag', issue.impact.charAt( 0 ) + issue.impact.slice( 1 ).toLowerCase() ) );
				title.appendChild( document.createTextNode( issue.title ) );
				row.appendChild( title );
				if ( issue.plain ) {
					row.appendChild( el( 'p', '', issue.plain ) );
				}
				row.appendChild( el( 'p', 'description', issue.elements + ' ' + t.elements ) );
				issues.appendChild( row );
			} );
		} else {
			issues.appendChild( el( 'p', '', t.noIssues ) );
		}

		var link = el( 'a', 'button button-secondary', t.fullReport );
		link.href = data.reportUrl;
		link.target = '_blank';
		link.rel = 'noopener';
		var p = el( 'p' );
		p.appendChild( link );
		issues.appendChild( p );
		resultEl.appendChild( issues );
	}

	function finish() {
		button.disabled = false;
	}

	function poll( scanId, count ) {
		if ( count > MAX_POLLS ) {
			setStatus( cfg.i18n.timeout, true );
			finish();
			return;
		}
		post( 'kerbly_ac_status', { scanId: scanId } ).then( function ( res ) {
			if ( ! res.success ) {
				setStatus( ( res.data && res.data.message ) || cfg.i18n.generic, true );
				finish();
				return;
			}
			var data = res.data;
			if ( data.status === 'COMPLETE' ) {
				setStatus( '', false );
				render( data );
				finish();
			} else if ( data.status === 'FAILED' ) {
				setStatus( cfg.i18n.failed + ( data.error ? ' ' + data.error : '' ), true );
				finish();
			} else {
				setStatus( cfg.i18n.scanning, false );
				window.setTimeout( function () {
					poll( scanId, count + 1 );
				}, POLL_MS );
			}
		} ).catch( function () {
			setStatus( cfg.i18n.generic, true );
			finish();
		} );
	}

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		button.disabled = true;
		resultEl.textContent = '';
		setStatus( cfg.i18n.starting, false );

		post( 'kerbly_ac_start', { url: input.value } ).then( function ( res ) {
			if ( ! res.success ) {
				setStatus( ( res.data && res.data.message ) || cfg.i18n.generic, true );
				finish();
				return;
			}
			poll( res.data.scanId, 1 );
		} ).catch( function () {
			setStatus( cfg.i18n.generic, true );
			finish();
		} );
	} );
}() );
