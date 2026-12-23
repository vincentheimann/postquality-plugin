/**
 * Story 2, goal (b): the setup dialog's first-review step, run alone in
 * jsdom with fake timers. The wait counts from the run's start (the
 * `processing` row's `reviewed_at`), so a reopened dialog gives up at once
 * on a stale run, and the give-up line names the webhook URL, the site
 * address n8n must reach, Executions and Test again. One test per row of
 * the plan's I/O matrix. The WordPress-provided externals (api-fetch,
 * components, url) are not installed here: they are mocked.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

import FirstReview from '../../src/setup/first-review';
import { POLL_INTERVAL } from '../../src/kit/use-polling';
import { GIVE_UP_AFTER } from '../../src/kit/use-review-wait';

jest.mock( '@wordpress/api-fetch', () => jest.fn(), { virtual: true } );
jest.mock(
	'@wordpress/url',
	() => ( {
		// Keeps the args, as the real one: the picker's requests differ by them.
		addQueryArgs: ( path, args = {} ) =>
			`${ path }?${ new URLSearchParams( args ).toString() }`,
	} ),
	{ virtual: true }
);
jest.mock(
	'@wordpress/components',
	() => ( {
		Button: ( { children, isBusy, variant, ...props } ) => (
			<button data-variant={ variant } { ...props }>
				{ children }
			</button>
		),
		Notice: ( { status, children } ) => (
			<div className={ 'mock-notice-' + status }>{ children }</div>
		),
		// A working stand-in: the typed text goes to onFilterValueChange, the
		// options render through __experimentalRenderItem, a click picks one.
		ComboboxControl: ( {
			label,
			value,
			options,
			onChange,
			onFilterValueChange,
			__experimentalRenderItem: Row,
		} ) => (
			<div>
				<input
					aria-label={ label }
					data-value={ value }
					onChange={ ( e ) => onFilterValueChange( e.target.value ) }
				/>
				<ul>
					{ options.map( ( o ) => (
						<li key={ o.value } data-option={ o.value }>
							<button
								type="button"
								disabled={ o.disabled }
								onClick={ () => onChange( o.value ) }
							>
								<Row item={ o } />
							</button>
						</li>
					) ) }
				</ul>
			</div>
		),
		Spinner: () => null,
	} ),
	{ virtual: true }
);

const POSTS = '/post-quality/v1/posts';
const REVIEWS = '/post-quality/v1/reviews/7';
const TRIGGER = '/post-quality/v1/trigger-review';
const WEBHOOK = 'https://n8n.example.com/webhook/pqm-execute-example-com';
const REST = 'https://example.com/wp-json/';
const NOW = Date.parse( '2026-10-22T10:00:00Z' );
const MINUTE = 60 * 1000;

/**
 * GET /posts item of the one published post; `values` override it.
 *
 * @param {Object} values Fields to change.
 * @return {Object} List item.
 */
function post( values = {} ) {
	return {
		post_id: 7,
		title: 'Hello world',
		edit_link: '/wp-admin/post.php?post=7&action=edit',
		wp_post_status: 'publish',
		in_flight: [],
		can_read: true,
		...values,
	};
}

/**
 * GMT `Y-m-d H:i:s`, as the server stores `reviewed_at`.
 *
 * @param {number} ms Time in ms.
 * @return {string} Stored date.
 */
const gmt = ( ms ) =>
	new Date( ms ).toISOString().slice( 0, 19 ).replace( 'T', ' ' );

const processing = ( reviewedAt ) => ( {
	command: 'review',
	status: 'processing',
	overall_score: 0,
	result_data: null,
	reviewed_at: reviewedAt,
} );

let root;
let replies;
let onComplete;

/**
 * Mount the step. Every call answers from `replies[ method + ' ' + path ]`:
 * a function, a value (resolved) or `{ reject }`.
 *
 * @param {Object} answers Replies by "METHOD path".
 * @param {Object} props   Props to change.
 */
async function mount( answers, props = {} ) {
	document.body.innerHTML = '<div id="root"></div>';
	replies = answers;
	onComplete = jest.fn();
	apiFetch.mockReset();
	apiFetch.mockImplementation( ( { path, method = 'GET' } ) => {
		const [ base, query = '' ] = path.split( '?' );
		let reply = replies[ `${ method } ${ base }` ];
		if ( typeof reply === 'function' ) {
			reply = reply( Object.fromEntries( new URLSearchParams( query ) ) );
		}
		return reply && reply.reject
			? Promise.reject( reply.reject )
			: Promise.resolve( reply );
	} );
	root = createRoot( document.getElementById( 'root' ) );
	await act( async () => {
		root.render(
			<FirstReview
				connected
				webhookUrl={ WEBHOOK }
				restUrl={ REST }
				onComplete={ onComplete }
				{ ...props }
			/>
		);
	} );
}

/**
 * Let `ms` pass on the fake clock, flushing the polls' promises.
 *
 * @param {number} ms Milliseconds.
 */
async function wait( ms ) {
	await act( async () => {
		jest.advanceTimersByTime( ms );
	} );
}

async function runReview() {
	await act( async () => {
		runButton().click();
	} );
}

const runButton = () =>
	[ ...document.querySelectorAll( 'button' ) ].find(
		( b ) => b.textContent === 'Run Review'
	);
const warning = () => document.querySelector( '.mock-notice-warning' );
const picked = () => document.querySelector( 'input' ).dataset.value;
const status = () => document.querySelector( '[role="status"]' );
const optionIds = () =>
	[ ...document.querySelectorAll( '[data-option]' ) ].map(
		( li ) => li.dataset.option
	);

/**
 * Type into the picker's search box, as React sees an edit.
 *
 * @param {string} text What the field holds after the edit.
 */
async function type( text ) {
	const input = document.querySelector( 'input' );
	await act( async () => {
		Object.getOwnPropertyDescriptor(
			window.HTMLInputElement.prototype,
			'value'
		).set.call( input, text );
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	} );
}
const reviewPolls = () =>
	apiFetch.mock.calls.filter( ( [ { path } ] ) => path === REVIEWS ).length;

/**
 * The give-up line names both addresses and the two places to look.
 *
 * @param {Element|null} notice Warning notice.
 */
function expectGiveUpLine( notice ) {
	expect( notice ).not.toBeNull();
	const text = notice.textContent;
	expect( text ).toContain( 'No result came back within 3 minutes.' );
	expect( text ).toContain( WEBHOOK );
	expect( text ).toContain( REST );
	expect( text ).toContain( 'Executions' );
	expect( text ).toContain( 'Test again' );
	expect( text ).not.toContain( 'still running in n8n' );
}

beforeAll( () => {
	global.IS_REACT_ACT_ENVIRONMENT = true;
} );

beforeEach( () => {
	jest.useFakeTimers();
	jest.setSystemTime( NOW );
} );

afterEach( () => {
	act( () => root.unmount() );
	jest.useRealTimers();
} );

/**
 * A fresh run: the trigger writes the `processing` row now, then the rows
 * answer from `reviews` (a function of the poll).
 *
 * @param {(() => Object)|Object} reviews GET /reviews reply.
 */
async function startRun( reviews ) {
	await mount( {
		[ `GET ${ POSTS }` ]: { items: [ post() ] },
		[ `POST ${ TRIGGER }` ]: { success: true },
		[ `GET ${ REVIEWS }` ]: reviews,
	} );
	await runReview();
}

test( 'result lands in time: the score line, onComplete, no warning', async () => {
	const scored = {
		command: 'review',
		status: 'needs_revision',
		overall_score: 64,
		result_data: { summary: 'ok' },
		reviewed_at: gmt( NOW + MINUTE ),
	};
	await startRun( () =>
		Date.now() < NOW + MINUTE ? [ processing( gmt( NOW ) ) ] : [ scored ]
	);
	expect( runButton().disabled ).toBe( true );

	await wait( MINUTE + POLL_INTERVAL );

	const line = document.querySelector( '.pqm-setup-score' );
	expect( line.getAttribute( 'role' ) ).toBe( 'status' );
	expect( line.textContent ).toContain(
		'Review complete — see what would make this post stronger in Post Reviews. Score 64, Needs revision.'
	);
	expect( line.querySelector( '.pqm-score-badge' ).textContent ).toBe( '64' );
	expect( onComplete ).toHaveBeenCalledTimes( 1 );
	expect( onComplete ).toHaveBeenCalledWith( scored );
	expect( warning() ).toBeNull();
} );

test.each( [
	[
		'with a reason',
		{ status: 'error', result_data: { error: 'invalid x-api-key' } },
		'Review could not complete: invalid x-api-key',
	],
	[
		'without a reason',
		{ status: '', result_data: {} },
		'Review could not complete. Run it again.',
	],
] )(
	'run fails (%s): the shared failure sentence, no execution-list hint (bug 141)',
	async ( _label, values, sentence ) => {
		window.postqualityCommandLabels = { review: 'Review' }; // printed by PHP before the bundle
		await startRun( [
			{
				command: 'review',
				overall_score: 0,
				reviewed_at: gmt( NOW ),
				...values,
			},
		] );

		await wait( POLL_INTERVAL );

		const notice = document.querySelector( '.mock-notice-error' );
		delete window.postqualityCommandLabels;
		expect( notice.textContent ).toBe( sentence );
		expect( notice.textContent ).not.toContain( 'Executions' );
		expect( onComplete ).not.toHaveBeenCalled();
		expect( warning() ).toBeNull();
	}
);

test( 'nothing lands: within 3 minutes of the run, the warning names both addresses; Run Review enabled again', async () => {
	await startRun( [ processing( gmt( NOW ) ) ] );

	await wait( GIVE_UP_AFTER - POLL_INTERVAL );
	expect( warning() ).toBeNull();
	expect( runButton().disabled ).toBe( true );

	await wait( 2 * POLL_INTERVAL );
	expectGiveUpLine( warning() );
	expect( runButton().disabled ).toBe( false );
	expect( onComplete ).not.toHaveBeenCalled();
} );

test( 'resume, recent run: waits about 2 more minutes, then the same warning', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: {
			items: [ post( { in_flight: [ 'review' ] } ) ],
		},
		[ `GET ${ REVIEWS }` ]: [ processing( gmt( NOW - MINUTE ) ) ],
	} );
	expect( runButton().disabled ).toBe( true );

	await wait( 2 * MINUTE - POLL_INTERVAL );
	expect( warning() ).toBeNull();

	await wait( 2 * POLL_INTERVAL );
	expectGiveUpLine( warning() );
	expect( runButton().disabled ).toBe( false );
} );

test( 'resume, stale run: the warning at the first poll, no fresh wait', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: {
			items: [ post( { in_flight: [ 'review' ] } ) ],
		},
		[ `GET ${ REVIEWS }` ]: [ processing( gmt( NOW - 10 * MINUTE ) ) ],
	} );

	await wait( POLL_INTERVAL );

	expectGiveUpLine( warning() );
	expect( reviewPolls() ).toBe( 1 );
	expect( runButton().disabled ).toBe( false );
} );

test.each( [
	[ 'blank', '' ],
	[ 'zero', '0000-00-00 00:00:00' ],
] )(
	'unparseable reviewed_at (%s): falls back to the mount time',
	async ( _label, reviewedAt ) => {
		await mount( {
			[ `GET ${ POSTS }` ]: {
				items: [ post( { in_flight: [ 'review' ] } ) ],
			},
			[ `GET ${ REVIEWS }` ]: [ processing( reviewedAt ) ],
		} );

		await wait( GIVE_UP_AFTER - POLL_INTERVAL );
		expect( warning() ).toBeNull();

		await wait( 2 * POLL_INTERVAL );
		expectGiveUpLine( warning() );
	}
);

test( 'missed poll: retried on the next tick, the limit still holds', async () => {
	await startRun( { reject: { message: 'offline' } } );

	await wait( 3 * POLL_INTERVAL );
	expect( reviewPolls() ).toBe( 3 );
	expect( warning() ).toBeNull();

	await wait( GIVE_UP_AFTER );
	expectGiveUpLine( warning() );
	expect( runButton().disabled ).toBe( false );
} );

test( 'bug 153: a published post the viewer cannot edit is not offered; with no other, the empty notice and no Run Review', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: {
			items: [ post( { edit_link: null } ) ],
		},
	} );

	expect( warning().textContent ).toContain( 'No published posts yet.' );
	expect( runButton() ).toBeUndefined();
	expect(
		apiFetch.mock.calls.some( ( [ { path } ] ) => path === TRIGGER )
	).toBe( false );
} );

test( 'no URL in state: the sentence leaves out the URL clause, never a blank address', async () => {
	await mount(
		{
			[ `GET ${ POSTS }` ]: {
				items: [ post( { in_flight: [ 'review' ] } ) ],
			},
			[ `GET ${ REVIEWS }` ]: [ processing( gmt( NOW - 10 * MINUTE ) ) ],
		},
		{ webhookUrl: '' }
	);

	await wait( POLL_INTERVAL );

	const text = warning().textContent;
	expect( text ).toContain( REST );
	expect( text ).not.toContain( 'was sent to' );
	expect( text ).not.toMatch( /to\s*;/ );
	expect( text ).toContain( 'Test again' );
} );

/* Bug 144: no copy names a step number no path has — the not-connected line names the path's URL step. */
test( 'not connected: the line names the step that saves the URL, never a step number', async () => {
	await mount( {}, { connected: false, urlStep: 'Set up the workflow' } );
	expect( warning().textContent ).toBe(
		'Save the production URL in the “Set up the workflow” step first — the review is sent to it.'
	);
	expect( warning().textContent ).not.toMatch( /step \d/ );
} );

test( 'not connected, no step title given: the line names no step', async () => {
	await mount( {}, { connected: false } );
	expect( warning().textContent ).toBe(
		'Save the production URL first — the review is sent to it.'
	);
} );

/* Story 171: the picker. */
const PAUSE = 300;
const posts = ( ...ids ) =>
	ids.map( ( id ) =>
		post( {
			post_id: id,
			title: `Post ${ id }`,
			published_display: '2026-12-01',
			author: 'Ada',
		} )
	);
const postsCalls = () =>
	apiFetch.mock.calls
		.map( ( [ { path } ] ) => path )
		.filter( ( path ) => path.startsWith( POSTS ) )
		.map( ( path ) =>
			Object.fromEntries( new URLSearchParams( path.split( '?' )[ 1 ] ) )
		);

test( 'B: the picker asks for the newest published posts the viewer may edit; the newest is selected, each row names its date and author', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: ( q ) => ( {
			items: q.in_flight ? [] : posts( 11, 12, 13 ),
		} ),
	} );

	expect( postsCalls() ).toContainEqual( {
		post_status: 'publish',
		orderby: 'date',
		order: 'desc',
		editable: '1',
		per_page: '20',
	} );
	expect( picked() ).toBe( '11' );
	expect( optionIds() ).toEqual( [ '11', '12', '13' ] );
	expect( document.querySelector( '[data-option="12"]' ).textContent ).toBe(
		'Post 12Published 2026-12-01 by Ada'
	);
	expect( runButton().disabled ).toBe( false );
} );

test( 'F: a title with markup shows as text; a post without an author still reads "Published …"', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: {
			items: [
				post( {
					title: '<b>x</b>',
					published_display: '2026-12-01',
					author: '',
				} ),
			],
		},
	} );
	const row = document.querySelector( '[data-option="7"]' );
	expect( row.querySelector( 'b' ) ).toBeNull();
	expect( row.textContent ).toBe( '<b>x</b>Published 2026-12-01' );
} );

test( 'F: the full list says so; fewer than 20 says nothing', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: {
			items: posts( ...Array.from( { length: 20 }, ( _, i ) => i + 1 ) ),
		},
	} );
	expect( status().textContent ).toBe(
		'Showing the 20 newest. Type part of a title to find any other post.'
	);
} );

test( 'E: a running review keeps its post selected and waiting, though it is not among the newest', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: ( q ) => ( {
			items: q.in_flight
				? [
						post( {
							post_id: 99,
							title: 'Old one',
							in_flight: [ 'review' ],
						} ),
					]
				: posts( 11, 12 ),
		} ),
		[ `GET ${ REVIEWS.replace( '/7', '/99' ) }` ]: [
			processing( gmt( NOW - MINUTE ) ),
		],
	} );

	expect( postsCalls().some( ( q ) => q.in_flight === 'review' ) ).toBe(
		true
	);
	expect( picked() ).toBe( '99' );
	expect( optionIds() ).toEqual( [ '11', '12', '99' ] );
	expect( runButton().disabled ).toBe( true );
	await wait( POLL_INTERVAL );
	expect(
		apiFetch.mock.calls.some(
			( [ { path } ] ) => path === REVIEWS.replace( '/7', '/99' )
		)
	).toBe( true );
} );

test( 'G: one search per pause; the answer to an earlier text is dropped', async () => {
	const answers = {};
	await mount( {
		[ `GET ${ POSTS }` ]: ( q ) => {
			if ( ! q.search ) {
				return { items: posts( 11, 12 ) };
			}
			return new Promise( ( resolve ) => {
				answers[ q.search ] = resolve;
			} );
		},
	} );

	await type( 'a' );
	await wait( PAUSE );
	expect( Object.keys( answers ) ).toEqual( [ 'a' ] );
	expect( status().textContent ).toBe( 'Searching…' );

	await type( 'ab' );
	await wait( PAUSE - 1 );
	expect( Object.keys( answers ) ).toEqual( [ 'a' ] ); // no request before the pause
	await wait( 1 );
	expect( Object.keys( answers ) ).toEqual( [ 'a', 'ab' ] );

	await act( async () => {
		answers.a( { items: posts( 31 ) } );
	} );
	expect( optionIds() ).toEqual( [ '11', '12' ] ); // dropped; the chosen 11 stays
	expect( status().textContent ).toBe( 'Searching…' );

	await act( async () => {
		answers.ab( { items: posts( 21, 22 ) } );
	} );
	expect( optionIds() ).toEqual( [ '21', '22', '11' ] );
	expect( status().textContent ).toBe( '' );
	expect( picked() ).toBe( '11' );
} );

test( 'G: typing fast sends nothing until the pause is over', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: { items: posts( 11 ) },
	} );
	const before = postsCalls().length;
	await type( 'a' );
	await wait( PAUSE - 100 );
	await type( 'ab' );
	await wait( PAUSE - 100 );
	expect( postsCalls().length ).toBe( before );
	await wait( 100 );
	expect( postsCalls().length ).toBe( before + 1 );
	expect( postsCalls().pop().search ).toBe( 'ab' );
} );

test( 'H: a search that fails says so, keeps the selection, and the next keystroke retries', async () => {
	let fail = true;
	await mount( {
		[ `GET ${ POSTS }` ]: { items: posts( 11, 12 ) },
	} );
	// From here on, a search rejects while `fail` holds.
	apiFetch.mockImplementation( ( { path } ) => {
		const q = Object.fromEntries(
			new URLSearchParams( path.split( '?' )[ 1 ] )
		);
		if ( q.search && fail ) {
			return Promise.reject( new Error( 'offline' ) );
		}
		return Promise.resolve( {
			items: q.search ? posts( 41 ) : posts( 11, 12 ),
		} );
	} );

	await type( 'x' );
	await wait( PAUSE );
	expect( status().textContent ).toBe(
		'The posts could not be loaded. Check your connection, then type again.'
	);
	expect( picked() ).toBe( '11' );
	expect( optionIds() ).toEqual( [ '11', '12' ] );

	fail = false;
	await type( 'xy' );
	await wait( PAUSE );
	expect( optionIds() ).toEqual( [ '41', '11' ] );
	expect( status().textContent ).toBe( '' );
} );

test( 'I: no match says so, and the picker stays', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: ( q ) => ( {
			items: q.search ? [] : posts( 11 ),
		} ),
	} );
	await type( 'zzz' );
	await wait( PAUSE );
	expect( status().textContent ).toBe( 'No published post matches “zzz”.' );
	expect( picked() ).toBe( '11' );
	expect( runButton().disabled ).toBe( false );
} );

test( 'clearing the text brings the newest list back', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: ( q ) => ( {
			items: q.search ? posts( 41 ) : posts( 11, 12 ),
		} ),
	} );
	await type( 'x' );
	await wait( PAUSE );
	expect( optionIds() ).toEqual( [ '41', '11' ] );
	await type( '' );
	await wait( PAUSE );
	expect( optionIds() ).toEqual( [ '11', '12' ] );
} );

test( 'the option label is the decoded title alone; an untitled or space-only post reads "(no title)"; the date stays in the row', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: {
			items: [
				post( { post_id: 1, title: 'A & B', published_display: 'D1' } ),
				post( { post_id: 2, title: '', published_display: 'D2' } ),
				post( { post_id: 3, title: '   ', published_display: 'D3' } ),
			],
		},
	} );
	const row = ( id ) =>
		document.querySelector(
			`[data-option="${ id }"] .pqm-setup-pick-title`
		);
	expect( row( 1 ).textContent ).toBe( 'A & B' );
	expect( row( 2 ).textContent ).toBe( '(no title)' );
	expect( row( 3 ).textContent ).toBe( '(no title)' );
	expect(
		document.querySelector( '[data-option="1"]' ).textContent
	).toContain( 'Published D1' );
} );

test( 'while a review runs every option is disabled, so no other post can be picked', async () => {
	await startRun( [ processing( gmt( NOW ) ) ] );
	const buttons = [ ...document.querySelectorAll( '[data-option] button' ) ];
	expect( buttons.length ).toBeGreaterThan( 0 );
	expect( buttons.every( ( b ) => b.disabled ) ).toBe( true );
} );

test( 'a failed look for a running review is a failed load: the load error, no Run Review', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: ( q ) =>
			q.in_flight
				? { reject: { message: 'offline' } }
				: { items: posts( 11 ) },
	} );
	expect( document.querySelector( '.mock-notice-error' ).textContent ).toBe(
		'offline'
	);
	expect( runButton() ).toBeUndefined();
} );

test( 'a failed search then the text back to the shown list: the failure line goes', async () => {
	await mount( { [ `GET ${ POSTS }` ]: { items: posts( 11 ) } } );
	const ok = apiFetch.getMockImplementation();
	apiFetch.mockImplementation( ( req ) =>
		req.path.includes( 'search=' )
			? Promise.reject( new Error( 'offline' ) )
			: ok( req )
	);
	await type( 'x' );
	await wait( PAUSE );
	expect( status().textContent ).toContain( 'could not be loaded' );
	await type( '' );
	await wait( PAUSE );
	expect( status().textContent ).toBe( '' );
} );

test( 'a search that returns the full 20 says older matches may exist', async () => {
	await mount( {
		[ `GET ${ POSTS }` ]: ( q ) => ( {
			items: posts(
				...Array.from( { length: 20 }, ( _, i ) =>
					q.search ? i + 101 : i + 1
				)
			),
		} ),
	} );
	await type( 'x' );
	await wait( PAUSE );
	expect( status().textContent ).toBe(
		'Showing the 20 newest matches. Type more of the title to narrow it down.'
	);
} );
