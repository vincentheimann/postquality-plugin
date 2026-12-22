/**
 * n8n provisioning, entry 6: the setup dialog's n8n steps, run in jsdom —
 * the whole island (src/setup/index.js) with the n8n Instance island inside
 * it, so the step chosen on open, the island's report, the provisioning
 * body and the manual handoff meet as in the browser. The Anthropic key is
 * sent once to POST /n8n/provision and the field empties after the answer,
 * whatever it is. The WordPress-provided externals (api-fetch, components,
 * url) are not installed here: they are mocked.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';
import { speak } from '@wordpress/a11y';
import apiFetch from '@wordpress/api-fetch';

import SetupIsland from '../../src/setup';
import { POLL_INTERVAL } from '../../src/kit/use-polling';

jest.mock( '@wordpress/a11y', () => ( { speak: jest.fn() } ), {
	virtual: true,
} );
jest.mock( '@wordpress/api-fetch', () => jest.fn(), { virtual: true } );
jest.mock(
	'@wordpress/url',
	() => ( {
		addQueryArgs: ( path ) => path,
		getQueryArg: () => undefined,
		removeQueryArgs: ( url ) => url,
	} ),
	{ virtual: true }
);
jest.mock(
	'@wordpress/components',
	() => ( {
		// A forwardRef, as the real Button: the n8n island focuses it.
		Button: require( '@wordpress/element' ).forwardRef(
			(
				{
					children,
					isBusy,
					isPressed,
					isDestructive,
					variant,
					__next40pxDefaultSize,
					...props
				},
				ref
			) => (
				<button ref={ ref } data-variant={ variant } { ...props }>
					{ children }
				</button>
			)
		),
		Dashicon: () => null,
		// Honours onRequestClose (story 67: the dialog's close refreshes the page).
		Modal: ( { title, children, onRequestClose } ) => (
			<div className="mock-modal">
				<h1>{ title }</h1>
				<button
					type="button"
					className="mock-modal-close"
					onClick={ onRequestClose }
				>
					Close dialog
				</button>
				{ children }
			</div>
		),
		Notice: ( { status, children } ) => (
			<div className={ 'mock-notice-' + status }>{ children }</div>
		),
		SelectControl: () => null,
		ComboboxControl: () => null,
		RadioControl: () => null,
		TextareaControl: () => null,
		Spinner: () => null,
		TextControl: ( {
			label,
			type,
			placeholder,
			value,
			onChange,
			disabled,
			'aria-describedby': describedBy,
		} ) => (
			<input
				aria-label={ label }
				aria-describedby={ describedBy }
				type={ type }
				placeholder={ placeholder }
				value={ value }
				disabled={ disabled }
				onChange={ ( e ) => onChange( e.target.value ) }
			/>
		),
		VisuallyHidden: ( { children } ) => <span>{ children }</span>,
	} ),
	{ virtual: true }
);

const SETUP = '/post-quality/v1/setup';
const CONNECTION = '/post-quality/v1/n8n/connection';
const PROVISION = '/post-quality/v1/n8n/provision';
const BASE = 'https://n8n.example.com';
const PATH = 'pqm-execute-example-com';
const PROVIDER_KEY = 'sk-ant-entry-6-provider-key';
const OLD_BLOCK =
	'<div class="pqm-workflow-status"><p>Not connected.</p></div>';
const NEW_BLOCK =
	'<div class="pqm-workflow-status"><p>Your workflow answers.</p></div>';

const NOT_SET = {
	base_url: '',
	key_set: false,
	key_hint: '',
	probe: null,
	connected: false,
};
const PASSING = {
	base_url: BASE,
	key_set: true,
	key_hint: 'ab12',
	probe: { ok: true, cause: '', message: 'Connected to n8n.', at: 1 },
	connected: true,
};

/**
 * GET /setup of a fresh Pro site; `values` override it.
 *
 * @param {Object} values Fields to change.
 * @return {Object} Setup state.
 */
function siteState( values = {} ) {
	return {
		complete: false,
		connected: false,
		first_result: false,
		webhook_url: '',
		webhook_path: PATH,
		steps: {
			n8n: false,
			provision: false,
			manual: false,
			review: false,
			profile: false,
			standards: false,
			schedule: false,
		},
		n8n: NOT_SET,
		manual: false,
		manual_reason: null,
		provisioned: false,
		leftovers: false,
		build: 'pro',
		...values,
	};
}
const HAND_URL = 'https://n8n.example.com/webhook/by-hand';
const FORGOTTEN = {
	base_url: BASE,
	key_set: false,
	key_hint: '',
	probe: null,
	connected: false,
};

/**
 * GET /setup of a site the plugin set up: the setup map, the URL saved and
 * pinged, the key passing; `values` override it.
 *
 * @param {Object} values Fields to change.
 * @return {Object} Setup state.
 */
function provisionedSite( values = {} ) {
	return siteState( {
		n8n: PASSING,
		provisioned: true,
		connected: true,
		webhook_url: `${ BASE }/webhook/${ PATH }`,
		steps: {
			...siteState().steps,
			n8n: ! values.n8n || values.n8n.key_set,
			provision: true,
			manual: true,
		},
		...values,
	} );
}

/**
 * GET /setup of a site on the manual path by the owner's choice, no URL
 * saved, no key passing (a passing key hides the choice: the key path).
 *
 * @return {Object} Setup state.
 */
function choiceSite() {
	return siteState( { manual: true, manual_reason: { kind: 'choice' } } );
}

/**
 * GET /setup of a site on the manual path after a failed connection check
 * that offered it, no URL saved.
 *
 * @return {Object} Setup state.
 */
function probeSite() {
	return siteState( {
		manual: true,
		manual_reason: {
			kind: 'probe',
			message: 'The public API is turned off on this instance.',
			at: 'October 14, 2026',
		},
	} );
}

/**
 * GET /setup of a site whose workflow was made by hand: a URL saved, no
 * setup map, so the manual path, its one step done; `values` override it.
 *
 * @param {Object} values Fields to change.
 * @return {Object} Setup state.
 */
function handMadeSite( values = {} ) {
	return siteState( {
		connected: true,
		webhook_url: HAND_URL,
		manual: true,
		steps: {
			...siteState().steps,
			n8n: !! ( values.n8n && values.n8n.key_set ),
			manual: true,
			review: !! values.complete,
		},
		...values,
	} );
}

let root;
let replies;

/**
 * Mount the island with this GET /setup state and open the dialog. Every
 * other call answers from `replies[ method + ' ' + path ]`: a function of
 * the call's data, a value (resolved) or `{ reject }`.
 *
 * @param {Object} state   GET /setup state.
 * @param {Object} answers Replies by "METHOD path".
 * @param {string} step    The page button's `data-step`, if any.
 */
async function openDialog( state, answers = {}, step = '' ) {
	// The page (story 67): the island's root, the body with the status block
	// and the Set up by hand disclosure, and the block's button that opens the dialog.
	const dataStep = step ? ` data-step="${ step }"` : '';
	document.body.innerHTML = `<div id="pqm-setup-root"></div><div id="pqm-workflow-body" aria-live="polite">${ OLD_BLOCK }<details class="pqm-disclosure" id="pqm-by-hand"><summary><h2>Set up by hand</h2></summary></details><button type="button" class="pqm-open-setup"${ dataStep }>Set up n8n</button></div>`;
	replies = {
		[ `GET ${ SETUP }` ]: state,
		[ `GET ${ CONNECTION }` ]: state.n8n,
		'GET /post-quality/v1/posts': { items: [] },
		...answers,
	};
	apiFetch.mockReset();
	apiFetch.mockImplementation( ( { path, method = 'GET', data } ) => {
		let reply = replies[ `${ method } ${ path }` ];
		if ( typeof reply === 'function' ) {
			reply = reply( data );
		}
		return reply && reply.reject
			? Promise.reject( reply.reject )
			: Promise.resolve( reply );
	} );
	root = createRoot( document.getElementById( 'pqm-setup-root' ) );
	await act( async () => {
		root.render( <SetupIsland /> );
	} );
	await act( async () => {
		document.querySelector( '.pqm-open-setup' ).click();
	} );
}

/**
 * Listen for the page refresh the dialog asks for on close (postquality:setup-closed).
 *
 * @return {Object[]} The events' `detail`s, as they arrive.
 */
function closeRequests() {
	const details = [];
	document.addEventListener( 'postquality:setup-closed', ( event ) =>
		details.push( event.detail )
	);
	return details;
}

/**
 * Listen for the page refresh the dialog asks for while open (postquality:workflow-refresh).
 *
 * @return {Object[]} The events' `detail`s, as they arrive.
 */
function refreshRequests() {
	const details = [];
	document.addEventListener( 'postquality:workflow-refresh', ( event ) =>
		details.push( event.detail )
	);
	return details;
}

const heading = () =>
	document.querySelector( '.pqm-setup-step h2' ).textContent;
const nav = () => document.querySelector( '.pqm-setup-steps' ).textContent;
const field = ( label ) =>
	document.querySelector( `input[aria-label="${ label }"]` );
const button = ( text ) =>
	[ ...document.querySelectorAll( '.pqm-setup-step button' ) ].find(
		( el ) => el.textContent === text
	);
const posts = () =>
	apiFetch.mock.calls
		.map( ( [ options ] ) => options )
		.filter( ( options ) => options.method === 'POST' );

const setupReads = () =>
	apiFetch.mock.calls.filter(
		( [ options ] ) => options.path === SETUP && ! options.method
	).length;
const navButton = ( text ) =>
	[ ...document.querySelectorAll( '.pqm-setup-nav button' ) ].find( ( el ) =>
		el.textContent.endsWith( text )
	);

/**
 * A reply of the n8n connection route that also changes what GET /setup
 * answers from then on, as storing or forgetting the key does on the server.
 *
 * @param {Object} next  GET /setup's answer afterwards.
 * @param {Object} reply The route's own reply (default: the passing key).
 * @return {() => Object} Reply function for `openDialog`'s answers.
 */
function storeKey( next, reply = PASSING ) {
	return () => {
		replies[ `GET ${ SETUP }` ] = next;
		return reply;
	};
}

/**
 * Type into a mocked TextControl (React's own value setter, then input).
 *
 * @param {string} label Field label.
 * @param {string} value Value to type.
 */
async function typeInto( label, value ) {
	const input = field( label );
	const setter = Object.getOwnPropertyDescriptor(
		window.HTMLInputElement.prototype,
		'value'
	).set;
	await act( async () => {
		setter.call( input, value );
		input.dispatchEvent( new window.Event( 'input', { bubbles: true } ) );
	} );
}

/**
 * Submit the form that holds a field.
 *
 * @param {string} label Label of a field in the form.
 */
async function submitForm( label ) {
	await act( async () => {
		field( label )
			.closest( 'form' )
			.dispatchEvent(
				new window.Event( 'submit', {
					bubbles: true,
					cancelable: true,
				} )
			);
	} );
}

/** Type the Anthropic key and send it. */
async function provision() {
	await typeInto( 'Anthropic API key', PROVIDER_KEY );
	await submitForm( 'Anthropic API key' );
}

beforeAll( () => {
	global.IS_REACT_ACT_ENVIRONMENT = true;
} );

afterEach( () => {
	act( () => root.unmount() );
	window.location.hash = '';
} );

describe( 'Setup dialog n8n steps (entry 6)', () => {
	test( 'a fresh site opens on Connect your n8n, the island inside, the key path listed', async () => {
		await openDialog( siteState() );
		expect( heading() ).toBe( 'Step 1 of 6: Connect your n8n' );
		expect( field( 'n8n address' ) ).not.toBeNull();
		expect( button( 'Set up by hand instead' ) ).toBeDefined();
		expect( nav() ).toContain( 'Set up the workflow' );
		expect( nav() ).not.toContain( 'Set up by hand' );
		// Bug 144: the first review, no URL yet, names the path's step, no step number.
		await act( async () => {
			navButton( 'Run your first review' ).click();
		} );
		expect(
			document.querySelector( '.pqm-setup-step .mock-notice-warning' )
				.textContent
		).toBe(
			'Save the production URL in the “Set up the workflow” step first — the review is sent to it.'
		);
	} );

	test( 'the island passes: the state re-read, Connect your n8n is done, Next leads to Set up the workflow', async () => {
		await openDialog( siteState(), {
			[ `POST ${ CONNECTION }` ]: storeKey(
				siteState( {
					n8n: PASSING,
					steps: { ...siteState().steps, n8n: true },
				} )
			),
		} );
		await typeInto( 'n8n address', BASE );
		await typeInto( 'n8n API key', 'n8n-key' );
		await submitForm( 'n8n address' );
		expect( document.querySelector( '.pqm-setup-done' ).textContent ).toBe(
			'Done — connected to n8n.'
		);
		// The island shows its connected summary: the stored key's last 4, never the key.
		expect(
			document.querySelector( '.pqm-n8n-key-state' ).textContent
		).toBe( 'n8n at n8n.example.com · API key: set, ending in ab12' );
		expect( field( 'n8n API key' ) ).toBeNull();
		// A passing key outranks the manual choice: no longer offered.
		expect( button( 'Set up by hand instead' ) ).toBeUndefined();
		await act( async () => {
			button( 'Next' ).click();
		} );
		expect( heading() ).toBe( 'Step 2 of 6: Set up the workflow' );
	} );

	test( 'a key that passed earlier: the dialog opens on Set up the workflow', async () => {
		await openDialog( siteState( { n8n: PASSING } ) );
		expect( heading() ).toBe( 'Step 2 of 6: Set up the workflow' );
		expect( field( 'Anthropic API key' ).type ).toBe( 'password' );
	} );

	test( 'provision passes, ping ok: the key sent once, the field emptied, the status block swapped, the step done, then the first review', async () => {
		await openDialog( siteState( { n8n: PASSING } ), {
			[ `POST ${ PROVISION }` ]: {
				provisioned: true,
				ping_ok: true,
				workflow_id: 'wf1',
				webhook_url: `${ BASE }/webhook/${ PATH }`,
				message: 'Ping OK — up to date.',
				rewrite_ready: true,
				status_html: NEW_BLOCK,
			},
		} );
		await provision();
		expect( posts() ).toEqual( [
			{
				path: PROVISION,
				method: 'POST',
				data: { anthropic_key: PROVIDER_KEY },
			},
		] );
		expect(
			document.querySelector( '.mock-notice-success' ).textContent
		).toBe( 'Ping OK — up to date.' );
		expect(
			document.querySelector( '.pqm-workflow-status' ).outerHTML
		).toBe( NEW_BLOCK );
		expect( document.body.innerHTML ).not.toContain( PROVIDER_KEY );
		expect( document.querySelector( '.pqm-setup-connect' ) ).toBeNull();
		expect( document.querySelector( '.pqm-setup-done' ).textContent ).toBe(
			'Done — the webhook URL is saved.'
		);
		await act( async () => {
			button( 'Next' ).click();
		} );
		expect( heading() ).toBe( 'Step 3 of 6: Run your first review' );
	} );

	test( 'provision passes, ping fails: the message, then the paste-URL body prefilled with the saved URL', async () => {
		await openDialog( siteState( { n8n: PASSING } ), {
			[ `POST ${ PROVISION }` ]: {
				provisioned: true,
				ping_ok: false,
				webhook_url: `${ BASE }/webhook/${ PATH }`,
				message: 'Your workflow is set up, but the test did not pass.',
			},
		} );
		await provision();
		expect(
			document.querySelector( '.mock-notice-warning' ).textContent
		).toBe( 'Your workflow is set up, but the test did not pass.' );
		expect( field( 'Production webhook URL' ).value ).toBe(
			`${ BASE }/webhook/${ PATH }`
		);
		expect( document.body.innerHTML ).not.toContain( PROVIDER_KEY );
	} );

	test( 'Pro: the step says whose Application Password n8n gets and that it is revoked with the setup; nothing without the key (bug 73)', async () => {
		await openDialog(
			siteState( {
				n8n: PASSING,
				application_password_user: 'Anna Admin',
			} )
		);
		expect(
			document.querySelector( '.pqm-setup-step' ).textContent
		).toContain(
			'n8n saves rewrites as Anna Admin through an Application Password created for it on that profile; the plugin revokes it when the setup is removed.'
		);
		act( () => root.unmount() );
		await openDialog( siteState( { n8n: PASSING } ) );
		expect( heading() ).toBe( 'Step 2 of 6: Set up the workflow' );
		expect(
			document.querySelector( '.pqm-setup-step' ).textContent
		).not.toContain( 'Application Password' );
	} );

	test( 'the key field names its help line, and the help line and the Pro sentence follow the button, so the button lines up with the field (bug 115)', async () => {
		await openDialog(
			siteState( {
				n8n: PASSING,
				application_password_user: 'Anna Admin',
			} )
		);
		const form = document.querySelector( '.pqm-setup-connect' );
		const help = document.getElementById(
			field( 'Anthropic API key' ).getAttribute( 'aria-describedby' )
		);
		expect( help.firstElementChild.textContent ).toBe(
			'Create one on the API keys page of the Claude Console. In the Create key dialog:'
		);
		const link = help.querySelector( 'a' );
		expect( link.textContent ).toBe(
			'API keys page of the Claude Console'
		);
		expect( link.getAttribute( 'href' ) ).toBe(
			'https://platform.claude.com/keys/api-keys'
		);
		expect( link.getAttribute( 'target' ) ).toBe( '_blank' );
		expect(
			[ ...help.querySelectorAll( 'li' ) ].map( ( li ) => li.textContent )
		).toEqual( [
			'If it first offers other ways to connect, click "Somewhere else".',
			'Scope: one workspace, not Organization. The workflow cannot use a key scoped to Organization.',
			'Expires: cannot be changed later, and reviews stop when the key expires.',
			'Linked account: a key linked to you stops working if you leave the organization. For a site a team runs, an organization admin can link it to a service account. Avoid "Not linked".',
		] );
		expect( [ ...form.children ].map( ( el ) => el.tagName ) ).toEqual( [
			'INPUT',
			'BUTTON',
			'DIV',
			'P',
		] );
		expect( form.children[ 2 ] ).toBe( help );
		expect( form.children[ 3 ].textContent ).toContain(
			'through an Application Password created for it on that profile'
		);
	} );

	test( 'Pro without Application Passwords: proceeds, the Rewrite message shown as a warning', async () => {
		await openDialog( siteState( { n8n: PASSING } ), {
			[ `POST ${ PROVISION }` ]: {
				provisioned: true,
				ping_ok: true,
				webhook_url: `${ BASE }/webhook/${ PATH }`,
				message: 'Ping OK. Rewrite stays off until …',
				rewrite_ready: false,
			},
		} );
		await provision();
		expect(
			document.querySelector( '.mock-notice-warning' ).textContent
		).toContain( 'Rewrite stays off' );
		expect( document.querySelector( '.mock-notice-success' ) ).toBeNull();
	} );

	test( 'provision refused: the REST message at the field, the key cleared and asked for again, the step left open', async () => {
		await openDialog( siteState( { n8n: PASSING } ), {
			[ `POST ${ PROVISION }` ]: {
				reject: {
					code: 'pqm_provider_key_invalid',
					message:
						'Anthropic refused this API key. Copy it again from the Claude Console under API keys. Nothing was created in n8n.',
					data: { status: 400 },
				},
			},
		} );
		await provision();
		expect(
			document.querySelector( '.mock-notice-error' ).textContent
		).toBe(
			'Anthropic refused this API key. Copy it again from the Claude Console under API keys. Nothing was created in n8n. Enter the key again.'
		);
		expect( field( 'Anthropic API key' ).value ).toBe( '' );
		expect( document.body.innerHTML ).not.toContain( PROVIDER_KEY );
		expect( document.querySelector( '.pqm-setup-done' ).textContent ).toBe(
			'This step ticks itself once a test ping gets through.'
		);
		expect( heading() ).toBe( 'Step 2 of 6: Set up the workflow' );
	} );

	test( 'provision refused as Organization-scoped: the scope message at the field, the key cleared and asked for again, the step left open', async () => {
		const message =
			'This API key is scoped to the Organization, and the workflow needs a key scoped to one workspace. Create one in the Claude Console under API keys, with Scope set to a workspace. Nothing was created in n8n.';
		await openDialog( siteState( { n8n: PASSING } ), {
			[ `POST ${ PROVISION }` ]: {
				reject: {
					code: 'pqm_provider_key_invalid',
					message,
					data: { status: 400 },
				},
			},
		} );
		await provision();
		expect(
			document.querySelector( '.mock-notice-error' ).textContent
		).toBe( message + ' Enter the key again.' );
		expect( field( 'Anthropic API key' ).value ).toBe( '' );
		expect( document.body.innerHTML ).not.toContain( PROVIDER_KEY );
		expect( heading() ).toBe( 'Step 2 of 6: Set up the workflow' );
	} );

	test( 'provision refused as already set up (409): the REST message alone, no "Enter the key again."', async () => {
		await openDialog( siteState( { n8n: PASSING } ), {
			[ `POST ${ PROVISION }` ]: {
				reject: {
					code: 'pqm_already_provisioned',
					message: 'n8n is already set up for this site.',
					data: { status: 409 },
				},
			},
		} );
		await provision();
		expect(
			document.querySelector( '.mock-notice-error' ).textContent
		).toBe( 'n8n is already set up for this site.' );
	} );

	test( 'provisioned, URL missing: the paste-URL body instead of the key field', async () => {
		await openDialog( siteState( { n8n: PASSING, provisioned: true } ) );
		expect( heading() ).toBe( 'Step 2 of 6: Set up the workflow' );
		expect( field( 'Anthropic API key' ) ).toBeNull();
		expect( field( 'Production webhook URL' ) ).not.toBeNull();
	} );

	test( 'leftovers waiting: an info notice above the key field', async () => {
		await openDialog( siteState( { n8n: PASSING, leftovers: true } ) );
		expect(
			document.querySelector( '.mock-notice-info' ).textContent
		).toBe(
			'An earlier setup left a workflow or credentials in n8n. Setting up removes them first.'
		);
		expect( field( 'Anthropic API key' ) ).not.toBeNull();
	} );

	test( 'leftovers on another instance (story 71): the by-hand notice naming that host instead, the key field still there', async () => {
		await openDialog(
			siteState( {
				n8n: PASSING,
				leftovers: false,
				leftovers_elsewhere: 'old.example.com',
			} )
		);
		expect(
			document.querySelector( '.mock-notice-info' ).textContent
		).toBe(
			'An earlier setup left a workflow or credentials on old.example.com. The plugin does not touch another instance: remove them there by hand.'
		);
		expect( field( 'Anthropic API key' ) ).not.toBeNull();
	} );

	test( "by hand, by choice: the choice stored, the dialog closes and hands over to the page's Set up by hand (a refresh, that disclosure focused), no reload", async () => {
		await openDialog( siteState(), {
			[ `POST ${ SETUP }` ]: siteState( { manual: true } ),
		} );
		const closed = closeRequests();
		await act( async () => {
			button( 'Set up by hand instead' ).click();
		} );
		expect( posts() ).toEqual( [
			{ path: SETUP, method: 'POST', data: { manual: true } },
		] );
		expect( document.querySelector( '.mock-modal' ) ).toBeNull();
		expect( closed ).toEqual( [ { focus: 'pqm-by-hand' } ] );
		expect( window.location.hash ).toBe( '' );
	} );

	test( 'by hand, the write fails: the cause in the dialog, nothing else', async () => {
		await openDialog( siteState(), {
			[ `POST ${ SETUP }` ]: { reject: { message: 'Could not save.' } },
		} );
		await act( async () => {
			button( 'Set up by hand instead' ).click();
		} );
		expect(
			document.querySelector( '.mock-notice-error' ).textContent
		).toBe( 'Could not save.' );
		expect( window.location.hash ).toBe( '' );
		expect( heading() ).toBe( 'Step 1 of 6: Connect your n8n' );
	} );

	test( 'a re-walk on the manual path, by choice: opens on Set up by hand — the reason, "Use the guided setup instead" right after it, the link, the paste-URL body; no "Connect by key instead" (story 106)', async () => {
		await openDialog( choiceSite() );
		expect( heading() ).toBe( 'Step 1 of 5: Set up by hand' );
		expect( nav() ).not.toContain( 'Connect your n8n' );
		const notice = document.querySelector( '.mock-notice-info' );
		expect( notice.textContent ).toBe( 'You chose to set up n8n by hand.' );
		// Its own line after the Notice, a link-styled button (the ConnectN8n pattern).
		const way = notice.nextElementSibling;
		expect( way.tagName ).toBe( 'P' );
		expect( way.querySelector( 'button' ).textContent ).toBe(
			'Use the guided setup instead'
		);
		expect( way.querySelector( 'button' ).dataset.variant ).toBe( 'link' );
		expect(
			document.querySelector( '.pqm-setup-step a[href="#pqm-by-hand"]' )
				.textContent
		).toBe( 'Set up by hand' );
		expect( field( 'Production webhook URL' ) ).not.toBeNull();
		expect(
			document.querySelector( 'details.pqm-setup-by-key' )
		).toBeNull();
		expect( document.querySelector( '.pqm-n8n-connection' ) ).toBeNull();
	} );

	test( 'a failed check that offered the manual path: its date and cause, the key path collapsed under "Connect by key instead", no way back by choice', async () => {
		await openDialog( probeSite() );
		expect(
			document.querySelector( '.mock-notice-info' ).textContent
		).toBe(
			'On October 14, 2026, the n8n connection check did not pass: The public API is turned off on this instance.'
		);
		const details = document.querySelector( 'details.pqm-setup-by-key' );
		expect( details.open ).toBe( false );
		expect( details.querySelector( 'summary' ).textContent ).toBe(
			'Connect by key instead'
		);
		expect( details.querySelector( '.pqm-n8n-connection' ) ).not.toBeNull();
		expect( button( 'Use the guided setup instead' ) ).toBeUndefined();
	} );

	test( 'the manual step\'s "Use the guided setup instead": the choice removed, the dialog on Connect your n8n, the page asked to follow', async () => {
		await openDialog( choiceSite(), {
			[ `POST ${ SETUP }` ]: siteState(),
		} );
		const refreshed = refreshRequests();
		await act( async () => {
			button( 'Use the guided setup instead' ).click();
		} );
		expect( posts() ).toEqual( [
			{ path: SETUP, method: 'POST', data: { manual: false } },
		] );
		expect( heading() ).toBe( 'Step 1 of 6: Connect your n8n' );
		expect( nav() ).not.toContain( 'Set up by hand' );
		expect( document.querySelector( '.mock-modal' ) ).not.toBeNull();
		expect( refreshed ).toEqual( [ { focus: undefined } ] );
	} );

	test( 'the page\'s "Use the guided setup instead" (data-step="guided"), no key: the dialog opens, removes the choice, shows Connect your n8n, the page follows; choosing by hand again stores it again', async () => {
		const refreshed = refreshRequests();
		await openDialog(
			choiceSite(),
			{
				[ `POST ${ SETUP }` ]: ( data ) =>
					data.manual ? choiceSite() : siteState(),
			},
			'guided'
		);
		expect( posts() ).toEqual( [
			{ path: SETUP, method: 'POST', data: { manual: false } },
		] );
		expect( heading() ).toBe( 'Step 1 of 6: Connect your n8n' );
		expect( refreshed ).toEqual( [ { focus: undefined } ] );
		const closed = closeRequests();
		await act( async () => {
			button( 'Set up by hand instead' ).click();
		} );
		expect( posts()[ 1 ] ).toEqual( {
			path: SETUP,
			method: 'POST',
			data: { manual: true },
		} );
		expect( document.querySelector( '.mock-modal' ) ).toBeNull();
		expect( closed ).toEqual( [ { focus: 'pqm-by-hand' } ] );
	} );

	test( 'the page\'s "Use the guided setup instead" opens on Connect your n8n while the removal is still being stored, never on Set up by hand first (showcase walk 2026-11-05)', async () => {
		let store;
		await openDialog(
			choiceSite(),
			{
				[ `POST ${ SETUP }` ]: () =>
					new Promise( ( resolve ) => {
						store = resolve;
					} ),
			},
			'guided'
		);
		expect( heading() ).toBe( 'Step 1 of 6: Connect your n8n' );
		await act( async () => {
			store( siteState() );
		} );
		expect( heading() ).toBe( 'Step 1 of 6: Connect your n8n' );
	} );

	test( 'the page\'s "Use the guided setup instead", a passing key (GET /setup already on the key path): the choice removed, the dialog on Set up the workflow', async () => {
		const keyed = siteState( {
			n8n: PASSING,
			steps: { ...siteState().steps, n8n: true },
		} );
		const refreshed = refreshRequests();
		await openDialog( keyed, { [ `POST ${ SETUP }` ]: keyed }, 'guided' );
		expect( posts() ).toEqual( [
			{ path: SETUP, method: 'POST', data: { manual: false } },
		] );
		expect( heading() ).toBe( 'Step 2 of 6: Set up the workflow' );
		expect( refreshed ).toEqual( [ { focus: undefined } ] );
	} );

	test( 'the guided setup, the write refused: the dialog stays on Set up by hand with the cause, else the fallback; the page is not asked to follow', async () => {
		const refreshed = refreshRequests();
		await openDialog(
			choiceSite(),
			{
				[ `POST ${ SETUP }` ]: {
					reject: { message: 'Could not save.' },
				},
			},
			'guided'
		);
		expect( heading() ).toBe( 'Step 1 of 5: Set up by hand' );
		expect(
			document.querySelector( '.pqm-setup-step > .mock-notice-error' )
				.textContent
		).toBe( 'Could not save.' );
		replies[ `POST ${ SETUP }` ] = { reject: {} };
		await act( async () => {
			button( 'Use the guided setup instead' ).click();
		} );
		expect( heading() ).toBe( 'Step 1 of 5: Set up by hand' );
		expect(
			document.querySelector( '.pqm-setup-step > .mock-notice-error' )
				.textContent
		).toBe( 'Could not save your progress. Try again.' );
		expect( refreshed ).toEqual( [] );
	} );

	test( 'the guided setup refused after the page stored the choice behind the dialog (its mount read still the key path): re-read, on Set up by hand, the cause kept, no page refresh', async () => {
		const refreshed = refreshRequests();
		await openDialog(
			siteState(),
			{
				// The mount's read answers the key path; the page's own link stored the choice since
				// (the open's re-read, bug 144, and the refusal's re-read both see it).
				[ `GET ${ SETUP }` ]: () =>
					setupReads() > 1 ? choiceSite() : siteState(),
				[ `POST ${ SETUP }` ]: {
					reject: { message: 'Could not save.' },
				},
			},
			'guided'
		);
		expect( posts() ).toEqual( [
			{ path: SETUP, method: 'POST', data: { manual: false } },
		] );
		expect( setupReads() ).toBe( 3 );
		expect( heading() ).toBe( 'Step 1 of 5: Set up by hand' );
		expect(
			document.querySelector( '.pqm-setup-step > .mock-notice-error' )
				.textContent
		).toBe( 'Could not save.' );
		expect( refreshed ).toEqual( [] );
	} );

	test( 'the key passes from the manual step after a failed check, no URL saved: the key path comes back, on Set up the workflow', async () => {
		await openDialog( probeSite(), {
			[ `POST ${ CONNECTION }` ]: storeKey(
				siteState( {
					n8n: PASSING,
					steps: { ...siteState().steps, n8n: true },
				} )
			),
		} );
		await typeInto( 'n8n address', BASE );
		await typeInto( 'n8n API key', 'n8n-key' );
		await submitForm( 'n8n address' );
		expect( heading() ).toBe( 'Step 2 of 6: Set up the workflow' );
		expect( nav() ).toContain( 'Connect your n8n' );
		expect( nav() ).not.toContain( 'Set up by hand' );
	} );

	test( "the Set up by hand link closes the dialog and hands over to the page's disclosure (a refresh, that disclosure focused)", async () => {
		await openDialog(
			siteState( {
				manual: true,
				manual_reason: { kind: 'choice' },
			} )
		);
		const closed = closeRequests();
		const click = new window.MouseEvent( 'click', {
			bubbles: true,
			cancelable: true,
		} );
		await act( async () => {
			document
				.querySelector( 'a[href="#pqm-by-hand"]' )
				.dispatchEvent( click );
		} );
		expect( click.defaultPrevented ).toBe( true );
		expect( document.querySelector( '.mock-modal' ) ).toBeNull();
		expect( closed ).toEqual( [ { focus: 'pqm-by-hand' } ] );
	} );

	test( 'provisioned (setup map, URL, key passes): the key path, both n8n steps done, the dialog opens on the first review', async () => {
		await openDialog( provisionedSite() );
		expect( heading() ).toBe( 'Step 3 of 6: Run your first review' );
		expect( nav() ).toContain( 'Done: Connect your n8n' );
		expect( nav() ).toContain( 'Done: Set up the workflow' );
		expect( nav() ).not.toContain( 'Set up by hand' );
	} );

	test( 'provisioned, key forgotten: Connect your n8n open, Set up the workflow done, no "by hand" anywhere', async () => {
		await openDialog( provisionedSite( { n8n: FORGOTTEN } ) );
		expect( heading() ).toBe( 'Step 1 of 6: Connect your n8n' );
		expect( nav() ).not.toContain( 'Done: Connect your n8n' );
		expect( nav() ).toContain( 'Done: Set up the workflow' );
		// The page's own Set up by hand disclosure sits outside the dialog.
		expect(
			document.querySelector( '.mock-modal' ).textContent
		).not.toContain( 'by hand' );
	} );

	test( 'hand-made (URL, no setup map, no key): the manual path, Set up by hand done, its sentence, no "Connect by key instead"', async () => {
		await openDialog( handMadeSite() );
		expect( heading() ).toBe( 'Step 2 of 5: Run your first review' );
		expect( nav() ).toContain( 'Done: Set up by hand' );
		expect( nav() ).not.toContain( 'Connect your n8n' );
		expect( nav() ).not.toContain( 'Set up the workflow' );
		await act( async () => {
			navButton( 'Set up by hand' ).click();
		} );
		expect(
			document.querySelector( '.mock-notice-info' ).textContent
		).toBe( "This site's workflow was set up by hand." );
		expect(
			document.querySelector( 'details.pqm-setup-by-key' )
		).toBeNull();
		expect( field( 'Anthropic API key' ) ).toBeNull();
	} );

	test( 'hand-made, a passing key: still the manual path, no "Connect by key instead", no setup offered', async () => {
		await openDialog( handMadeSite( { n8n: PASSING } ) );
		expect( heading() ).toBe( 'Step 2 of 5: Run your first review' );
		expect( nav() ).not.toContain( 'Connect your n8n' );
		expect( nav() ).not.toContain( 'Set up the workflow' );
		await act( async () => {
			navButton( 'Set up by hand' ).click();
		} );
		expect(
			document.querySelector( '.mock-notice-info' ).textContent
		).toBe( "This site's workflow was set up by hand." );
		expect(
			document.querySelector( 'details.pqm-setup-by-key' )
		).toBeNull();
		expect( field( 'Anthropic API key' ) ).toBeNull();
		expect( button( 'Set up by hand instead' ) ).toBeUndefined();
	} );

	test( 'hand-made with the choice stored (a URL saved): the choice as the reason, no "Use the guided setup instead", no "Connect by key instead"', async () => {
		await openDialog(
			handMadeSite( { manual_reason: { kind: 'choice' } } )
		);
		await act( async () => {
			navButton( 'Set up by hand' ).click();
		} );
		expect(
			document.querySelector( '.mock-notice-info' ).textContent
		).toBe( 'You chose to set up n8n by hand.' );
		expect( button( 'Use the guided setup instead' ) ).toBeUndefined();
		expect(
			document.querySelector( 'details.pqm-setup-by-key' )
		).toBeNull();
	} );

	test( 'hand-made, complete: every n8n step done, the guide opens on the finish panel once the configuration steps are done', async () => {
		await openDialog(
			handMadeSite( {
				complete: true,
				steps: {
					...siteState().steps,
					manual: true,
					review: true,
					profile: true,
					standards: true,
					schedule: true,
				},
			} )
		);
		expect( heading() ).toBe( "You're set up" );
		expect( nav() ).toContain( 'Done: Set up by hand' );
		expect( nav() ).toContain( 'Done: Run your first review' );
		expect( nav() ).not.toContain( 'Connect your n8n' );
		// Bug 144: "Next steps" is a block below the step list, not one of its entries.
		const entries = [
			...document.querySelectorAll( '.pqm-setup-nav li' ),
		].map( ( el ) => el.textContent );
		expect( entries ).not.toContain( 'Next steps' );
		expect(
			document.querySelector( '.pqm-setup-nav + .pqm-setup-next' )
				.textContent
		).toBe( 'Next steps' );
		// "Step n of m": m is the number of entries in the list (5 on the manual path).
		expect( entries ).toHaveLength( 5 );
		await act( async () => {
			navButton( 'Set up by hand' ).click();
		} );
		expect( heading() ).toBe( 'Step 1 of 5: Set up by hand' );
		await act( async () => {
			navButton( 'Run your first review' ).click();
		} );
		expect( heading() ).toBe( 'Step 2 of 5: Run your first review' );
	} );

	test( 'bug 144: a double click on the page button while the open re-read runs: the button busy, one read, one open', async () => {
		let answer;
		const held = new Promise( ( resolve ) => ( answer = resolve ) );
		await openDialog( siteState(), {
			// The mount's read answers at once; the open's read is held.
			[ `GET ${ SETUP }` ]: () =>
				setupReads() > 1 ? held : siteState(),
		} );
		const pageButton = document.querySelector( '.pqm-open-setup' );
		expect( pageButton.getAttribute( 'aria-busy' ) ).toBe( 'true' );
		expect( document.querySelector( '.mock-modal' ) ).toBeNull();
		await act( async () => {
			pageButton.click();
		} );
		expect( setupReads() ).toBe( 2 );
		await act( async () => {
			answer( siteState() );
		} );
		expect( pageButton.hasAttribute( 'aria-busy' ) ).toBe( false );
		expect( document.querySelectorAll( '.mock-modal' ) ).toHaveLength( 1 );
		expect( heading() ).toBe( 'Step 1 of 6: Connect your n8n' );
		expect( setupReads() ).toBe( 2 );
	} );

	test( 'bug 144: a failed open re-read: the busy mark removed, the dialog opens on the state it has', async () => {
		await openDialog( siteState(), {
			[ `GET ${ SETUP }` ]: () =>
				setupReads() > 1
					? { reject: { message: 'Network down.' } }
					: siteState(),
		} );
		expect(
			document
				.querySelector( '.pqm-open-setup' )
				.hasAttribute( 'aria-busy' )
		).toBe( false );
		expect( heading() ).toBe( 'Step 1 of 6: Connect your n8n' );
	} );

	test( 'bug 144: the dialog re-reads GET /setup when it opens — after a Start over behind it, no n8n step done, the key path', async () => {
		const started = siteState( {
			n8n: PASSING,
			steps: { ...siteState().steps, n8n: true },
		} );
		await openDialog(
			provisionedSite( {
				complete: true,
				steps: {
					...provisionedSite().steps,
					review: true,
				},
			} ),
			{
				// The mount read the finished setup; Start over ran since.
				[ `GET ${ SETUP }` ]: () =>
					setupReads() > 1
						? started
						: provisionedSite( { complete: true } ),
			}
		);
		expect( setupReads() ).toBe( 2 );
		expect( heading() ).toBe( 'Step 2 of 6: Set up the workflow' );
		expect( nav() ).toContain( 'Done: Connect your n8n' );
		expect( nav() ).not.toContain( 'Done: Set up the workflow' );
		expect( nav() ).not.toContain( 'Done: Run your first review' );
		expect( document.querySelector( '.pqm-setup-next' ) ).toBeNull();
	} );

	test( 'hand-made, the ping after a by-hand paste failed: Set up by hand open, with the paste-URL body', async () => {
		await openDialog(
			handMadeSite( {
				steps: { ...siteState().steps, manual: false },
			} )
		);
		expect( heading() ).toBe( 'Step 1 of 5: Set up by hand' );
		expect( field( 'Production webhook URL' ).value ).toBe( HAND_URL );
		expect( document.querySelector( '.pqm-setup-done' ).textContent ).toBe(
			'This step ticks itself once a test ping gets through.'
		);
	} );

	test( 'Forget key in the dialog: the state re-read from GET /setup, the path and ticks follow it', async () => {
		await openDialog( provisionedSite(), {
			[ `DELETE ${ CONNECTION }` ]: storeKey(
				provisionedSite( { n8n: FORGOTTEN } ),
				FORGOTTEN
			),
		} );
		await act( async () => {
			navButton( 'Connect your n8n' ).click();
		} );
		expect( setupReads() ).toBe( 2 ); // the mount's and the open's (bug 144)
		await act( async () => {
			document.querySelector( '.pqm-n8n-forget' ).click();
		} );
		expect( setupReads() ).toBe( 3 );
		expect( heading() ).toBe( 'Step 1 of 6: Connect your n8n' );
		expect( nav() ).not.toContain( 'Done: Connect your n8n' );
		expect( nav() ).toContain( 'Done: Set up the workflow' );
		expect( document.querySelector( '.pqm-setup-done' ).textContent ).toBe(
			'This step ticks itself once the connection check passes.'
		);
	} );

	test( 'Forget key, the re-read fails: the load error in the dialog', async () => {
		await openDialog( provisionedSite(), {
			[ `DELETE ${ CONNECTION }` ]: storeKey(
				{ reject: { message: 'Could not reach the site.' } },
				FORGOTTEN
			),
		} );
		await act( async () => {
			navButton( 'Connect your n8n' ).click();
		} );
		await act( async () => {
			document.querySelector( '.pqm-n8n-forget' ).click();
		} );
		expect(
			document.querySelector( '.pqm-setup-step > .mock-notice-error' )
				.textContent
		).toBe( 'Could not reach the site.' );
	} );

	test( 'reopened after provisioning whose ping failed: Set up the workflow is still open, with the paste-URL body', async () => {
		await openDialog(
			siteState( {
				n8n: PASSING,
				provisioned: true,
				connected: true,
				webhook_url: `${ BASE }/webhook/${ PATH }`,
				steps: { ...siteState().steps, n8n: true },
			} )
		);
		expect( heading() ).toBe( 'Step 2 of 6: Set up the workflow' );
		expect( field( 'Anthropic API key' ) ).toBeNull();
		expect( field( 'Production webhook URL' ).value ).toBe(
			`${ BASE }/webhook/${ PATH }`
		);
		expect( document.querySelector( '.pqm-setup-done' ).textContent ).toBe(
			'This step ticks itself once a test ping gets through.'
		);
	} );

	test( 'the Free build: the same n8n steps', async () => {
		await openDialog( siteState( { build: 'free' } ) );
		expect( heading() ).toBe( 'Step 1 of 5: Connect your n8n' );
		expect( nav() ).toContain( 'Set up the workflow' );
	} );
} );

describe( 'The dialog and the page (story 67): opened from the status block, every close refreshes the page', () => {
	test( "the Modal only: no button of its own on the page; the page's button opens it at the state's step", async () => {
		await openDialog( siteState( { n8n: PASSING } ) );
		expect( document.querySelector( '.pqm-setup > button' ) ).toBeNull();
		expect( heading() ).toBe( 'Step 2 of 6: Set up the workflow' );
	} );

	test( 'data-step="review" (Run your first review) opens the review step whatever is open before it', async () => {
		await openDialog( siteState( { n8n: PASSING } ) );
		await act( async () => {
			document.querySelector( '.mock-modal-close' ).click();
		} );
		document.querySelector( '.pqm-open-setup' ).dataset.step = 'review';
		await act( async () => {
			document.querySelector( '.pqm-open-setup' ).click();
		} );
		expect( heading() ).toBe( 'Step 3 of 6: Run your first review' );
	} );

	test( 'a click before GET /setup answered opens the dialog once it has', async () => {
		document.body.innerHTML =
			'<div id="pqm-setup-root"></div><button type="button" class="pqm-open-setup">Set up n8n</button>';
		let answerSetup;
		apiFetch.mockReset();
		apiFetch.mockImplementation(
			() =>
				new Promise( ( resolve ) => {
					answerSetup = resolve;
				} )
		);
		root = createRoot( document.getElementById( 'pqm-setup-root' ) );
		await act( async () => {
			root.render( <SetupIsland /> );
		} );
		await act( async () => {
			document.querySelector( '.pqm-open-setup' ).click();
		} );
		expect( document.querySelector( '.mock-modal' ) ).toBeNull();
		await act( async () => {
			answerSetup( siteState() );
		} );
		expect( heading() ).toBe( 'Step 1 of 6: Connect your n8n' );
	} );

	test( "closing the dialog (the Modal's onRequestClose) asks the page for a refresh, nothing to focus", async () => {
		await openDialog( siteState() );
		const closed = closeRequests();
		await act( async () => {
			document.querySelector( '.mock-modal-close' ).click();
		} );
		expect( document.querySelector( '.mock-modal' ) ).toBeNull();
		expect( closed ).toEqual( [ { focus: undefined } ] );
	} );

	test( 'the island inside the dialog connects: the state re-read and the page asked for a refresh (postquality:workflow-refresh)', async () => {
		const refreshed = jest.fn();
		document.addEventListener( 'postquality:workflow-refresh', refreshed );
		await openDialog( siteState(), {
			[ `POST ${ CONNECTION }` ]: storeKey(
				siteState( { n8n: PASSING } )
			),
		} );
		await typeInto( 'n8n address', BASE );
		await typeInto( 'n8n API key', 'n8n-key' );
		await act( async () => {
			document.querySelector( '.pqm-n8n-connection-form' ).dispatchEvent(
				new window.Event( 'submit', {
					bubbles: true,
					cancelable: true,
				} )
			);
		} );
		document.removeEventListener(
			'postquality:workflow-refresh',
			refreshed
		);
		expect( refreshed ).toHaveBeenCalledTimes( 1 );
		expect( setupReads() ).toBe( 3 ); // the mount's, the open's (bug 144) and the connection's
	} );
} );

const SKIPPED_LINE =
	'Skipped — run the first review any time, here or from the n8n Workflow page.';
const skippedState = ( base, values = {} ) => ( {
	...base,
	complete: true,
	review_skipped: true,
	steps: { ...base.steps, review: false },
	blog_profile: 'general',
	website_context: '',
	brand_voice_preset: 'custom',
	brand_voice: '',
	profiles: [ { value: 'general', label: 'General', text: '' } ],
	voice_presets: [ { value: 'custom', label: 'Custom', text: '' } ],
	...values,
} );
const PUBLISHED_POSTS = {
	'GET /post-quality/v1/posts': {
		items: [
			{
				post_id: 5,
				title: 'A published post',
				wp_post_status: 'publish',
				edit_link: 'post.php?post=5&action=edit',
			},
		],
	},
};

describe( 'Story 172: the first review can be skipped', () => {
	const SKIP_HINT =
		'This step ticks itself when the first result arrives. Not now? Skip it: the setup is complete, and you can run the first review any time from this step or the n8n Workflow page.';
	const doneConfig = { profile: true, standards: true, schedule: true };
	const skipPosts = () =>
		posts().filter( ( p ) => p.data && p.data.review_skipped );

	test( 'A: key path, URL saved: hint and Skip; click posts the flag and lands on step 4 with the skipped text, no Done mark', async () => {
		const site = provisionedSite();
		await openDialog( site, {
			[ `POST ${ SETUP }` ]: () => skippedState( site ),
		} );
		expect( heading() ).toBe( 'Step 3 of 6: Run your first review' );
		expect( document.querySelector( '.pqm-setup-done' ).textContent ).toBe(
			SKIP_HINT
		);
		expect( button( 'Skip' ).dataset.variant ).toBe( 'secondary' );
		await act( async () => {
			button( 'Skip' ).click();
		} );
		expect( skipPosts() ).toEqual( [
			{
				path: SETUP,
				method: 'POST',
				data: { review_skipped: true },
			},
		] );
		expect( heading() ).toBe( 'Step 4 of 6: Choose your Blog Profile' );
		expect( nav() ).toContain( 'Run your first review (skipped)' );
		expect( nav() ).not.toContain( 'Done: Run your first review' );
	} );

	test.each( [
		[ 'Free', 'free', 2, 4 ],
		[ 'Pro', 'pro', 2, 5 ],
	] )(
		'B: by hand on the %s build: Step %i of %i, the flag posted, then the next step with the skipped text and no Done mark',
		async ( label, build, at, total ) => {
			const site = handMadeSite( { build } );
			await openDialog( site, {
				[ `POST ${ SETUP }` ]: () => skippedState( site ),
			} );
			expect( heading() ).toBe(
				`Step ${ at } of ${ total }: Run your first review`
			);
			await act( async () => {
				button( 'Skip' ).click();
			} );
			expect( skipPosts() ).toEqual( [
				{
					path: SETUP,
					method: 'POST',
					data: { review_skipped: true },
				},
			] );
			expect( heading() ).toBe(
				`Step ${ at + 1 } of ${ total }: Choose your Blog Profile`
			);
			expect( nav() ).toContain( 'Run your first review (skipped)' );
			expect( nav() ).not.toContain( 'Done: Run your first review' );
		}
	);

	test( 'C: no saved URL: no Skip, the warning as today', async () => {
		await openDialog( siteState(), {}, 'review' );
		expect( heading() ).toContain( 'Run your first review' );
		expect( button( 'Skip' ) ).toBeUndefined();
	} );

	test.each( [
		[
			'the REST message',
			{ message: 'Save the production URL first.' },
			'Save the production URL first.',
		],
		[
			'the fallback',
			{ message: '' },
			'Could not save your progress. Try again.',
		],
	] )(
		'D: a skip that cannot be saved (%s): the step stays, the error shows, Skip is still offered, the setup not complete',
		async ( label, reject, shown ) => {
			await openDialog( provisionedSite(), {
				[ `POST ${ SETUP }` ]: { reject },
			} );
			await act( async () => {
				button( 'Skip' ).click();
			} );
			expect( heading() ).toBe( 'Step 3 of 6: Run your first review' );
			expect(
				document.querySelector( '.pqm-setup-step > .mock-notice-error' )
					.textContent
			).toBe( shown );
			expect( button( 'Skip' ) ).toBeDefined();
			expect( button( 'Next' ) ).toBeUndefined();
			expect( document.querySelector( '.pqm-setup-next' ) ).toBeNull();
			expect( nav() ).not.toContain( '(skipped)' );
		}
	);

	test( 'E: reopened after a skip: resumes at the first open configuration step', async () => {
		await openDialog( skippedState( provisionedSite() ) );
		expect( heading() ).toBe( 'Step 4 of 6: Choose your Blog Profile' );
	} );

	test( 'E: reopened after a skip with the configuration steps done: the closing panel', async () => {
		const site = provisionedSite();
		await openDialog(
			skippedState( site, { steps: { ...site.steps, ...doneConfig } } )
		);
		expect( heading() ).toBe( "You're set up" );
	} );

	test( 'F: the last screen: skipped text, primary Run your first review before the secondary Open Post Reviews; the click lands on the review step', async () => {
		const site = provisionedSite();
		await openDialog(
			skippedState( site, { steps: { ...site.steps, ...doneConfig } } )
		);
		expect(
			document.querySelector( '.pqm-setup-step' ).textContent
		).toContain(
			'Setup complete. Your first review has not run yet: run it now, or later from Post Reviews or the n8n Workflow page.'
		);
		const buttons = [
			...document.querySelectorAll(
				'.pqm-setup-step .pqm-confirm-actions button, .pqm-setup-step .pqm-confirm-actions a'
			),
		].filter( ( el ) =>
			[ 'Run your first review', 'Open Post Reviews' ].includes(
				el.textContent
			)
		);
		expect( buttons.map( ( el ) => el.textContent ) ).toEqual( [
			'Run your first review',
			'Open Post Reviews',
		] );
		expect( buttons[ 0 ].dataset.variant ).toBe( 'primary' );
		expect( buttons[ 1 ].dataset.variant ).toBe( 'secondary' );
		await act( async () => {
			buttons[ 0 ].click();
		} );
		expect( heading() ).toBe( 'Step 3 of 6: Run your first review' );
	} );

	test( 'G: the skipped step reopened: the skipped line, Next, no Skip', async () => {
		await openDialog(
			skippedState( provisionedSite() ),
			PUBLISHED_POSTS,
			'review'
		);
		expect( heading() ).toBe( 'Step 3 of 6: Run your first review' );
		expect( button( 'Run Review' ) ).toBeDefined();
		expect( button( 'Run Review' ).disabled ).toBe( false );
		expect( document.querySelector( '.pqm-setup-done' ).textContent ).toBe(
			SKIPPED_LINE
		);
		expect( button( 'Skip' ) ).toBeUndefined();
		expect( button( 'Next' ) ).toBeDefined();
	} );

	test( 'H: a scored review exists: done mark and the done line, the closing panel as today', async () => {
		const site = provisionedSite();
		await openDialog(
			skippedState( site, {
				review_skipped: false,
				first_result: true,
				steps: { ...site.steps, review: true, ...doneConfig },
			} )
		);
		expect( heading() ).toBe( "You're set up" );
		expect( nav() ).not.toContain( '(skipped)' );
		expect(
			document.querySelector( '.pqm-setup-step' ).textContent
		).toContain(
			'Setup complete. Reviews now run from Post Reviews and the Dashboard.'
		);
		await act( async () => {
			navButton( 'Run your first review' ).click();
		} );
		expect( document.querySelector( '.pqm-setup-done' ).textContent ).toBe(
			'Done — the first result is in.'
		);
	} );

	test( 'I: a setup already complete without the flag: no Skip, done as today', async () => {
		const site = provisionedSite();
		await openDialog(
			{ ...site, complete: true, steps: { ...site.steps, review: true } },
			{},
			'review'
		);
		expect( button( 'Skip' ) ).toBeUndefined();
		expect( document.querySelector( '.pqm-setup-done' ).textContent ).toBe(
			'Done — the first result is in.'
		);
		expect( nav() ).not.toContain( '(skipped)' );
	} );
} );

describe( 'Story 180: skipping the first review is announced', () => {
	beforeEach( () => {
		speak.mockClear();
	} );

	test( "1, 2: a saved Skip announces the reopened step's line once, politely, and not again when a later save changes the setup state", async () => {
		const site = provisionedSite();
		await openDialog( site, {
			[ `POST ${ SETUP }` ]: ( data ) =>
				skippedState(
					site,
					data.step
						? { steps: { ...site.steps, [ data.step ]: true } }
						: {}
				),
		} );
		expect( speak ).not.toHaveBeenCalled();
		await act( async () => {
			button( 'Skip' ).click();
		} );
		expect( speak ).toHaveBeenCalledTimes( 1 );
		expect( speak ).toHaveBeenCalledWith( SKIPPED_LINE, 'polite' );
		// A later change of the setup state: skipping the Blog Profile step
		// saves it, and save() sets the fresh state.
		expect( heading() ).toBe( 'Step 4 of 6: Choose your Blog Profile' );
		await act( async () => {
			button( 'Skip' ).click();
		} );
		expect( posts().map( ( p ) => p.data ) ).toContainEqual( {
			step: 'profile',
			done: true,
		} );
		expect( heading() ).toBe( 'Step 5 of 6: Set your Editorial Standards' );
		// And the skipped step shown again, redrawn from the fresh state.
		await act( async () => {
			navButton( 'Run your first review (skipped)' ).click();
		} );
		expect( heading() ).toBe( 'Step 3 of 6: Run your first review' );
		expect( speak ).toHaveBeenCalledTimes( 1 );
	} );

	test( '3: a skip that cannot be saved announces nothing', async () => {
		await openDialog( provisionedSite(), {
			[ `POST ${ SETUP }` ]: { reject: { message: 'No.' } },
		} );
		await act( async () => {
			button( 'Skip' ).click();
		} );
		expect( speak ).not.toHaveBeenCalled();
	} );

	test( '4: reopening a skipped step announces nothing', async () => {
		await openDialog(
			skippedState( provisionedSite() ),
			PUBLISHED_POSTS,
			'review'
		);
		expect( document.querySelector( '.pqm-setup-done' ).textContent ).toBe(
			SKIPPED_LINE
		);
		expect( speak ).not.toHaveBeenCalled();
	} );

	test( '4: running the first review later, until its result lands and the setup is saved, announces nothing for the skip', async () => {
		jest.useFakeTimers();
		try {
			const site = provisionedSite();
			await openDialog(
				skippedState( site ),
				{
					...PUBLISHED_POSTS,
					'POST /post-quality/v1/trigger-review': { success: true },
					'GET /post-quality/v1/reviews/5': [
						{
							command: 'review',
							status: 'needs_revision',
							overall_score: 64,
							result_data: { summary: 'ok' },
							reviewed_at: '2099-01-01 00:00:00',
						},
					],
					[ `POST ${ SETUP }` ]: () =>
						skippedState( site, {
							review_skipped: false,
							first_result: true,
							steps: { ...site.steps, review: true },
						} ),
				},
				'review'
			);
			await act( async () => {
				button( 'Run Review' ).click();
			} );
			await act( async () => {
				jest.advanceTimersByTime( 2 * POLL_INTERVAL );
			} );
			// The result landed: onComplete saved { complete: true }.
			expect( posts().map( ( p ) => p.data ) ).toContainEqual( {
				complete: true,
			} );
			expect( speak ).not.toHaveBeenCalled();
		} finally {
			jest.useRealTimers();
		}
	} );
} );
