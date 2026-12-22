/**
 * Bug 128: the Dashboard's Fix next queue (src/dashboard/fix-next-queue.js)
 * shows Processing only while a review runs, as Post Reviews does (story
 * 5.4). A post busy with another command, or waiting for its Review start,
 * keeps its last status; its Review button is disabled, and spins while
 * the start is pending. Bug 153: a post the viewer cannot edit (no
 * `edit_link`) offers no Review. The WordPress-provided externals
 * (api-fetch, components) are not installed here: they are mocked.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';

import FixNextQueue from '../../src/dashboard/fix-next-queue';

jest.mock( '@wordpress/api-fetch', () => jest.fn(), { virtual: true } );
jest.mock(
	'@wordpress/components',
	() => ( {
		Button: ( { children, isBusy, variant, ...props } ) => (
			<button data-spinning={ isBusy ? 'yes' : 'no' } { ...props }>
				{ children }
			</button>
		),
		Dashicon: () => null,
		Notice: ( { children } ) => <div>{ children }</div>,
	} ),
	{ virtual: true }
);

/**
 * One queue row, as GET /posts?orderby=priority lists it.
 *
 * @param {number}      id       Post ID.
 * @param {string[]}    inFlight Commands in flight for the post.
 * @param {string|null} editLink The row's edit link, null for a post the viewer cannot edit.
 * @return {Object} Queue item.
 */
const row = (
	id,
	inFlight,
	editLink = `/wp-admin/post.php?post=${ id }&action=edit`
) => ( {
	post_id: id,
	title: `Post ${ id }`,
	edit_link: editLink,
	latest_score: 64,
	latest_status: 'needs_revision',
	latest_reviewed_display: '2026-11-01 10:00',
	in_flight: inFlight,
	can_read: true,
} );

let root;

/**
 * Render the queue: post 1 runs Key Takeaways (awaited by the polling
 * hook), post 2 runs a review beside Key Takeaways and is not awaited (the
 * page was reloaded), so only the server's in_flight
 * can make it read Processing; post 3's Review start is pending with
 * nothing in flight yet.
 */
function render() {
	document.body.innerHTML = '<div id="root"></div>';
	const busy = new Set( [ 1, 3 ] );
	act( () => {
		root = createRoot( document.getElementById( 'root' ) );
		root.render(
			<FixNextQueue
				items={ [
					row( 1, [ 'takeaways' ] ),
					row( 2, [ 'review', 'takeaways' ] ),
					row( 3, [] ),
					row( 4, [], null ), // another author's post (bug 153)
				] }
				canReview
				isBusy={ ( postId ) => busy.has( postId ) }
				isStarting={ ( postId ) => postId === 3 }
				onReview={ () => {} }
				startError={ null }
				onDismissStartError={ () => {} }
			/>
		);
	} );
}

/**
 * The status badge's label and the Review button of one row.
 *
 * @param {number} index Row index.
 * @return {{badge: string, review: HTMLButtonElement}} The row's parts.
 */
const rowParts = ( index ) => {
	const li = document.querySelectorAll( '.pqm-queue-row' )[ index ];
	return {
		badge: li.querySelector( '.pqm-status-badge' ).textContent,
		review: li.querySelector( 'button[aria-label^="Review:"]' ),
	};
};

beforeAll( () => {
	global.IS_REACT_ACT_ENVIRONMENT = true;
} );

afterEach( () => {
	act( () => root.unmount() );
} );

test( 'a post with only another command in flight keeps its last status, Review disabled', () => {
	render();
	const { badge, review } = rowParts( 0 );
	expect( badge ).toBe( 'Needs revision' );
	expect( review.disabled ).toBe( true );
	expect( review.dataset.spinning ).toBe( 'no' );
} );

test( 'a post with a review in flight shows Processing, from the server alone', () => {
	render();
	expect( rowParts( 1 ).badge ).toBe( 'Processing…' );
} );

test( 'a post the viewer cannot edit (no edit_link): no Review and no Open in Editor, the row still listed', () => {
	render();
	const li = document.querySelectorAll( '.pqm-queue-row' )[ 3 ];
	expect( li.textContent ).toContain( 'Post 4' );
	expect( li.querySelector( 'button' ) ).toBeNull();
	expect( rowParts( 2 ).review ).not.toBeNull();
} );

test( 'a pending Review start keeps the last status; the button spins', () => {
	render();
	const { badge, review } = rowParts( 2 );
	expect( badge ).toBe( 'Needs revision' );
	expect( review.disabled ).toBe( true );
	expect( review.dataset.spinning ).toBe( 'yes' );
} );

test( 'a failed post (bug 141): "Could not complete" with the score badge "—", not "0"', () => {
	document.body.innerHTML = '<div id="root"></div>';
	act( () => {
		root = createRoot( document.getElementById( 'root' ) );
		root.render(
			<FixNextQueue
				items={ [
					{
						...row( 5, [] ),
						latest_status: 'error',
						latest_score: null, // GET /posts sends no score for a failed run
					},
				] }
				canReview
				isBusy={ () => false }
				isStarting={ () => false }
				onReview={ () => {} }
				startError={ null }
				onDismissStartError={ () => {} }
			/>
		);
	} );

	expect( rowParts( 0 ).badge ).toBe( 'Could not complete' );
	expect(
		document.querySelector( '.pqm-queue-row .pqm-score-badge' ).textContent
	).toBe( '—' );
} );

// Bug 184: an untitled post is named "(no title)" in the queue.
test.each( [ [ '' ], [ '   ' ] ] )(
	'an untitled post (%j) has the heading and button names "(no title)"',
	( title ) => {
		document.body.innerHTML = '<div id="root"></div>';
		act( () => {
			root = createRoot( document.getElementById( 'root' ) );
			root.render(
				<FixNextQueue
					items={ [ { ...row( 7, [] ), title } ] }
					canReview
					isBusy={ () => false }
					isStarting={ () => false }
					onReview={ () => {} }
					startError={ null }
					onDismissStartError={ () => {} }
				/>
			);
		} );

		expect(
			document.querySelector( '.pqm-queue-title strong' ).textContent
		).toBe( '(no title)' );
		expect(
			[ ...document.querySelectorAll( 'button' ) ].map( ( b ) =>
				b.getAttribute( 'aria-label' )
			)
		).toEqual( [ 'Review: (no title)', 'Open in Editor: (no title)' ] );
	}
);

test( 'a titled post keeps its title in the heading and the button names', () => {
	render();
	expect(
		document.querySelector( '.pqm-queue-title strong' ).textContent
	).toBe( 'Post 1' );
	expect( rowParts( 0 ).review.getAttribute( 'aria-label' ) ).toBe(
		'Review: Post 1'
	);
	expect(
		document
			.querySelectorAll( '.pqm-queue-row' )[ 0 ]
			.querySelector( 'button[aria-label^="Open in Editor"]' )
			.getAttribute( 'aria-label' )
	).toBe( 'Open in Editor: Post 1' );
} );
