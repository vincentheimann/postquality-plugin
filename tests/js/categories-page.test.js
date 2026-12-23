/**
 * PQM-40: the Categories page, run in jsdom (src/categories/categories-page.js).
 * The list's rows (title linked to the edit screen, the proposed category,
 * the names found and where, the reason), the category filter, the pass run in
 * batches with its progress, the posts not read and "Run again for the posts
 * not read", and the controls shown only to someone who may run the pass.
 * The page has no author column, count or score. The WordPress externals are
 * mocked: api-fetch is a jest.fn that plays the two routes.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

import CategoriesPage, {
	PASS_PATH,
	PROPOSALS_PATH,
	whereText,
} from '../../src/categories/categories-page';

jest.mock( '@wordpress/api-fetch', () => jest.fn(), { virtual: true } );
jest.mock(
	'@wordpress/url',
	() => ( {
		addQueryArgs: ( url, args ) =>
			`${ url }?${ new URLSearchParams( args ).toString() }`,
	} ),
	{ virtual: true }
);
jest.mock(
	'@wordpress/components',
	() => ( {
		Button: ( { children, variant, ...props } ) => (
			<button { ...props }>{ children }</button>
		),
		Notice: ( { status, children } ) => (
			<div className={ 'mock-notice-' + status }>{ children }</div>
		),
		SelectControl: ( { label, value, options, onChange } ) => (
			<select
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
		Spinner: () => null,
	} ),
	{ virtual: true }
);

global.IS_REACT_ACT_ENVIRONMENT = true;

const ITEM = {
	row_id: 5,
	post_id: 11,
	title: 'Shipping with WordPress',
	edit_link: '/wp-admin/post.php?post=11&action=edit',
	term_id: 10,
	term_name: 'WordPress',
	names: [ { name: 'WordPress', where: { title: 1, text: 2 } } ],
	reason: '"WordPress" found in the title and 2 times in the text',
};

let container;
let root;
let calls;

/**
 * Plays the two routes: `list` answers the GET, `pass` is a function of the POST body.
 * @param {Object}                   routes
 * @param {Object}                   routes.list The GET answer, or a function of the path.
 * @param {(body: Object) => Object} routes.pass The POST answer, a function of the body.
 */
function play( { list, pass } ) {
	apiFetch.mockImplementation( ( { path, method, data } ) => {
		calls.push( { path, method, data } );
		if ( path.startsWith( PROPOSALS_PATH ) ) {
			return Promise.resolve(
				typeof list === 'function' ? list( path ) : list
			);
		}
		return Promise.resolve( pass( data ) );
	} );
}

const flush = () => act( async () => {} );
const text = () => container.textContent;
const button = ( label ) =>
	[ ...container.querySelectorAll( 'button' ) ].find( ( b ) =>
		b.textContent.includes( label )
	);

async function mount() {
	await act( async () => {
		root.render( <CategoriesPage /> );
	} );
	await flush();
}

beforeEach( () => {
	apiFetch.mockReset();
	calls = [];
	container = document.createElement( 'div' );
	document.body.appendChild( container );
	root = createRoot( container );
} );

afterEach( () => {
	act( () => root.unmount() );
	container.remove();
} );

describe( 'the list', () => {
	const LIST = {
		items: [ ITEM ],
		next: 0,
		categories: [
			{ term_id: 10, name: 'WordPress' },
			{ term_id: 11, name: 'Plugins' },
		],
		can_run: true,
	};

	it( 'shows the post linked to its edit screen, the category, the names with where, and the reason', async () => {
		play( { list: LIST } );
		await mount();

		const link = container.querySelector( 'tbody a' );
		expect( link.textContent ).toBe( 'Shipping with WordPress' );
		expect( link.getAttribute( 'href' ) ).toBe( ITEM.edit_link );
		const cells = [ ...container.querySelectorAll( 'tbody td' ) ];
		expect( cells[ 1 ].textContent ).toBe( 'WordPress' );
		expect( cells[ 2 ].textContent ).toContain( 'WordPress' );
		expect( cells[ 2 ].textContent ).toContain(
			'the title and 2 times in the text'
		);
		expect( cells[ 3 ].textContent ).toBe( ITEM.reason );
	} );

	it( 'has no author column, count or score', async () => {
		play( { list: LIST } );
		await mount();
		const heads = [ ...container.querySelectorAll( 'th' ) ].map(
			( th ) => th.textContent
		);
		expect( heads ).toEqual( [
			'Post',
			'Proposed category',
			'Names found',
			'Reason',
		] );
		expect( text() ).not.toMatch( /score|author|rank/i );
	} );

	it( 'asks again with term_id when the category filter changes', async () => {
		play( { list: LIST } );
		await mount();
		const select = container.querySelector( 'select' );
		await act( async () => {
			select.value = '11';
			select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} );
		await flush();
		expect( calls[ calls.length - 1 ].path ).toContain( 'term_id=11' );
		expect( calls[ 0 ].path ).not.toContain( 'term_id' );
	} );

	it( 'says what to do first when no category has names', async () => {
		play( {
			list: { items: [], next: 0, categories: [], can_run: true },
		} );
		await mount();
		expect( text() ).toContain( 'No category has names yet' );
		expect( container.querySelector( 'table' ) ).toBeNull();
	} );

	it( 'asks to run the pass when names exist and nothing is proposed', async () => {
		play( {
			list: {
				items: [],
				next: 0,
				categories: LIST.categories,
				can_run: true,
			},
		} );
		await mount();
		expect( text() ).toContain( 'No proposals yet' );
	} );

	it( 'adds the next page after "Show more", from the cursor', async () => {
		play( {
			list: ( path ) =>
				path.includes( 'before_id=9' )
					? {
							...LIST,
							items: [ { ...ITEM, row_id: 4, title: 'Older' } ],
							next: 0,
						}
					: { ...LIST, next: 9 },
		} );
		await mount();
		await act( async () => {
			button( 'Show more' ).click();
		} );
		await flush();
		expect( container.querySelectorAll( 'tbody tr' ).length ).toBe( 2 );
		expect( button( 'Show more' ) ).toBeUndefined();
	} );

	it( 'offers no run button to someone who may not run the pass', async () => {
		play( { list: { ...LIST, can_run: false } } );
		await mount();
		expect( button( 'Run the Categories pass' ) ).toBeUndefined();
		expect( container.querySelector( 'tbody a' ) ).not.toBeNull();
	} );

	it( 'shows a plain error when the list cannot be loaded', async () => {
		apiFetch.mockRejectedValue( new Error( 'down' ) );
		await mount();
		expect(
			container.querySelector( '.mock-notice-error' )
		).not.toBeNull();
	} );
} );

describe( 'running the pass', () => {
	const LIST = {
		items: [],
		next: 0,
		categories: [ { term_id: 10, name: 'WordPress' } ],
		can_run: true,
	};

	it( 'sends one request per batch, carries started_at, next_after_id and the totals, and reloads the list', async () => {
		const batches = [
			{
				started_at: '2026-12-23 10:00:00',
				next_after_id: 25,
				done: false,
				read: 25,
				with_proposals: 10,
				not_read: [],
			},
			{
				started_at: '2026-12-23 10:00:00',
				next_after_id: 40,
				done: true,
				read: 15,
				with_proposals: 3,
				not_read: [],
				marker: true,
			},
		];
		let n = 0;
		play( { list: LIST, pass: () => batches[ n++ ] } );
		await mount();
		await act( async () => {
			button( 'Run the Categories pass' ).click();
		} );
		await flush();

		const posts = calls.filter( ( c ) => c.path === PASS_PATH );
		expect( posts ).toHaveLength( 2 );
		expect( posts[ 0 ].method ).toBe( 'POST' );
		expect( posts[ 0 ].data ).toEqual( {
			totals: { read: 0, not_read: 0, with_proposals: 0 },
			after_id: 0,
		} );
		expect( posts[ 1 ].data ).toEqual( {
			totals: { read: 25, not_read: 0, with_proposals: 10 },
			started_at: '2026-12-23 10:00:00',
			after_id: 25,
		} );
		expect( text() ).toContain(
			'The pass is complete. No post was changed.'
		);
		// The list was fetched again after the pass.
		expect(
			calls.filter( ( c ) => c.path.startsWith( PROPOSALS_PATH ) )
		).toHaveLength( 2 );
	} );

	it( 'lists a post not read with its reason and re-runs only those posts', async () => {
		const answers = [
			{
				started_at: '2026-12-23 10:00:00',
				next_after_id: 9,
				done: true,
				read: 2,
				with_proposals: 1,
				not_read: [
					{
						post_id: 7,
						title: 'Broken post',
						reason: 'The text has characters that cannot be read.',
					},
				],
				marker: false,
			},
			{
				started_at: '2026-12-23 10:00:00',
				next_after_id: 7,
				done: true,
				read: 1,
				with_proposals: 0,
				not_read: [],
				marker: true,
			},
		];
		let n = 0;
		play( { list: LIST, pass: () => answers[ n++ ] } );
		await mount();
		await act( async () => {
			button( 'Run the Categories pass' ).click();
		} );
		await flush();

		expect( text() ).toContain( 'Broken post' );
		expect( text() ).toContain( 'cannot be read' );
		expect(
			container.querySelector( '.mock-notice-warning' )
		).not.toBeNull();

		await act( async () => {
			button( 'Run again for the posts not read' ).click();
		} );
		await flush();

		const retry = calls.filter( ( c ) => c.path === PASS_PATH )[ 1 ];
		expect( retry.data.only ).toEqual( [ 7 ] );
		expect( retry.data.after_id ).toBeUndefined();
		expect( retry.data.started_at ).toBe( '2026-12-23 10:00:00' );
		expect( retry.data.totals.not_read ).toBe( 0 );
		expect( text() ).not.toContain( 'Broken post' );
		expect( text() ).toContain( 'The pass is complete' );
	} );

	it( 'sends the posts not read a batch at a time, from the rest of each answer, until done', async () => {
		const broken = [ 3, 5, 8 ].map( ( id ) => ( {
			post_id: id,
			title: `Broken ${ id }`,
			reason: 'The text has characters that cannot be read.',
		} ) );
		const answers = [
			{
				started_at: '2026-12-23 10:00:00',
				next_after_id: 9,
				done: true,
				read: 6,
				with_proposals: 2,
				not_read: broken,
				rest: [],
				marker: false,
			},
			{
				started_at: '2026-12-23 10:00:00',
				next_after_id: 5,
				done: false,
				read: 1,
				with_proposals: 0,
				not_read: [ broken[ 1 ] ],
				rest: [ 8 ],
				marker: false,
			},
			{
				started_at: '2026-12-23 10:00:00',
				next_after_id: 8,
				done: true,
				read: 1,
				with_proposals: 1,
				not_read: [],
				rest: [],
				marker: false,
			},
		];
		let n = 0;
		play( { list: LIST, pass: () => answers[ n++ ] } );
		await mount();
		await act( async () => {
			button( 'Run the Categories pass' ).click();
		} );
		await flush();
		await act( async () => {
			button( 'Run again for the posts not read' ).click();
		} );
		await flush();

		const retries = calls
			.filter( ( c ) => c.path === PASS_PATH )
			.slice( 1 );
		expect( retries.map( ( c ) => c.data.only ) ).toEqual( [
			[ 3, 5, 8 ],
			[ 8 ],
		] );
		// The failure of the first retry batch is counted, so the server writes no marker.
		expect( retries[ 1 ].data.totals.not_read ).toBe( 1 );
		expect( text() ).toContain( 'Broken 5' );
		expect( text() ).not.toContain( 'Broken 3' );
	} );

	it( 'offers no "Run again" after a pass that stopped half-way', async () => {
		let n = 0;
		apiFetch.mockImplementation( ( { path } ) => {
			if ( path.startsWith( PROPOSALS_PATH ) ) {
				return Promise.resolve( LIST );
			}
			n++;
			return n === 1
				? Promise.resolve( {
						started_at: '2026-12-23 10:00:00',
						next_after_id: 25,
						done: false,
						read: 24,
						with_proposals: 1,
						not_read: [
							{ post_id: 4, title: 'Broken post', reason: 'r' },
						],
					} )
				: Promise.reject( new Error( 'Gateway timeout' ) );
		} );
		await mount();
		await act( async () => {
			button( 'Run the Categories pass' ).click();
		} );
		await flush();
		expect( text() ).toContain( 'Broken post' );
		expect( button( 'Run again for the posts not read' ) ).toBeUndefined();
	} );

	it( 'says so when no category has names, without a second request', async () => {
		play( {
			list: LIST,
			pass: () => ( {
				no_names: true,
				done: true,
				started_at: '2026-12-23 10:00:00',
				read: 0,
				with_proposals: 0,
				not_read: [],
			} ),
		} );
		await mount();
		await act( async () => {
			button( 'Run the Categories pass' ).click();
		} );
		await flush();
		expect( calls.filter( ( c ) => c.path === PASS_PATH ) ).toHaveLength(
			1
		);
		expect( container.querySelector( '.mock-notice-info' ) ).not.toBeNull();
	} );

	it( 'stops where it stands when a batch fails and tells what that means', async () => {
		let n = 0;
		apiFetch.mockImplementation( ( { path } ) => {
			if ( path.startsWith( PROPOSALS_PATH ) ) {
				return Promise.resolve( LIST );
			}
			n++;
			return n === 1
				? Promise.resolve( {
						started_at: '2026-12-23 10:00:00',
						next_after_id: 25,
						done: false,
						read: 25,
						with_proposals: 1,
						not_read: [],
					} )
				: Promise.reject( new Error( 'Gateway timeout' ) );
		} );
		await mount();
		await act( async () => {
			button( 'Run the Categories pass' ).click();
		} );
		await flush();
		expect(
			container.querySelector( '.mock-notice-error' ).textContent
		).toBe( 'Gateway timeout' );
		expect( button( 'Run the Categories pass' ).disabled ).toBe( false );
	} );
} );

describe( 'whereText', () => {
	it( 'names the places in plain words', () => {
		expect( whereText( { title: 1 } ) ).toBe( 'the title' );
		expect( whereText( { title: 1, headings: 2, text: 1 } ) ).toBe(
			'the title, 2 headings and 1 time in the text'
		);
		expect( whereText( { text: 3 } ) ).toBe( '3 times in the text' );
	} );
} );
