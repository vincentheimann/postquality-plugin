/**
 * PQM-62: a review shows how it moved since the previous one. The previous
 * review is the most recent older done Review row of the same post with a
 * score; the words are the same whichever way the score moved, and carry no
 * colour, arrow, sign or verdict.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';

import ReviewSummary, {
	PartialReadNote,
	earlierReview,
	reviewMovement,
} from '../../src/kit/review-summary';
import ResultView from '../../src/post-reviews/result-view';

jest.mock( '@wordpress/api-fetch', () => jest.fn(), { virtual: true } );
jest.mock( '@wordpress/url', () => ( { addQueryArgs: ( path ) => path } ), {
	virtual: true,
} );
jest.mock(
	'@wordpress/components',
	() => ( {
		Dashicon: () => null,
		Notice: ( { children } ) => <div>{ children }</div>,
		Spinner: () => null,
		VisuallyHidden: ( { children } ) => <span>{ children }</span>,
	} ),
	{ virtual: true }
);

globalThis.IS_REACT_ACT_ENVIRONMENT = true;

const pillars = ( n ) => ( {
	structure: { score: n },
	readability: { score: n + 1 },
	engagement: { score: n + 2 },
	credibility: { score: n + 3 },
	top_edits: [ 'Shorten the intro.' ],
} );

const review = ( id, score, extra = {} ) => ( {
	id,
	command: 'review',
	status: 'needs_revision',
	overall_score: score,
	result_data: pillars( score - 10 ),
	reviewed_at: `2026-11-0${ id } 10:00:00`,
	reviewed_at_display: `2026-11-0${ id } 10:00`,
	...extra,
} );

let host;
function show( rows ) {
	host = document.createElement( 'div' );
	document.body.appendChild( host );
	const root = createRoot( host );
	act( () =>
		root.render( <ReviewSummary row={ rows[ 0 ] } rows={ rows } /> )
	);
	return host;
}

afterEach( () => {
	host?.remove();
} );

describe( 'earlierReview', () => {
	test( 'one review: nothing to compare', () => {
		const rows = [ review( 1, 64 ) ];
		expect( earlierReview( rows, rows[ 0 ] ) ).toBeNull();
	} );

	test( 'skips failed, processing, other commands and rows without a score', () => {
		const rows = [
			review( 6, 71 ),
			review( 5, 0, { status: 'failed', error_message: 'x' } ),
			{ ...review( 4, 0 ), status: 'processing' },
			review( 3, 80, { command: 'takeaways' } ),
			review( 2, 0, { result_data: null } ),
			review( 1, 64 ),
		];
		expect( earlierReview( rows, rows[ 0 ] ) ).toBe( rows[ 5 ] );
	} );

	test( 'every earlier review failed: nothing', () => {
		const rows = [
			review( 2, 71 ),
			review( 1, 0, { status: 'failed', error_message: 'x' } ),
		];
		expect( earlierReview( rows, rows[ 0 ] ) ).toBeNull();
	} );

	test( 'a row not among the rows, or no rows: nothing', () => {
		expect(
			earlierReview( [ review( 1, 64 ) ], review( 9, 70 ) )
		).toBeNull();
		expect( earlierReview( null, review( 9, 70 ) ) ).toBeNull();
	} );
} );

describe( 'reviewMovement', () => {
	test( 'carries the earlier date, scores and pillar numbers', () => {
		const m = reviewMovement( review( 2, 71 ), review( 1, 64 ) );
		expect( m.date ).toBe( '2026-11-01 10:00' );
		expect( [ m.earlier, m.latest ] ).toEqual( [ 64, 71 ] );
		expect( m.was ).toEqual( {
			structure: 54,
			readability: 55,
			engagement: 56,
			credibility: 57,
		} );
	} );

	test( 'an earlier row without pillar numbers: no "was" values', () => {
		const m = reviewMovement(
			review( 2, 71 ),
			review( 1, 64, { result_data: { top_edits: [] } } )
		);
		expect( m.was ).toEqual( {} );
		expect( reviewMovement( review( 2, 71 ), null ) ).toBeNull();
	} );
} );

describe( 'ReviewSummary movement', () => {
	test( 'a rise: the sentence, the variation line and "(was N)" on each pillar', () => {
		const el = show( [ review( 2, 71 ), review( 1, 64 ) ] );
		expect( el.textContent ).toContain(
			'Since the review of 2026-11-01 10:00, the score moved from 64 to 71.'
		);
		expect( el.textContent ).toContain(
			'Two reviews of the same text can give slightly different scores.'
		);
		const was = [ ...el.querySelectorAll( '.pqm-pillar-was' ) ].map(
			( n ) => n.textContent
		);
		expect( was ).toEqual( [
			'(was 54)',
			'(was 55)',
			'(was 56)',
			'(was 57)',
		] );
	} );

	test( 'a fall: the same sentence shape, no judgement in the markup', () => {
		const el = show( [ review( 2, 64 ), review( 1, 71 ) ] );
		expect( el.textContent ).toContain(
			'Since the review of 2026-11-01 10:00, the score moved from 71 to 64.'
		);
		const part = [
			...el.querySelectorAll( '.pqm-detail-note, .pqm-pillar-was' ),
		];
		part.forEach( ( node ) => {
			expect( node.className ).not.toMatch(
				/error|warning|success|danger|up|down|red|green/
			);
			expect( node.textContent ).not.toMatch(
				/improv|drop|better|worse|[+↑↓▲▼−]/i
			);
			expect( node.querySelector( 'svg, img, .dashicons' ) ).toBeNull();
		} );
	} );

	test( 'equal scores: the "same" sentence', () => {
		const el = show( [ review( 2, 64 ), review( 1, 64 ) ] );
		expect( el.textContent ).toContain(
			'The score is the same as at the review of 2026-11-01 10:00: 64.'
		);
	} );

	test( 'one review, or only a failed earlier one: nothing is added', () => {
		let el = show( [ review( 1, 64 ) ] );
		expect( el.textContent ).not.toContain( 'Since the review' );
		expect( el.textContent ).not.toContain( 'slightly different' );
		expect( el.querySelector( '.pqm-pillar-was' ).textContent ).toBe( '' );
		el = show( [
			review( 2, 71 ),
			review( 1, 0, { status: 'failed', error_message: 'x' } ),
		] );
		expect( el.textContent ).not.toContain( 'Since the review' );
	} );

	test( 'an earlier row without pillar numbers: the sentence, no "(was N)"', () => {
		const el = show( [
			review( 2, 71 ),
			review( 1, 64, { result_data: { top_edits: [] } } ),
		] );
		expect( el.textContent ).toContain( 'the score moved from 64 to 71.' );
		expect( el.textContent ).not.toContain( '(was' );
	} );

	test( 'a pillar on one side only: "(was N)" follows the earlier review, never the latest alone', () => {
		const wasOf = ( el ) =>
			[ ...el.querySelectorAll( '.pqm-pillar-was' ) ].map(
				( n ) => n.textContent
			);
		// Earlier review had Structure only; the latest has all four.
		let el = show( [
			review( 2, 71 ),
			review( 1, 64, { result_data: { structure: { score: 50 } } } ),
		] );
		expect( wasOf( el ) ).toEqual( [ '(was 50)', '', '', '' ] );
		// The latest lacks Structure; the earlier had it: its number still shows.
		const latest = review( 2, 71 );
		delete latest.result_data.structure;
		el = show( [ latest, review( 1, 64 ) ] );
		expect( wasOf( el ) ).toEqual( [
			'(was 54)',
			'(was 55)',
			'(was 56)',
			'(was 57)',
		] );
		expect( el.querySelector( '.pqm-pillar-score' ).textContent ).toBe(
			'—'
		);
	} );
} );

/**
 * PQM-66: POST /save-review stores `partial_read: true` on a result whose
 * agent read only the start of a long post; the screens say so in one
 * sentence and never show the flag as a result row.
 */
describe( 'Partial read (PQM-66)', () => {
	beforeAll( () => {
		// The labels the plugin localizes on its pages (the command registry).
		window.postqualityCommandLabels = {
			review: 'Review',
			takeaways: 'Takeaways',
		};
	} );
	afterAll( () => {
		delete window.postqualityCommandLabels;
	} );

	function render( node ) {
		host = document.createElement( 'div' );
		document.body.appendChild( host );
		const root = createRoot( host );
		act( () => root.render( node ) );
		return host;
	}

	test( 'a Review of a long post: the sentence, after the suggested edits', () => {
		const long = review( 1, 64 );
		long.result_data.partial_read = true;
		const el = show( [ long ] );
		const note = el.querySelector( '.pqm-partial-read' );
		expect( note.textContent ).toBe(
			'Review read only the beginning of this post: the post is longer than what it reads, so its end is not covered here.'
		);
		// Reading order: the suggested edits, the sentence, then the score.
		const text = el.textContent;
		const at = text.indexOf( 'read only the beginning' );
		expect( text.indexOf( 'Shorten the intro.' ) ).toBeLessThan( at );
		expect( at ).toBeLessThan( text.indexOf( 'Score' ) );
	} );

	test( 'a Review of a short post: no sentence', () => {
		const el = show( [ review( 1, 64 ) ] );
		expect( el.querySelector( '.pqm-partial-read' ) ).toBeNull();
		expect( el.textContent ).not.toContain( 'read only the beginning' );
	} );

	test( 'another agent: its own name in the sentence', () => {
		const el = render(
			<PartialReadNote
				row={ {
					command: 'takeaways',
					result_data: { takeaways: [ 'x' ], partial_read: true },
				} }
			/>
		);
		expect( el.textContent ).toContain(
			'Takeaways read only the beginning of this post'
		);
	} );

	test( 'no flag, a false flag or a raw string result: nothing', () => {
		[
			{ command: 'seo', result_data: { seo: 'x' } },
			{ command: 'seo', result_data: { partial_read: false } },
			{ command: 'seo', result_data: 'not json' },
		].forEach( ( row ) => {
			const el = render( <PartialReadNote row={ row } /> );
			expect( el.textContent ).toBe( '' );
			host.remove();
		} );
	} );

	test( 'ResultView never shows the flag as a row', () => {
		const el = render(
			<ResultView
				data={ { overall_verdict: 'ok', partial_read: true } }
			/>
		);
		expect( el.textContent ).not.toMatch( /partial/i );
		expect( el.textContent ).toContain( 'All good' );
	} );

	test( 'ResultView with the flag alone: "No result was returned."', () => {
		const el = render( <ResultView data={ { partial_read: true } } /> );
		expect( el.textContent ).toBe( 'No result was returned.' );
	} );
} );
