/**
 * PQM-20: result tabs speak in words and for their own agent. Stored enum
 * values show their labels, the Audit's `seo` key reads "SEO", the review
 * status pill shows only on Review and Audit rows, and the outcome toast of
 * Takeaways, Sources and SEO holds no score or status.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';

import ResultView from '../../src/post-reviews/result-view';
import { ResultMeta, showsStatusBadge } from '../../src/kit/review-summary';
import { outcomeToast } from '../../src/kit/runs';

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

window.postqualityCommandLabels = {
	review: 'Review',
	takeaways: 'Takeaways',
	sources: 'Sources',
	seo: 'SEO',
	audit: 'Audit',
	rewrite: 'Rewrite',
};
globalThis.IS_REACT_ACT_ENVIRONMENT = true;

function render( element ) {
	const host = document.createElement( 'div' );
	document.body.appendChild( host );
	act( () => createRoot( host ).render( element ) );
	return host;
}

const row = ( command, status ) => ( {
	command,
	status,
	overall_score: 50,
	reviewed_at: '2026-12-23',
} );

describe( 'ResultView labels', () => {
	it( 'shows the words for a stored overall_verdict', () => {
		const host = render(
			<ResultView data={ { overall_verdict: 'needs_sources' } } />
		);
		expect( host.textContent ).toContain( 'Sources needed' );
		expect( host.textContent ).not.toContain( 'needs_sources' );
	} );

	it( 'labels status, assessments and severity per field', () => {
		const host = render(
			<ResultView
				data={ {
					status: 'needs_revision',
					keyphrase_assessment: 'weak',
					metadesc_assessment: 'missing',
					claims: [ { severity: 'critical' } ],
				} }
			/>
		);
		[
			'Needs revision',
			'Could be stronger',
			'Missing',
			'Critical',
		].forEach( ( text ) => expect( host.textContent ).toContain( text ) );
	} );

	it( 'prints an unknown value as stored and never alters free text', () => {
		const host = render(
			<ResultView
				data={ {
					overall_verdict: 'brand_new',
					claim: 'needs_sources is a phrase here',
				} }
			/>
		);
		expect( host.textContent ).toContain( 'brand_new' );
		expect( host.textContent ).toContain(
			'needs_sources is a phrase here'
		);
	} );

	it( 'heads the Audit’s seo part "SEO"', () => {
		const host = render(
			<ResultView data={ { seo: { keyphrase_assessment: 'ok' } } } />
		);
		expect( host.querySelector( 'h4' ).textContent ).toBe( 'SEO' );
		expect( host.textContent ).toContain( 'Good' );
	} );
} );

describe( 'ResultMeta status pill', () => {
	it( 'shows no review status on a Takeaways row', () => {
		const host = render(
			<ResultMeta row={ row( 'takeaways', 'needs_revision' ) } />
		);
		expect( host.textContent ).not.toContain( 'Needs revision' );
		expect( host.textContent ).toContain( '50' );
	} );

	it.each( [ 'review', 'audit' ] )( 'shows it on a %s row', ( command ) => {
		const host = render(
			<ResultMeta row={ row( command, 'needs_revision' ) } />
		);
		expect( host.textContent ).toContain( 'Needs revision' );
	} );

	it( 'still shows a failed state on any agent', () => {
		const host = render( <ResultMeta row={ row( 'sources', 'error' ) } /> );
		expect( host.textContent ).toContain( 'Could not complete' );
	} );
} );

describe( 'outcomeToast', () => {
	it.each( [ 'takeaways', 'sources', 'seo' ] )(
		'%s toasts no score and no status',
		( command ) => {
			const { content } = outcomeToast(
				command,
				row( command, 'needs_revision' )
			);
			expect( content ).not.toContain( 'Needs revision' );
			expect( content ).not.toContain( 'score' );
			expect( content ).toMatch( /complete\.$/ );
		}
	);

	const withData = ( command, data ) => ( {
		...row( command, 'needs_revision' ),
		result_data: data,
	} );

	it( 'Review leads with its first top edit, then the score', () => {
		expect(
			outcomeToast(
				'review',
				withData( 'review', {
					top_edits: [ 'Open with the example.', 'b' ],
				} )
			).content
		).toBe( 'Review done — next: Open with the example. Score 50.' );
	} );

	it( 'Audit leads with the first top edit of its review', () => {
		expect(
			outcomeToast(
				'audit',
				withData( 'audit', {
					review: { top_edits: [ 'Cut the intro!', 'b' ] },
				} )
			).content
		).toBe( 'Audit done — next: Cut the intro. Score 50.' );
	} );

	it( 'Review without top edits shows the score alone', () => {
		expect(
			outcomeToast( 'review', row( 'review', 'needs_revision' ) ).content
		).toBe( 'Review done. Score 50.' );
	} );

	it( 'a blank first edit counts as none', () => {
		expect(
			outcomeToast(
				'review',
				withData( 'review', { top_edits: [ '  ', 'b' ] } )
			).content
		).toBe( 'Review done. Score 50.' );
	} );
} );

describe( 'showsStatusBadge', () => {
	it( 'keeps the rewritten and processing states on any agent', () => {
		expect(
			showsStatusBadge( { command: 'rewrite', status: 'rewritten' } )
		).toBe( true );
		expect(
			showsStatusBadge( { command: 'takeaways', status: 'processing' } )
		).toBe( true );
	} );

	it( 'keeps the failed state on a non-review agent', () => {
		expect(
			showsStatusBadge( { command: 'sources', status: 'error' } )
		).toBe( true );
	} );

	it( 'hides a derived review status on a non-review agent', () => {
		expect(
			showsStatusBadge( {
				command: 'seo',
				status: 'ship',
				result_data: { a: 1 },
			} )
		).toBe( false );
	} );
} );
