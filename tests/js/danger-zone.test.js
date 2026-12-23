/**
 * The Danger Zone island (PQM-16; src/danger-zone/) run in jsdom: the
 * confirm button of the two irreversible actions stays disabled until the
 * site's host is typed, Reset settings needs the confirm only, the n8n box
 * appears only when the server offers it and starts unticked, and what is
 * sent is the typed host and the box. The api-fetch and components packages
 * are WordPress-provided externals, not installed here: both are mocked.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

import DangerZone, { hostTyped } from '../../src/danger-zone';

jest.mock( '@wordpress/api-fetch', () => jest.fn(), { virtual: true } );
jest.mock(
	'@wordpress/components',
	() => ( {
		Button: ( { children, isBusy, isDestructive, variant, ...props } ) => (
			<button data-variant={ variant } { ...props }>
				{ children }
			</button>
		),
		Notice: ( { status, children } ) => (
			<div className={ 'mock-notice-' + status }>{ children }</div>
		),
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
		CheckboxControl: ( { label, help, checked, onChange } ) => (
			<>
				<input
					type="checkbox"
					aria-label={ label }
					checked={ checked }
					onChange={ ( e ) => onChange( e.target.checked ) }
				/>
				<p>{ help }</p>
			</>
		),
		TextControl: ( { label, value, onChange } ) => (
			<input
				aria-label={ label }
				value={ value }
				onChange={ ( e ) => onChange( e.target.value ) }
			/>
		),
	} ),
	{ virtual: true }
);

const STATE = {
	host: 'example.com',
	reviews: 7,
	quota_users: 2,
	n8n: { offer: false, host: '' },
};
const OFFER = { ...STATE, n8n: { offer: true, host: 'n8n.example.com' } };

let root;

async function mount( state ) {
	document.body.innerHTML = '<div id="r"></div>';
	apiFetch.mockReset();
	root = createRoot( document.getElementById( 'r' ) );
	await act( async () => {
		root.render( <DangerZone state={ state } /> );
	} );
}

const text = () => document.body.textContent;
const button = ( label ) =>
	[ ...document.querySelectorAll( 'button' ) ].find(
		( b ) => b.textContent === label
	);
const field = () => document.querySelector( 'input[aria-label^="Type "]' );

async function click( el ) {
	await act( async () => {
		el.dispatchEvent( new window.MouseEvent( 'click', { bubbles: true } ) );
	} );
}

async function typeHost( value ) {
	const setter = Object.getOwnPropertyDescriptor(
		window.HTMLInputElement.prototype,
		'value'
	).set;
	await act( async () => {
		setter.call( field(), value );
		field().dispatchEvent( new window.Event( 'input', { bubbles: true } ) );
	} );
}

beforeAll( () => {
	global.IS_REACT_ACT_ENVIRONMENT = true;
} );

afterEach( () => {
	if ( root ) {
		act( () => root.unmount() );
		root = null;
	}
} );

describe( 'hostTyped', () => {
	it( 'accepts the host in any case with outer spaces, nothing else', () => {
		expect( hostTyped( 'example.com', 'example.com' ) ).toBe( true );
		expect( hostTyped( '  Example.COM ', 'example.com' ) ).toBe( true );
		expect( hostTyped( 'example.co', 'example.com' ) ).toBe( false );
		expect( hostTyped( '', 'example.com' ) ).toBe( false );
		expect( hostTyped( '', '' ) ).toBe( false );
	} );
} );

describe( 'Delete all reviews', () => {
	it( 'keeps the confirm disabled until the host is typed, then sends it', async () => {
		await mount( STATE );
		await click( button( 'Delete all reviews…' ) );
		expect( text() ).toContain( '7 review results' );
		expect( text() ).toContain( 'This cannot be undone' );
		expect( text() ).toContain( 'Monthly quota counters' );
		const confirm = button( 'Delete all reviews' );
		expect( confirm.disabled ).toBe( true );

		await typeHost( 'example.co' );
		expect( confirm.disabled ).toBe( true );
		await typeHost( 'example.com' );
		expect( confirm.disabled ).toBe( false );

		apiFetch.mockResolvedValueOnce( {
			deleted: 7,
			tone: 'success',
			message: 'Deleted 7 review results.',
		} );
		await click( confirm );
		expect( apiFetch ).toHaveBeenCalledWith( {
			path: '/post-quality/v1/danger-zone/reviews',
			method: 'POST',
			data: { confirm: 'example.com' },
		} );
		expect( text() ).toContain( 'Deleted 7 review results.' );
		expect( button( 'Close and reload' ) ).toBeTruthy();
	} );

	it( 'shows the server refusal and offers no reload', async () => {
		await mount( STATE );
		await click( button( 'Delete all reviews…' ) );
		await typeHost( 'example.com' );
		apiFetch.mockRejectedValueOnce( {
			message: 'Only an Administrator can do this.',
		} );
		await click( button( 'Delete all reviews' ) );
		expect(
			document.querySelector( '.mock-notice-error' ).textContent
		).toBe( 'Only an Administrator can do this.' );
		expect( button( 'Close and reload' ) ).toBeUndefined();
	} );
} );

describe( 'Reset settings', () => {
	it( 'needs the Modal confirm only, no typing', async () => {
		await mount( STATE );
		await click( button( 'Reset settings…' ) );
		expect( field() ).toBeNull();
		expect( text() ).toContain(
			'The webhook token and the n8n Webhook URL'
		);
		const confirm = button( 'Reset settings' );
		expect( confirm.disabled ).toBe( false );
		apiFetch.mockResolvedValueOnce( {
			tone: 'success',
			message: 'Back to defaults.',
		} );
		await click( confirm );
		expect( apiFetch.mock.calls[ 0 ][ 0 ].path ).toBe(
			'/post-quality/v1/danger-zone/settings'
		);
	} );
} );

describe( 'Delete all plugin data', () => {
	it( 'says the roles and the webhook token change, and what stays', async () => {
		await mount( STATE );
		await click( button( 'Delete all plugin data…' ) );
		expect( text() ).toContain( 'return to the defaults' );
		expect( text() ).toContain( 'The webhook token changes' );
		expect( text() ).toContain( 'The monthly counters of 2 users' );
		expect( text() ).toContain( 'Freemius’s own record and your license' );
		expect( text() ).not.toContain( 'network' );
		expect( button( 'Delete all plugin data' ).disabled ).toBe( true );
	} );

	it( 'on a multisite network, says the shared per-user data stays and counts no counters', async () => {
		await mount( { ...STATE, multisite: true } );
		await click( button( 'Delete all plugin data…' ) );
		expect( text() ).toContain( 'what the plugin stores for this site' );
		expect( text() ).toContain(
			'The monthly counters and dismissed notices of users stay'
		);
		expect( text() ).not.toContain(
			'what the plugin keeps per user stays'
		);
		expect( text() ).toContain( 'every site of the network shares' );
		expect( text() ).not.toContain( 'The monthly counters of 2 users' );
		expect( text() ).toContain( 'The review schedule' );
		expect( text() ).not.toContain(
			'The review schedule, and the dismissed notices'
		);
	} );

	it( 'offers no n8n box when the server does not offer it', async () => {
		await mount( STATE );
		await click( button( 'Delete all plugin data…' ) );
		expect( document.querySelector( 'input[type="checkbox"]' ) ).toBeNull();
		await typeHost( 'example.com' );
		apiFetch.mockResolvedValueOnce( { tone: 'success', message: 'Done.' } );
		await click( button( 'Delete all plugin data' ) );
		expect( apiFetch.mock.calls[ 0 ][ 0 ].data ).toEqual( {
			confirm: 'example.com',
			remove_from_n8n: false,
		} );
	} );

	it( 'offers the box unticked, and sends it only when ticked', async () => {
		await mount( OFFER );
		await click( button( 'Delete all plugin data…' ) );
		const box = document.querySelector( 'input[type="checkbox"]' );
		expect( box.checked ).toBe( false );
		expect( text() ).toContain( 'n8n.example.com' );
		await typeHost( 'example.com' );
		await click( box );
		expect( box.checked ).toBe( true );
		apiFetch.mockResolvedValueOnce( { tone: 'success', message: 'Done.' } );
		await click( button( 'Delete all plugin data' ) );
		expect( apiFetch.mock.calls[ 0 ][ 0 ] ).toEqual( {
			path: '/post-quality/v1/danger-zone/data',
			method: 'POST',
			data: { confirm: 'example.com', remove_from_n8n: true },
		} );
	} );
} );
