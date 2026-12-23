/**
 * BulkBar (story 5.5, DESIGN.md D4 / CAP-2) — "Review selected" above the
 * Post Reviews table. One confirmation Modal, then the selected posts are
 * queued from the client: one POST /trigger-review per post, strictly in
 * sequence, each awaited. The server enforces gate and quota on every
 * call, so a refusal (403 / 429 / 400 / 502 / n8n `success:false`) is
 * reported for that post and the queue moves on. Outcomes fill an inline,
 * dismissible Notice by title (owner decision 2026-10-05); completion
 * toasts still come from the table's polling (5.4).
 *
 * PQM-67: the starts are spaced, START_GAP_MS apart (the first at once), so
 * a batch never reaches the AI provider as a burst; the cron batch uses the
 * same gap (PostQuality_Cron::START_GAP). A post not sent yet reads
 * "Waiting to start" in the report, and leaving the page asks first.
 *
 * The batch captures ids and titles when it starts, so it keeps running
 * and reporting while the user filters, sorts or pages. While n8n is not
 * connected the button is disabled; the page notice says why (ticket 32).
 */
import { Button, Modal, Notice } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

import { postTitle } from '../kit/copy';
import { isConnected } from '../kit/runs';

/** PQM-67: milliseconds between two starts of a batch, at most six a minute. */
export const START_GAP_MS = 10000;

/** PQM-56: from this many posts the confirmation also says how long the starts take. */
const LONG_BATCH = 30;

/**
 * "{title}: Review requested", "{title}: {server message}", for the post
 * being sent "{title}: Requesting…" and for a post not sent yet
 * "{title}: Waiting to start".
 *
 * @param {Object} result `{ title, sent, ok, message }` for one post; `ok` is undefined until the server answers.
 * @return {string} Translated report line.
 */
function outcomeLine( result ) {
	let outcome = result.message;
	if ( ! result.sent ) {
		outcome = __( 'Waiting to start', 'postquality' );
	} else if ( result.ok === undefined ) {
		outcome = __( 'Requesting…', 'postquality' );
	} else if ( result.ok ) {
		outcome = __( 'Review requested', 'postquality' );
	}
	return sprintf(
		/* translators: 1: post title; 2: outcome, e.g. "Review requested", "Waiting to start" or the server's refusal message */
		__( '%1$s: %2$s', 'postquality' ),
		postTitle( result.title ),
		outcome
	);
}

/**
 * PQM-56: "Requesting all of them takes about N minutes." — the gaps between
 * the starts of `count` posts (the first starts at once), rounded up.
 *
 * @param {number} count Posts in the batch.
 * @return {string} Translated sentence.
 */
function batchMinutes( count ) {
	const minutes = Math.ceil( ( ( count - 1 ) * START_GAP_MS ) / 60000 );
	return sprintf(
		/* translators: %d: minutes the starts of the batch take, one every 10 seconds */
		_n(
			'Requesting all of them takes about %d minute.',
			'Requesting all of them takes about %d minutes.',
			minutes,
			'postquality'
		),
		minutes
	);
}

/**
 * Resolves after `ms` milliseconds (at once for 0 or less).
 *
 * @param {number} ms Milliseconds.
 * @return {Promise<void>} Settles after the wait.
 */
function pause( ms ) {
	return ms > 0
		? new Promise( ( resolve ) => setTimeout( resolve, ms ) )
		: Promise.resolve();
}

/**
 * @param {Object}                                                                       props
 * @param {Array}                                                                        props.selection `[{ post_id, title }]` — selected, selectable rows of the current page.
 * @param {Object}                                                                       props.viewer    The list's `viewer` block (quota, connected).
 * @param {(postId: number, command: string) => Promise<{ok: boolean, message: string}>} props.startRun  From the kit's useSingleRun (src/kit/use-single-run.js) — requestRun() plus polling re-arm; never rejects.
 * @param {() => void}                                                                   props.onStart   Called when a batch starts (clears the selection).
 */
export default function BulkBar( { selection, viewer, startRun, onStart } ) {
	const [ confirming, setConfirming ] = useState( false );
	const [ running, setRunning ] = useState( false );
	// The whole batch, in order; an entry gets `sent` when its request
	// leaves, `ok` and `message` when the server answers.
	const [ results, setResults ] = useState( [] );
	const count = selection.length;
	const quota = viewer && viewer.quota;
	const sent = results.filter( ( r ) => r.sent ).length;

	// PQM-67: posts not sent yet are lost if the page closes; ask first.
	useEffect( () => {
		if ( ! running ) {
			return undefined;
		}
		const ask = ( event ) => {
			event.preventDefault();
			event.returnValue = '';
		};
		window.addEventListener( 'beforeunload', ask );
		return () => window.removeEventListener( 'beforeunload', ask );
	}, [ running ] );

	const run = async () => {
		/* eslint-disable camelcase -- REST item key. */
		const batch = selection.map( ( { post_id, title } ) => ( {
			post_id,
			title,
		} ) );
		/* eslint-enable camelcase */
		setConfirming( false );
		onStart();
		setResults( batch );
		setRunning( true );

		let lastStart = null;
		for ( const post of batch ) {
			if ( lastStart !== null ) {
				// The gap counts from the previous start: a slow answer is not waited twice.
				await pause( START_GAP_MS - ( Date.now() - lastStart ) );
			}
			lastStart = Date.now();
			const update = ( values ) =>
				setResults( ( prev ) =>
					prev.map( ( r ) =>
						r.post_id === post.post_id ? { ...r, ...values } : r
					)
				);
			update( { sent: true } );
			update( await startRun( post.post_id, 'review' ) );
		}

		setRunning( false );
	};

	let hint;
	if ( running ) {
		hint = sprintf(
			/* translators: 1: posts already requested; 2: posts in the batch */
			__(
				'Requesting reviews, one every 10 seconds — %1$d of %2$d requested. Keep this page open until all are requested.',
				'postquality'
			),
			sent,
			results.length
		);
	} else if ( count > 0 ) {
		hint = sprintf(
			/* translators: %d: number of selected posts */
			_n(
				'%d selected — one confirmation, then it is queued.',
				'%d selected — one confirmation, then they start one every 10 seconds.',
				count,
				'postquality'
			),
			count
		);
	} else {
		hint = __( 'Select posts to review them in one go.', 'postquality' );
	}

	const latest = results
		.filter( ( r ) => r.ok !== undefined )
		.slice( -1 )[ 0 ];

	return (
		<>
			<div className="pqm-table-topbar pqm-bulk-bar">
				<Button
					variant="secondary"
					disabled={
						count === 0 || running || ! isConnected( viewer )
					}
					onClick={ () => setConfirming( true ) }
				>
					{ count > 0
						? sprintf(
								/* translators: %d: number of selected posts */
								_n(
									'Review selected (%d)',
									'Review selected (%d)',
									count,
									'postquality'
								),
								count
							)
						: __( 'Review selected', 'postquality' ) }
				</Button>
				<span className="pqm-muted">{ hint }</span>
			</div>

			{ results.length > 0 && (
				<Notice
					className="pqm-bulk-report"
					status={
						results.every( ( r ) => r.ok !== false )
							? 'success'
							: 'warning'
					}
					isDismissible={ ! running }
					onRemove={ () => setResults( [] ) }
					// Announce the newest outcome only, not the whole list again.
					spokenMessage={ latest ? outcomeLine( latest ) : '' }
				>
					<ul>
						{ results.map( ( result ) => (
							<li key={ result.post_id }>
								{ outcomeLine( result ) }
							</li>
						) ) }
					</ul>
				</Notice>
			) }

			{ confirming && (
				<Modal
					title={ __( 'Review selected posts', 'postquality' ) }
					onRequestClose={ () => setConfirming( false ) }
				>
					<p>
						{ sprintf(
							/* translators: %d: number of selected posts */
							_n(
								'%d post will be queued for review.',
								'%d posts will be queued for review, one every 10 seconds, so your AI provider is not asked for all of them at once. Keep this page open until all are requested.',
								count,
								'postquality'
							),
							count
						) }
					</p>
					{ count > LONG_BATCH && <p>{ batchMinutes( count ) }</p> }
					{ quota && (
						<p>
							{ sprintf(
								/* translators: %d: remaining AI actions this month */
								_n(
									'%d AI action left this month. Posts past your limit are listed, not reviewed.',
									'%d AI actions left this month. Posts past your limit are listed, not reviewed.',
									quota.remaining,
									'postquality'
								),
								quota.remaining
							) }
						</p>
					) }
					<div className="pqm-confirm-actions">
						<Button
							variant="tertiary"
							onClick={ () => setConfirming( false ) }
						>
							{ __( 'Cancel', 'postquality' ) }
						</Button>
						<Button
							variant="primary"
							disabled={ count === 0 }
							onClick={ run }
						>
							{ sprintf(
								/* translators: %d: number of selected posts */
								_n(
									'Review %d post',
									'Review %d posts',
									count,
									'postquality'
								),
								count
							) }
						</Button>
					</div>
				</Modal>
			) }
		</>
	);
}
