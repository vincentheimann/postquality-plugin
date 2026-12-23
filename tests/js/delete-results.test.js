/**
 * PQM-52: "Delete results" in a post's detail panel, run in jsdom through
 * the whole Post Reviews table. No button on a post the viewer cannot edit
 * (no `edit_link`); Cancel sends nothing; Confirm sends
 * DELETE /reviews/{id}, then the row reads "Not analyzed" and the panel
 * shows no result without a reload; a refusal (409 while a command runs)
 * shows its message and leaves the list as it was. The WordPress-provided
 * externals are mocked as in post-reviews-table.test.js; the Modal mock
 * renders its title.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

import PostReviewsTable from '../../src/post-reviews-table';

jest.mock( '@wordpress/api-fetch', () => jest.fn(), { virtual: true } );
// The view choices (PQM-56 / PQM-48) read WordPress's preferences store: nothing stored here.
jest.mock(
	'@wordpress/data',
	() => ( {
		useSelect: ( map ) => map( () => ( { get: () => undefined } ) ),
		useDispatch: () => ( { set: () => {} } ),
	} ),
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
		// Its close control stands for Escape and the × (onRequestClose).
		Modal: ( { title, children, onRequestClose } ) => (
			<div className="mock-modal">
				<h1>{ title }</h1>
				<button className="mock-modal-close" onClick={ onRequestClose }>
					×
				</button>
				{ children }
			</div>
		),
		Notice: ( { status, children } ) => (
			<div className={ 'mock-notice-' + status }>{ children }</div>
		),
		SelectControl: () => null,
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
const mockOpenTab = null; // the TabPanel mock opens the first tab

const VIEWER = {
	can_trigger: true,
	quota: null,
	gated_commands: [],
	hidden_commands: [],
	connected: true,
	can_manage_settings: true,
};
const reviewed = ( id, values = {} ) => ( {
	post_id: id,
	title: 'Linked post',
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
const NEVER = {
	latest_score: null,
	latest_status: null,
	latest_reviewed: '',
	latest_reviewed_display: '',
	commands: [],
};
const ROW = [
	{
		id: 1,
		command: 'review',
		status: 'needs_revision',
		overall_score: 64,
		result_data: { top_edits: [ 'An edit.' ] },
		reviewed_at: '2026-11-01 10:00:00',
		reviewed_at_display: '2026-11-01 10:00',
	},
];

let root;
let deleted; // whether the server deleted the rows
let refuse; // an error DELETE answers, or null

async function settle() {
	for ( let i = 0; i < 3; i++ ) {
		await act( async () => {
			await new Promise( ( resolve ) => setTimeout( resolve, 0 ) );
		} );
	}
}

/**
 * Open Post Reviews on post 9, its panel open.
 *
 * @param {Object} values Fields of the listed item (e.g. no `edit_link`).
 */
async function open( values = {} ) {
	deleted = false;
	refuse = null;
	window.history.replaceState( null, '', `${ PAGE }&postquality_post=9` );
	document.body.innerHTML = '<div id="root"></div>';
	apiFetch.mockReset();
	apiFetch.mockImplementation( ( { path, method } ) => {
		if ( method === 'DELETE' ) {
			if ( refuse ) {
				return Promise.reject( refuse );
			}
			deleted = true;
			return Promise.resolve( { deleted: 1 } );
		}
		if ( path.startsWith( POSTS ) ) {
			const item = reviewed(
				9,
				deleted ? { ...NEVER, ...values } : values
			);
			return Promise.resolve( {
				items: [ item ],
				total: 1,
				pages: 1,
				counts: {
					all: 1,
					ship: 0,
					needs_revision: 1,
					major_revision: 0,
					error: 0,
					none: 0,
				},
				viewer: VIEWER,
				yoast_active: false,
			} );
		}
		return Promise.resolve( deleted ? [] : ROW );
	} );
	root = createRoot( document.getElementById( 'root' ) );
	await act( async () => {
		root.render( <PostReviewsTable /> );
	} );
	await settle();
}

const button = ( text ) =>
	[ ...document.querySelectorAll( 'button' ) ].find(
		( b ) => b.textContent === text
	);
const click = async ( node ) => {
	await act( async () => node.click() );
	await settle();
};
const deleteCalls = () =>
	apiFetch.mock.calls.filter( ( [ { method } ] ) => method === 'DELETE' );
const listCalls = () =>
	apiFetch.mock.calls.filter( ( [ { path } ] ) => path.startsWith( POSTS ) );

beforeAll( () => {
	global.IS_REACT_ACT_ENVIRONMENT = true;
} );

afterEach( () => {
	act( () => root.unmount() );
} );

test( 'a post the viewer cannot edit (no edit_link) shows no Delete results button', async () => {
	await open( { edit_link: '' } );

	expect( document.getElementById( 'pqm-detail-9' ) ).not.toBeNull();
	expect( button( 'Delete results' ) ).toBeUndefined();
} );

test( 'Delete results opens a confirmation that names the post and says it is for good, not undoable, post unchanged', async () => {
	await open();
	await click( button( 'Delete results' ) );

	const modal = document.querySelector( '.mock-modal' );
	expect( modal.textContent ).toContain( 'Delete results of this post?' );
	expect( modal.textContent ).toContain( 'Linked post' );
	expect( modal.textContent ).toContain( 'deleted for good' );
	expect( modal.textContent ).toContain( 'cannot be undone' );
	expect( modal.textContent ).toContain( 'The post itself is not changed' );
	expect( deleteCalls() ).toHaveLength( 0 );
} );

test( 'Cancel closes the confirmation and sends nothing', async () => {
	await open();
	await click( button( 'Delete results' ) );
	const before = apiFetch.mock.calls.length;
	await click( button( 'Cancel' ) );

	expect( document.querySelector( '.mock-modal' ) ).toBeNull();
	expect( deleteCalls() ).toHaveLength( 0 );
	expect( apiFetch.mock.calls.length ).toBe( before );
} );

test( 'Confirm sends DELETE for that post, then the row reads Not analyzed and the panel shows no result', async () => {
	await open();
	expect(
		document.querySelector( '.pqm-post-row' ).textContent
	).not.toContain( 'Not analyzed' );
	const listed = listCalls().length;

	await click( button( 'Delete results' ) );
	const confirm = [
		...document.querySelectorAll( '.mock-modal button' ),
	].find( ( b ) => b.textContent === 'Delete results' );
	await click( confirm );

	expect( deleteCalls() ).toHaveLength( 1 );
	expect( deleteCalls()[ 0 ][ 0 ] ).toEqual( {
		path: '/post-quality/v1/reviews/9',
		method: 'DELETE',
	} );
	expect( document.querySelector( '.mock-modal' ) ).toBeNull();
	expect( listCalls().length ).toBeGreaterThan( listed ); // the list was refetched
	expect( document.querySelector( '.pqm-post-row' ).textContent ).toContain(
		'Not analyzed'
	);
	const panel = document.getElementById( 'pqm-detail-9' );
	expect( panel.textContent ).toContain( 'Not run yet' );
	expect( panel.textContent ).not.toContain( 'An edit.' );
	expect( document.querySelector( '.mock-toasts' ).textContent ).toContain(
		'Results deleted'
	);
	// The button went away with the rows: focus is on the panel, not lost.
	expect( document.activeElement ).toBe(
		panel.querySelector( '.pqm-detail-panel' )
	);
} );

test( 'closing the confirmation (Escape or ×) sends nothing', async () => {
	await open();
	await click( button( 'Delete results' ) );
	const before = apiFetch.mock.calls.length;
	await click( document.querySelector( '.mock-modal-close' ) );

	expect( document.querySelector( '.mock-modal' ) ).toBeNull();
	expect( deleteCalls() ).toHaveLength( 0 );
	expect( apiFetch.mock.calls.length ).toBe( before );
} );

test( 'while a command of the post runs, Delete results is disabled', async () => {
	await open( { in_flight: [ 'review' ] } );

	expect( button( 'Delete results' ).disabled ).toBe( true );
	await click( button( 'Delete results' ) );
	expect( document.querySelector( '.mock-modal' ) ).toBeNull();
	expect( deleteCalls() ).toHaveLength( 0 );
} );

test( 'a refusal (409 while a command runs) shows its message and changes nothing', async () => {
	await open();
	await click( button( 'Delete results' ) );
	refuse = { message: 'A command is still running on this post.' };
	const confirm = [
		...document.querySelectorAll( '.mock-modal button' ),
	].find( ( b ) => b.textContent === 'Delete results' );
	await click( confirm );

	const modal = document.querySelector( '.mock-modal' );
	expect( modal.textContent ).toContain( 'still running' );
	expect( deleted ).toBe( false );
	expect(
		document.querySelector( '.pqm-post-row' ).textContent
	).not.toContain( 'Not analyzed' );
} );
