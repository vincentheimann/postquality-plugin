/**
 * PQM-81: a model change that locks or unlocks Reasoning Effort or
 * Temperature is announced once through wp.a11y.speak(), by pqm-admin.js
 * run in jsdom. The fixture mirrors the AI tab's agent boxes
 * (render_overrides__premium_only()); the render harness locks that markup.
 */

const SCRIPT = '../../postquality/admin/js/pqm-admin.js';

const I18N = {
	effortOn: 'Reasoning Effort is now available for the selected model.',
	effortOff: 'Reasoning Effort is not available for the selected model.',
	temperatureOn: 'Temperature is now available for the selected model.',
	temperatureOff: 'Temperature is not available for the selected model.',
};

const REGISTRY = {
	full: { temperature: true, effortLevels: [ 'high' ] },
	full2: { temperature: true, effortLevels: [ 'high' ] },
	tempOnly: { temperature: true, effortLevels: [] },
	effortOnly: { temperature: false, effortLevels: [ 'high' ] },
	none: { temperature: false, effortLevels: [] },
};

function box( key, caps ) {
	return `
		<details class="pqm-agent-box" data-agent="${ key }">
			<select class="pqm-agent-model"><option value=""></option><option value="none">none</option></select>
			<select class="pqm-agent-effort"${ caps.effortLevels.length ? '' : ' disabled' }>
				<option value="high">high</option></select>
			<p class="pqm-effort-desc"></p><p class="pqm-effort-hint pqm-hidden"></p>
			<div class="pqm-temp-row"><input type="range" class="pqm-temp-range"${
				caps.temperature ? '' : ' disabled'
			} /></div>
			<p class="pqm-temp-desc"></p><p class="pqm-temp-hint pqm-hidden"></p>
		</details>`;
}

/**
 * The AI tab with these boxes, the global model select and the custom field.
 *
 * @param {string} model Stored default model, a registry key or 'custom'.
 * @param {number} boxes How many agent boxes the page holds.
 */
function renderAi( model, boxes = 1 ) {
	const caps = REGISTRY[ model ] || { temperature: false, effortLevels: [] };
	document.body.innerHTML = `
		<select id="pqm_default_model">
			${ Object.keys( REGISTRY )
				.map(
					( k ) =>
						`<option value="${ k }"${
							k === model ? ' selected' : ''
						}>${ k }</option>`
				)
				.join( '' ) }
			<option value="custom"${ model === 'custom' ? ' selected' : '' }>Custom</option>
		</select>
		<input type="text" id="pqm_custom_model" />
		${ Array.from( { length: boxes }, ( _, i ) => box( 'a' + i, caps ) ).join( '' ) }`;
}

function boot() {
	window.postqualityAdmin = { modelRegistry: REGISTRY, i18n: I18N };
	const listen = jest.spyOn( document, 'addEventListener' );
	jest.isolateModules( () => require( SCRIPT ) );
	const [ , init ] = listen.mock.calls.find(
		( [ type ] ) => type === 'DOMContentLoaded'
	);
	listen.mockRestore();
	init();
}

function choose( value ) {
	const select = document.getElementById( 'pqm_default_model' );
	select.value = value;
	select.dispatchEvent( new window.Event( 'change', { bubbles: true } ) );
}

beforeEach( () => {
	window.wp = { a11y: { speak: jest.fn() } };
} );

describe( 'Model change announcements (PQM-81)', () => {
	test( 'nothing is said when the page loads', () => {
		renderAi( 'full' );
		boot();
		expect( window.wp.a11y.speak ).not.toHaveBeenCalled();
	} );

	test( 'a model that supports neither knob: one message names both locks', () => {
		renderAi( 'full' );
		boot();
		choose( 'none' );
		expect( window.wp.a11y.speak ).toHaveBeenCalledTimes( 1 );
		expect( window.wp.a11y.speak ).toHaveBeenCalledWith(
			`${ I18N.temperatureOff } ${ I18N.effortOff }`,
			'polite'
		);
	} );

	test( 'back to a model that supports both: one message says they are available', () => {
		renderAi( 'none' );
		boot();
		choose( 'full' );
		expect( window.wp.a11y.speak ).toHaveBeenCalledTimes( 1 );
		expect( window.wp.a11y.speak ).toHaveBeenCalledWith(
			`${ I18N.temperatureOn } ${ I18N.effortOn }`,
			'polite'
		);
	} );

	test( 'only the control that flipped is named', () => {
		renderAi( 'full' );
		boot();
		choose( 'tempOnly' );
		expect( window.wp.a11y.speak ).toHaveBeenCalledWith(
			I18N.effortOff,
			'polite'
		);
	} );

	test( 'a change that locks nothing says nothing', () => {
		renderAi( 'full' );
		boot();
		choose( 'full2' );
		expect( window.wp.a11y.speak ).not.toHaveBeenCalled();
	} );

	test( 'several agent boxes change together: still one announcement, each message once', () => {
		renderAi( 'full', 3 );
		boot();
		choose( 'none' );
		expect( window.wp.a11y.speak ).toHaveBeenCalledTimes( 1 );
		expect( window.wp.a11y.speak.mock.calls[ 0 ][ 0 ] ).toBe(
			`${ I18N.temperatureOff } ${ I18N.effortOff }`
		);
	} );

	test( 'typing a Custom model ID: said when the locks flip, not on every key', () => {
		renderAi( 'full' );
		boot();
		choose( 'custom' ); // an empty custom ID is an unknown model: no knobs
		expect( window.wp.a11y.speak ).toHaveBeenCalledTimes( 1 );
		const field = document.getElementById( 'pqm_custom_model' );
		[ 'c', 'cl', 'cla' ].forEach( ( value ) => {
			field.value = value;
			field.dispatchEvent(
				new window.Event( 'input', { bubbles: true } )
			);
		} );
		expect( window.wp.a11y.speak ).toHaveBeenCalledTimes( 1 );
	} );

	test( "one agent's own model select announces its own flip", () => {
		renderAi( 'full' );
		boot();
		const own = document.querySelector( '.pqm-agent-model' );
		own.value = 'none';
		own.dispatchEvent( new window.Event( 'change', { bubbles: true } ) );
		expect( window.wp.a11y.speak ).toHaveBeenCalledTimes( 1 );
	} );

	test( 'boxes in the locked fieldset (no Pro license): a global model change announces nothing', () => {
		renderAi( 'full', 2 );
		const fieldset = document.createElement( 'fieldset' );
		fieldset.disabled = true;
		document
			.querySelectorAll( '.pqm-agent-box' )
			.forEach( ( b ) => fieldset.appendChild( b ) );
		document.body.appendChild( fieldset );
		boot();
		choose( 'none' );
		expect( window.wp.a11y.speak ).not.toHaveBeenCalled();
	} );

	test( 'without wp.a11y the page still works', () => {
		delete window.wp;
		renderAi( 'full' );
		boot();
		expect( () => choose( 'none' ) ).not.toThrow();
	} );
} );
