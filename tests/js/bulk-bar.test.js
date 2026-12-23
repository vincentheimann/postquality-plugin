/**
 * PQM-67: the Post Reviews bulk bar (src/post-reviews/bulk-bar.js) starts
 * the selected posts one every START_GAP_MS, the first at once, run in
 * jsdom with fake timers. A post not sent yet reads "Waiting to start"; a
 * refusal mid-batch does not stop it; a slow answer is not waited twice;
 * leaving the page while posts wait asks first; a post refused in one batch
 * can be started again in the next.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';

import BulkBar, { START_GAP_MS } from '../../src/post-reviews/bulk-bar';

// runs.js imports api-fetch; the bar's requests go through the startRun prop, so it is never called.
jest.mock( '@wordpress/api-fetch', () => jest.fn(), { virtual: true } );
jest.mock(
	'@wordpress/components',
	() => ( {
		Button: ( { children, variant, ...props } ) => (
			<button { ...props }>{ children }</button>
		),
		Modal: ( { children } ) => (
			<div className="mock-modal">{ children }</div>
		),
		Notice: ( { status, children } ) => (
			<div className={ 'mock-notice-' + status }>{ children }</div>
		),
	} ),
	{ virtual: true }
);

const VIEWER = { can_trigger: true, quota: null, connected: true };
const POSTS = [
	{ post_id: 1, title: 'One' },
	{ post_id: 2, title: 'Two' },
	{ post_id: 3, title: 'Three' },
];

let root;
let starts; // [ elapsed ms, post id ] of each startRun call
let t0;

beforeAll( () => {
	global.IS_REACT_ACT_ENVIRONMENT = true;
} );

beforeEach( () => {
	jest.useFakeTimers();
	t0 = Date.now();
	starts = [];
	document.body.innerHTML = '<div id="root"></div>';
	root = createRoot( document.getElementById( 'root' ) );
} );

afterEach( () => {
	act( () => root.unmount() );
	jest.useRealTimers();
} );

/**
 * Render the bar with `selection`, confirm the batch.
 *
 * @param {Array}                                                       selection Selected posts.
 * @param {(postId: number) => Promise<{ok: boolean, message: string}>} answer    The start's answer, by default an accepted one.
 * @return {Promise<Object>} The startRun mock.
 */
async function startBatch(
	selection,
	answer = () => Promise.resolve( { ok: true, message: '' } )
) {
	const startRun = jest.fn( ( postId ) => {
		starts.push( [ Date.now() - t0, postId ] );
		return answer( postId );
	} );
	await act( async () => {
		root.render(
			<BulkBar
				selection={ selection }
				viewer={ VIEWER }
				startRun={ startRun }
				onStart={ () => {} }
			/>
		);
	} );
	await act( async () => {
		buttons()
			.find( ( b ) => /^Review selected/.test( b.textContent ) )
			.click();
	} );
	await act( async () => {
		document
			.querySelector( '.mock-modal .pqm-confirm-actions button + button' )
			.click();
	} );
	return startRun;
}

const buttons = () => [ ...document.querySelectorAll( 'button' ) ];
const lines = () =>
	[ ...document.querySelectorAll( '[class^="mock-notice-"] li' ) ].map(
		( li ) => li.textContent
	);

/**
 * Advance the fake clock and let every promise settle.
 *
 * @param {number} ms Milliseconds.
 */
async function advance( ms ) {
	await act( async () => {
		await jest.advanceTimersByTimeAsync( ms );
	} );
}

test( 'the gap is 10 seconds', () => {
	expect( START_GAP_MS ).toBe( 10000 );
} );

test( 'three posts: the first at once, the others 10 s apart; the waiting ones say so', async () => {
	await startBatch( POSTS );
	await advance( 0 );

	expect( starts ).toEqual( [ [ 0, 1 ] ] );
	expect( lines() ).toEqual( [
		'One: Review requested',
		'Two: Waiting to start',
		'Three: Waiting to start',
	] );
	expect( document.querySelector( '.pqm-bulk-bar' ).textContent ).toMatch(
		/1 of 3 requested\. Keep this page open/
	);

	await advance( START_GAP_MS - 1 );
	expect( starts ).toHaveLength( 1 );
	await advance( 1 );
	expect( starts ).toEqual( [
		[ 0, 1 ],
		[ 10000, 2 ],
	] );
	expect( lines()[ 2 ] ).toBe( 'Three: Waiting to start' );

	await advance( START_GAP_MS );
	expect( starts.map( ( [ at ] ) => at ) ).toEqual( [ 0, 10000, 20000 ] );
	expect( lines() ).toEqual( [
		'One: Review requested',
		'Two: Review requested',
		'Three: Review requested',
	] );
	expect( starts ).toHaveLength( 3 );
} );

test( 'a refusal mid-batch is reported and the next post still starts', async () => {
	await startBatch( POSTS, ( id ) =>
		Promise.resolve(
			id === 2
				? { ok: false, message: 'Monthly limit reached.' }
				: { ok: true, message: '' }
		)
	);
	await advance( 2 * START_GAP_MS );

	expect( starts.map( ( [ , id ] ) => id ) ).toEqual( [ 1, 2, 3 ] );
	expect( lines() ).toEqual( [
		'One: Review requested',
		'Two: Monthly limit reached.',
		'Three: Review requested',
	] );
	expect( document.querySelector( '.mock-notice-warning' ) ).not.toBeNull();
} );

test( 'a slow answer is not waited twice: the gap counts from the previous start', async () => {
	await startBatch(
		POSTS.slice( 0, 2 ),
		( id ) =>
			new Promise( ( resolve ) =>
				setTimeout(
					() => resolve( { ok: true, message: '' } ),
					id === 1 ? 4000 : 0
				)
			)
	);
	await advance( 1000 );
	expect( lines() ).toEqual( [
		'One: Requesting…',
		'Two: Waiting to start',
	] );
	expect( document.querySelector( '.pqm-bulk-bar' ).textContent ).toMatch(
		/1 of 2 requested/
	);
	await advance( START_GAP_MS - 1000 );
	expect( starts.map( ( [ at ] ) => at ) ).toEqual( [ 0, 10000 ] );
} );

test( 'twenty posts (a full page): twenty requests, none within 10 s of another, each line answered', async () => {
	const twenty = Array.from( { length: 20 }, ( _, i ) => ( {
		post_id: i + 1,
		title: `Post ${ i + 1 }`,
	} ) );
	await startBatch( twenty, ( id ) =>
		Promise.resolve(
			id === 7
				? { ok: false, message: 'Monthly limit reached.' }
				: { ok: true, message: '' }
		)
	);
	await advance( 19 * START_GAP_MS );

	expect( starts.map( ( [ , id ] ) => id ) ).toEqual(
		twenty.map( ( p ) => p.post_id )
	);
	const times = starts.map( ( [ at ] ) => at );
	expect(
		Math.min( ...times.slice( 1 ).map( ( at, i ) => at - times[ i ] ) )
	).toBe( START_GAP_MS );
	expect( lines() ).toHaveLength( 20 );
	expect(
		lines().every(
			( line ) =>
				/: Review requested$/.test( line ) ||
				line === 'Post 7: Monthly limit reached.'
		)
	).toBe( true );
} );

test( 'an answer slower than the gap: the next post starts right after it', async () => {
	await startBatch(
		POSTS.slice( 0, 2 ),
		( id ) =>
			new Promise( ( resolve ) =>
				setTimeout(
					() => resolve( { ok: true, message: '' } ),
					id === 1 ? 12000 : 0
				)
			)
	);
	await advance( 12000 );
	expect( starts.map( ( [ at ] ) => at ) ).toEqual( [ 0, 12000 ] );
} );

test( 'leaving the page while posts wait asks first; once all started it does not', async () => {
	await startBatch( POSTS.slice( 0, 2 ) );
	await advance( 0 );

	const leave = () => {
		const event = new Event( 'beforeunload', { cancelable: true } );
		window.dispatchEvent( event );
		return event.defaultPrevented;
	};
	expect( leave() ).toBe( true );

	await advance( START_GAP_MS );
	expect( leave() ).toBe( false );
} );

test( 'a post refused in one batch can be started again in the next', async () => {
	let refuse = true;
	const startRun = await startBatch( POSTS.slice( 0, 1 ), () =>
		Promise.resolve(
			refuse
				? { ok: false, message: 'Could not connect to n8n.' }
				: { ok: true, message: '' }
		)
	);
	await advance( 0 );
	expect( lines() ).toEqual( [ 'One: Could not connect to n8n.' ] );

	refuse = false;
	await act( async () => {
		buttons()
			.find( ( b ) => /^Review selected/.test( b.textContent ) )
			.click();
	} );
	await act( async () => {
		document
			.querySelector( '.mock-modal .pqm-confirm-actions button + button' )
			.click();
	} );
	await advance( 0 );
	expect( startRun ).toHaveBeenCalledTimes( 2 );
	expect( lines() ).toEqual( [ 'One: Review requested' ] );
} );

// PQM-56: a page of 100 can be selected; the confirmation says how long the starts take.
test.each( [
	[ 20, '' ],
	[ 30, '' ],
	[ 100, 'Requesting all of them takes about 17 minutes.' ],
] )(
	'the confirmation for %d posts carries the time sentence %p (99 gaps of 10 s: about 17 minutes)',
	async ( total, sentence ) => {
		const posts = Array.from( { length: total }, ( _, i ) => ( {
			post_id: i + 1,
			title: `Post ${ i + 1 }`,
		} ) );
		await act( async () => {
			root.render(
				<BulkBar
					selection={ posts }
					viewer={ VIEWER }
					startRun={ jest.fn() }
					onStart={ () => {} }
				/>
			);
		} );
		await act( async () => {
			buttons()
				.find( ( b ) => /^Review selected/.test( b.textContent ) )
				.click();
		} );

		const text = document.querySelector( '.mock-modal' ).textContent;
		expect( text.includes( 'takes about' ) ).toBe( sentence !== '' );
		expect( text.includes( sentence ) ).toBe( true );
	}
);
