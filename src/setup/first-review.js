/**
 * FirstReview (story 36) — the setup's last step: pick a published post,
 * run its review from the dialog and wait for the result. The run goes
 * through the one trigger path (requestRun(), POST /trigger-review: gate,
 * quota, the `processing` row); the wait is the kit's useReviewWait (story
 * 109): it polls GET /reviews/{id} at the kit's pace until the post's newest
 * review row leaves `processing`, and gives up three minutes (the wait's
 * own limit, kept here for its diagnostic; the 15-minute rule of bug 142
 * applies to the post like any other) after the run started, counted from
 * the `processing` row's `reviewed_at`, so a reopened dialog does not wait
 * afresh for a run that started long ago (story 2, goal b). Giving up names where the review went
 * and the site address n8n must reach to send the result back. A scored
 * result calls `onComplete` (POST /setup { complete: true }); a failed run
 * says where to look and leaves the step open.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	ComboboxControl,
	Notice,
	Spinner,
} from '@wordpress/components';
import {
	createInterpolateElement,
	useEffect,
	useState,
} from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

import { postTitle, statusLabel } from '../kit/copy';
import {
	POSTS_PATH,
	failureMessage,
	inFlight,
	isFailedRow,
	requestRun,
} from '../kit/runs';
import ScoreBadge from '../kit/score-badge';
import useReviewWait from '../kit/use-review-wait';

// Story 171: the newest published posts the viewer may edit; typing searches
// every other one on the server.
const PICK_SIZE = 20;
const PICK_ARGS = {
	post_status: 'publish',
	orderby: 'date',
	order: 'desc',
	editable: 1,
	per_page: PICK_SIZE,
};
// How long the typing must pause before a search goes out.
const SEARCH_PAUSE = 300;

/**
 * The post list request: the newest first, or the posts whose title holds `search`.
 *
 * @param {string=} search Text typed in the picker.
 * @return {string} Request path.
 */
const pickPath = ( search = '' ) =>
	addQueryArgs( POSTS_PATH, search ? { ...PICK_ARGS, search } : PICK_ARGS );

// A review already running: asked apart, as it may not be among the newest.
const RUNNING_PATH = addQueryArgs( POSTS_PATH, {
	...PICK_ARGS,
	in_flight: 'review',
	per_page: 1,
} );

/**
 * A listed post as a picker option: the label is the decoded title exactly
 * as the server matched it (the control filters on it, and shows titles
 * starting with the typed text first, then titles containing it, each group
 * newest first); the date and author ride along for the row only.
 *
 * @param {Object} item GET /posts item.
 * @return {Object} Option.
 */
const toOption = ( item ) => ( {
	value: String( item.post_id ),
	label: postTitle( item.title ),
	published: item.published_display || '',
	author: item.author || '',
} );

/**
 * The items of a list answer the picker may offer: published, with an edit
 * link (POST /trigger-review refuses the others, bug 153). The server already
 * filters; this stays as a guard.
 *
 * @param {Object|null} data GET /posts answer.
 * @return {Object[]} Items.
 */
const pickable = ( data ) =>
	( ( data && data.items ) || [] ).filter(
		( item ) => item.wp_post_status === 'publish' && item.edit_link
	);

/**
 * The second line of a choice: when it was published and by whom.
 *
 * @param {Object} option Picker option.
 * @return {string} Translated line, '' without a date.
 */
function metaLine( option ) {
	if ( ! option.published ) {
		return '';
	}
	return option.author
		? sprintf(
				/* translators: 1: publication date; 2: author's display name */
				__( 'Published %1$s by %2$s', 'postquality' ),
				option.published,
				option.author
			)
		: sprintf(
				/* translators: %s: publication date */
				__( 'Published %s', 'postquality' ),
				option.published
			);
}

/**
 * One row of the list: the title shortened on one line (the whole title on
 * hover), then the date and author in the muted style.
 *
 * @param {Object} props
 * @param {Object} props.item Picker option.
 * @return {Element} The row.
 */
function PickRow( { item } ) {
	const meta = metaLine( item );
	return (
		<span
			className="pqm-setup-pick-row"
			title={ meta ? `${ item.label }\n${ meta }` : item.label }
		>
			<span className="pqm-setup-pick-title">{ item.label }</span>
			{ meta && <span className="pqm-muted">{ meta }</span> }
		</span>
	);
}

/**
 * The give-up line: where the review went, where n8n must send the result
 * back, and the two places to look. Without a webhook URL (the step needs
 * one, so it should not happen) the first clause is left out.
 *
 * @param {string} webhookUrl The n8n Webhook URL the review was sent to.
 * @param {string} restUrl    The site's REST root n8n sends results to.
 * @return {string} Translated message.
 */
function gaveUpText( webhookUrl, restUrl ) {
	const way = webhookUrl
		? sprintf(
				/* translators: 1: n8n Webhook URL the review was sent to; 2: the site's REST address n8n sends the result back to */
				__(
					'No result came back within 3 minutes. The review was sent to %1$s; n8n sends the result back to %2$s, which it must be able to reach — a local, private or password-protected site cannot be called back.',
					'postquality'
				),
				webhookUrl,
				restUrl
			)
		: sprintf(
				/* translators: %s: the site's REST address n8n sends the result back to */
				__(
					'No result came back within 3 minutes. n8n sends the result back to %s, which it must be able to reach — a local, private or password-protected site cannot be called back.',
					'postquality'
				),
				restUrl
			);
	return `${ way } ${ __(
		'Open Executions in n8n to see where the review stopped, or use Test again on the n8n Workflow page: it checks the way back in a few seconds.',
		'postquality'
	) }`;
}

/**
 * @param {Object}                props
 * @param {boolean}               props.connected  Whether a webhook URL is stored.
 * @param {string}                props.webhookUrl The stored n8n Webhook URL.
 * @param {string}                props.restUrl    The site's REST root (GET /setup).
 * @param {string=}               props.urlStep    Title of the step that saves the URL on this path (bug 144).
 * @param {(row: Object) => void} props.onComplete Called once with the scored row.
 * @return {Element} The first-review step body.
 */
export default function FirstReview( {
	connected,
	webhookUrl,
	restUrl,
	urlStep,
	onComplete,
} ) {
	// The options of the query last answered; `null` until the first load.
	const [ posts, setPosts ] = useState( null );
	const [ loadError, setLoadError ] = useState( '' );
	const [ postId, setPostId ] = useState( 0 );
	// The chosen post's option, kept so it stays offered when a search leaves it out.
	const [ chosen, setChosen ] = useState( null );
	// What the owner typed, the query `posts` answers, and the search state.
	const [ typed, setTyped ] = useState( '' );
	const [ shown, setShown ] = useState( '' );
	const [ searching, setSearching ] = useState( false );
	const [ searchFailed, setSearchFailed ] = useState( false );
	// idle → starting → waiting → done | failed | gaveup
	const [ phase, setPhase ] = useState( 'idle' );
	const [ startError, setStartError ] = useState( '' );
	const [ row, setRow ] = useState( null );

	useEffect( () => {
		if ( ! connected ) {
			return;
		}
		Promise.all( [
			apiFetch( { path: pickPath() } ),
			// A failed look for a running review is a failed load: Run must not
			// start a second paid run beside one that may be in flight.
			apiFetch( { path: RUNNING_PATH } ),
		] ).then(
			( [ data, running ] ) => {
				const published = pickable( data );
				setPosts( published.map( toOption ) );
				// A review already running (started before the dialog was
				// closed or left): pick its post and keep waiting, so Run
				// stays off and no second paid run starts. It may not be
				// among the newest.
				const inProgress = pickable( running ).find( ( item ) =>
					inFlight( item, 'review' )
				);
				if ( inProgress ) {
					setPostId( inProgress.post_id );
					setChosen( toOption( inProgress ) );
					setPhase( 'waiting' );
					return;
				}
				if ( published.length ) {
					setPostId( published[ 0 ].post_id );
					setChosen( toOption( published[ 0 ] ) );
				}
			},
			( err ) => {
				setPosts( [] );
				setLoadError(
					( err && err.message ) ||
						__(
							'Could not load your posts. Reload the page and try again.',
							'postquality'
						)
				);
			}
		);
	}, [ connected ] );

	// Typing: one search per pause; an answer that no longer matches the
	// text is dropped. A failed search keeps the list and the chosen post.
	const loaded = posts !== null;
	useEffect( () => {
		if ( ! loaded || typed === shown ) {
			setSearching( false );
			setSearchFailed( false );
			return undefined;
		}
		let stale = false;
		setSearching( true );
		const timer = setTimeout( () => {
			apiFetch( { path: pickPath( typed ) } ).then(
				( data ) => {
					if ( stale ) {
						return;
					}
					setPosts( pickable( data ).map( toOption ) );
					setShown( typed );
					setSearchFailed( false );
					setSearching( false );
				},
				() => {
					if ( stale ) {
						return;
					}
					setSearchFailed( true );
					setSearching( false );
				}
			);
		}, SEARCH_PAUSE );
		return () => {
			stale = true;
			clearTimeout( timer );
		};
	}, [ loaded, typed, shown ] );

	// The hook keeps the latest handlers, so onComplete never restarts the wait.
	useReviewWait( postId, phase === 'waiting', {
		onGiveUp: () => setPhase( 'gaveup' ),
		onSettled: ( latest ) => {
			setRow( latest );
			if ( isFailedRow( latest ) ) {
				setPhase( 'failed' );
				return;
			}
			setPhase( 'done' );
			onComplete( latest );
		},
	} );

	if ( ! connected ) {
		return (
			<Notice status="warning" isDismissible={ false }>
				{ urlStep
					? sprintf(
							/* translators: %s: title of the setup step that saves the webhook URL, e.g. "Set up the workflow" */
							__(
								'Save the production URL in the “%s” step first — the review is sent to it.',
								'postquality'
							),
							urlStep
						)
					: __(
							'Save the production URL first — the review is sent to it.',
							'postquality'
						) }
			</Notice>
		);
	}

	if ( posts === null ) {
		return <Spinner />;
	}

	if ( loadError ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ loadError }
			</Notice>
		);
	}

	if ( posts.length === 0 && shown === '' && typed === '' && ! chosen ) {
		return (
			<Notice status="warning" isDismissible={ false }>
				{ __(
					'No published posts yet. Publish a post, then come back to run its first review.',
					'postquality'
				) }
			</Notice>
		);
	}

	const running = phase === 'starting' || phase === 'waiting';

	// The results, plus the chosen post when the last search left it out;
	// while a review runs no other post can be picked (the control has no
	// `disabled` prop, only per-option ones).
	const options = (
		chosen && ! posts.some( ( o ) => o.value === chosen.value )
			? [ ...posts, chosen ]
			: posts
	).map( ( o ) => ( running ? { ...o, disabled: true } : o ) );

	// One status line for the picker: the first of these that applies.
	let pickStatus = '';
	if ( searching ) {
		pickStatus = __( 'Searching…', 'postquality' );
	} else if ( searchFailed ) {
		pickStatus = __(
			'The posts could not be loaded. Check your connection, then type again.',
			'postquality'
		);
	} else if ( shown && posts.length === 0 ) {
		pickStatus = sprintf(
			/* translators: %s: the text typed in the post picker */
			__( 'No published post matches “%s”.', 'postquality' ),
			shown
		);
	} else if ( shown && posts.length >= PICK_SIZE ) {
		pickStatus = sprintf(
			/* translators: %d: how many matches the list shows, 20 */
			__(
				'Showing the %d newest matches. Type more of the title to narrow it down.',
				'postquality'
			),
			PICK_SIZE
		);
	} else if ( ! shown && posts.length >= PICK_SIZE ) {
		pickStatus = sprintf(
			/* translators: %d: how many posts the list shows, 20 */
			__(
				'Showing the %d newest. Type part of a title to find any other post.',
				'postquality'
			),
			PICK_SIZE
		);
	}

	const run = () => {
		setPhase( 'starting' );
		setStartError( '' );
		setRow( null );
		requestRun( postId, 'review' ).then( ( { ok, message } ) => {
			setPhase( ok ? 'waiting' : 'idle' );
			setStartError( ok ? '' : message );
		} );
	};

	return (
		<>
			<p>
				{ __(
					'Pick a published post, or type part of its title to find it, and run its review. It usually takes a minute or two; this dialog waits for the score.',
					'postquality'
				) }
			</p>
			<div className="pqm-setup-run">
				<ComboboxControl
					label={ __( 'Post', 'postquality' ) }
					value={ postId ? String( postId ) : null }
					options={ options }
					onChange={ ( value ) => {
						const option = options.find(
							( o ) => o.value === value
						);
						if ( running || ! option ) {
							return;
						}
						setPostId( Number( value ) );
						setChosen( option );
					} }
					onFilterValueChange={ setTyped }
					allowReset={ false }
					__experimentalRenderItem={ PickRow }
					__nextHasNoMarginBottom
				/>
				<Button
					variant="primary"
					onClick={ run }
					disabled={ running || ! postId }
					isBusy={ running }
				>
					{ __( 'Run Review', 'postquality' ) }
				</Button>
			</div>
			<p className="pqm-setup-help pqm-setup-pick-status" role="status">
				{ pickStatus }
			</p>

			{ running && (
				<p className="pqm-setup-waiting" role="status">
					<Spinner />
					{ __( 'Review running in n8n…', 'postquality' ) }
				</p>
			) }

			{ startError && (
				<Notice status="error" isDismissible={ false }>
					{ startError }
				</Notice>
			) }

			{ phase === 'done' && row && (
				<p className="pqm-setup-score" role="status">
					{ createInterpolateElement(
						sprintf(
							/* translators: %s: status label, e.g. "Needs revision"; <score /> is the score badge */
							__(
								'Review complete — see what would make this post stronger in Post Reviews. Score <score />, %s.',
								'postquality'
							),
							statusLabel( row.status )
						),
						{ score: <ScoreBadge score={ row.overall_score } /> }
					) }
				</p>
			) }

			{ phase === 'failed' && (
				<Notice status="error" isDismissible={ false }>
					{ failureMessage( 'review', row ) }
				</Notice>
			) }

			{ phase === 'gaveup' && (
				<Notice status="warning" isDismissible={ false }>
					{ gaveUpText( webhookUrl, restUrl ) }
				</Notice>
			) }
		</>
	);
}
