/**
 * DetailPanel (story 5.4) — the per-post detail row of Post Reviews:
 * fetches GET /reviews/{id} and renders an accessible TabPanel — Review
 * (pillar meters, top edits, actions), one tab per agent (one structured
 * ResultView, Run / Re-run), History (every stored row). Gating mirrors
 * the list's `viewer` block: a hidden command renders no button, a
 * plan-gated one a locked, focusable button (`aria-disabled`, no-op) with
 * the lock copy; the quota note sits only beside a rendered button.
 * Rewrite is a button in the Review tab's action row, never a tab (its
 * outcome lives in History and the toast). A failed run (status `error`,
 * or an empty status with an empty result — what the shipped template
 * posts) shows the stored error or "No result was returned."; it never
 * reads as success. A failed start (not connected, n8n unreachable or
 * refusing, gate / quota refusal) shows as a dismissible warning Notice
 * above the tabs (ticket 32); while n8n is not connected the Run buttons
 * are disabled. The pieces it shares with the post editor's meta box (row
 * state, running and failed notes, meta line, meters, the Review result)
 * live in src/kit/review-summary.js (story 109). On a post the viewer
 * cannot edit (no `editLink`), which POST /trigger-review refuses, no run
 * button, locked button or quota note is offered, and an empty tab reads
 * "Not run yet." without an invitation or upsell (bug 153).
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	Dashicon,
	Notice,
	Spinner,
	TabPanel,
	VisuallyHidden,
} from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import {
	COMMAND_ORDER,
	FREE_COMMANDS,
	HELD_NOTE_MANAGER,
	HELD_NOTE_OTHER,
	HELD_SUFFIX,
	HELD_TITLE_MANAGER,
	HELD_TITLE_OTHER,
	LOCKED_SUFFIX,
	LOCKED_TITLE,
	OPEN_IN_EDITOR,
	commandLabel,
	runLabel,
} from '../kit/copy';
import QuotaNote from '../kit/quota-note';
import ReviewSummary, {
	FailedNote,
	PartialReadNote,
	ResultMeta,
	RunningNote,
	rowState,
	showsStatusBadge,
} from '../kit/review-summary';
import {
	canRender,
	failureReason,
	isConnected,
	isFailedRow,
	isGated,
	isHeld,
	reviewsPath,
} from '../kit/runs';
import ScoreBadge from '../kit/score-badge';
import StatusBadge from '../kit/status-badge';
import DeleteResults from './delete-results';
import InsertBlock, { insertItems } from './insert-block';
import ResultView from './result-view';

/** Tabs: every canonical command except Rewrite, then History. */
const TAB_COMMANDS = COMMAND_ORDER.filter( ( c ) => c !== 'rewrite' );

/* ─── Small presentational pieces (the shared ones: kit/review-summary.js) ── */

function NotRunNote( { command, viewer, editLink } ) {
	let copy;
	// No invitation or upsell where no run can start (bug 153).
	if ( editLink && isGated( viewer, command ) ) {
		copy = __( 'Available with Pro.', 'postquality' );
	} else if ( editLink && isHeld( viewer, command ) ) {
		copy = viewer.can_manage_settings ? HELD_NOTE_MANAGER : HELD_NOTE_OTHER;
	} else if ( editLink && FREE_COMMANDS.includes( command ) ) {
		copy = sprintf(
			/* translators: %s: agent command label, e.g. "Takeaways" */
			__( 'Not run yet — %s is free on every plan.', 'postquality' ),
			commandLabel( command )
		);
	} else {
		copy = __( 'Not run yet.', 'postquality' );
	}
	return <p className="pqm-muted pqm-detail-note">{ copy }</p>;
}

/**
 * Whether the panel offers `command` on this post: the viewer gets its
 * button (canRender()) and may edit the post, which POST /trigger-review
 * requires (bug 153). The quota note follows the same rule.
 *
 * @param {Object|null} viewer   The list's `viewer` block.
 * @param {string}      command  Command key.
 * @param {string}      editLink Edit URL, '' when the viewer cannot edit.
 * @return {boolean} Whether to render the command's button.
 */
function canRun( viewer, command, editLink ) {
	return !! editLink && canRender( viewer, command );
}

/**
 * Trigger button for one command, gated like the viewer block says:
 * hidden, or a post the viewer cannot edit → nothing; plan-gated → a
 * locked button that stays focusable on every supported WP version
 * (`aria-disabled` + no-op, no `disabled` attribute) with a lock icon,
 * the LOCKED_TITLE tooltip and a visually-hidden LOCKED_SUFFIX in its
 * name; otherwise Run / Re-run, disabled while the post is busy
 * (busy-styled only while its start request is pending) or while n8n is
 * not connected (the page notice says why).
 *
 * @param {Object}                    props
 * @param {string}                    props.command   Command key.
 * @param {boolean}                   props.hasRun    Whether a stored row exists for the command.
 * @param {string}                    props.editLink  Edit URL, '' when the viewer cannot edit.
 * @param {Object}                    props.viewer    The list's `viewer` block.
 * @param {boolean}                   props.disabled  True while the post is busy.
 * @param {boolean}                   props.starting  True while the post's start request is pending.
 * @param {(command: string) => void} props.onTrigger Runs the command.
 */
function CommandButton( {
	command,
	hasRun,
	editLink,
	viewer,
	disabled,
	starting,
	onTrigger,
} ) {
	if ( ! canRun( viewer, command, editLink ) ) {
		return null;
	}

	if ( isGated( viewer, command ) ) {
		return (
			<Button
				variant="secondary"
				className="pqm-locked"
				aria-disabled="true"
				title={ LOCKED_TITLE }
				onClick={ ( event ) => event.preventDefault() }
			>
				<Dashicon icon="lock" aria-hidden="true" />
				{ commandLabel( command ) }
				<VisuallyHidden>{ ' ' + LOCKED_SUFFIX }</VisuallyHidden>
			</Button>
		);
	}

	if ( isHeld( viewer, command ) ) {
		return (
			<Button
				variant="secondary"
				className="pqm-locked"
				aria-disabled="true"
				title={
					viewer.can_manage_settings
						? HELD_TITLE_MANAGER
						: HELD_TITLE_OTHER
				}
				onClick={ ( event ) => event.preventDefault() }
			>
				<Dashicon icon="lock" aria-hidden="true" />
				{ commandLabel( command ) }
				<VisuallyHidden>{ ' ' + HELD_SUFFIX }</VisuallyHidden>
			</Button>
		);
	}

	return (
		<Button
			variant="secondary"
			disabled={ disabled || ! isConnected( viewer ) }
			isBusy={ starting }
			onClick={ () => onTrigger( command ) }
		>
			{ runLabel( command, hasRun ) }
		</Button>
	);
}

/* ─── Tabs ─────────────────────────────────────────────────────────── */

function ReviewTab( {
	row,
	rows,
	editLink,
	viewer,
	disabled,
	starting,
	onTrigger,
	latest,
} ) {
	const state = rowState( row );
	const anyButton =
		canRun( viewer, 'review', editLink ) ||
		canRun( viewer, 'rewrite', editLink );

	return (
		<>
			{ state === 'running' && <RunningNote command="review" /> }
			{ state === 'failed' && (
				<FailedNote row={ row } command="review" />
			) }
			{ state === 'none' && (
				<NotRunNote
					command="review"
					viewer={ viewer }
					editLink={ editLink }
				/>
			) }
			{ state === 'done' && <ReviewSummary row={ row } rows={ rows } /> }
			<div className="pqm-panel-actions">
				{ editLink && (
					<Button variant="primary" href={ editLink }>
						{ OPEN_IN_EDITOR }
					</Button>
				) }
				<CommandButton
					command="review"
					hasRun={ !! row }
					editLink={ editLink }
					viewer={ viewer }
					disabled={ disabled }
					starting={ starting }
					onTrigger={ onTrigger }
				/>
				<CommandButton
					command="rewrite"
					hasRun={ !! latest.rewrite }
					editLink={ editLink }
					viewer={ viewer }
					disabled={ disabled }
					starting={ starting }
					onTrigger={ onTrigger }
				/>
				{ anyButton && <QuotaNote viewer={ viewer } /> }
			</div>
		</>
	);
}

function AgentTab( {
	command,
	row,
	postId,
	editLink,
	viewer,
	disabled,
	starting,
	onTrigger,
	onNotify,
} ) {
	const state = rowState( row );
	// Insert into Post (story 23): a done Takeaways / Sources run with items,
	// for a viewer who may edit the post and run the agent (gated alike).
	const items =
		state === 'done' ? insertItems( command, row.result_data ) : [];
	const canInsert =
		items.length > 0 &&
		!! editLink &&
		canRender( viewer, command ) &&
		! isGated( viewer, command );

	return (
		<>
			{ state === 'running' && <RunningNote command={ command } /> }
			{ state === 'failed' && (
				<FailedNote row={ row } command={ command } />
			) }
			{ state === 'none' && (
				<NotRunNote
					command={ command }
					viewer={ viewer }
					editLink={ editLink }
				/>
			) }
			{ state === 'done' && (
				<>
					<ResultMeta row={ row } />
					<ResultView data={ row.result_data } />
					<PartialReadNote row={ row } />
				</>
			) }
			<div className="pqm-panel-actions">
				{ canInsert && (
					<InsertBlock
						postId={ postId }
						command={ command }
						count={ items.length }
						disabled={ disabled }
						onNotify={ onNotify }
					/>
				) }
				<CommandButton
					command={ command }
					hasRun={ !! row }
					editLink={ editLink }
					viewer={ viewer }
					disabled={ disabled }
					starting={ starting }
					onTrigger={ onTrigger }
				/>
				{ canRun( viewer, command, editLink ) && (
					<QuotaNote viewer={ viewer } />
				) }
			</div>
		</>
	);
}

function HistoryTab( { rows, editLink } ) {
	if ( rows.length === 0 ) {
		return (
			<p className="pqm-muted pqm-detail-note">
				{ /* No invitation where no run can start (bug 153). */ }
				{ editLink
					? __(
							'No reviews found. Trigger a review to get started.',
							'postquality'
						)
					: __( 'Not run yet.', 'postquality' ) }
			</p>
		);
	}

	return (
		<ul className="pqm-run-history">
			{ rows.map( ( row ) => (
				<li key={ row.id }>
					<span className="pqm-run-history-cmd">
						{ commandLabel( row.command ) }
					</span>
					{ row.overall_score > 0 && (
						<ScoreBadge score={ row.overall_score } />
					) }
					{ showsStatusBadge( row ) && (
						<StatusBadge
							status={ isFailedRow( row ) ? 'error' : row.status }
						/>
					) }
					<span className="pqm-muted">
						{ row.reviewed_at_display || row.reviewed_at }
					</span>
					{ /* Bug 141: every failed run says why, Rewrite included. */ }
					{ isFailedRow( row ) && failureReason( row ) && (
						<span className="pqm-muted pqm-run-history-reason">
							{ failureReason( row ) }
						</span>
					) }
				</li>
			) ) }
		</ul>
	);
}

/* ─── Panel ────────────────────────────────────────────────────────── */

/**
 * @param {Object}                                    props
 * @param {number}                                    props.postId              Post whose reviews to show.
 * @param {string}                                    props.editLink            Edit URL, '' when the viewer cannot edit.
 * @param {Object}                                    props.viewer              The list's `viewer` block.
 * @param {boolean}                                   props.busy                True while the post is awaited or a trigger is pending.
 * @param {boolean}                                   props.starting            True while the post's start request is pending.
 * @param {number}                                    props.version             Bump to refetch (a run completed or started).
 * @param {(command: string) => void}                 props.onTrigger           Runs the command.
 * @param {(content: string, status: string) => void} props.onNotify            The page's toast (Insert into Post).
 * @param {string|null}                               props.startError          This post's failed-start message, null when none.
 * @param {() => void}                                props.onDismissStartError Closes the failed-start notice.
 * @param {string}                                    [props.title]             The post's title, named in the delete confirmation (PQM-52).
 * @param {() => void}                                [props.onDeleted]         Called after the post's results were deleted (PQM-52).
 */
export default function DetailPanel( {
	postId,
	editLink,
	viewer,
	busy,
	starting,
	version,
	onTrigger,
	onNotify,
	startError,
	onDismissStartError,
	title,
	onDeleted,
} ) {
	const [ rows, setRows ] = useState( null );
	const [ error, setError ] = useState( false );
	// PQM-52: "Delete results" goes away with the rows it deleted, and the
	// Modal hands focus back to it first; once the rows reloaded, focus goes
	// to the panel instead of falling back to the top of the page.
	const panelRef = useRef( null );
	const refocus = useRef( false );

	useEffect( () => {
		if ( refocus.current && rows !== null ) {
			refocus.current = false;
			if ( panelRef.current && panelRef.current.isConnected ) {
				panelRef.current.focus();
			}
		}
	}, [ rows ] );

	const deleted = () => {
		refocus.current = true;
		if ( onDeleted ) {
			onDeleted();
		}
	};

	useEffect( () => {
		let cancelled = false;

		apiFetch( { path: reviewsPath( postId ) } )
			.then( ( data ) => {
				if ( ! cancelled ) {
					setRows( Array.isArray( data ) ? data : [] );
					setError( false );
				}
			} )
			.catch( () => {
				if ( ! cancelled ) {
					setError( true );
				}
			} );

		return () => {
			cancelled = true;
		};
	}, [ postId, version ] );

	if ( error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ __(
					"Could not load this post's reviews. Reload the page and try again.",
					'postquality'
				) }
			</Notice>
		);
	}

	if ( rows === null ) {
		return (
			<p className="pqm-detail-note">
				<Spinner /> { __( 'Loading reviews…', 'postquality' ) }
			</p>
		);
	}

	// Rows arrive newest first: the first row per command is its latest.
	const latest = {};
	rows.forEach( ( row ) => {
		if ( ! latest[ row.command ] ) {
			latest[ row.command ] = row;
		}
	} );

	const tabs = [
		...TAB_COMMANDS.map( ( command ) => ( {
			name: command,
			title:
				rowState( latest[ command ] ) === 'done' ? (
					<>
						<span className="pqm-tab-done" aria-hidden="true">
							{ '✓ ' }
						</span>
						{ commandLabel( command ) }
						<VisuallyHidden>
							{ ' ' + __( '(has a result)', 'postquality' ) }
						</VisuallyHidden>
					</>
				) : (
					commandLabel( command )
				),
		} ) ),
		{
			name: 'history',
			title: sprintf(
				/* translators: %d: number of stored review rows */
				__( 'History (%d)', 'postquality' ),
				rows.length
			),
		},
	];

	return (
		<div className="pqm-detail-panel" ref={ panelRef } tabIndex={ -1 }>
			{ startError && (
				<Notice
					status="warning"
					className="pqm-start-error"
					isDismissible
					onRemove={ onDismissStartError }
				>
					{ startError }
				</Notice>
			) }
			<TabPanel className="pqm-detail-tabs" tabs={ tabs }>
				{ ( tab ) => {
					if ( tab.name === 'history' ) {
						return (
							<HistoryTab rows={ rows } editLink={ editLink } />
						);
					}
					if ( tab.name === 'review' ) {
						return (
							<ReviewTab
								row={ latest.review }
								rows={ rows }
								latest={ latest }
								editLink={ editLink }
								viewer={ viewer }
								disabled={ busy }
								starting={ starting }
								onTrigger={ onTrigger }
							/>
						);
					}
					return (
						<AgentTab
							command={ tab.name }
							row={ latest[ tab.name ] }
							postId={ postId }
							editLink={ editLink }
							viewer={ viewer }
							disabled={ busy }
							starting={ starting }
							onTrigger={ onTrigger }
							onNotify={ onNotify }
						/>
					);
				} }
			</TabPanel>
			{ /* PQM-52: apart from the run buttons; only where the viewer may edit the post. */ }
			{ editLink && rows.length > 0 && (
				<div className="pqm-panel-danger">
					<DeleteResults
						postId={ postId }
						title={ title }
						disabled={ busy }
						onNotify={ onNotify }
						onDeleted={ deleted }
					/>
				</div>
			) }
		</div>
	);
}
