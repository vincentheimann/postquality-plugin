/**
 * Dashboard (story 5.6, DESIGN.md D3 / F1) — answers "what should I fix
 * next?": stat tiles that deep-link to Post Reviews chips, the Fix-next
 * queue, the average-score sparkline and the contextual nudges.
 *
 * Data: the queue is GET /posts?orderby=priority&per_page=5 (its items,
 * `in_flight`, `viewer` and `counts` — the tiles' numbers); GET /dashboard
 * adds the average, the 8-week trend, the nudge flags and the feedback
 * card's data (story 79, src/dashboard/feedback.js). A queue Review
 * runs through the same trigger + polling + toast path as Post Reviews
 * (src/kit/use-single-run.js); a failed start shows inline in its queue
 * row (ticket 32).
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	Card,
	CardBody,
	CardHeader,
	Notice,
	Spinner,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

import FeedbackCard from './dashboard/feedback';
import FixNextQueue from './dashboard/fix-next-queue';
import Sparkline from './dashboard/sparkline';
import StatTiles from './dashboard/stat-tiles';
import './dashboard/style.css';
import YourPosts from './dashboard/your-posts';
import { POSTS_PATH, canRender } from './kit/runs';
import Toasts from './kit/toasts';
import useSingleRun from './kit/use-single-run';

const QUEUE_SIZE = 5;
const QUEUE_PATH = addQueryArgs( POSTS_PATH, {
	orderby: 'priority',
	per_page: QUEUE_SIZE,
} );
// PQM-30: the viewer's own posts, chosen by the server from the signed-in user.
const OWN_PATH = addQueryArgs( POSTS_PATH, {
	mine: 1,
	reviewed: 1,
	orderby: 'priority',
	per_page: QUEUE_SIZE,
} );
const DASHBOARD_PATH = '/post-quality/v1/dashboard';

function Loading() {
	return (
		<p>
			<Spinner /> { __( 'Loading dashboard…', 'postquality' ) }
		</p>
	);
}

/**
 * Not connected: only the call to action; the button only for admins.
 *
 * @param {Object}  props
 * @param {boolean} props.canManage Whether the viewer may open the n8n Workflow page.
 */
function ConnectCard( { canManage } ) {
	return (
		<Card className="pqm-dash-card">
			<CardBody>
				<h2 className="pqm-dash-heading">
					{ __( 'Connect n8n to start reviewing', 'postquality' ) }
				</h2>
				{ canManage ? (
					<>
						<p>
							{ __(
								'Import the pre-configured workflow into n8n and connect it to this site — about 10 minutes, one time.',
								'postquality'
							) }
						</p>
						<Button
							variant="primary"
							href="admin.php?page=postquality-workflow"
						>
							{ __( 'Set up the n8n workflow', 'postquality' ) }
						</Button>
					</>
				) : (
					<p>
						{ __(
							'Reviews start once an administrator connects the n8n workflow to this site.',
							'postquality'
						) }
					</p>
				) }
			</CardBody>
		</Card>
	);
}

/**
 * The rows the polling watches: the queue's, plus the "Your posts" rows the
 * queue does not hold, so a Review started from either list is awaited.
 *
 * @param {Object|null} list The queue's data.
 * @param {Array}       own  The "Your posts" rows.
 * @return {Array|null} Rows, or null before the queue loaded.
 */
function pollItems( list, own ) {
	if ( ! list ) {
		return null;
	}
	const known = new Set( list.items.map( ( item ) => item.post_id ) );
	return [
		...list.items,
		...own.filter( ( item ) => ! known.has( item.post_id ) ),
	];
}

export default function Dashboard() {
	const [ dash, setDash ] = useState( null );
	const [ list, setList ] = useState( null ); // { items, counts, viewer }
	const [ own, setOwn ] = useState( [] ); // PQM-30: the "Your posts" rows
	const [ error, setError ] = useState( false );
	// The /dashboard refetch version (after each settled run: average +
	// trend move). The queue's single-run plumbing (refetch trigger, busy
	// post, polling, toasts) is the kit's useSingleRun.
	const [ dashVersion, setDashVersion ] = useState( 0 );
	const {
		refreshKey,
		settlePending,
		awaited,
		pendingPostId,
		trigger,
		startError,
		dismissStartError,
		toasts,
		removeToast,
	} = useSingleRun( pollItems( list, own ), QUEUE_PATH, {
		onSettled: () => setDashVersion( ( v ) => v + 1 ),
	} );

	// Refetch failures keep the data on screen; only a failed first load errors.
	useEffect( () => {
		let cancelled = false;
		apiFetch( { path: DASHBOARD_PATH } ).then(
			( data ) => ! cancelled && setDash( data ),
			() => ! cancelled && dashVersion === 0 && setError( true )
		);
		return () => {
			cancelled = true;
		};
	}, [ dashVersion ] );

	useEffect( () => {
		let cancelled = false;

		apiFetch( { path: QUEUE_PATH } ).then(
			( data ) => {
				if ( cancelled ) {
					return;
				}
				setList( {
					items: ( data && data.items ) || [],
					counts: ( data && data.counts ) || null,
					viewer: ( data && data.viewer ) || null,
				} );
				settlePending( refreshKey );
			},
			() => {
				if ( cancelled ) {
					return;
				}
				settlePending( refreshKey );
				if ( refreshKey === 0 ) {
					setError( true );
				}
			}
		);
		return () => {
			cancelled = true;
		};
	}, [ refreshKey, settlePending ] );

	// PQM-30: the card only on a blog with two authors or more; a failed
	// read just leaves the card out (the rest of the Dashboard is unchanged).
	const multiAuthor = !! ( dash && dash.multi_author );
	useEffect( () => {
		if ( ! multiAuthor ) {
			return undefined;
		}
		let cancelled = false;
		apiFetch( { path: OWN_PATH } ).then(
			( data ) => ! cancelled && setOwn( ( data && data.items ) || [] ),
			() => {}
		);
		return () => {
			cancelled = true;
		};
	}, [ multiAuthor, refreshKey ] );

	// Same path as a single run on Post Reviews: request, then re-arm
	// polling and refetch so the row switches to Processing.
	const review = ( postId ) => trigger( postId, 'review' );

	if ( error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ __(
					'Could not load the dashboard. Check that the site REST API is reachable, then reload this page.',
					'postquality'
				) }
			</Notice>
		);
	}

	if ( ! dash ) {
		return <Loading />;
	}

	// The feedback card (story 79) is on every Dashboard a viewer can open,
	// the not-yet-connected one included.
	if ( ! dash.connected ) {
		return (
			<>
				<ConnectCard canManage={ !! dash.can_manage_settings } />
				<FeedbackCard feedback={ dash.feedback } />
			</>
		);
	}

	if ( ! list ) {
		return <Loading />;
	}

	const { counts, viewer } = list;
	const canReview = canRender( viewer, 'review' );
	const queue = list.items.filter(
		( item ) => item.latest_status !== 'ship'
	);
	// The notice says to click Review below: only when a queued post offers it (bug 153).
	const canReviewQueued =
		canReview && queue.some( ( item ) => item.edit_link );
	const total = counts ? counts.all : 0;
	const analyzed = counts ? counts.all - counts.none : 0;

	let empty = null;
	if ( total === 0 ) {
		empty = __(
			'No published or pending posts yet. Publish a post to start reviewing.',
			'postquality'
		);
	} else if ( queue.length === 0 ) {
		empty = __(
			'Nothing to fix next — every analyzed post is ready to ship.',
			'postquality'
		);
	}

	// One first-run message (bug 144): while the n8n workflow needs attention
	// the yellow welcome notice above the app says so, and this one stays away.
	return (
		<div className="pqm-dashboard">
			{ total > 0 &&
				analyzed === 0 &&
				canReviewQueued &&
				! dash.setup_attention && (
					<Notice
						status="info"
						isDismissible={ false }
						className="pqm-dash-notice"
					>
						<strong>
							{ __(
								'You are all set — run your first review.',
								'postquality'
							) }
						</strong>{ ' ' }
						{ __(
							'Pick a post below and click Review. The score, issues and suggested edits land here in about a minute.',
							'postquality'
						) }
					</Notice>
				) }

			<StatTiles average={ dash.average_score } counts={ counts } />

			<YourPosts
				multiAuthor={ multiAuthor }
				items={ own }
				canReview={ canReview }
				isBusy={ ( postId ) =>
					awaited.has( postId ) || pendingPostId === postId
				}
				isStarting={ ( postId ) => pendingPostId === postId }
				onReview={ review }
				startError={ startError }
				onDismissStartError={ dismissStartError }
			/>

			<Card className="pqm-dash-card">
				<CardHeader>
					<h2 className="pqm-dash-heading">
						{ __( 'Fix next', 'postquality' ) }
					</h2>
				</CardHeader>
				<CardBody>
					{ empty ? (
						<p className="pqm-muted pqm-queue-empty">{ empty }</p>
					) : (
						<FixNextQueue
							items={ queue }
							canReview={ canReview }
							isBusy={ ( postId ) =>
								awaited.has( postId ) ||
								pendingPostId === postId
							}
							isStarting={ ( postId ) =>
								pendingPostId === postId
							}
							onReview={ review }
							startError={ startError }
							onDismissStartError={ dismissStartError }
						/>
					) }
				</CardBody>
			</Card>

			<Card className="pqm-dash-card">
				<CardHeader>
					<h2 className="pqm-dash-heading">
						{ sprintf(
							/* translators: %d: number of weeks */
							__(
								'Average score — last %d weeks',
								'postquality'
							),
							( dash.trend || [] ).length
						) }
					</h2>
				</CardHeader>
				<CardBody>
					<Sparkline trend={ dash.trend || [] } />
				</CardBody>
			</Card>

			{ dash.cron_nudge && (
				<Notice
					status="info"
					isDismissible={ false }
					className="pqm-dash-notice"
					actions={ [
						{
							label: __(
								'Enable scheduled reviews',
								'postquality'
							),
							url: 'admin.php?page=postquality-settings#pqm-cron-settings',
							variant: 'primary',
						},
						{
							label: __( 'Dismiss', 'postquality' ),
							url: dash.cron_nudge_dismiss_url,
						},
					] }
				>
					<strong>
						{ __( 'Let reviews run themselves.', 'postquality' ) }
					</strong>{ ' ' }
					{ __(
						'Scheduled reviews keep scoring your back catalog automatically — you pick the frequency and batch size.',
						'postquality'
					) }
				</Notice>
			) }

			<FeedbackCard feedback={ dash.feedback } />

			<Toasts toasts={ toasts } onRemove={ removeToast } />
		</div>
	);
}
