/**
 * Story 27: the Settings tabs in pqm-admin.js, run in jsdom. The fixture
 * mirrors render_settings()'s tab markup; render-matrix-harness.php locks
 * that markup on the PHP side. Bug 174: the unsaved-changes guard
 * (beforeunload) on the same form.
 */

const SCRIPT = '../../postquality/admin/js/pqm-admin.js';

/**
 * The Settings page for these tab slugs: tab bar, the one form, a panel each.
 *
 * @param {string[]} slugs Tab slugs in render order; the first starts active.
 */
function renderPage( slugs ) {
	document.body.className = 'js';
	document.body.innerHTML = `
		<div class="wrap pqm-wrap">
			<nav class="nav-tab-wrapper pqm-tabs">
				${ slugs
					.map(
						( slug, i ) =>
							`<a href="#tab-${ slug }" id="pqm-tab-${ slug }" class="nav-tab${
								i === 0 ? ' nav-tab-active' : ''
							}">${ slug }</a>`
					)
					.join( '' ) }
			</nav>
			<form method="post" action="options.php">
				<input type="hidden" name="_wp_http_referer" value="/wp-admin/admin.php?page=postquality-settings" />
				${ slugs
					.map(
						( slug, i ) =>
							`<div class="pqm-tab-panel${
								i === 0 ? ' is-active' : ''
							}" id="pqm-panel-${ slug }">${
								PANEL_BODY[ slug ]
							}</div>`
					)
					.join( '' ) }
			</form>
		</div>`;
}

const PANEL_BODY = {
	connection:
		'<h2>License</h2><input type="url" id="pqm_notification_url" />',
	ai:
		'<h2>AI Model</h2><h2 id="pqm-context-settings">AI Prompts &amp; Context</h2>' +
		'<input type="text" id="pqm_text" /><textarea id="pqm_area"></textarea>' +
		'<input type="number" id="pqm_num" /><input type="radio" name="pqm_preset" id="pqm_radio" />' +
		'<input type="checkbox" id="pqm_check" /><select id="pqm_select"><option>a</option><option>b</option></select>' +
		'<input type="range" id="pqm_range" />' +
		'<select id="pqm_default_model"><option value="m">m</option><option value="custom">Custom model ID…</option></select>' +
		'<input type="text" id="pqm_custom_model" class="pqm-hidden" />' +
		'<details class="pqm-agent-box" id="pqm_agent_box" data-agent="x"><summary>Agent</summary>' +
		'<textarea id="pqm_agent_inst_x"></textarea><input id="pqm_agent_temp_x" /><span></span>' +
		'<select id="pqm_agent_model_x"><option value=""></option></select>' +
		'<button type="button" class="pqm-reset-agent" data-agent="x"><span id="pqm_reset_inner">Reset</span></button>' +
		'</details>',
	automation: '<h2 id="pqm-cron-settings">Automated Reviews (Cron)</h2>',
	usage: '<h2 id="pqm-quota-settings">Monthly Quota</h2>',
};
const ALL = [ 'connection', 'ai', 'automation', 'usage' ];

/**
 * Load pqm-admin.js fresh and run its DOMContentLoaded boot once.
 *
 * @param {string} hash URL hash the page opens with, e.g. '#tab-ai'.
 */
function boot( hash = '' ) {
	window.history.replaceState(
		null,
		'',
		'/wp-admin/admin.php?page=postquality-settings' + hash
	);
	window.postqualityAdmin = {};
	const listen = jest.spyOn( document, 'addEventListener' );
	jest.isolateModules( () => require( SCRIPT ) );
	const [ , init ] = listen.mock.calls.find(
		( [ type ] ) => type === 'DOMContentLoaded'
	);
	listen.mockRestore();
	init();
}

const tab = ( slug ) => document.getElementById( 'pqm-tab-' + slug );
const panel = ( slug ) => document.getElementById( 'pqm-panel-' + slug );
const referer = () =>
	document.querySelector( 'input[name="_wp_http_referer"]' ).value;
const activeSlugs = () =>
	ALL.filter( ( slug ) => panel( slug )?.classList.contains( 'is-active' ) );
const press = ( slug, key, extra = {} ) =>
	tab( slug ).dispatchEvent(
		new window.KeyboardEvent( 'keydown', {
			key,
			bubbles: true,
			cancelable: true,
			...extra,
		} )
	);

beforeEach( () => {
	window.Element.prototype.scrollIntoView = jest.fn();
	document.documentElement.dir = '';
	document.documentElement.className = '';
} );

describe( 'Settings tabs', () => {
	test( 'boot adds the ARIA tabs pattern and keeps the first tab', () => {
		renderPage( ALL );
		boot();
		expect(
			document.querySelector( '.pqm-tabs' ).getAttribute( 'role' )
		).toBe( 'tablist' );
		ALL.forEach( ( slug, i ) => {
			expect( tab( slug ).getAttribute( 'role' ) ).toBe( 'tab' );
			expect( tab( slug ).getAttribute( 'aria-controls' ) ).toBe(
				'pqm-panel-' + slug
			);
			expect( tab( slug ).getAttribute( 'aria-selected' ) ).toBe(
				i === 0 ? 'true' : 'false'
			);
			expect( tab( slug ).tabIndex ).toBe( i === 0 ? 0 : -1 );
			expect( panel( slug ).getAttribute( 'role' ) ).toBe( 'tabpanel' );
			expect( panel( slug ).getAttribute( 'aria-labelledby' ) ).toBe(
				'pqm-tab-' + slug
			);
		} );
		expect( activeSlugs() ).toEqual( [ 'connection' ] );
		expect( window.location.hash ).toBe( '' );
	} );

	test( 'a click opens its panel, records the hash and the save referer', () => {
		renderPage( ALL );
		boot();
		tab( 'automation' ).click();
		expect( activeSlugs() ).toEqual( [ 'automation' ] );
		expect( tab( 'automation' ).getAttribute( 'aria-selected' ) ).toBe(
			'true'
		);
		expect( tab( 'automation' ).classList ).toContain( 'nav-tab-active' );
		expect( tab( 'connection' ).classList ).not.toContain(
			'nav-tab-active'
		);
		expect( window.location.hash ).toBe( '#tab-automation' );
		expect( referer() ).toBe(
			'/wp-admin/admin.php?page=postquality-settings#tab-automation'
		);
		tab( 'usage' ).click(); // the referer keeps one hash, never two
		expect( referer() ).toBe(
			'/wp-admin/admin.php?page=postquality-settings#tab-usage'
		);
	} );

	test( 'arrow keys move with wrap-around, Home and End jump, focus follows', () => {
		renderPage( ALL );
		boot();
		press( 'connection', 'ArrowRight' );
		expect( activeSlugs() ).toEqual( [ 'ai' ] );
		expect( document.activeElement ).toBe( tab( 'ai' ) );
		press( 'ai', 'ArrowLeft' );
		press( 'connection', 'ArrowLeft' );
		expect( activeSlugs() ).toEqual( [ 'usage' ] );
		press( 'usage', 'ArrowRight' );
		expect( activeSlugs() ).toEqual( [ 'connection' ] );
		press( 'connection', 'End' );
		expect( activeSlugs() ).toEqual( [ 'usage' ] );
		press( 'usage', 'Home' );
		expect( activeSlugs() ).toEqual( [ 'connection' ] );
	} );

	test( 'on a right-to-left site the arrows follow the mirrored layout', () => {
		document.documentElement.dir = 'rtl';
		renderPage( ALL );
		boot();
		press( 'connection', 'ArrowLeft' );
		expect( activeSlugs() ).toEqual( [ 'ai' ] );
		press( 'ai', 'ArrowRight' );
		expect( activeSlugs() ).toEqual( [ 'connection' ] );
	} );

	test( 'modified arrows stay with the browser (Alt+Left is Back)', () => {
		renderPage( ALL );
		boot();
		[ 'altKey', 'ctrlKey', 'metaKey', 'shiftKey' ].forEach( ( mod ) => {
			press( 'connection', 'ArrowRight', { [ mod ]: true } );
		} );
		expect( activeSlugs() ).toEqual( [ 'connection' ] );
	} );

	test.each( [
		[ '#tab-ai', 'ai', false ],
		[ '#pqm-cron-settings', 'automation', true ],
		[ '#pqm-quota-settings', 'usage', true ],
		[ '#pqm-context-settings', 'ai', true ],
	] )( 'the hash %s opens the %s tab', ( hash, slug, scrolls ) => {
		renderPage( ALL );
		boot( hash );
		expect( activeSlugs() ).toEqual( [ slug ] );
		expect( window.location.hash ).toBe( '#tab-' + slug );
		expect( referer() ).toContain( '#tab-' + slug );
		expect( window.Element.prototype.scrollIntoView ).toHaveBeenCalledTimes(
			scrolls ? 1 : 0
		);
	} );

	test.each( [
		[ 'an unknown hash', ALL, '#nothing-here' ],
		[
			'a tab this role lacks (Editor)',
			[ 'ai', 'automation' ],
			'#tab-usage',
		],
	] )(
		'%s keeps the first tab and leaves the URL alone',
		( _, slugs, hash ) => {
			renderPage( slugs );
			boot( hash );
			expect( activeSlugs() ).toEqual( [ slugs[ 0 ] ] );
			expect( window.location.hash ).toBe( hash );
			expect( referer() ).not.toContain( '#' );
		}
	);

	test( 'boot clears the inline guard that hid the panels', () => {
		document.documentElement.classList.add( 'pqm-tabs-pending' );
		renderPage( ALL );
		boot( '#tab-usage' );
		expect( document.documentElement.classList ).not.toContain(
			'pqm-tabs-pending'
		);
	} );

	test( 'boot marks the page ready, which keeps the inline fallback from revealing every panel (PQM-80)', () => {
		renderPage( ALL );
		expect( document.documentElement.classList ).not.toContain(
			'pqm-tabs-ready'
		);
		boot();
		expect( document.documentElement.classList ).toContain(
			'pqm-tabs-ready'
		);
	} );

	test( 'a script that boots after the 3 s fallback takes the page back to its tabs (PQM-80)', () => {
		document.documentElement.classList.add( 'pqm-tabs-failed' );
		renderPage( ALL );
		boot();
		expect( document.documentElement.classList ).not.toContain(
			'pqm-tabs-failed'
		);
		expect( document.documentElement.classList ).toContain(
			'pqm-tabs-ready'
		);
	} );

	test( 'a field the browser rejects opens its panel', () => {
		renderPage( ALL );
		boot();
		tab( 'ai' ).click();
		document
			.getElementById( 'pqm_notification_url' )
			.dispatchEvent( new Event( 'invalid', { cancelable: true } ) );
		expect( activeSlugs() ).toEqual( [ 'connection' ] );
	} );
} );

describe( 'Unsaved changes (bug 174)', () => {
	let leaveListeners;
	let addSpy;

	beforeEach( () => {
		leaveListeners = [];
		const real = window.addEventListener.bind( window );
		addSpy = jest
			.spyOn( window, 'addEventListener' )
			.mockImplementation( ( type, fn, opts ) => {
				if ( type === 'beforeunload' ) {
					leaveListeners.push( fn );
				}
				real( type, fn, opts );
			} );
	} );

	afterEach( () => {
		addSpy.mockRestore();
		leaveListeners.forEach( ( fn ) =>
			window.removeEventListener( 'beforeunload', fn )
		);
	} );

	const asks = () => {
		const e = new Event( 'beforeunload', { cancelable: true } );
		window.dispatchEvent( e );
		return e.defaultPrevented;
	};
	const $ = ( id ) => document.getElementById( id );
	const fire = ( el, type ) =>
		el.dispatchEvent( new Event( type, { bubbles: true } ) );

	test( 'an untouched page, tabs and keys do not ask', () => {
		renderPage( ALL );
		boot();
		tab( 'ai' ).click();
		press( 'ai', 'ArrowRight' );
		const box = $( 'pqm_agent_box' );
		box.open = true;
		box.dispatchEvent( new Event( 'toggle' ) );
		expect( leaveListeners ).toHaveLength( 0 );
		expect( asks() ).toBe( false );
	} );

	test.each( [
		[ 'text', 'pqm_text', 'input' ],
		[ 'url', 'pqm_notification_url', 'input' ],
		[ 'number', 'pqm_num', 'input' ],
		[ 'textarea', 'pqm_area', 'input' ],
		[ 'custom model id', 'pqm_custom_model', 'input' ],
	] )( 'typing in a %s field asks', ( _, id, type ) => {
		renderPage( ALL );
		boot();
		fire( $( id ), type );
		expect( asks() ).toBe( true );
	} );

	test.each( [
		[ 'radio', 'pqm_radio', 'change' ],
		[ 'checkbox', 'pqm_check', 'change' ],
		[ 'select', 'pqm_select', 'change' ],
		[ 'range', 'pqm_range', 'input' ],
	] )( 'picking a %s asks', ( _, id, type ) => {
		renderPage( ALL );
		boot();
		fire( $( id ), type );
		expect( asks() ).toBe( true );
	} );

	test( 'Reset to Defaults asks even when nothing changes', () => {
		renderPage( ALL );
		boot();
		$( 'pqm_reset_inner' ).click();
		expect( asks() ).toBe( true );
	} );

	test( 'putting the old value back still asks', () => {
		renderPage( ALL );
		boot();
		const field = $( 'pqm_text' );
		field.value = 'x';
		fire( field, 'input' );
		field.value = '';
		fire( field, 'input' );
		expect( asks() ).toBe( true );
		expect( leaveListeners ).toHaveLength( 1 );
	} );

	test( 'a submit after a change stops asking', () => {
		renderPage( ALL );
		boot();
		fire( $( 'pqm_text' ), 'input' );
		expect( asks() ).toBe( true );
		document
			.querySelector( 'form' )
			.dispatchEvent( new Event( 'submit', { cancelable: true } ) );
		expect( asks() ).toBe( false );
	} );

	test( 'an invalid field without a submit keeps asking', () => {
		renderPage( ALL );
		boot();
		fire( $( 'pqm_text' ), 'input' );
		$( 'pqm_notification_url' ).dispatchEvent(
			new Event( 'invalid', { cancelable: true } )
		);
		expect( asks() ).toBe( true );
	} );

	test( 'the n8n Workflow page never asks', () => {
		document.body.innerHTML =
			'<div class="wrap pqm-wrap"><form class="pqm-webhook-form"><input type="url" id="pqm_hook" /></form></div>';
		boot();
		fire( $( 'pqm_hook' ), 'input' );
		expect( asks() ).toBe( false );
	} );
} );
