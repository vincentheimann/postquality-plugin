/**
 * Runs (story 5.6) — the one trigger + outcome source shared by Post
 * Reviews (single and bulk runs) and the Dashboard queue: the
 * POST /trigger-review request, the requested / outcome / give-up copy,
 * the REST paths both pages read, the gate and connection helpers over
 * the list's `viewer` block and the `in_flight` check. The single-run plumbing
 * around it (refresh, polling, toasts) lives in use-single-run.js.
 */
import apiFetch from '@wordpress/api-fetch';
import { __, sprintf } from '@wordpress/i18n';

import { COMMAND_ORDER, commandLabel, hasReviewStatus } from './copy';

/** GET /posts — the Post Reviews list and the Dashboard queue. */
export const POSTS_PATH = '/post-quality/v1/posts';

/**
 * GET /reviews/{id} — every stored row of a post, newest first.
 *
 * @param {number} postId Post ID.
 * @return {string} REST path.
 */
export function reviewsPath( postId ) {
	return `/post-quality/v1/reviews/${ postId }`;
}

/**
 * Whether the viewer gets a button for `command` at all: the server lists
 * the command (COMMAND_ORDER; the Free build lists no paid one), the
 * viewer can trigger and the command is not role-hidden. A plan-gated
 * command still renders (locked, see isGated()).
 *
 * @param {Object|null} viewer  The list's `viewer` block.
 * @param {string}      command Command key.
 * @return {boolean} Whether to render the command's button.
 */
export function canRender( viewer, command ) {
	return (
		COMMAND_ORDER.includes( command ) &&
		!! viewer &&
		!! viewer.can_trigger &&
		! ( viewer.hidden_commands || [] ).includes( command )
	);
}

/**
 * Whether `command` is plan-gated for the viewer (visible but locked).
 *
 * @param {Object|null} viewer  The list's `viewer` block.
 * @param {string}      command Command key.
 * @return {boolean} Whether the command is locked by the plan.
 */
export function isGated( viewer, command ) {
	return !! viewer && ( viewer.gated_commands || [] ).includes( command );
}

/**
 * Whether `command` is held for the n8n workflow (Pro build, bug 177): the
 * site is licensed but its workflow is still the Free one. Shown, not
 * runnable; Insert into Post still works.
 *
 * @param {Object|null} viewer  The list's `viewer` block.
 * @param {string}      command Command key.
 * @return {boolean} Whether the command is held for its workflow.
 */
export function isHeld( viewer, command ) {
	return !! viewer && ( viewer.held_commands || [] ).includes( command );
}

/**
 * Whether n8n is connected (a webhook URL is set). An older response
 * without the `connected` key reads as connected, so nothing changes.
 *
 * @param {Object|null} viewer The list's `viewer` block.
 * @return {boolean} Whether runs can start.
 */
export function isConnected( viewer ) {
	return ! viewer || viewer.connected !== false;
}

/**
 * Whether a list item has `command` running (the server's `in_flight`).
 *
 * @param {Object} item    GET /posts item.
 * @param {string} command Command key.
 * @return {boolean} Whether the command is in flight for the post.
 */
export function inFlight( item, command = 'review' ) {
	return (
		Array.isArray( item.in_flight ) && item.in_flight.includes( command )
	);
}

/**
 * Plain object (not null, not an array).
 *
 * @param {unknown} value Any value.
 * @return {boolean} Whether `value` is a plain object.
 */
export function isObject( value ) {
	return (
		value !== null && typeof value === 'object' && ! Array.isArray( value )
	);
}

/**
 * Null, '', [] or {} — what a failed n8n run stores as its result.
 *
 * @param {unknown} value Any value.
 * @return {boolean} Whether `value` is empty.
 */
export function isEmpty( value ) {
	return (
		value === null ||
		value === undefined ||
		value === '' ||
		( Array.isArray( value ) && value.length === 0 ) ||
		( isObject( value ) && Object.keys( value ).length === 0 )
	);
}

/**
 * A stored row that is a failed run — the saved `error` status, or the
 * template's fallback shape (empty status, `{}` result). Shared with the
 * detail panel.
 *
 * @param {Object|null|undefined} row Stored review row.
 * @return {boolean} Whether the row is a failed run.
 */
export function isFailedRow( row ) {
	return (
		!! row &&
		( row.status === 'error' ||
			( ! row.status && isEmpty( row.result_data ) ) )
	);
}

/**
 * A failed run's stored reason (`result_data.error`, which the callback
 * reduces to the provider's own message, bug 141), or '' when none.
 *
 * @param {Object|null} row Stored review row.
 * @return {string} The reason, trimmed.
 */
export function failureReason( row ) {
	const data = row && row.result_data;
	return isObject( data ) && typeof data.error === 'string'
		? data.error.trim()
		: '';
}

/**
 * The one failure sentence of a run that reported back (bug 141): the
 * reason, and no pointer at n8n's execution list, which marks the run
 * "success". The toast and the failure note share it.
 *
 * @param {string}      command Command key.
 * @param {Object|null} row     The failed stored row.
 * @return {string} Translated message.
 */
export function failureMessage( command, row ) {
	const label = commandLabel( command );
	const reason = failureReason( row );

	return reason
		? sprintf(
				/* translators: 1: agent command label, e.g. "Review"; 2: the provider's reason, e.g. "invalid x-api-key" */
				__( '%1$s could not complete: %2$s', 'postquality' ),
				label,
				reason
			)
		: sprintf(
				/* translators: %s: agent command label, e.g. "Review" */
				__( '%s could not complete. Run it again.', 'postquality' ),
				label
			);
}

/**
 * Ask the server to run `command` for a post. The server enforces gate and
 * quota and writes the `processing` row on an n8n 2xx. Resolves
 * `{ ok, message }` with the server's refusal copy; never rejects.
 *
 * @param {number} postId  Post ID.
 * @param {string} command Command key, e.g. 'review'.
 * @return {Promise<{ok: boolean, message: string}>} Outcome of the request.
 */
export function requestRun( postId, command ) {
	return apiFetch( {
		path: '/post-quality/v1/trigger-review',
		method: 'POST',
		data: { post_id: postId, command },
	} ).then(
		( data ) => {
			// n8n answered non-2xx: the server's role-aware message is the
			// one wording; the fallback only covers an empty message.
			if ( data && data.success === false ) {
				return {
					ok: false,
					message:
						data.message ||
						sprintf(
							/* translators: %s: agent command label, e.g. "Review" */
							__(
								'%s could not start. Ask an administrator to check the n8n connection, then try again.',
								'postquality'
							),
							commandLabel( command )
						),
				};
			}
			return { ok: true, message: '' };
		},
		// Gate / quota / not configured / n8n down: the server's message, gently.
		( err ) => ( {
			ok: false,
			message:
				( err && err.message ) ||
				__(
					'Could not reach the site REST API. Reload the page and try again.',
					'postquality'
				),
		} )
	);
}

/**
 * Toast copy right after a run was accepted.
 *
 * @param {string} command Command key.
 * @return {string} Translated message.
 */
export function requestedMessage( command ) {
	return sprintf(
		/* translators: %s: agent command label, e.g. "Review" */
		__(
			'%s requested — running in the background, this page stays usable.',
			'postquality'
		),
		commandLabel( command )
	);
}

/**
 * First top edit of a Review (`result_data.top_edits`) or Audit
 * (`result_data.review.top_edits`) row, without trailing punctuation; ''
 * when none. Local copy of review-summary's `reviewData` logic: that file
 * imports this one.
 *
 * @param {Object} row Stored row.
 * @return {string} The first edit, or ''.
 */
function firstTopEdit( row ) {
	const data = row && row.result_data;
	if ( ! isObject( data ) ) {
		return '';
	}
	let edits = data.top_edits;
	if ( ! Array.isArray( edits ) && isObject( data.review ) ) {
		edits = data.review.top_edits;
	}
	if ( ! Array.isArray( edits ) || edits.length === 0 ) {
		return '';
	}
	const first = edits[ 0 ];
	if ( typeof first !== 'string' ) {
		return '';
	}
	return first.trim().replace( /[\s.!?]+$/, '' );
}

/**
 * Toast for a run that just left `in_flight`, from its stored row. A Review
 * or Audit toast leads with the first top edit, then the score (PQM-73). The
 * post editor's meta box announces its `content` (story 109).
 *
 * @param {string}      command Command key.
 * @param {Object|null} row     Latest stored row for the command, null when unknown.
 * @return {{status: string, content: string}} SnackbarList notice fields.
 */
export function outcomeToast( command, row ) {
	const label = commandLabel( command );

	if ( ! row ) {
		return {
			status: 'info',
			content: sprintf(
				/* translators: %s: agent command label, e.g. "Review" */
				__(
					"%s finished — the result is in the post's Details on Post Reviews.",
					'postquality'
				),
				label
			),
		};
	}

	if ( isFailedRow( row ) ) {
		return {
			status: 'warning',
			content: failureMessage( command, row ),
		};
	}

	if ( command === 'rewrite' ) {
		return {
			status: 'success',
			content: __(
				'Rewrite complete — the post is saved as Pending Review.',
				'postquality'
			),
		};
	}

	if ( row.overall_score > 0 && hasReviewStatus( command ) ) {
		const firstEdit = firstTopEdit( row );
		return {
			status: 'success',
			content: firstEdit
				? sprintf(
						/* translators: 1: agent command label, e.g. "Review"; 2: the first suggested edit; 3: score 0–100 */
						__(
							'%1$s done — next: %2$s. Score %3$d.',
							'postquality'
						),
						label,
						firstEdit,
						row.overall_score
					)
				: sprintf(
						/* translators: 1: agent command label, e.g. "Review"; 2: score 0–100 */
						__( '%1$s done. Score %2$d.', 'postquality' ),
						label,
						row.overall_score
					),
		};
	}

	return {
		status: 'success',
		content: sprintf(
			/* translators: %s: agent command label, e.g. "Takeaways" */
			__( '%s complete.', 'postquality' ),
			label
		),
	};
}

/**
 * Outcome toast for a settled run: reads the post's stored rows and builds
 * the toast from the newest row of `command`. Resolves null when that row
 * is still the `processing` placeholder — the post only left the polled
 * list (pushed out of the queue or off a page), the run is not done.
 * Never rejects.
 *
 * @param {number} postId  Post ID.
 * @param {string} command Command key.
 * @return {Promise<{status: string, content: string}|null>} SnackbarList notice fields, or null for no toast.
 */
export function settledToast( postId, command ) {
	return apiFetch( { path: reviewsPath( postId ) } ).then(
		( rows ) => {
			const row = ( Array.isArray( rows ) ? rows : [] ).find(
				( r ) => r.command === command
			);
			return row && row.status === 'processing'
				? null
				: outcomeToast( command, row );
		},
		() => outcomeToast( command, null )
	);
}
