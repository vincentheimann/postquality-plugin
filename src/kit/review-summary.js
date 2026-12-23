/**
 * Review summary (story 109, moved from src/post-reviews/detail-panel.js
 * and result-view.js) — the pieces that show a stored run, shared by Post
 * Reviews' detail panel and the post editor's PostQuality meta box: the
 * row state, the running and failed notes, the status · score · date line,
 * the four pillar meters and the Review result (meta line, meters, top
 * edits). Markup and classes are the detail panel's (DESIGN.md D2, one
 * render source); their rules live in the kit's style.css so every entry
 * that renders them carries them.
 */
import { Notice, Spinner } from '@wordpress/components';
import { Fragment } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { commandLabel, hasReviewStatus } from './copy';
import { failureMessage, isFailedRow, isObject } from './runs';
import ScoreBadge from './score-badge';
import StatusBadge from './status-badge';
import './style.css';

/** The four universal pillars (memory/lessons.md 2026-03-27), in display order. */
export const PILLARS = [
	{ key: 'structure', label: __( 'Structure', 'postquality' ) },
	{ key: 'readability', label: __( 'Readability', 'postquality' ) },
	{ key: 'engagement', label: __( 'Engagement', 'postquality' ) },
	{ key: 'credibility', label: __( 'Credibility', 'postquality' ) },
];

/**
 * A pillar score as the agents store it: `{ score: 72 }` or a bare number.
 *
 * @param {unknown} value Stored pillar value.
 * @return {number|null} Score 0–100, null when not a number.
 */
function pillarScore( value ) {
	const score = isObject( value ) ? value.score : value;
	const n = Number( score );
	return Number.isFinite( n )
		? Math.max( 0, Math.min( 100, Math.round( n ) ) )
		: null;
}

/**
 * True when the object carries at least one pillar score (a review result).
 *
 * @param {unknown} data Stored result data.
 * @return {boolean} Whether `data` is review-shaped.
 */
export function isReviewShape( data ) {
	return (
		isObject( data ) &&
		PILLARS.some( ( { key } ) => pillarScore( data[ key ] ) !== null )
	);
}

/**
 * 'none' | 'running' | 'failed' | 'done' for the latest row of a command.
 *
 * @param {Object|undefined} row Latest stored row of the command.
 * @return {string} Row state.
 */
export function rowState( row ) {
	if ( ! row ) {
		return 'none';
	}
	if ( row.status === 'processing' ) {
		return 'running';
	}
	return isFailedRow( row ) ? 'failed' : 'done';
}

/**
 * Where the review's pillars live: the row itself, or a nested `review` (audit-style).
 *
 * @param {Object|undefined} row Stored review row.
 * @return {unknown} The review data.
 */
function reviewData( row ) {
	const data = row && row.result_data;
	if ( isReviewShape( data ) ) {
		return data;
	}
	return isObject( data ) && isObject( data.review ) ? data.review : data;
}

/**
 * The previous review of the same post (PQM-62): the most recent Review row
 * older than `row` that is done and has a score. Rows of other commands and
 * failed or processing Review rows are skipped. Rows come newest first.
 *
 * @param {unknown} rows Stored rows of the post, newest first.
 * @param {Object}  row  The Review row shown.
 * @return {Object|null} The earlier row, or null.
 */
export function earlierReview( rows, row ) {
	const list = Array.isArray( rows ) ? rows : [];
	const at = list.findIndex(
		( r ) => r === row || ( row && r.id === row.id && r.id !== undefined )
	);
	if ( at === -1 ) {
		return null;
	}
	return (
		list
			.slice( at + 1 )
			.find(
				( r ) =>
					r.command === 'review' &&
					rowState( r ) === 'done' &&
					Number( r.overall_score ) > 0
			) || null
	);
}

/**
 * How the review moved since the earlier one, as plain facts (no verdict):
 * the earlier date and score, and each pillar's earlier number.
 *
 * @param {Object}      row     The Review row shown.
 * @param {Object|null} earlier The earlier Review row, or null.
 * @return {Object|null} Movement, or null when there is nothing to compare.
 */
export function reviewMovement( row, earlier ) {
	if ( ! earlier || ! ( Number( row.overall_score ) > 0 ) ) {
		return null;
	}
	const before = reviewData( earlier );
	const was = {};
	PILLARS.forEach( ( { key } ) => {
		const score = pillarScore( before && before[ key ] );
		if ( score !== null ) {
			was[ key ] = score;
		}
	} );
	return {
		date: earlier.reviewed_at_display || earlier.reviewed_at,
		earlier: Math.round( Number( earlier.overall_score ) ),
		latest: Math.round( Number( row.overall_score ) ),
		was,
	};
}

/**
 * The sentence under the score line: the same shape whichever way it moved.
 *
 * @param {Object} props
 * @param {Object} props.movement From reviewMovement().
 */
function MovementNote( { movement } ) {
	const { date, earlier, latest } = movement;
	return (
		<>
			<p className="pqm-detail-note">
				{ earlier === latest
					? sprintf(
							/* translators: 1: date of the earlier review, 2: the score */
							__(
								'The score is the same as at the review of %1$s: %2$s.',
								'postquality'
							),
							date,
							latest
						)
					: sprintf(
							/* translators: 1: date of the earlier review, 2: earlier score, 3: latest score */
							__(
								'Since the review of %1$s, the score moved from %2$s to %3$s.',
								'postquality'
							),
							date,
							earlier,
							latest
						) }
			</p>
			<p className="pqm-muted pqm-detail-note">
				{ __(
					'Two reviews of the same text can give slightly different scores.',
					'postquality'
				) }
			</p>
		</>
	);
}

export function RunningNote( { command } ) {
	return (
		<p className="pqm-muted pqm-detail-note">
			<Spinner />{ ' ' }
			{ sprintf(
				/* translators: %s: agent command label, e.g. "Review" */
				__(
					'%s is running in n8n — results appear here when it finishes.',
					'postquality'
				),
				commandLabel( command )
			) }
		</p>
	);
}

export function FailedNote( { row, command } ) {
	return (
		<Notice status="warning" isDismissible={ false }>
			{ failureMessage( command, row ) }
		</Notice>
	);
}

/**
 * Whether a stored row shows a status pill (PQM-20): a failed, processing or
 * rewritten row always does; a review status only on a Review or Audit row.
 *
 * @param {Object} row Stored row.
 * @return {boolean} True when the pill shows.
 */
export function showsStatusBadge( row ) {
	return (
		isFailedRow( row ) ||
		row.status === 'processing' ||
		row.status === 'rewritten' ||
		!! ( row.status && hasReviewStatus( row.command ) )
	);
}

/**
 * Status · score · date line above a result.
 *
 * @param {Object} props
 * @param {Object} props.row Stored review row.
 */
export function ResultMeta( { row } ) {
	return (
		<p className="pqm-result-meta">
			{ showsStatusBadge( row ) && (
				<StatusBadge
					status={ isFailedRow( row ) ? 'error' : row.status }
				/>
			) }
			{ row.overall_score > 0 && (
				<ScoreBadge score={ row.overall_score } />
			) }
			<span className="pqm-muted">
				{ row.reviewed_at_display || row.reviewed_at }
			</span>
		</p>
	);
}

/**
 * Four single-hue horizontal meters (DESIGN.md: WP blue, magnitude only —
 * status color lives in the badge). The bar is decorative; label and
 * number carry the information.
 *
 * @param {Object}  props
 * @param {unknown} props.data Review data carrying the pillar scores.
 * @param {Object}  props.was  Optional earlier score per pillar key (PQM-62).
 */
export function PillarMeters( { data, was } ) {
	return (
		<div className="pqm-pillars">
			{ PILLARS.map( ( { key, label } ) => {
				const score = pillarScore( data && data[ key ] );
				return (
					<Fragment key={ key }>
						<span className="pqm-pillar-label">{ label }</span>
						<span className="pqm-meter" aria-hidden="true">
							<i style={ { width: `${ score || 0 }%` } } />
						</span>
						<span className="pqm-pillar-score">
							{ score === null ? '—' : score }
						</span>
						<span className="pqm-muted pqm-pillar-was">
							{ was && was[ key ] !== undefined
								? sprintf(
										/* translators: %d: the pillar's score at the earlier review */
										__( '(was %d)', 'postquality' ),
										was[ key ]
									)
								: '' }
						</span>
					</Fragment>
				);
			} ) }
		</div>
	);
}

/**
 * PQM-66: one sentence when the agent read only the start of a long post
 * (POST /save-review stores `partial_read: true` on that result).
 *
 * @param {Object} props
 * @param {Object} props.row Stored done row.
 */
export function PartialReadNote( { row } ) {
	const data = row && row.result_data;
	if ( ! isObject( data ) || data.partial_read !== true ) {
		return null;
	}
	return (
		<p className="pqm-muted pqm-detail-note pqm-partial-read">
			{ sprintf(
				/* translators: %s: agent command label, e.g. "Review" */
				__(
					'%s read only the beginning of this post: the post is longer than what it reads, so its end is not covered here.',
					'postquality'
				),
				commandLabel( row.command )
			) }
		</p>
	);
}

/**
 * A done Review row, in reading order (North Star principle 4): what would
 * make the post stronger, then the score as the author's guide. The order is
 * the order of the markup.
 *
 * @param {Object} props
 * @param {Object} props.row  Latest Review row, in the 'done' state.
 * @param {Array}  props.rows Optional: the post's stored rows, newest first;
 *                            with them the score part says how it moved since
 *                            the previous review (PQM-62).
 */
export default function ReviewSummary( { row, rows } ) {
	const data = reviewData( row );
	const movement = reviewMovement( row, earlierReview( rows, row ) );
	const topEdits =
		isObject( data ) && Array.isArray( data.top_edits )
			? data.top_edits
			: [];

	return (
		<>
			<h3 className="pqm-detail-heading">
				{ __( 'What would make this post stronger', 'postquality' ) }
			</h3>
			{ topEdits.length > 0 ? (
				<ol className="pqm-top-edits">
					{ topEdits.map( ( edit, index ) => (
						<li key={ index }>{ String( edit ) }</li>
					) ) }
				</ol>
			) : (
				<p>
					{ __(
						'This review came back without suggested edits.',
						'postquality'
					) }
				</p>
			) }
			<PartialReadNote row={ row } />
			<h3 className="pqm-detail-heading">
				{ __( 'Score', 'postquality' ) }
			</h3>
			<ResultMeta row={ row } />
			{ movement && <MovementNote movement={ movement } /> }
			<PillarMeters data={ data } was={ movement && movement.was } />
		</>
	);
}
