/**
 * MetaBox (story 109) — the PostQuality box under the content of a post,
 * in the block editor and the Classic Editor. Top to bottom: the latest
 * Review (or its running / failed note), the quota note, one action
 * (Review, Save and review, the not-connected notice or the sentence that
 * says which posts a review runs on), the link to the post's review on
 * Post Reviews (not for a draft: Post Reviews does not list drafts).
 *
 * Data: GET /posts?post_id (its `viewer` block: gating, quota, connection,
 * never a localized snapshot) and GET /reviews/{id} (the latest Review
 * row). A run goes through the one trigger path (requestRun(), POST
 * /trigger-review); the wait is the kit's useReviewWait. A run starts only
 * on a saved draft, published or pending post (PQM-46): the block editor
 * saves first (Save and review, a new post is saved as a draft), the Classic
 * Editor asks for a save.
 *
 * PQM-82: "Delete results" (the same component, route and words as the
 * detail panel of Post Reviews, PQM-52) sits apart at the bottom, for a
 * post with stored rows and a user who may edit it (`canEdit`, printed by
 * PHP; the route checks the same). After the delete the box reads as never
 * reviewed without a reload, the live region speaks the outcome and focus
 * moves to the box (the button it came from is gone).
 */
import apiFetch from '@wordpress/api-fetch';
import { Button, Notice, Spinner, VisuallyHidden } from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

import { runLabel } from '../kit/copy';
import DeleteResults from '../post-reviews/delete-results';
import NotConnectedNotice from '../kit/not-connected-notice';
import QuotaNote from '../kit/quota-note';
import ReviewSummary, {
	FailedNote,
	RunningNote,
	rowState,
} from '../kit/review-summary';
import {
	POSTS_PATH,
	canRender,
	isConnected,
	outcomeToast,
	requestRun,
	reviewsPath,
} from '../kit/runs';
import useReviewWait from '../kit/use-review-wait';
import {
	LISTED,
	NEW_POST,
	REVIEWABLE,
	blockEditorIsNew,
	blockEditorNeedsSave,
	classicEditorDirty,
	saveBlockEditor,
	useBlockEditor,
} from './editor';
import './style.css';

/**
 * The newest Review row of a post's stored rows (newest first), or null.
 *
 * @param {unknown} rows GET /reviews/{id} reply.
 * @return {Object|null} Latest Review row.
 */
function latestReview( rows ) {
	return (
		( Array.isArray( rows ) ? rows : [] ).find(
			( row ) => row.command === 'review'
		) || null
	);
}

/**
 * @param {Object}  props
 * @param {number}  props.postId        The edited post.
 * @param {string}  props.status        Its saved status when the page loaded.
 * @param {boolean} props.isBlockEditor Whether the screen runs the block editor.
 * @param {string}  props.reviewsUrl    Post Reviews narrowed to this post, its panel open.
 * @param {boolean} props.canEdit       Whether the user may edit this post (PQM-82).
 * @param {string}  props.title         The post's saved title, named in the delete confirmation (PQM-82).
 */
export default function MetaBox( {
	postId,
	status,
	isBlockEditor,
	reviewsUrl,
	canEdit = false,
	title = '',
} ) {
	const boxRef = useRef( null );
	const editor = useBlockEditor( isBlockEditor );
	const [ viewer, setViewer ] = useState( null );
	const [ row, setRow ] = useState( null );
	// All the post's stored rows, newest first: the previous review is read from them.
	const [ rows, setRows ] = useState( [] );
	const [ loaded, setLoaded ] = useState( false );
	const [ loadError, setLoadError ] = useState( false );
	// idle → saving → starting → waiting → idle
	const [ phase, setPhase ] = useState( 'idle' );
	const [ startError, setStartError ] = useState( '' );
	const [ needsSave, setNeedsSave ] = useState( false );
	const [ outcome, setOutcome ] = useState( '' );
	// Bumped after an accepted start: the new quota and the run's `processing` row.
	const [ reloads, setReloads ] = useState( 0 );

	useEffect( () => {
		Promise.all( [
			apiFetch( {
				path: addQueryArgs( POSTS_PATH, {
					post_id: postId,
					per_page: 1,
				} ),
			} ),
			apiFetch( { path: reviewsPath( postId ) } ),
		] ).then(
			( [ list, list2 ] ) => {
				const latest = latestReview( list2 );
				setViewer( ( list && list.viewer ) || null );
				setRow( latest );
				setRows( Array.isArray( list2 ) ? list2 : [] );
				// A run in progress (when the page opened, or just started): wait for it.
				setPhase(
					rowState( latest ) === 'running' ? 'waiting' : 'idle'
				);
				setLoaded( true );
			},
			// A failed reload after a start keeps the box as it is; the wait goes on.
			() => reloads === 0 && setLoadError( true )
		);
	}, [ postId, reloads ] );

	useReviewWait( postId, phase === 'waiting', {
		onSettled: ( latest ) => {
			setRow( latest );
			// The settled row replaces the run's `processing` row; older rows stay.
			setRows( ( old ) => [
				latest,
				...old.filter(
					( r ) =>
						r.status !== 'processing' &&
						! ( latest.id !== undefined && r.id === latest.id )
				),
			] );
			setPhase( 'idle' );
			// A failed run's Notice speaks for itself.
			if ( rowState( latest ) === 'done' ) {
				setOutcome( outcomeToast( 'review', latest ).content );
			}
		},
	} );

	if ( loadError ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ __(
					"Could not load this post's reviews. Reload the page and try again.",
					'postquality'
				) }
			</Notice>
		);
	}

	if ( ! loaded ) {
		return (
			<p className="pqm-detail-note">
				<Spinner /> { __( 'Loading reviews…', 'postquality' ) }
			</p>
		);
	}

	const savedStatus = ( editor && editor.status ) || status;
	const reviewable = REVIEWABLE.includes( savedStatus );
	// A new post: the block editor's Save and review saves it as a draft first.
	const newPost = savedStatus === NEW_POST;
	const startable = reviewable || ( isBlockEditor && newPost );
	const saveFirst = !! ( editor && ( editor.dirty || newPost ) );
	const state = rowState( row );
	const busy = [ 'saving', 'starting', 'waiting' ].includes( phase );

	const run = async () => {
		setStartError( '' );
		setNeedsSave( false );
		setOutcome( '' );
		if ( isBlockEditor && blockEditorNeedsSave() ) {
			setPhase( 'saving' );
			if ( ! ( await saveBlockEditor() ) ) {
				setPhase( 'idle' );
				// A failed save leaves the editor's own message; a new post
				// the editor would not save (nothing written yet) gets ours.
				if ( blockEditorIsNew() ) {
					setStartError(
						__(
							'Add a title and some text, then run the review.',
							'postquality'
						)
					);
				}
				return;
			}
		} else if ( ! isBlockEditor && classicEditorDirty() ) {
			setNeedsSave( true );
			return;
		}
		setPhase( 'starting' );
		const { ok, message } = await requestRun( postId, 'review' );
		setPhase( ok ? 'waiting' : 'idle' );
		setStartError( ok ? '' : message );
		if ( ok ) {
			setReloads( ( count ) => count + 1 ); // Post Reviews refetches after a start too
		}
	};

	// PQM-82: the rows are gone: the box reads as never reviewed, and the
	// Modal's focus return target no longer exists, so focus goes to the box.
	const deleted = () => {
		setRow( null );
		setRows( [] );
		setStartError( '' );
		setNeedsSave( false );
		if ( boxRef.current ) {
			boxRef.current.focus();
		}
	};

	let action = null;
	if ( ! startable ) {
		action = (
			<p className="pqm-muted pqm-detail-note">
				{ newPost
					? __(
							'Save the draft first, then run the review.',
							'postquality'
						)
					: __(
							'Reviews run on drafts, and on published and pending posts.',
							'postquality'
						) }
			</p>
		);
	} else if ( ! canRender( viewer, 'review' ) ) {
		action = null; // may view reviews, not run them
	} else if ( ! isConnected( viewer ) ) {
		action = (
			<NotConnectedNotice canManage={ !! viewer.can_manage_settings } />
		);
	} else {
		action = (
			<>
				<QuotaNote viewer={ viewer } />
				<div className="pqm-meta-box-action">
					<Button
						variant="secondary"
						onClick={ run }
						disabled={ busy }
						isBusy={ phase === 'saving' || phase === 'starting' }
					>
						{ isBlockEditor && saveFirst
							? __( 'Save and review', 'postquality' )
							: runLabel( 'review', !! row ) }
					</Button>
				</div>
			</>
		);
	}

	return (
		<div className="pqm-meta-box" ref={ boxRef } tabIndex={ -1 }>
			{ /* The box's one live region: the run's progress and outcome. */ }
			<div className="pqm-meta-box-status" role="status">
				{ phase === 'waiting' && <RunningNote command="review" /> }
				{ outcome && <VisuallyHidden>{ outcome }</VisuallyHidden> }
			</div>
			{ /* While a run is awaited, only the running note shows (the Review tab's rule). */ }
			{ state === 'done' && phase !== 'waiting' && (
				<ReviewSummary row={ row } rows={ rows } />
			) }
			{ state === 'failed' && phase !== 'waiting' && (
				<FailedNote row={ row } command="review" />
			) }
			{ state === 'none' && startable && phase === 'idle' && (
				<p className="pqm-muted pqm-detail-note">
					{ __( 'Not reviewed yet.', 'postquality' ) }
				</p>
			) }
			{ startError && (
				<Notice
					status="warning"
					isDismissible
					onRemove={ () => setStartError( '' ) }
				>
					{ startError }
				</Notice>
			) }
			{ needsSave && (
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'Save your changes first, then run the review.',
						'postquality'
					) }
				</Notice>
			) }
			{ action }
			{ LISTED.includes( savedStatus ) && (
				<p className="pqm-meta-box-link">
					<a href={ reviewsUrl }>
						{ __( 'Open full review', 'postquality' ) }
					</a>
				</p>
			) }
			{ canEdit && rows.length > 0 && (
				<div className="pqm-panel-danger">
					<DeleteResults
						postId={ postId }
						title={ title }
						disabled={ busy }
						onNotify={ ( content ) => setOutcome( content ) }
						onDeleted={ deleted }
					/>
				</div>
			) }
		</div>
	);
}
