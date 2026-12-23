/**
 * Canonical command + gate copy (story 5.2) — the one JS source for
 * command order, status labels, plan-gate wording and the copy both React
 * pages share (Post Reviews and the Dashboard). Command labels are not
 * kept here: they come translated from the PHP registry
 * (PostQuality_Features::registry()), printed as window.postqualityCommandLabels before
 * the bundle. Copy follows docs/brand.md; every string here flows
 * through `@wordpress/i18n`.
 */
import { __, sprintf } from '@wordpress/i18n';

/**
 * Canonical command order — the order pills, tabs and buttons render in:
 * the six commands, kept only where the registry labels PHP prints
 * (window.postqualityCommandLabels, from PostQuality_Features::registry()) list them, so
 * the Free build (ADR 0014, story 54) renders no paid pill, tab or button.
 * Without the print (tests), all six.
 */
const ALL_COMMANDS = [
	'review',
	'takeaways',
	'sources',
	'seo',
	'audit',
	'rewrite',
];
export const COMMAND_ORDER = ALL_COMMANDS.filter(
	( command ) =>
		! window.postqualityCommandLabels ||
		command in window.postqualityCommandLabels
);

/**
 * Display label for a command key, read from the registry labels PHP
 * prints (window.postqualityCommandLabels) — carries the SEO casing ('seo' → 'SEO').
 * Unknown keys pass through raw so new commands are never blank.
 *
 * @param {string} command Command key, e.g. 'seo'.
 * @return {string} Translated label.
 */
export function commandLabel( command ) {
	return ( window.postqualityCommandLabels || {} )[ command ] || command;
}

/**
 * Commands free on every plan (ADR 0003) — the same pair LOCKED_TITLE
 * names; the detail panel's "not run yet" copy reads it.
 */
export const FREE_COMMANDS = [ 'review', 'takeaways' ];

/**
 * Label for a trigger button (story 5.4): "Run Review" before a command
 * has ever run for the post, "Re-run Review" afterwards.
 *
 * @param {string}  command Command key.
 * @param {boolean} hasRun  Whether a stored row exists for this command.
 * @return {string} Translated label.
 */
export function runLabel( command, hasRun = false ) {
	const label = commandLabel( command );
	return hasRun
		? sprintf(
				/* translators: %s: agent command label, e.g. "Review" */
				__( 'Re-run %s', 'postquality' ),
				label
			)
		: sprintf(
				/* translators: %s: agent command label, e.g. "Review" */
				__( 'Run %s', 'postquality' ),
				label
			);
}

/**
 * The "never reviewed" status key — the REST `status=none` sentinel and
 * the `counts.none` key; stored reviews never carry it.
 */
export const STATUS_NONE = 'none';

/** Status labels, sentence case per the mockup; keys match the stored review status values. */
const STATUS_LABELS = {
	ship: __( 'Ready to ship', 'postquality' ),
	needs_revision: __( 'Needs revision', 'postquality' ),
	major_revision: __( 'Major revision', 'postquality' ),
	processing: __( 'Processing…', 'postquality' ),
	// Stored by save_review on an n8n error; neutral wording per brand.md.
	error: __( 'Could not complete', 'postquality' ),
	// Stored by the template's rewrite confirmation; shown in History only.
	rewritten: __( 'Rewrite applied', 'postquality' ),
	[ STATUS_NONE ]: __( 'Not analyzed', 'postquality' ),
};

/**
 * Display label for a review status — the one source StatusBadge and the
 * filter chips share (story 5.3), so they can never drift. Empty / null
 * reads as "not analyzed"; an unknown but non-empty status passes through
 * raw so a new status is never blank.
 *
 * @param {string|null|undefined} status Stored status, '' / null for never reviewed.
 * @return {string} Translated label.
 */
export function statusLabel( status ) {
	if ( ! status ) {
		return STATUS_LABELS[ STATUS_NONE ];
	}
	return STATUS_LABELS[ status ] || status;
}

/**
 * Whether a command's rows carry a review status (PQM-20): Review's own, and
 * the Audit's, which holds a review part. Takeaways, Sources and SEO store a
 * status the workflow derives from their score; it is not a review.
 *
 * @param {string} command Command key.
 * @return {boolean} True for Review and Audit.
 */
export function hasReviewStatus( command ) {
	return command === 'review' || command === 'audit';
}

/**
 * Title attribute for a plan-locked command button (visible but locked —
 * the plan gate; role-hidden commands render no button at all).
 */
export const LOCKED_TITLE = __(
	'Available with Pro — Review and Takeaways stay free.',
	'postquality'
);

/**
 * Visually-hidden suffix appended to a locked button's accessible name,
 * so screen readers hear why the button is disabled.
 */
export const LOCKED_SUFFIX = __( '(available with Pro)', 'postquality' );

/**
 * Held commands (bug 177): a licensed site whose n8n workflow is still the
 * Free one. Title, hidden suffix and not-run note per viewer: a manager is
 * told to update the workflow, anyone else to ask an administrator.
 */
export const HELD_TITLE_MANAGER = __(
	'Update the n8n workflow first: it is still the Free one.',
	'postquality'
);
export const HELD_TITLE_OTHER = __(
	'Ask an administrator to update the n8n workflow first.',
	'postquality'
);
export const HELD_SUFFIX = __(
	'(update the n8n workflow first)',
	'postquality'
);
export const HELD_NOTE_MANAGER = __(
	'Not run yet — update the n8n workflow first.',
	'postquality'
);
export const HELD_NOTE_OTHER = __(
	'Not run yet — ask an administrator to update the n8n workflow.',
	'postquality'
);

/** Link to the post's editor — the detail panel and the Fix-next queue. */
export const OPEN_IN_EDITOR = __( 'Open in Editor', 'postquality' );

/**
 * A post's title as the screens show it (bug 184): a title that is empty,
 * spaces only, or missing reads "(no title)", as WordPress's Posts list
 * does. A real title is returned exactly as given.
 *
 * @param {string|null|undefined} title Post title, already entity-decoded by the server.
 * @return {string} The title, or the translated "(no title)".
 */
export function postTitle( title ) {
	return typeof title === 'string' && title.trim()
		? title
		: __( '(no title)', 'postquality' );
}
