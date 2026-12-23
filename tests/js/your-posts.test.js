/**
 * PQM-30: the Dashboard card "Your posts" (src/dashboard/your-posts.js).
 * Own rows only (the server chose them), the next step before the score,
 * hidden on a single-author site, hidden with no listed post, and no
 * word that grades a person. The WordPress-provided externals are mocked.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';

import YourPosts from '../../src/dashboard/your-posts';

jest.mock( '@wordpress/api-fetch', () => jest.fn(), { virtual: true } );
jest.mock(
	'@wordpress/components',
	() => ( {
		Button: ( { children, isBusy, variant, ...props } ) => (
			<button data-spinning={ isBusy ? 'yes' : 'no' } { ...props }>
				{ children }
			</button>
		),
		Card: ( { children, className } ) => (
			<section className={ className }>{ children }</section>
		),
		CardHeader: ( { children } ) => <header>{ children }</header>,
		CardBody: ( { children } ) => <div>{ children }</div>,
		Dashicon: () => null,
		Notice: ( { children } ) => <div>{ children }</div>,
	} ),
	{ virtual: true }
);

const row = (
	id,
	step,
	editLink = `/wp-admin/post.php?post=${ id }&action=edit`
) => ( {
	post_id: id,
	title: `Post ${ id }`,
	edit_link: editLink,
	latest_score: 50 + id,
	latest_status: 'needs_revision',
	next_step: step,
	in_flight: [],
} );

let root;

function render( props ) {
	document.body.innerHTML = '<div id="root"></div>';
	act( () => {
		root = createRoot( document.getElementById( 'root' ) );
		root.render(
			<YourPosts
				multiAuthor
				items={ [] }
				canReview
				isBusy={ () => false }
				isStarting={ () => false }
				onReview={ () => {} }
				startError={ null }
				onDismissStartError={ () => {} }
				{ ...props }
			/>
		);
	} );
}

beforeAll( () => {
	global.IS_REACT_ACT_ENVIRONMENT = true;
} );

afterEach( () => {
	act( () => root.unmount() );
} );

test( 'lists the rows it is given, each with its title, next step and score', () => {
	render( {
		items: [
			row( 1, 'Open with the reader’s question' ),
			row( 2, 'Add a source' ),
		],
	} );
	const rows = document.querySelectorAll( '.pqm-queue-row' );
	expect( rows ).toHaveLength( 2 );
	expect( document.querySelector( 'h2' ).textContent ).toBe( 'Your posts' );
	expect( rows[ 0 ].textContent ).toContain( 'Post 1' );
	expect( rows[ 0 ].textContent ).toContain(
		'Open with the reader’s question'
	);
	expect( rows[ 1 ].textContent ).toContain( 'Add a source' );
} );

test( 'the next step comes before the score, in the markup', () => {
	render( { items: [ row( 1, 'Tighten the intro' ) ] } );
	const li = document.querySelector( '.pqm-queue-row' );
	const text = li.textContent;
	expect( text.indexOf( 'Tighten the intro' ) ).toBeGreaterThan( -1 );
	expect( text.indexOf( 'Tighten the intro' ) ).toBeLessThan(
		text.indexOf( '51' )
	);
	// The title block (with the step) is a sibling placed before the score badge.
	const kids = Array.from( li.children );
	const stepAt = kids.findIndex( ( el ) =>
		el.querySelector( '.pqm-queue-meta' )
	);
	const badgeAt = kids.findIndex( ( el ) =>
		el.classList.contains( 'pqm-score-badge' )
	);
	expect( stepAt ).toBeGreaterThan( -1 );
	expect( stepAt ).toBeLessThan( badgeAt );
} );

test( 'hidden on a single-author site, whatever the rows', () => {
	render( { multiAuthor: false, items: [ row( 1, 'Tighten the intro' ) ] } );
	expect( document.querySelector( '.pqm-your-posts' ) ).toBeNull();
	expect( document.body.textContent ).toBe( '' );
} );

test( 'hidden with no listed post', () => {
	render( { items: [] } );
	expect( document.body.textContent ).toBe( '' );
} );

test( 'a row without a stored step says the review came back without edits', () => {
	render( { items: [ row( 1, '' ) ] } );
	expect( document.querySelector( '.pqm-queue-row' ).textContent ).toContain(
		'This review came back without suggested edits.'
	);
} );

test( 'Review only where the viewer may run it; Open in Editor needs an edit link', () => {
	render( { items: [ row( 1, 'a' ), row( 2, 'b', null ) ] } );
	const rows = document.querySelectorAll( '.pqm-queue-row' );
	expect(
		rows[ 0 ].querySelector( 'button[aria-label^="Review:"]' )
	).not.toBeNull();
	expect(
		rows[ 0 ].querySelector( '[aria-label^="Open in Editor:"]' )
	).not.toBeNull();
	expect( rows[ 1 ].querySelector( 'button' ) ).toBeNull();
	render( { canReview: false, items: [ row( 1, 'a' ) ] } );
	expect(
		document.querySelector( 'button[aria-label^="Review:"]' )
	).toBeNull();
} );

test( 'a shipped post says the review found it ready, and its step is optional', () => {
	render( {
		items: [
			{ ...row( 1, 'Try a closing question' ), latest_status: 'ship' },
			row( 2, 'Add a source' ),
		],
	} );
	const rows = document.querySelectorAll( '.pqm-queue-row' );
	expect( rows[ 0 ].textContent ).toContain(
		'Ready to ship. An optional next step: Try a closing question'
	);
	expect( rows[ 1 ].textContent ).toContain( 'Next step: Add a source' );
	expect( rows[ 1 ].textContent ).not.toContain( 'optional' );
} );

test( 'a post the viewer may not read today shows no step, not "without suggested edits"', () => {
	render( { items: [ { ...row( 1, '' ), can_read: false } ] } );
	const li = document.querySelector( '.pqm-queue-row' );
	expect( li.textContent ).toContain( 'Post 1' );
	expect( li.textContent ).not.toContain( 'Next step' );
	expect( li.textContent ).not.toContain( 'without suggested edits' );
} );

test( 'the lead claims only what holds: each person sees their own posts', () => {
	render( { items: [ row( 1, 'a' ) ] } );
	const lead = document.querySelector( '.pqm-your-posts-lead' ).textContent;
	expect( lead ).toContain( 'Everyone sees only their own posts here.' );
	expect( lead ).not.toContain( 'Only you see' );
} );

test( 'no word that grades a person or a post, no per-person figure', () => {
	render( { items: [ row( 1, 'Tighten the intro' ) ] } );
	const text = document.body.textContent.toLowerCase();
	for ( const word of [
		'worst',
		'lowest',
		'bad',
		'needs help',
		'rank',
		'average',
	] ) {
		expect( text ).not.toContain( word );
	}
} );
