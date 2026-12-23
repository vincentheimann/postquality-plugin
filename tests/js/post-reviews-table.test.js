/**
 * Story 109: the Post Reviews link the meta box opens, run in jsdom — the
 * whole table (src/post-reviews-table.js). With `postquality_post=N` in the
 * address, the list asks GET /posts for that post only (`post_id=N`), opens
 * its detail panel on the Review tab and offers "Show all posts", which
 * fetches the whole list again and drops the argument from the address. A
 * narrowed list that comes back empty offers the same button; without the
 * argument nothing changes. The WordPress-provided externals (api-fetch,
 * components, url) are not installed here: they are mocked, the url one
 * with URLSearchParams so the address handling is real.
 *
 * Bug 153, the plan's two "Pages" rows: a row the viewer cannot edit
 * (`edit_link` null) has no checkbox, is left out of Select all, and its
 * Details offer no Run, Re-run, Rewrite, locked button or quota note; a
 * row the viewer cannot read (`can_read` false) has no Details, and the
 * meta box's link to it opens no panel.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

import PostReviewsTable from '../../src/post-reviews-table';
import { outcomeToast } from '../../src/kit/runs';
import { publishedLimit } from '../../src/post-reviews/view-prefs';
import { POLL_INTERVAL } from '../../src/kit/use-polling';

jest.mock( '@wordpress/api-fetch', () => jest.fn(), { virtual: true } );
// PQM-56 / PQM-48: WordPress's preferences store, in memory: mockPrefs[ scope ][ key ],
// and every write (mockPrefWrites) wakes the components that read it.
let mockPrefs = {};
let mockPrefWrites = [];
const mockPrefListeners = new Set();
jest.mock(
	'@wordpress/data',
	() => {
		const React = require( 'react' );
		return {
			useSelect: ( map ) => {
				const [ , wake ] = React.useReducer( ( n ) => n + 1, 0 );
				React.useEffect( () => {
					mockPrefListeners.add( wake );
					return () => mockPrefListeners.delete( wake );
				}, [] );
				return map( () => ( {
					get: ( scope, key ) => mockPrefs[ scope ]?.[ key ],
				} ) );
			},
			useDispatch: () => ( {
				set: ( scope, key, value ) => {
					mockPrefWrites.push( [ scope, key, value ] );
					mockPrefs[ scope ] = {
						...mockPrefs[ scope ],
						[ key ]: value,
					};
					mockPrefListeners.forEach( ( wake ) => wake() );
				},
			} ),
		};
	},
	{ virtual: true }
);
jest.mock( '@wordpress/preferences', () => ( { store: 'core/preferences' } ), {
	virtual: true,
} );
jest.mock(
	'@wordpress/url',
	() => {
		const split = ( url ) => {
			const at = url.indexOf( '?' );
			return at < 0
				? [ url, '' ]
				: [ url.slice( 0, at ), url.slice( at + 1 ) ];
		};
		const join = ( base, params ) => {
			const query = params.toString();
			return query ? `${ base }?${ query }` : base;
		};
		return {
			getQueryArgs: ( url ) =>
				Object.fromEntries( new URLSearchParams( split( url )[ 1 ] ) ),
			addQueryArgs: ( url = '', args = {} ) => {
				const [ base, query ] = split( url );
				const params = new URLSearchParams( query );
				Object.entries( args ).forEach( ( [ key, value ] ) =>
					params.set( key, value )
				);
				return join( base, params );
			},
			removeQueryArgs: ( url, ...keys ) => {
				const [ base, query ] = split( url );
				const params = new URLSearchParams( query );
				keys.forEach( ( key ) => params.delete( key ) );
				return join( base, params );
			},
		};
	},
	{ virtual: true }
);
jest.mock(
	'@wordpress/components',
	() => ( {
		Button: ( {
			children,
			isBusy,
			isPressed,
			isDestructive,
			variant,
			size,
			__next40pxDefaultSize,
			showTooltip,
			...props
		} ) => <button { ...props }>{ children }</button>,
		Dashicon: () => null,
		// Keeps its open state; popoverProps as data-* (story 173).
		Dropdown: ( {
			renderToggle,
			renderContent,
			className,
			contentClassName,
			popoverProps,
		} ) => {
			const [ isOpen, setOpen ] = require( 'react' ).useState( false );
			return (
				<span className={ className }>
					{ renderToggle( {
						isOpen,
						onToggle: () => setOpen( ! isOpen ),
					} ) }
					{ isOpen && (
						<div
							className={ contentClassName }
							data-popover-focus={ String(
								popoverProps?.focusOnMount
							) }
						>
							{ renderContent() }
						</div>
					) }
				</span>
			);
		},
		// Rendered only while open, so the bulk confirmation can be clicked (bug 184).
		Modal: ( { children } ) => (
			<div className="mock-modal">{ children }</div>
		),
		Notice: ( { status, children } ) => (
			<div className={ 'mock-notice-' + status }>{ children }</div>
		),
		// A real <select> (PQM-47): the Updated filter is driven through it.
		SelectControl: ( { className, label, value, options, onChange } ) => (
			<select
				className={ className }
				aria-label={ label }
				value={ value }
				onChange={ ( e ) => onChange( e.target.value ) }
			>
				{ options.map( ( o ) => (
					<option key={ o.value } value={ o.value }>
						{ o.label }
					</option>
				) ) }
			</select>
		),
		// The toasts' text, so a test can read them (bug 153).
		SnackbarList: ( { notices } ) => (
			<ul className="mock-toasts">
				{ notices.map( ( notice ) => (
					<li key={ notice.id }>{ notice.content }</li>
				) ) }
			</ul>
		),
		Spinner: () => null,
		// The first tab is the open one, as in the real TabPanel, unless a
		// test names another in mockOpenTab.
		TabPanel: ( { tabs, children } ) => {
			const shown =
				tabs.find( ( tab ) => tab.name === mockOpenTab ) || tabs[ 0 ];
			return (
				<div>
					<div role="tablist">
						{ tabs.map( ( tab ) => (
							<span key={ tab.name } role="tab">
								{ tab.title }
							</span>
						) ) }
					</div>
					<div role="tabpanel" data-tab={ shown.name }>
						{ children( shown ) }
					</div>
				</div>
			);
		},
		VisuallyHidden: ( { children } ) => <span>{ children }</span>,
	} ),
	{ virtual: true }
);

const POSTS = '/post-quality/v1/posts';
const PAGE = '/wp-admin/admin.php?page=postquality-posts';

/**
 * One listed post with a done Review, as GET /posts lists it.
 *
 * @param {number} id     Post ID.
 * @param {string} title  Post title.
 * @param {Object} values Fields to change (bug 153: `edit_link`, `can_read`).
 * @return {Object} List item.
 */
const item = ( id, title, values = {} ) => ( {
	post_id: id,
	title,
	edit_link: `/wp-admin/post.php?post=${ id }&action=edit`,
	latest_score: 64,
	latest_status: 'needs_revision',
	latest_reviewed: '2026-11-01 10:00:00',
	latest_reviewed_display: '2026-11-01 10:00',
	modified_display: '2026-10-01',
	commands: [ 'review' ],
	in_flight: [],
	wp_post_status: 'publish',
	yoast: null,
	can_read: true,
	...values,
} );
const ITEMS = [ item( 3, 'First post' ), item( 9, 'Linked post' ) ];
const VIEWER = {
	can_trigger: true,
	quota: null,
	gated_commands: [],
	hidden_commands: [],
	connected: true,
	can_manage_settings: true,
};

const COUNTS = {
	all: 2,
	ship: 0,
	needs_revision: 2,
	major_revision: 0,
	error: 0,
	none: 0,
};

let root;
let mockOpenTab = null; // the detail panel's open tab in the TabPanel mock; null = the first

/**
 * Open Post Reviews at `address`. GET /posts lists `items`, only the one
 * `post_id` names when it is sent; GET /reviews/{id} answers one done Review,
 * or `reviews` when given.
 *
 * @param {string}              address          The page's address.
 * @param {Object}              list             What the routes answer.
 * @param {Array|(() => Array)} list.items       GET /posts items (ITEMS by default), or a function returning them per request.
 * @param {Object}              list.viewer      Its viewer block, VIEWER by default.
 * @param {Array}               list.reviews     GET /reviews/{id} rows instead of the one done Review.
 * @param {Object}              list.counts      The counts block (COUNTS by default).
 * @param {boolean}             list.yoastActive Whether Yoast is active (the Yoast SEO column shows).
 * @param {Object}              list.prefs       The stored preferences, by scope (none by default).
 */
async function open(
	address,
	{
		items: listed = ITEMS,
		viewer = VIEWER,
		reviews = null,
		counts = COUNTS,
		yoastActive = false,
		prefs = {},
	} = {}
) {
	mockPrefs = prefs;
	mockPrefWrites = [];
	window.history.replaceState( null, '', address );
	document.body.innerHTML = '<div id="root"></div>';
	apiFetch.mockReset();
	apiFetch.mockImplementation( ( { path } ) => {
		if ( path.startsWith( POSTS ) ) {
			const postId = Number( listArgs( path ).post_id || 0 );
			const all = typeof listed === 'function' ? listed() : listed;
			const items = postId
				? all.filter( ( entry ) => entry.post_id === postId )
				: all;
			return Promise.resolve( {
				items,
				total: items.length,
				pages: items.length ? 1 : 0,
				counts,
				viewer,
				yoast_active: yoastActive,
			} );
		}
		const reviewed = path.match( /\/reviews\/(\d+)$/ );
		if ( reviewed && reviews ) {
			return Promise.resolve( reviews );
		}
		if ( reviewed ) {
			return Promise.resolve( [
				{
					id: 1,
					command: 'review',
					status: 'needs_revision',
					overall_score: 64,
					result_data: {
						top_edits: [ `Edit for post ${ reviewed[ 1 ] }.` ],
					},
					reviewed_at: '2026-11-01 10:00:00',
					reviewed_at_display: '2026-11-01 10:00',
				},
			] );
		}
		return Promise.reject( new Error( `unexpected ${ path }` ) );
	} );
	root = createRoot( document.getElementById( 'root' ) );
	await act( async () => {
		root.render( <PostReviewsTable /> );
	} );
	await settle();
}

/** Let every pending request answer and every effect run. */
async function settle() {
	for ( let i = 0; i < 3; i++ ) {
		await act( async () => {
			await new Promise( ( resolve ) => setTimeout( resolve, 0 ) );
		} );
	}
}

/**
 * The query arguments of a REST path.
 *
 * @param {string} path REST path.
 * @return {Object} Arguments by name.
 */
function listArgs( path ) {
	return Object.fromEntries(
		new URLSearchParams( path.split( '?' )[ 1 ] || '' )
	);
}

const listCalls = () =>
	apiFetch.mock.calls
		.map( ( [ { path } ] ) => path )
		.filter( ( path ) => path.startsWith( POSTS ) );
const lastListArgs = () => listArgs( listCalls().at( -1 ) );
const showAll = () =>
	[ ...document.querySelectorAll( 'button' ) ].find(
		( b ) => b.textContent === 'Show all posts'
	);
const titles = () =>
	[ ...document.querySelectorAll( '.pqm-cell-title a' ) ].map(
		( a ) => a.textContent
	);

beforeAll( () => {
	global.IS_REACT_ACT_ENVIRONMENT = true;
} );

afterEach( () => {
	act( () => root.unmount() );
	mockOpenTab = null;
	jest.useRealTimers();
} );

/**
 * Whether `a` comes before `b` in document order.
 *
 * @param {Node} a First node.
 * @param {Node} b Second node.
 * @return {boolean} True when a precedes b.
 */
function precedes( a, b ) {
	return Math.floor( a.compareDocumentPosition( b ) / 4 ) % 2 === 1;
}

test( 'postquality_post=9: GET /posts asks for post 9 only, its panel opens on Review, "Show all posts" is offered', async () => {
	await open( `${ PAGE }&postquality_post=9` );

	expect( listCalls() ).toHaveLength( 1 );
	expect( lastListArgs().post_id ).toBe( '9' );
	expect( titles() ).toEqual( [ 'Linked post' ] );
	const toggle = document.querySelector( '[aria-controls="pqm-detail-9"]' );
	expect( toggle.getAttribute( 'aria-expanded' ) ).toBe( 'true' );
	const panel = document.getElementById( 'pqm-detail-9' );
	expect(
		panel.querySelector( '[role="tabpanel"]' ).getAttribute( 'data-tab' )
	).toBe( 'review' );
	expect( panel.textContent ).toContain( 'Edit for post 9.' );
	expect( showAll() ).toBeDefined();
	expect( window.location.search ).toContain( 'postquality_post=9' );
} );

test( 'Review tab: the edits come before the score and the pillars; none: a plain sentence', async () => {
	await open( `${ PAGE }&postquality_post=9` );

	const panel = document.getElementById( 'pqm-detail-9' );
	const heading = [ ...panel.querySelectorAll( 'h3' ) ].find(
		( h ) => h.textContent === 'What would make this post stronger'
	);
	const edits = panel.querySelector( '.pqm-top-edits' );
	const meta = panel.querySelector( '.pqm-result-meta' );
	const pillars = panel.querySelector( '.pqm-pillars' );
	expect( precedes( heading, edits ) ).toBe( true );
	const scoreHeading = [ ...panel.querySelectorAll( 'h3' ) ].find(
		( h ) => h.textContent === 'Score'
	);
	expect( precedes( edits, scoreHeading ) ).toBe( true );
	expect( precedes( scoreHeading, meta ) ).toBe( true );
	expect( precedes( meta, pillars ) ).toBe( true );

	await open( `${ PAGE }&postquality_post=9`, {
		items: [ item( 9, 'Linked post' ) ],
		reviews: [
			{
				id: 1,
				command: 'review',
				status: 'needs_revision',
				overall_score: 64,
				result_data: { top_edits: 'x' },
				reviewed_at: '2026-11-01 10:00:00',
				reviewed_at_display: '2026-11-01 10:00',
			},
		],
	} );
	const empty = document.getElementById( 'pqm-detail-9' );
	expect( empty.textContent ).toContain(
		'This review came back without suggested edits.'
	);
	expect( empty.querySelector( '.pqm-score-badge' ).textContent ).toBe(
		'64'
	);
} );

test( '"Show all posts" fetches the whole list again and drops postquality_post from the address', async () => {
	await open( `${ PAGE }&postquality_post=9` );

	await act( async () => {
		showAll().click();
	} );
	await settle();

	expect( listCalls() ).toHaveLength( 2 );
	expect( lastListArgs() ).not.toHaveProperty( 'post_id' );
	expect( titles() ).toEqual( [ 'First post', 'Linked post' ] );
	expect( window.location.search ).toBe( '?page=postquality-posts' );
	expect( showAll() ).toBeUndefined();
} );

test( 'without postquality_post: no post_id is sent, no panel opens, no "Show all posts"', async () => {
	await open( PAGE );

	expect( listCalls() ).toHaveLength( 1 );
	expect( lastListArgs() ).not.toHaveProperty( 'post_id' );
	expect( titles() ).toEqual( [ 'First post', 'Linked post' ] );
	expect( document.querySelector( '.pqm-expanded-row' ) ).toBeNull();
	expect( showAll() ).toBeUndefined();
	expect( document.body.textContent ).not.toContain( 'Show all posts' );
} );

test( 'a post the list does not hold (postquality_post=42): the empty state offers "Show all posts", which shows the list', async () => {
	await open( `${ PAGE }&postquality_post=42` );

	expect( lastListArgs().post_id ).toBe( '42' );
	expect( titles() ).toEqual( [] );
	const empty = document.querySelector( '.pqm-empty-filtered' );
	expect( empty.textContent ).toContain( 'No posts match these filters.' );
	expect( empty.querySelector( 'button' ).textContent ).toBe(
		'Show all posts'
	);
	expect( document.querySelector( '.pqm-show-all' ) ).toBeNull();

	await act( async () => {
		showAll().click();
	} );
	await settle();

	expect( lastListArgs() ).not.toHaveProperty( 'post_id' );
	expect( titles() ).toEqual( [ 'First post', 'Linked post' ] );
	expect( window.location.search ).toBe( '?page=postquality-posts' );
} );

/* ─── Bug 153: the pages offer only what the routes allow ───────────── */

const buttonTexts = ( scope ) =>
	[ ...scope.querySelectorAll( 'button' ) ].map( ( b ) => b.textContent );
const selectBoxes = () =>
	[ ...document.querySelectorAll( '.pqm-cell-select input' ) ].map(
		( input ) => input.getAttribute( 'aria-label' )
	);

test( 'a row the viewer cannot edit: no checkbox, left out of Select all', async () => {
	await open( PAGE, {
		items: [
			item( 3, 'Own post' ),
			item( 9, 'Other author post', { edit_link: null } ),
		],
	} );

	expect( selectBoxes() ).toEqual( [ 'Select: Own post' ] );

	await act( async () => {
		document.querySelector( '.pqm-col-select input' ).click();
	} );

	expect( document.querySelector( '.pqm-col-select input' ).checked ).toBe(
		true
	);
	expect( buttonTexts( document ) ).toContain( 'Review selected (1)' );
} );

test.each( [
	[
		'a post the viewer can edit offers them',
		`/wp-admin/post.php?post=9&action=edit`,
		true,
	],
	[ 'a post the viewer cannot edit offers none', null, false ],
] )(
	'Details: Run, Re-run, Rewrite, the locked button and the quota note: %s',
	async ( _label, editLink, offered ) => {
		await open( `${ PAGE }&postquality_post=9`, {
			items: [ item( 9, 'Linked post', { edit_link: editLink } ) ],
			viewer: {
				...VIEWER,
				quota: {
					limit: 20,
					used: 5,
					remaining: 15,
					resets: 'January 1, 2027',
				},
				gated_commands: [ 'rewrite' ],
			},
		} );

		const panel = document.getElementById( 'pqm-detail-9' );
		expect( panel.textContent ).toContain( 'Edit for post 9.' );
		const runs = buttonTexts( panel ).filter( ( text ) =>
			/^(Run|Re-run) /.test( text )
		);
		// Re-run Review (Rewrite is the locked one).
		expect( runs ).toHaveLength( offered ? 1 : 0 );
		expect( !! panel.querySelector( '.pqm-locked' ) ).toBe( offered );
		expect( !! panel.querySelector( '.pqm-quota-note' ) ).toBe( offered );
	}
);

test( 'a row the viewer cannot read: no Details, and the meta box link to it opens no panel', async () => {
	const items = [
		item( 3, 'First post' ),
		item( 9, 'Other author pending post', {
			edit_link: null,
			can_read: false,
			wp_post_status: 'pending',
		} ),
	];
	await open( PAGE, { items } );

	expect(
		document.querySelector( '[aria-controls="pqm-detail-3"]' )
	).not.toBeNull();
	expect(
		document.querySelector( '[aria-controls="pqm-detail-9"]' )
	).toBeNull();

	act( () => root.unmount() );
	await open( `${ PAGE }&postquality_post=9`, { items } );

	expect( lastListArgs().post_id ).toBe( '9' );
	expect( document.querySelector( '.pqm-expanded-row' ) ).toBeNull();
	expect(
		apiFetch.mock.calls.some( ( [ { path } ] ) =>
			path.includes( '/reviews/' )
		)
	).toBe( false );
} );

test.each( [
	[
		'a post the viewer can edit keeps its invitations',
		'/wp-admin/post.php?post=9&action=edit',
		[
			/is free on every plan/,
			/^Available with Pro\.$/,
			/Trigger a review to get started\.$/,
		],
	],
	[
		'a post the viewer can read but not edit reads only "Not run yet."',
		null,
		[ /^Not run yet\.$/, /^Not run yet\.$/, /^Not run yet\.$/ ],
	],
] )(
	'Details with nothing run yet (Review, a Pro agent, History): %s',
	async ( _label, editLink, notes ) => {
		const tabs = [ 'review', 'sources', 'history' ];
		for ( let i = 0; i < tabs.length; i++ ) {
			if ( i > 0 ) {
				act( () => root.unmount() );
			}
			mockOpenTab = tabs[ i ];
			await open( `${ PAGE }&postquality_post=9`, {
				items: [ item( 9, 'Linked post', { edit_link: editLink } ) ],
				viewer: { ...VIEWER, gated_commands: [ 'sources' ] },
				reviews: [],
			} );
			const note = document.querySelector(
				'#pqm-detail-9 .pqm-detail-note'
			).textContent;
			expect( note ).toMatch( notes[ i ] );
		}
	}
);

test.each( [
	[
		'a manager is told to update the workflow',
		true,
		'Update the n8n workflow first: it is still the Free one.',
		/^Not run yet — update the n8n workflow first\.$/,
	],
	[
		'anyone else is told to ask an administrator',
		false,
		'Ask an administrator to update the n8n workflow first.',
		/^Not run yet — ask an administrator to update the n8n workflow\.$/,
	],
] )(
	'Details: a command held for the n8n workflow shows held, with no Run (bug 177): %s',
	async ( _label, canManage, title, note ) => {
		mockOpenTab = 'sources';
		await open( `${ PAGE }&postquality_post=9`, {
			items: [ item( 9, 'Linked post' ) ],
			viewer: {
				...VIEWER,
				held_commands: [ 'sources', 'seo' ],
				can_manage_settings: canManage,
			},
			reviews: [],
		} );
		const panel = document.getElementById( 'pqm-detail-9' );
		const held = panel.querySelector( '.pqm-locked' );
		expect( held ).not.toBeNull();
		expect( held.getAttribute( 'aria-disabled' ) ).toBe( 'true' );
		expect( held.getAttribute( 'title' ) ).toBe( title );
		expect( held.textContent ).toContain( 'sources' );
		expect( held.textContent ).toContain(
			'(update the n8n workflow first)'
		);
		expect( held.textContent ).not.toContain( 'available with Pro' );
		// No Run for the held command; the locked button is a no-op.
		expect( buttonTexts( panel ).join( '|' ) ).not.toMatch(
			/Run sources|Re-run sources/i
		);
		expect( panel.querySelector( '.pqm-detail-note' ).textContent ).toMatch(
			note
		);
		const before = apiFetch.mock.calls.length;
		await act( async () => {
			held.click();
		} );
		expect( apiFetch.mock.calls.length ).toBe( before );
	}
);

test( 'Details: a held command still offers Insert into Post beside the held button (bug 177)', async () => {
	mockOpenTab = 'sources';
	await open( `${ PAGE }&postquality_post=9`, {
		items: [ item( 9, 'Linked post' ) ],
		viewer: { ...VIEWER, held_commands: [ 'sources' ] },
		reviews: [
			{
				id: 3,
				command: 'sources',
				status: 'ship',
				overall_score: 80,
				result_data: { rewritten_sources: [ 'Source one.' ] },
				reviewed_at: '2026-12-10 10:00:00',
				reviewed_at_display: '2026-12-10 10:00',
			},
		],
	} );
	const panel = document.getElementById( 'pqm-detail-9' );
	expect( panel.querySelector( '.pqm-locked' ) ).not.toBeNull();
	expect( buttonTexts( panel ).join( '|' ) ).toContain( 'Insert into Post' );
} );

test( 'Details: a held command is not the plan-locked one, and a post the viewer cannot edit gets neither (bug 177)', async () => {
	mockOpenTab = 'sources';
	await open( `${ PAGE }&postquality_post=9`, {
		items: [ item( 9, 'Linked post', { edit_link: null } ) ],
		viewer: { ...VIEWER, held_commands: [ 'sources' ] },
		reviews: [],
	} );
	const panel = document.getElementById( 'pqm-detail-9' );
	expect( panel.querySelector( '.pqm-locked' ) ).toBeNull();
	expect( panel.querySelector( '.pqm-detail-note' ).textContent ).toBe(
		'Not run yet.'
	);
} );

test.each( [
	[ 'a post the viewer can read: its outcome toast', true ],
	[ 'a post the viewer cannot read: no GET /reviews, no toast', false ],
] )(
	"another user's run settles on a listed post — %s",
	async ( _label, canRead ) => {
		// Only the polling interval is faked; requests and toasts keep real timers.
		jest.useFakeTimers( {
			doNotFake: [
				'Date',
				'hrtime',
				'nextTick',
				'performance',
				'queueMicrotask',
				'requestAnimationFrame',
				'cancelAnimationFrame',
				'requestIdleCallback',
				'cancelIdleCallback',
				'setImmediate',
				'clearImmediate',
				'setTimeout',
				'clearTimeout',
			],
		} );
		let flying = [ 'review' ];
		await open( PAGE, {
			items: () => [
				item( 9, 'Other author post', {
					edit_link: null,
					can_read: canRead,
					in_flight: flying,
				} ),
			],
		} );
		flying = [];
		await act( async () => {
			jest.advanceTimersByTime( POLL_INTERVAL );
		} );
		await settle();

		expect( listCalls() ).toHaveLength( 2 );
		expect(
			apiFetch.mock.calls.some( ( [ { path } ] ) =>
				path.includes( '/reviews/' )
			)
		).toBe( canRead );
		expect( document.querySelector( '.mock-toasts' ).textContent ).toMatch(
			canRead ? /done — next: [^.]*\. Score 64\./ : /^$/
		);
	}
);

/* ─── Bug 142: the wait follows the server, every outcome shows once ─── */

// Only the polling interval is faked; requests and toasts keep real timers.
const fakeIntervalOnly = () =>
	jest.useFakeTimers( {
		doNotFake: [
			'Date',
			'hrtime',
			'nextTick',
			'performance',
			'queueMicrotask',
			'requestAnimationFrame',
			'cancelAnimationFrame',
			'requestIdleCallback',
			'cancelIdleCallback',
			'setImmediate',
			'clearImmediate',
			'setTimeout',
			'clearTimeout',
		],
	} );
const toasts = () => document.querySelector( '.mock-toasts' ).textContent;
const detailsToggle = () => document.querySelector( '.pqm-details-toggle' );

test( 'a result stored before the first refetch: one outcome toast, though no list ever showed the run in flight', async () => {
	fakeIntervalOnly();
	await open( `${ PAGE }&postquality_post=3`, {
		items: [ item( 3, 'First post' ) ],
	} );
	const base = apiFetch.getMockImplementation();
	apiFetch.mockImplementation( ( args ) =>
		args.path.endsWith( '/trigger-review' )
			? Promise.resolve( { success: true } )
			: base( args )
	);
	expect( toasts() ).toBe( '' );

	const rerun = [ ...document.querySelectorAll( 'button' ) ].find( ( b ) =>
		/^Re-run review$/i.test( b.textContent )
	);
	await act( async () => {
		rerun.click();
	} );
	await settle();
	await act( async () => {
		jest.advanceTimersByTime( POLL_INTERVAL );
	} );
	await settle();

	expect( toasts().match( /done — next: [^.]*\. Score 64\./g ) ).toHaveLength(
		1
	);

	// Later refreshes show it no more.
	await act( async () => {
		jest.advanceTimersByTime( 3 * POLL_INTERVAL );
	} );
	await settle();
	expect( toasts().match( /done — next: [^.]*\. Score 64\./g ) ).toHaveLength(
		1
	);
} );

test( 'reload after an outcome: nothing in flight on mount, no toast', async () => {
	await open( PAGE, { items: [ item( 3, 'First post' ) ] } );
	await settle();

	expect( toasts() ).toBe( '' );
} );

/**
 * Let `ms` pass for the page: the fake interval fires and `Date.now()` moves
 * too (the removed 3-minute give-up measured its time with it, so a test that
 * leaves the clock real proves nothing about it).
 *
 * @param {number} ms Milliseconds to pass.
 */
async function pass( ms ) {
	for ( let t = 0; t < ms; t += POLL_INTERVAL ) {
		clock.offset += POLL_INTERVAL;
		await act( async () => {
			jest.advanceTimersByTime( POLL_INTERVAL );
		} );
	}
}
const clock = { offset: 0 };
let realNow;

beforeEach( () => {
	clock.offset = 0;
	realNow = Date.now.bind( Date );
	jest.spyOn( Date, 'now' ).mockImplementation(
		() => realNow() + clock.offset
	);
} );
afterEach( () => {
	Date.now.mockRestore();
} );

test( 'page open past 3 minutes: in_flight still lists the run, so it reads Processing, Details stays off, no "still running"; then one outcome toast', async () => {
	fakeIntervalOnly();
	let flying = [ 'review' ];
	await open( PAGE, {
		items: () => [ item( 3, 'First post', { in_flight: flying } ) ],
	} );
	expect( detailsToggle().disabled ).toBe( true );

	await pass( 4 * 60 * 1000 );
	await settle();

	expect( detailsToggle().disabled ).toBe( true );
	expect( document.body.textContent ).toContain( 'Processing' );
	expect( toasts() ).not.toContain( 'still running' );
	expect( toasts() ).toBe( '' );

	// The server ends it: the list no longer has it in flight.
	flying = [];
	await pass( POLL_INTERVAL );
	await settle();

	expect( detailsToggle().disabled ).toBe( false );
	expect( toasts().match( /done — next: [^.]*\. Score 64\./g ) ).toHaveLength(
		1
	);
} );

test( 'expiry: the run leaves in_flight and GET /reviews returns it failed, so the failure shows once and not again', async () => {
	fakeIntervalOnly();
	window.postqualityCommandLabels = { review: 'Review' };
	const reason =
		'n8n did not call back within 15 minutes. Run the command again.';
	let flying = [ 'review' ];
	const reviews = [];
	await open( PAGE, {
		items: () => [ item( 3, 'First post', { in_flight: flying } ) ],
		reviews,
	} );

	await pass( 4 * 60 * 1000 );
	await settle();
	expect( toasts() ).toBe( '' );

	flying = [];
	reviews.push( {
		id: 5,
		command: 'review',
		status: 'error',
		overall_score: 0,
		result_data: { error: reason },
		reviewed_at: '2026-11-01 10:00:00',
		reviewed_at_display: '2026-11-01 10:00',
	} );
	await pass( POLL_INTERVAL );
	await settle();
	await pass( 3 * POLL_INTERVAL );
	await settle();
	delete window.postqualityCommandLabels;

	expect(
		toasts().split( `Review could not complete: ${ reason }` ).length - 1
	).toBe( 1 );
} );

/* ─── Bug 141: a failed run counts and says why ─────────────────────── */

const chip = ( label ) =>
	[ ...document.querySelectorAll( '.pqm-filter-chip' ) ].find( ( b ) =>
		b.textContent.startsWith( label )
	);

test( 'a failed post: the "Could not complete" chip shows its count, and the chips add up to All', async () => {
	const counts = { ...COUNTS, all: 3, needs_revision: 2, error: 1 };
	await open( PAGE, { counts } );

	const failed = chip( 'Could not complete' );
	expect( failed ).toBeDefined();
	expect( failed.querySelector( '.pqm-filter-chip-count' ).textContent ).toBe(
		'1'
	);
	const chips = [ ...document.querySelectorAll( '.pqm-filter-chip' ) ];
	const sum = chips
		.slice( 1 )
		.reduce(
			( total, b ) =>
				total +
				Number(
					b.querySelector( '.pqm-filter-chip-count' ).textContent
				),
			0
		);
	expect( sum ).toBe( 3 );

	await act( async () => {
		failed.click();
	} );
	await settle();

	expect( lastListArgs().status ).toBe( 'error' );
	expect( window.location.search ).toContain( 'status=error' );
} );

test( 'no failed post: no "Could not complete" chip', async () => {
	await open( PAGE );

	expect( chip( 'Could not complete' ) ).toBeUndefined();
	expect( chip( 'Not analyzed' ) ).toBeDefined();
} );

test( 'status=error in the address reaches GET /posts', async () => {
	await open( `${ PAGE }&status=error`, {
		counts: { ...COUNTS, all: 3, error: 1 },
	} );

	expect( lastListArgs().status ).toBe( 'error' );
} );

test( 'History: a failed Rewrite shows its reason under its badge', async () => {
	mockOpenTab = 'history';
	await open( `${ PAGE }&postquality_post=9`, {
		items: [ item( 9, 'Linked post' ) ],
		reviews: [
			{
				id: 2,
				command: 'rewrite',
				status: 'error',
				overall_score: 0,
				result_data: { error: 'invalid x-api-key' },
				reviewed_at: '2026-12-10 10:00:00',
				reviewed_at_display: '2026-12-10 10:00',
			},
			{
				id: 1,
				command: 'review',
				status: 'needs_revision',
				overall_score: 64,
				result_data: { top_edits: [] },
				reviewed_at: '2026-11-01 10:00:00',
				reviewed_at_display: '2026-11-01 10:00',
			},
		],
	} );

	const rows = document.querySelectorAll(
		'#pqm-detail-9 .pqm-run-history li'
	);
	expect( rows ).toHaveLength( 2 );
	expect( rows[ 0 ].textContent ).toContain( 'Could not complete' );
	expect(
		rows[ 0 ].querySelector( '.pqm-run-history-reason' ).textContent
	).toBe( 'invalid x-api-key' );
	expect( rows[ 1 ].querySelector( '.pqm-run-history-reason' ) ).toBeNull();
} );

test.each( [
	[
		'with a reason',
		{ status: 'error', result_data: { error: 'invalid x-api-key' } },
		'Review could not complete: invalid x-api-key',
	],
	[
		'without a reason',
		{ status: 'error', result_data: {} },
		'Review could not complete. Run it again.',
	],
	[
		"the template's empty fallback",
		{ status: '', result_data: {} },
		'Review could not complete. Run it again.',
	],
] )(
	'outcomeToast, failed run %s: the reason, no execution-log hint',
	( _label, row, content ) => {
		window.postqualityCommandLabels = { review: 'Review' }; // localized by PHP in wp-admin
		const toast = outcomeToast( 'review', { overall_score: 0, ...row } );
		delete window.postqualityCommandLabels;

		expect( toast ).toEqual( { status: 'warning', content } );
		expect( toast.content ).not.toContain( 'execution log' );
	}
);

// Story 173: a missing Yoast score says why.
const yoastCell = () => document.querySelector( '.pqm-cell-yoast' );
const badges = ( cell ) =>
	[ ...cell.querySelectorAll( '.pqm-score-badge' ) ].map( ( badge ) => ( {
		text:
			badge.querySelector( '[aria-hidden]' )?.textContent ??
			badge.textContent,
		title: badge.getAttribute( 'title' ),
		sr: badge.querySelector( '[aria-hidden] + span' )?.textContent ?? null,
		hidden: badge.querySelector( '[aria-hidden="true"]' ) !== null,
	} ) );

test.each( [
	[
		'both missing',
		{ seo: null, readability: null },
		[
			{
				text: '—',
				title: 'No Yoast scores',
				sr: 'No Yoast scores',
				hidden: true,
			},
		],
	],
	[
		'stored zeros',
		{ seo: 0, readability: 0 },
		[
			{
				text: '—',
				title: 'No Yoast scores',
				sr: 'No Yoast scores',
				hidden: true,
			},
		],
	],
	[
		'SEO missing',
		{ seo: null, readability: 45 },
		[
			{
				text: 'SEO —',
				title: 'No Yoast SEO score',
				sr: 'No Yoast SEO score',
				hidden: true,
			},
			{
				text: 'Readability 45',
				title: 'Yoast readability score',
				sr: null,
				hidden: false,
			},
		],
	],
	[
		'SEO zero',
		{ seo: 0, readability: 45 },
		[
			{
				text: 'SEO —',
				title: 'No Yoast SEO score',
				sr: 'No Yoast SEO score',
				hidden: true,
			},
			{
				text: 'Readability 45',
				title: 'Yoast readability score',
				sr: null,
				hidden: false,
			},
		],
	],
	[
		'readability missing',
		{ seo: 72, readability: null },
		[
			{
				text: 'SEO 72',
				title: 'Yoast SEO score',
				sr: null,
				hidden: false,
			},
			{
				text: 'Readability —',
				title: 'No Yoast readability score',
				sr: 'No Yoast readability score',
				hidden: true,
			},
		],
	],
	[
		'both present',
		{ seo: 72, readability: 45 },
		[
			{
				text: 'SEO 72',
				title: 'Yoast SEO score',
				sr: null,
				hidden: false,
			},
			{
				text: 'Readability 45',
				title: 'Yoast readability score',
				sr: null,
				hidden: false,
			},
		],
	],
] )( 'Yoast cell, %s', async ( _label, yoast, expected ) => {
	await open( PAGE, {
		yoastActive: true,
		items: [ item( 3, 'First post', { yoast } ) ],
	} );

	expect( badges( yoastCell() ) ).toEqual( expected );
} );

test( 'Yoast help: a button in the header, closed, opens both paragraphs', async () => {
	await open( PAGE, { yoastActive: true } );

	const buttons = document.querySelectorAll(
		'th.pqm-col-yoast button[label="About missing Yoast scores"]'
	);
	expect( buttons ).toHaveLength( 1 );
	expect(
		document
			.querySelector( 'th.pqm-col-yoast' )
			.getAttribute( 'aria-label' )
	).toBe( 'Yoast SEO' );
	expect( buttons[ 0 ].getAttribute( 'aria-expanded' ) ).toBe( 'false' );
	expect( document.querySelector( '.pqm-yoast-help-content' ) ).toBeNull();

	await act( async () => {
		buttons[ 0 ].click();
	} );

	expect( buttons[ 0 ].getAttribute( 'aria-expanded' ) ).toBe( 'true' );
	const content = document.querySelector( '.pqm-yoast-help-content' );
	expect( content.querySelectorAll( 'p' ) ).toHaveLength( 2 );
	expect( content.textContent ).toContain(
		'A dash means Yoast has stored no score'
	);
	expect( content.textContent ).toContain( 'no focus keyphrase' );
	expect( content.getAttribute( 'data-popover-focus' ) ).toBe( 'true' );
} );

test( 'Yoast quiet table: 20 dashes, nothing tabbable in the cells, one help button', async () => {
	const many = Array.from( { length: 20 }, ( _v, i ) =>
		item( i + 1, `Post ${ i + 1 }` )
	);
	await open( PAGE, { yoastActive: true, items: many } );

	const cells = [ ...document.querySelectorAll( '.pqm-cell-yoast' ) ];
	expect( cells ).toHaveLength( 20 );
	cells.forEach( ( cell ) => {
		expect( cell.textContent ).toContain( '—' );
		expect(
			cell.querySelectorAll( 'button, a, input, select, [tabindex]' )
		).toHaveLength( 0 );
	} );
	expect(
		document.querySelectorAll( 'th.pqm-col-yoast button' )
	).toHaveLength( 1 );
} );

test( 'Yoast inactive: no column, no help button', async () => {
	await open( PAGE );

	expect( document.querySelector( '.pqm-col-yoast' ) ).toBeNull();
	expect( document.querySelector( '.pqm-yoast-help' ) ).toBeNull();
} );

const headerOf = ( label ) =>
	[ ...document.querySelectorAll( 'th' ) ].find(
		( th ) => th.textContent === label
	);

test( 'Updated (story 176): the date shows, a post with no date shows a dash read as "No date"', async () => {
	await open( PAGE, {
		items: [
			item( 3, 'Edited', { modified_display: '2026-09-30' } ),
			item( 9, 'Undated', { modified_display: '' } ),
		],
	} );

	const cells = [ ...document.querySelectorAll( '.pqm-cell-updated' ) ];
	expect( cells ).toHaveLength( 2 );
	expect( cells[ 0 ].textContent ).toBe( '2026-09-30' );
	expect(
		cells[ 1 ].querySelector( '[aria-hidden="true"]' ).textContent
	).toBe( '—' );
	expect( cells[ 1 ].textContent ).toBe( '—No date' );
} );

test( 'Updated: the header sorts ascending first, from page 2 back to page 1, then flips; aria-sort follows', async () => {
	await open( `${ PAGE }&orderby=score&order=desc&paged=2` );
	const click = async () => {
		await act( async () => {
			headerOf( 'Updated' ).querySelector( 'button' ).click();
		} );
		await settle();
	};

	expect( lastListArgs().page ).toBe( '2' );
	expect( headerOf( 'Updated' ).getAttribute( 'aria-sort' ) ).toBe( 'none' );
	await click();
	expect( lastListArgs() ).toMatchObject( {
		orderby: 'modified',
		order: 'asc',
		page: '1',
	} );
	expect( headerOf( 'Updated' ).getAttribute( 'aria-sort' ) ).toBe(
		'ascending'
	);
	await click();
	// desc is the default direction, so the request drops it.
	expect( lastListArgs() ).toMatchObject( { orderby: 'modified' } );
	expect( lastListArgs() ).not.toHaveProperty( 'order' );
	expect( headerOf( 'Updated' ).getAttribute( 'aria-sort' ) ).toBe(
		'descending'
	);
} );

test( 'Updated: a shared link ?orderby=modified&order=asc&status=needs_revision asks for that list after mount', async () => {
	await open( `${ PAGE }&orderby=modified&order=asc&status=needs_revision` );

	expect( lastListArgs() ).toMatchObject( {
		orderby: 'modified',
		order: 'asc',
		status: 'needs_revision',
	} );
	expect( headerOf( 'Updated' ).getAttribute( 'aria-sort' ) ).toBe(
		'ascending'
	);
} );

test( 'an unknown ?orderby=bogus falls back to the default sort and sends no orderby', async () => {
	await open( `${ PAGE }&orderby=bogus` );

	expect( lastListArgs() ).not.toHaveProperty( 'orderby' );
} );

test( 'author line (story 176): the name sits under the title, outside the link; no line when the author is gone', async () => {
	await open( PAGE, {
		items: [
			item( 3, 'With author', { author: 'Jane Doe' } ),
			item( 9, 'Author gone', { author: '' } ),
		],
	} );

	const cells = [ ...document.querySelectorAll( '.pqm-cell-title' ) ];
	const line = cells[ 0 ].querySelector( '.pqm-cell-author' );
	expect( line.textContent ).toBe( 'Jane Doe' );
	expect( cells[ 0 ].querySelector( 'a' ).contains( line ) ).toBe( false );
	expect( cells[ 1 ].querySelector( '.pqm-cell-author' ) ).toBeNull();
	expect( titles() ).toEqual( [ 'With author', 'Author gone' ] );
} );

test( 'a viewer of their own posts only (PQM-69): no author name, no author button, no author filter chip, even from a stale address', async () => {
	await open( `${ PAGE }&author=7`, {
		viewer: { ...VIEWER, can_see_others: false },
		items: [ item( 3, 'My post', { author: 'Jane Doe', author_id: 7 } ) ],
	} );

	expect( titles() ).toEqual( [ 'My post' ] );
	expect( document.querySelector( '.pqm-cell-author' ) ).toBeNull();
	expect( document.querySelector( '.pqm-author-filter' ) ).toBeNull();
	expect( document.querySelector( '.pqm-filter-author' ) ).toBeNull();
	expect( document.body.textContent ).not.toContain( 'Jane Doe' );
} );

test( "a viewer of every author's posts keeps the author line and button (PQM-69)", async () => {
	await open( PAGE, {
		viewer: { ...VIEWER, can_see_others: true },
		items: [ item( 3, 'By Jane', { author: 'Jane Doe', author_id: 7 } ) ],
	} );

	expect( document.querySelector( '.pqm-cell-author' ).textContent ).toBe(
		'Jane Doe'
	);
	expect( document.querySelector( '.pqm-author-filter' ) ).not.toBeNull();
} );

test( 'author filter (PQM-47): the name is a button, it sends author, writes the address, labels the filter and clears', async () => {
	await open( PAGE, {
		items: [
			item( 3, 'By Jane', { author: 'Jane Doe', author_id: 7 } ),
			item( 9, 'By John', { author: 'John Roe', author_id: 8 } ),
		],
	} );
	expect( lastListArgs() ).not.toHaveProperty( 'author' );

	const button = document.querySelector( '.pqm-author-filter' );
	expect( button.getAttribute( 'aria-label' ) ).toBe(
		'Show only posts by Jane Doe'
	);
	await act( async () => {
		button.click();
	} );
	await settle();

	expect( lastListArgs().author ).toBe( '7' );
	expect( lastListArgs().page ).toBe( '1' );
	expect( window.location.search ).toContain( 'author=7' );
	expect(
		document.querySelector( '.pqm-filter-author' ).textContent
	).toContain( 'Author: Jane Doe' );

	// "Clear filters" is offered when nothing matches and drops the author.
	await act( async () => {
		document.querySelector( '.pqm-filter-author-remove' ).click();
	} );
	await settle();
	expect( lastListArgs() ).not.toHaveProperty( 'author' );
	expect( window.location.search ).not.toContain( 'author' );
	expect( document.querySelector( '.pqm-filter-author' ) ).toBeNull();
} );

test( 'author and last_updated in the address are restored on reload, sent, and dropped by "Clear filters" (PQM-47)', async () => {
	await open( `${ PAGE }&author=7&last_updated=12m`, { items: [] } );

	expect( lastListArgs().author ).toBe( '7' );
	expect( lastListArgs().updated ).toBe( '12m' );
	// No row names author 7: the label says so without a name.
	expect(
		document.querySelector( '.pqm-filter-author' ).textContent
	).toContain( "Only one author's posts" );
	const empty = document.querySelector( '.pqm-empty-filtered' );
	expect( empty.textContent ).toContain( 'No posts match these filters.' );

	await act( async () => {
		empty.querySelector( 'button' ).click();
	} );
	await settle();
	expect( lastListArgs() ).not.toHaveProperty( 'author' );
	expect( lastListArgs() ).not.toHaveProperty( 'updated' );
	expect( window.location.search ).toBe( '?page=postquality-posts' );
} );

test( 'the Updated select sends updated, returns to page 1, drops the default from the address; a bad address value is ignored (PQM-47)', async () => {
	await open( `${ PAGE }&paged=2&last_updated=bogus&author=abc` );
	expect( lastListArgs() ).not.toHaveProperty( 'updated' );
	expect( lastListArgs() ).not.toHaveProperty( 'author' );

	const select = document.querySelector( '.pqm-filter-updated' );
	await act( async () => {
		const setter = Object.getOwnPropertyDescriptor(
			window.HTMLSelectElement.prototype,
			'value'
		).set;
		setter.call( select, '30d' );
		select.dispatchEvent( new window.Event( 'change', { bubbles: true } ) );
	} );
	await settle();
	expect( lastListArgs().updated ).toBe( '30d' );
	expect( lastListArgs().page ).toBe( '1' );
	// WordPress strips `updated` from admin addresses on load: the page's key is last_updated.
	expect( window.location.search ).toContain( 'last_updated=30d' );
	expect( window.location.search ).not.toMatch( /[?&]updated=/ );

	await act( async () => {
		const setter = Object.getOwnPropertyDescriptor(
			window.HTMLSelectElement.prototype,
			'value'
		).set;
		setter.call( select, '' );
		select.dispatchEvent( new window.Event( 'change', { bubbles: true } ) );
	} );
	await settle();
	expect( lastListArgs() ).not.toHaveProperty( 'updated' );
	expect( window.location.search ).not.toContain( 'updated' );
} );

test( 'the author label keeps the clicked name when the narrowed list is empty (PQM-47)', async () => {
	let listed = [ item( 3, 'By Jane', { author: 'Jane Doe', author_id: 7 } ) ];
	await open( PAGE, { items: () => listed } );

	listed = [];
	await act( async () => {
		document.querySelector( '.pqm-author-filter' ).click();
	} );
	await settle();

	expect( lastListArgs().author ).toBe( '7' );
	expect( document.querySelector( '.pqm-empty-filtered' ) ).not.toBeNull();
	expect(
		document.querySelector( '.pqm-filter-author' ).textContent
	).toContain( 'Author: Jane Doe' );
	expect(
		document
			.querySelector( '.pqm-filter-author-remove' )
			.getAttribute( 'aria-label' )
	).toBe( 'Remove the author filter' );
} );

test( 'the open detail row spans every column, the new one included (7 + the bulk checkbox)', async () => {
	await open( `${ PAGE }&postquality_post=9` );

	const cell = document.querySelector( '.pqm-expanded-row td' );
	const headers = document.querySelectorAll( 'thead th' ).length;
	expect( Number( cell.getAttribute( 'colspan' ) ) ).toBe( headers );
	expect( headers ).toBe( 8 );
} );

// Bug 184: a post with an empty title is named "(no title)" everywhere the table prints it.
const titleCell = () => document.querySelector( '.pqm-cell-title' );

test.each( [ [ '' ], [ '   ' ], [ null ] ] )(
	'an untitled post (%j) reads "(no title)": link, same editor address, named checkbox',
	async ( title ) => {
		await open( PAGE, { items: [ item( 3, title ) ] } );

		const link = titleCell().querySelector( 'a' );
		expect( link.textContent ).toBe( '(no title)' );
		expect( link.getAttribute( 'href' ) ).toBe(
			'/wp-admin/post.php?post=3&action=edit'
		);
		expect( selectBoxes() ).toEqual( [ 'Select: (no title)' ] );
	}
);

test( 'an untitled post the viewer cannot edit reads "(no title)" as plain text', async () => {
	await open( PAGE, {
		items: [ item( 9, '   ', { edit_link: null } ) ],
	} );

	expect( titleCell().querySelector( 'a' ) ).toBeNull();
	expect( titleCell().querySelector( 'strong' ).textContent ).toBe(
		'(no title)'
	);
} );

test( 'a titled post, and one titled "0", are shown as they are', async () => {
	await open( PAGE, {
		items: [ item( 3, 'My post' ), item( 4, '0' ) ],
	} );

	const links = [ ...document.querySelectorAll( '.pqm-cell-title a' ) ];
	expect( links.map( ( a ) => a.textContent ) ).toEqual( [ 'My post', '0' ] );
	expect( selectBoxes() ).toEqual( [ 'Select: My post', 'Select: 0' ] );
} );

test( 'a title with surrounding spaces is returned exactly as given', async () => {
	await open( PAGE, { items: [ item( 3, ' My post ' ) ] } );

	expect( titleCell().querySelector( 'a' ).textContent ).toBe( ' My post ' );
	expect( selectBoxes() ).toEqual( [ 'Select:  My post ' ] );
} );

test( 'the bulk report names an untitled post "(no title)", a titled one as before', async () => {
	await open( PAGE, {
		items: [ item( 3, '' ), item( 4, 'My post' ), item( 5, '   ' ) ],
	} );
	const base = apiFetch.getMockImplementation();
	apiFetch.mockImplementation( ( args ) =>
		args.path.endsWith( '/trigger-review' )
			? Promise.resolve( { success: true } )
			: base( args )
	);

	await act( async () => {
		document.querySelector( '.pqm-col-select input' ).click();
	} );
	await act( async () => {
		[ ...document.querySelectorAll( 'button' ) ]
			.find( ( b ) => /^Review selected/.test( b.textContent ) )
			.click();
	} );
	// PQM-67: the starts are 10 s apart; the clock is faked from here on, polling keeps its own.
	jest.useFakeTimers( { doNotFake: [ 'setInterval', 'clearInterval' ] } );
	await act( async () => {
		document
			.querySelector( '.mock-modal .pqm-confirm-actions button + button' )
			.click();
	} );
	await act( async () => {
		await jest.advanceTimersByTimeAsync( 20000 );
	} );

	const lines = [
		...document.querySelectorAll( '.mock-notice-success li' ),
	].map( ( li ) => li.textContent );
	expect( lines ).toEqual( [
		'(no title): Review requested',
		'My post: Review requested',
		'(no title): Review requested',
	] );
} );

test( 'PQM-62: the Review tab says how the review moved since the previous done Review, skipping other rows', async () => {
	const row = ( id, extra ) => ( {
		id,
		command: 'review',
		status: 'needs_revision',
		overall_score: 64,
		result_data: {
			readability: { score: 62 },
			top_edits: [ 'An edit.' ],
		},
		reviewed_at: `2026-11-0${ id } 10:00:00`,
		reviewed_at_display: `2026-11-0${ id } 10:00`,
		...extra,
	} );
	await open( `${ PAGE }&postquality_post=9`, {
		items: [ item( 9, 'Linked post' ) ],
		reviews: [
			row( 4, {
				overall_score: 71,
				result_data: { readability: { score: 71 }, top_edits: [] },
			} ),
			row( 3, { command: 'takeaways' } ),
			row( 2, {
				status: 'failed',
				overall_score: 0,
				error_message: 'x',
			} ),
			row( 1 ),
		],
	} );

	const panel = document.getElementById( 'pqm-detail-9' );
	expect( panel.textContent ).toContain(
		'Since the review of 2026-11-01 10:00, the score moved from 64 to 71.'
	);
	expect( panel.textContent ).toContain( '(was 62)' );
	expect( panel.textContent ).toContain(
		'Two reviews of the same text can give slightly different scores.'
	);
} );

/**
 * Choose a value in a native select, as a user does.
 *
 * @param {HTMLSelectElement} select The select.
 * @param {number|string}     value  The option's value.
 */
async function choose( select, value ) {
	await act( async () => {
		const setter = Object.getOwnPropertyDescriptor(
			window.HTMLSelectElement.prototype,
			'value'
		).set;
		setter.call( select, String( value ) );
		select.dispatchEvent( new window.Event( 'change', { bubbles: true } ) );
	} );
	await settle();
}

const perPageSelect = () => document.querySelector( '.pqm-per-page' );
const SCOPE = 'postquality/post-reviews';

// PQM-56: the page size.
test( 'PQM-56: the default request sends per_page=20 and the select reads 20', async () => {
	await open( PAGE );

	expect( lastListArgs().per_page ).toBe( '20' );
	expect( perPageSelect().value ).toBe( '20' );
	expect( [ ...perPageSelect().options ].map( ( o ) => o.value ) ).toEqual( [
		'20',
		'50',
		'100',
	] );
	expect( perPageSelect().getAttribute( 'aria-label' ) ).toBe(
		'Posts per page'
	);
	expect( mockPrefWrites ).toEqual( [] );
} );

test( 'PQM-56: picking 100 sends per_page=100 on page 1, keeps filters and sort, writes the preference', async () => {
	await open(
		`${ PAGE }&status=needs_revision&orderby=score&order=asc&paged=3`
	);
	expect( lastListArgs().page ).toBe( '3' );

	await choose( perPageSelect(), 100 );

	expect( lastListArgs() ).toMatchObject( {
		per_page: '100',
		page: '1',
		status: 'needs_revision',
		orderby: 'score',
		order: 'asc',
	} );
	expect( mockPrefWrites ).toEqual( [ [ SCOPE, 'perPage', 100 ] ] );
	expect( perPageSelect().value ).toBe( '100' );
	// The address does not carry the size.
	expect( window.location.search ).not.toContain( 'per_page' );
} );

test( 'PQM-56: a stored 50 is used on load', async () => {
	await open( PAGE, { prefs: { [ SCOPE ]: { perPage: 50 } } } );

	expect( listCalls() ).toHaveLength( 1 );
	expect( lastListArgs().per_page ).toBe( '50' );
	expect( perPageSelect().value ).toBe( '50' );
} );

test.each( [ [ 7 ], [ 1000 ], [ '50' ], [ null ], [ { a: 1 } ], [ -20 ] ] )(
	'PQM-56: a stored bad value (%p) reads as 20',
	async ( bad ) => {
		await open( PAGE, { prefs: { [ SCOPE ]: { perPage: bad } } } );

		expect( lastListArgs().per_page ).toBe( '20' );
		expect( perPageSelect().value ).toBe( '20' );
	}
);

test( 'PQM-56: the item count and "page N of M" follow the size; select-all takes only the selectable rows of the page', async () => {
	const many = Array.from( { length: 100 }, ( _v, i ) =>
		item( i + 1, `Post ${ i + 1 }`, i === 0 ? { edit_link: null } : {} )
	);
	apiFetch.mockReset();
	await open( PAGE, { items: many, prefs: { [ SCOPE ]: { perPage: 100 } } } );

	expect( document.querySelectorAll( '.pqm-post-row' ) ).toHaveLength( 100 );
	expect( document.querySelector( '.displaying-num' ).textContent ).toBe(
		'100 items'
	);
	await act( async () => {
		document.querySelector( 'thead input[type="checkbox"]' ).click();
	} );
	expect( document.querySelector( '.pqm-bulk-bar button' ).textContent ).toBe(
		'Review selected (99)'
	);
} );

// PQM-48: the columns.
const toggleColumns = async () => {
	await act( async () => {
		document.querySelector( '.pqm-columns-menu button' ).click();
	} );
};
const columnBox = ( label ) =>
	[ ...document.querySelectorAll( '.pqm-columns-option' ) ]
		.find( ( l ) => l.textContent === label )
		?.querySelector( 'input' );
const headings = () =>
	[ ...document.querySelectorAll( 'thead th' ) ].map( ( th ) =>
		th.textContent.trim()
	);

test( "PQM-48: the default set is today's columns; Published is off", async () => {
	await open( PAGE );

	expect( headings() ).toEqual( [
		'',
		'Post',
		'Score',
		'Status',
		'Agents run',
		'Updated',
		'Last reviewed',
		'Actions',
	] );
	expect( mockPrefWrites ).toEqual( [] );
} );

test( 'PQM-48: switching off Agents run removes its header and every cell, and the colSpan follows', async () => {
	await open( `${ PAGE }&postquality_post=9` );
	await toggleColumns();
	await act( async () => {
		columnBox( 'Agents run' ).click();
	} );

	expect( headings() ).not.toContain( 'Agents run' );
	expect( document.querySelectorAll( '.pqm-cell-progress' ) ).toHaveLength(
		0
	);
	expect( mockPrefWrites.at( -1 ) ).toEqual( [
		SCOPE,
		'hiddenColumns',
		[ 'progress', 'published' ],
	] );
	const cell = document.querySelector( '.pqm-expanded-row td' );
	expect( Number( cell.getAttribute( 'colspan' ) ) ).toBe( 7 );
	expect( headings() ).toHaveLength( 7 );
} );

test( 'PQM-48: Published on shows the date and sorts with orderby=date', async () => {
	await open( PAGE, {
		items: [ item( 3, 'A', { published_display: '2026-01-02' } ) ],
	} );
	await toggleColumns();
	await act( async () => {
		columnBox( 'Published' ).click();
	} );

	expect( document.querySelector( '.pqm-cell-published' ).textContent ).toBe(
		'2026-01-02'
	);
	expect( mockPrefWrites.at( -1 )[ 2 ] ).toEqual( [] );
	await act( async () => {
		headerOf( 'Published' ).querySelector( 'button' ).click();
	} );
	await settle();
	expect( lastListArgs() ).toMatchObject( { orderby: 'date', order: 'asc' } );
	expect( headerOf( 'Published' ).getAttribute( 'aria-sort' ) ).toBe(
		'ascending'
	);
	expect( window.location.search ).toContain( 'orderby=date' );
} );

test( 'PQM-48: orderby=date in the address sorts even while Published is off', async () => {
	await open( `${ PAGE }&orderby=date&order=asc` );

	expect( lastListArgs() ).toMatchObject( { orderby: 'date', order: 'asc' } );
	expect( headerOf( 'Published' ) ).toBeUndefined();
} );

test( 'PQM-48: the menu lists Yoast SEO only with yoast_active; Post and Actions are never listed', async () => {
	await open( PAGE );
	await toggleColumns();
	const labels = () =>
		[ ...document.querySelectorAll( '.pqm-columns-option' ) ].map(
			( l ) => l.textContent
		);
	expect( labels() ).toEqual( [
		'Score',
		'Status',
		'Agents run',
		'Updated',
		'Published',
		'Last reviewed',
	] );
	act( () => root.unmount() );

	await open( PAGE, { yoastActive: true } );
	await toggleColumns();
	expect( labels() ).toContain( 'Yoast SEO' );
	expect( labels() ).not.toContain( 'Post' );
	expect( labels() ).not.toContain( 'Actions' );
	expect(
		document.querySelector( '.pqm-columns-menu button' ).textContent
	).toBe( 'Columns' );
} );

test( 'PQM-48: Yoast SEO off removes its column and the help button', async () => {
	await open( PAGE, { yoastActive: true } );
	expect( document.querySelector( '.pqm-col-yoast' ) ).not.toBeNull();
	await toggleColumns();
	await act( async () => {
		columnBox( 'Yoast SEO' ).click();
	} );

	expect( document.querySelector( '.pqm-col-yoast' ) ).toBeNull();
	expect( document.querySelector( '.pqm-cell-yoast' ) ).toBeNull();
	expect( document.querySelector( '.pqm-yoast-help' ) ).toBeNull();
} );

test( 'PQM-48: a stored choice is used on load; unknown keys are ignored; the checkboxes follow it', async () => {
	await open( PAGE, {
		prefs: {
			[ SCOPE ]: { hiddenColumns: [ 'score', 'bogus', 'reviewed' ] },
		},
	} );

	expect( headings() ).toEqual( [
		'',
		'Post',
		'Status',
		'Agents run',
		'Updated',
		'Published', // a stored list that does not name it switches it on
		'Actions',
	] );
	await toggleColumns();
	expect( columnBox( 'Score' ).checked ).toBe( false );
	expect( columnBox( 'Status' ).checked ).toBe( true );
	expect( columnBox( 'Published' ).checked ).toBe( true );
} );

test( 'PQM-48: a stored value that is not a list reads as the default set', async () => {
	await open( PAGE, { prefs: { [ SCOPE ]: { hiddenColumns: 'score' } } } );

	expect( headings() ).toContain( 'Score' );
	expect( headings() ).not.toContain( 'Published' );
} );

test( 'PQM-48: Reset columns restores the default set', async () => {
	await open( PAGE, {
		prefs: { [ SCOPE ]: { hiddenColumns: [ 'score', 'status' ] } },
	} );
	expect( headings() ).not.toContain( 'Score' );
	await toggleColumns();
	await act( async () => {
		[ ...document.querySelectorAll( '.pqm-columns-fieldset button' ) ]
			.find( ( b ) => b.textContent === 'Reset columns' )
			.click();
	} );

	expect( headings() ).toContain( 'Score' );
	expect( headings() ).toContain( 'Status' );
	expect( headings() ).not.toContain( 'Published' );
	expect( mockPrefWrites.at( -1 ) ).toEqual( [
		SCOPE,
		'hiddenColumns',
		[ 'published' ],
	] );
} );

test( 'PQM-48: the empty state spans exactly the visible columns, with Published on and Yoast active', async () => {
	await open( PAGE, {
		items: [],
		yoastActive: true,
		prefs: { [ SCOPE ]: { hiddenColumns: [ 'status' ] } },
	} );

	// select + Post + Score + Yoast + Agents + Updated + Last reviewed + Published + Actions - Status
	const cell = document.querySelector( 'tbody td' );
	expect( Number( cell.getAttribute( 'colspan' ) ) ).toBe( 9 );
	expect( headings() ).toHaveLength( 9 );
} );

test( 'PQM-48: sorting by a column that is switched off keeps working', async () => {
	await open( `${ PAGE }&orderby=score&order=asc`, {
		prefs: { [ SCOPE ]: { hiddenColumns: [ 'score' ] } },
	} );

	expect( lastListArgs() ).toMatchObject( {
		orderby: 'score',
		order: 'asc',
	} );
	expect( headerOf( 'Score' ) ).toBeUndefined();
} );

// PQM-48, review: Published leaves first, but only when the columns the user keeps leave it no room.
test.each( [
	// Every column on, Yoast active: 116.5em, rounded up.
	[ [ 'score', 'yoast', 'status', 'progress', 'updated', 'reviewed' ], 117 ],
	// Yoast absent gives its room back; Agents run still leaves at 104.5em, so Published leaves first.
	[ [ 'score', 'status', 'progress', 'updated', 'reviewed' ], 109 ],
	// Agents run off: 99.5em of columns; Updated (87.5em with Yoast) leaves after Published.
	[ [ 'score', 'yoast', 'status', 'updated', 'reviewed' ], 101 ],
	// Agents run off, no Yoast: 89em, about a 1440px screen's room.
	[ [ 'score', 'status', 'updated', 'reviewed' ], 89 ],
	// Agents run and Updated off, no Yoast: 77.25em of columns.
	[ [ 'score', 'status', 'reviewed' ], 81 ],
	// Only Score and Status kept: 63.25em; Last reviewed's 65em is gone too.
	[ [ 'score', 'status' ], 65 ],
	// Only Score: 51.25em, the narrowest limit.
	[ [ 'score' ], 53 ],
	// Nothing else kept: the table's own 51em minimum covers it.
	[ [], null ],
] )( 'PQM-48: with %p kept, Published leaves under %p em', ( kept, limit ) => {
	expect( publishedLimit( new Set( [ ...kept, 'published' ] ) ) ).toBe(
		limit
	);
} );

test( 'PQM-48: the table names the width under which Published leaves, only while Published is on', async () => {
	await open( PAGE );
	const table = () => document.querySelector( '.pqm-posts-table' );
	expect( table().className ).not.toMatch( /pqm-published-/ );

	await toggleColumns();
	await act( async () => {
		columnBox( 'Published' ).click();
	} );
	// No Yoast here: every other column on.
	expect( table().classList.contains( 'pqm-published-109' ) ).toBe( true );

	await act( async () => {
		columnBox( 'Agents run' ).click();
	} );
	expect( table().classList.contains( 'pqm-published-89' ) ).toBe( true );
} );
