/**
 * FilterBar (story 5.3) — the mockup's filter row above the Post Reviews
 * table: status chips (All + four statuses, each with its facet count, and
 * "Could not complete" while a post's latest run failed — bug 141),
 * the score-band select and the quota note riding right. Page-local:
 * nothing outside Post Reviews consumes it.
 *
 * Chips are `@wordpress/components` Buttons with `isPressed`, which renders
 * `aria-pressed`; labels come from statusLabel() so chips and StatusBadge
 * share one source. Score bands align to the plugin's thresholds (owner
 * decision 2026-10-05): a band equals a ScoreBadge color.
 */
import { Button, SelectControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

import { STATUS_NONE, statusLabel } from '../kit/copy';
import QuotaNote from '../kit/quota-note';

/** Chip order follows the mockup; '' is the "All" chip (no status filter). */
const CHIP_STATUSES = [
	'',
	'ship',
	'needs_revision',
	'major_revision',
	'error',
	STATUS_NONE,
];

/**
 * Bug 141 (owner, 2026-12-10): the failed-run chip shows only while a post
 * counts there; the chips still add up to "All".
 *
 * @param {string}      chip   A CHIP_STATUSES entry.
 * @param {Object|null} counts The `counts` block of GET /posts.
 * @return {boolean} Whether the chip renders.
 */
function chipShown( chip, counts ) {
	return 'error' !== chip || ( !! counts && counts.error > 0 );
}

/**
 * Score bands as `min_score` / `max_score` pairs; null = unbounded.
 * `value` is only the select's option key — the URL carries min/max.
 * "Below 41" starts at 1: score 0 is the processing / error placeholder,
 * which ScoreBadge renders in the neutral color, not red.
 */
const SCORE_BANDS = [
	{
		value: '',
		min: null,
		max: null,
		label: __( 'Any', 'postquality' ),
	},
	{
		value: 'low',
		min: 1,
		max: 40,
		label: __( 'Below 41', 'postquality' ),
	},
	{
		value: 'mid',
		min: 41,
		max: 70,
		label: __( '41–70', 'postquality' ),
	},
	{
		value: 'high',
		min: 71,
		max: null,
		label: __( '71+', 'postquality' ),
	},
];

/**
 * The band whose bounds equal the given min/max, or undefined (custom deep link).
 *
 * @param {number|null} min Lowest score, null = unbounded.
 * @param {number|null} max Highest score, null = unbounded.
 * @return {Object|undefined} The matching SCORE_BANDS entry.
 */
function findBand( min, max ) {
	return SCORE_BANDS.find( ( band ) => band.min === min && band.max === max );
}

/** PQM-47: the Updated select; `value` is the REST `updated` argument. */
const UPDATED_OPTIONS = [
	{ value: '', label: __( 'Any time', 'postquality' ) },
	{ value: '30d', label: __( 'Last 30 days', 'postquality' ) },
	{ value: '12m', label: __( 'Last 12 months', 'postquality' ) },
	{
		value: 'older-12m',
		label: __( 'More than 12 months ago', 'postquality' ),
	},
];

function chipLabel( status ) {
	return status ? statusLabel( status ) : __( 'All', 'postquality' );
}

export default function FilterBar( {
	status,
	minScore,
	maxScore,
	counts,
	viewer,
	onStatusChange,
	onBandChange,
	updated = '',
	onUpdatedChange,
	authorId = null,
	authorName = '',
	onAuthorClear,
	children = null,
} ) {
	const band = findBand( minScore, maxScore );

	return (
		<div className="pqm-table-topbar pqm-filter-bar">
			<div
				className="pqm-filter-chips"
				role="group"
				aria-label={ __( 'Filter by status', 'postquality' ) }
			>
				{ CHIP_STATUSES.filter( ( chip ) =>
					chipShown( chip, counts )
				).map( ( chip ) => {
					const pressed = chip === status;
					const count = counts ? counts[ chip || 'all' ] : undefined;

					return (
						<Button
							key={ chip || 'all' }
							className="pqm-filter-chip"
							isPressed={ pressed }
							onClick={ () => onStatusChange( chip ) }
						>
							{ chipLabel( chip ) }
							{ typeof count === 'number' && (
								<span className="pqm-filter-chip-count">
									{ count }
								</span>
							) }
						</Button>
					);
				} ) }
			</div>
			<SelectControl
				className="pqm-filter-score"
				label={ __( 'Score', 'postquality' ) }
				labelPosition="side"
				value={ band ? band.value : '' }
				options={ SCORE_BANDS.map( ( { value, label } ) => ( {
					value,
					label,
				} ) ) }
				onChange={ ( value ) => {
					const next =
						SCORE_BANDS.find( ( b ) => b.value === value ) ||
						SCORE_BANDS[ 0 ];
					onBandChange( next.min, next.max );
				} }
				size="compact"
				__nextHasNoMarginBottom
			/>
			{ onUpdatedChange && (
				<SelectControl
					className="pqm-filter-score pqm-filter-updated"
					label={ __( 'Updated', 'postquality' ) }
					labelPosition="side"
					value={ updated }
					options={ UPDATED_OPTIONS }
					onChange={ onUpdatedChange }
					size="compact"
					__nextHasNoMarginBottom
				/>
			) }
			{ authorId !== null && (
				<span className="pqm-filter-author">
					{ authorName
						? sprintf(
								/* translators: %s: author display name */
								__( 'Author: %s', 'postquality' ),
								authorName
							)
						: __( "Only one author's posts", 'postquality' ) }
					<Button
						variant="link"
						className="pqm-filter-author-remove"
						onClick={ onAuthorClear }
						aria-label={ __(
							'Remove the author filter',
							'postquality'
						) }
					>
						{ '×' }
					</Button>
				</span>
			) }
			{ /* PQM-48: the Columns menu. */ }
			{ children }
			<QuotaNote viewer={ viewer } />
		</div>
	);
}
