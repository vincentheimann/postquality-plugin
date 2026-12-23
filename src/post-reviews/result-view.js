/**
 * ResultView (story 5.4) — one structured, prompt-agnostic renderer for
 * the JSON objects the n8n agents store in `result_data` (the template's
 * `Parse …` nodes: takeaways, sources, seo, audit). Keys are humanized,
 * arrays become lists, booleans ✓/✗ with hidden yes/no text, nested
 * objects become sections; a nested object shaped like a review (the
 * audit's `review` block) renders through PillarMeters (moved to
 * src/kit/review-summary.js in story 109). Empty values are skipped so a
 * sparse result never shows blank rows.
 */
import { VisuallyHidden } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { commandLabel, statusLabel } from '../kit/copy';
import { PILLARS, PillarMeters, isReviewShape } from '../kit/review-summary';
import { isEmpty, isObject } from '../kit/runs';

/**
 * `unsourced_critical` → "Unsourced critical".
 *
 * @param {string} key Result key.
 * @return {string} Readable label.
 */
function humanize( key ) {
	// A command key reads its registry label: 'seo' → "SEO" (PQM-20).
	const label = commandLabel( key );
	if ( label !== key ) {
		return label;
	}
	const text = String( key ).replace( /[_-]+/g, ' ' ).trim();
	return text.charAt( 0 ).toUpperCase() + text.slice( 1 );
}

/**
 * Labels for the stored enum values the agents return (the template's Build
 * nodes), per field: free text is never mapped, an unknown value prints as
 * stored (PQM-20). `status` goes through statusLabel().
 */
const VALUE_LABELS = {
	overall_verdict: {
		ok: __( 'All good', 'postquality' ),
		needs_sources: __( 'Sources needed', 'postquality' ),
		needs_softening: __( 'Language to soften', 'postquality' ),
		major_issues: __( 'Major issues', 'postquality' ),
	},
	keyphrase_assessment: {
		ok: __( 'Good', 'postquality' ),
		weak: __( 'Could be stronger', 'postquality' ),
		missing: __( 'Missing', 'postquality' ),
	},
	metadesc_assessment: {
		ok: __( 'Good', 'postquality' ),
		weak: __( 'Could be stronger', 'postquality' ),
		missing: __( 'Missing', 'postquality' ),
	},
	severity: {
		critical: __( 'Critical', 'postquality' ),
		moderate: __( 'Moderate', 'postquality' ),
		low: __( 'Low', 'postquality' ),
	},
};

/**
 * The words for a stored value of a known field, else the value as stored.
 *
 * @param {string}  field Result key the value sits under.
 * @param {unknown} value Stored value.
 * @return {string} Display text.
 */
function valueText( field, value ) {
	if ( typeof value === 'string' ) {
		if ( field === 'status' ) {
			return statusLabel( value );
		}
		const labels = VALUE_LABELS[ field ];
		if ( labels && Object.prototype.hasOwnProperty.call( labels, value ) ) {
			return labels[ value ];
		}
	}
	return String( value );
}

function Scalar( { value, field } ) {
	if ( typeof value === 'boolean' ) {
		return (
			<span className={ `pqm-bool ${ value ? 'is-yes' : 'is-no' }` }>
				<span aria-hidden="true">{ value ? '✓' : '✗' }</span>
				<VisuallyHidden>
					{ value
						? __( 'Yes', 'postquality' )
						: __( 'No', 'postquality' ) }
				</VisuallyHidden>
			</span>
		);
	}
	return <>{ valueText( field, value ) }</>;
}

function Value( { value } ) {
	if ( Array.isArray( value ) ) {
		return (
			<ul className="pqm-result-list">
				{ value.map( ( entry, index ) => (
					<li key={ index }>
						<Value value={ entry } />
					</li>
				) ) }
			</ul>
		);
	}
	if ( isObject( value ) ) {
		return <ObjectView data={ value } />;
	}
	return <Scalar value={ value } />;
}

/**
 * Key/value rows for the scalars of one object, then a section per
 * nested object or array. A review-shaped object leads with its meters.
 *
 * @param {Object} props
 * @param {Object} props.data Object to render.
 */
function ObjectView( { data } ) {
	const review = isReviewShape( data );
	const entries = Object.entries( data ).filter(
		( [ key, value ] ) =>
			! isEmpty( value ) &&
			! ( review && PILLARS.some( ( p ) => p.key === key ) )
	);
	const scalars = entries.filter(
		( [ , value ] ) => ! isObject( value ) && ! Array.isArray( value )
	);
	const nested = entries.filter(
		( [ , value ] ) => isObject( value ) || Array.isArray( value )
	);

	return (
		<>
			{ review && <PillarMeters data={ data } /> }
			{ scalars.length > 0 && (
				<dl className="pqm-result-rows">
					{ scalars.map( ( [ key, value ] ) => (
						<div className="pqm-result-row" key={ key }>
							<dt>{ humanize( key ) }</dt>
							<dd>
								<Scalar field={ key } value={ value } />
							</dd>
						</div>
					) ) }
				</dl>
			) }
			{ nested.map( ( [ key, value ] ) => (
				<section className="pqm-result-section" key={ key }>
					<h4>{ humanize( key ) }</h4>
					<Value value={ value } />
				</section>
			) ) }
		</>
	);
}

export default function ResultView( { data: stored } ) {
	// PQM-66: the plugin's own flag reads as PartialReadNote's sentence, not a row.
	let data = stored;
	if ( isObject( stored ) && 'partial_read' in stored ) {
		data = { ...stored };
		delete data.partial_read;
	}
	if ( isEmpty( data ) ) {
		return (
			<p className="pqm-muted">
				{ __( 'No result was returned.', 'postquality' ) }
			</p>
		);
	}
	if ( ! isObject( data ) && ! Array.isArray( data ) ) {
		// Raw string result_data (invalid JSON kept as saved by n8n).
		return <pre className="pqm-result-raw">{ String( data ) }</pre>;
	}
	return (
		<div className="pqm-result-view">
			<Value value={ data } />
		</div>
	);
}
