/**
 * Post Reviews table (stories 5.1 – 5.5, 5.10).
 *
 * Fetches GET post-quality/v1/posts and renders a native WP admin table
 * using the shared kit components (src/kit/): StatusBadge, ScoreBadge,
 * ProgressPills and QuotaNote, fed by the response's `viewer` block.
 * In wp-admin, core preconfigures `@wordpress/api-fetch` with the REST root
 * and nonce middleware, so no localize bridge is needed.
 *
 * Story 5.3: status chips, score band, sortable headers and 20-per-page
 * pagination — all server-side, one request per state change. The state
 * (status, min_score, max_score, orderby, order, paged) lives in the URL
 * query string so Dashboard tiles and links can deep-link to a filtered
 * view and a reload restores it.
 *
 * Story 5.4: a per-row Details toggle opens the DetailPanel; trigger
 * buttons call POST /trigger-review directly (no confirm for a single
 * run); the kit's useSingleRun hook (usePolling inside) watches the
 * list's server-derived `in_flight` field (3 s, auto-resumes after a
 * reload) and refetches the current query silently so rows update in
 * place; outcomes surface as toasts.
 *
 * Story 5.5: viewers who can run Review get a checkbox column (page-local
 * selection, cleared on any query change) and the BulkBar, which queues
 * the selected posts through the same startRun() path as a single run.
 *
 * Story 5.10: pending posts carry core's "— Pending" post-state marker
 * after the title; while Yoast is active (`yoast_active`) a display-only
 * Yoast SEO column after Score shows the item's `yoast` scores as kit
 * ScoreBadges.
 *
 * Story 173: a help button beside the Yoast SEO header explains a missing
 * score; a dash carries hover and screen-reader text, a stored 0 reads as
 * missing.
 *
 * Ticket 32: while n8n is not connected (`viewer.connected` false) a
 * persistent notice above the table names the next step — the n8n
 * Workflow page for `can_manage_settings`, an administrator otherwise —
 * and the Run / Review selected buttons are disabled. A failed single-run
 * start shows inline in the open DetailPanel, not as a toast.
 *
 * Story 109: the PostQuality meta box links here with `postquality_post`
 * (POST_PARAM): the list narrows to that post (`post_id` on GET /posts)
 * with its detail panel open; "Show all posts" clears it like any filter.
 *
 * Bug 153: the page offers only what the routes allow. A row the viewer
 * cannot edit (no `edit_link`, core's `edit_post` answer, which
 * POST /trigger-review requires) has no selection checkbox and no run
 * button in its panel; a row the viewer cannot read (`can_read` false,
 * the rule of GET /reviews/{id}) has no Details and never opens.
 *
 * Story 176: a sortable "Updated" column (`modified_display`, the later of
 * last edit and publication; `orderby=modified`) and the author's name in a
 * muted line under the title.
 *
 * PQM-56: a "Posts per page" select (20, 50, 100) in the bottom navigation,
 * remembered for the user in WordPress's preferences store
 * (post-reviews/view-prefs.js); the page address does not carry it.
 *
 * PQM-48: a "Columns" menu switches the optional columns off and on, and one
 * new optional column, Published, is off by default; the choice is remembered
 * the same way. A hidden column is not rendered, header and cells.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	Dropdown,
	Notice,
	Spinner,
	VisuallyHidden,
} from '@wordpress/components';
import { Fragment, useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { addQueryArgs, getQueryArgs, removeQueryArgs } from '@wordpress/url';

import { STATUS_NONE, postTitle } from './kit/copy';
import NotConnectedNotice from './kit/not-connected-notice';
import ProgressPills from './kit/progress-pills';
import { POSTS_PATH, canRender, inFlight, isConnected } from './kit/runs';
import ScoreBadge from './kit/score-badge';
import StatusBadge from './kit/status-badge';
import Toasts from './kit/toasts';
import useSingleRun from './kit/use-single-run';
import BulkBar from './post-reviews/bulk-bar';
import ColumnsMenu from './post-reviews/columns-menu';
import DetailPanel from './post-reviews/detail-panel';
import FilterBar from './post-reviews/filter-bar';
import Pagination from './post-reviews/pagination';
import SortableHeader from './post-reviews/sortable-header';
import useViewPrefs, {
	OPTIONAL_COLUMNS,
	publishedLimit,
} from './post-reviews/view-prefs';
import './post-reviews/style.css';

// No `processing`: placeholders never form a post's latest status (5.4), so that filter would be empty.
// `error`: a failed run's own chip (bug 141).
const STATUSES = [
	'ship',
	'needs_revision',
	'major_revision',
	'error',
	STATUS_NONE,
];
const ORDERBYS = [
	'title',
	'score',
	'status',
	'reviewed_at',
	'modified',
	'date', // PQM-48: the Published column
];

/** URL ⇄ state defaults; a param at its default is dropped from the URL. */
const DEFAULT_QUERY = {
	status: '',
	min_score: null,
	max_score: null,
	orderby: 'reviewed_at',
	order: 'desc',
	paged: 1,
	author: null, // PQM-47: a user id
	updated: '', // PQM-47: '30d' | '12m' | 'older-12m'
};
const UPDATED_VALUES = [ '30d', '12m', 'older-12m' ];
/**
 * PQM-47: the Updated filter's key in the page address. Not `updated`:
 * WordPress removes that one from every admin address as the page loads
 * (wp_removable_query_args(), wp_admin_canonical_url()), so a reload would
 * lose the filter. The REST route keeps its `updated` argument.
 */
const UPDATED_PARAM = 'last_updated';
const QUERY_KEYS = Object.keys( DEFAULT_QUERY );

/**
 * The meta box's link (story 109): one post, its panel open. Kept out of
 * DEFAULT_QUERY because the URL and the REST route name it differently
 * (`post` in state, `post_id` on GET /posts).
 */
const POST_PARAM = 'postquality_post';

function scoreParam( value ) {
	const n = parseInt( value, 10 );
	return Number.isInteger( n ) && n >= 0 && n <= 100 ? n : null;
}

function postParam( value ) {
	const n = parseInt( value, 10 );
	return Number.isInteger( n ) && n > 0 ? n : null;
}

/** Initial state from window.location — unknown values fall back to defaults, like the REST route. */
function readQueryFromUrl() {
	const args = getQueryArgs( window.location.href );
	const paged = parseInt( args.paged, 10 );

	return {
		status: STATUSES.includes( args.status ) ? args.status : '',
		min_score: scoreParam( args.min_score ),
		max_score: scoreParam( args.max_score ),
		orderby: ORDERBYS.includes( args.orderby )
			? args.orderby
			: DEFAULT_QUERY.orderby,
		order: args.order === 'asc' ? 'asc' : 'desc',
		paged: Number.isInteger( paged ) && paged > 1 ? paged : 1,
		author: postParam( args.author ),
		updated: UPDATED_VALUES.includes( args[ UPDATED_PARAM ] )
			? args[ UPDATED_PARAM ]
			: '',
		post: postParam( args[ POST_PARAM ] ),
	};
}

/**
 * Only the non-default params, as strings, for the URL and the request.
 *
 * @param {Object} query Table query state.
 * @return {Object} Params that differ from DEFAULT_QUERY.
 */
function activeParams( query ) {
	const params = {};
	QUERY_KEYS.forEach( ( key ) => {
		if ( query[ key ] !== DEFAULT_QUERY[ key ] ) {
			params[ key ] = query[ key ];
		}
	} );
	return params;
}

function writeQueryToUrl( query ) {
	const { updated, ...params } = activeParams( query );
	const url = addQueryArgs(
		// 'filter': strip the retired ?filter=needs_review deep link too.
		removeQueryArgs(
			window.location.href,
			...QUERY_KEYS,
			UPDATED_PARAM,
			POST_PARAM,
			'filter'
		),
		{
			...params,
			...( updated ? { [ UPDATED_PARAM ]: updated } : {} ),
			...( query.post ? { [ POST_PARAM ]: query.post } : {} ),
		}
	);
	window.history.replaceState( null, '', url );
}

/**
 * The REST path for a query — also the identity the polling hook keys on.
 *
 * @param {Object} query   Table query state.
 * @param {number} perPage The page size (20, 50 or 100).
 * @return {string} GET /posts path with the query's params.
 */
function restPath( query, perPage ) {
	const { paged, ...rest } = activeParams( query );
	return addQueryArgs( POSTS_PATH, {
		per_page: perPage,
		page: paged || 1,
		...rest,
		...( query.post ? { post_id: query.post } : {} ),
	} );
}

function hasActiveFilters( query ) {
	return (
		query.status !== '' ||
		query.min_score !== null ||
		query.max_score !== null ||
		query.author !== null ||
		query.updated !== '' ||
		query.post !== null
	);
}

/**
 * Yoast SEO + readability badges; one grey "—" while Yoast has no score at all.
 *
 * @param {Object}      props
 * @param {Object|null} props.yoast The item's `yoast` block (`seo`, `readability`).
 */
function YoastBadges( { yoast } ) {
	// Story 173: a stored 0 reads as missing, like null.
	const seo = yoast?.seo || null;
	const readability = yoast?.readability || null;

	if ( seo === null && readability === null ) {
		const none = __( 'No Yoast scores', 'postquality' );
		return <ScoreBadge score={ null } title={ none } srText={ none } />;
	}

	const noSeo = __( 'No Yoast SEO score', 'postquality' );
	const noReadability = __( 'No Yoast readability score', 'postquality' );

	return (
		<>
			<ScoreBadge
				score={ seo }
				label={ __( 'SEO', 'postquality' ) }
				title={
					seo === null
						? noSeo
						: __( 'Yoast SEO score', 'postquality' )
				}
				srText={ seo === null ? noSeo : undefined }
			/>
			<ScoreBadge
				score={ readability }
				label={ __( 'Readability', 'postquality' ) }
				title={
					readability === null
						? noReadability
						: __( 'Yoast readability score', 'postquality' )
				}
				srText={ readability === null ? noReadability : undefined }
			/>
		</>
	);
}

/** A missing date: a dash for the eye, "No date" for a screen reader. */
function NoDate() {
	return (
		<>
			<span aria-hidden="true">—</span>
			<VisuallyHidden>{ __( 'No date', 'postquality' ) }</VisuallyHidden>
		</>
	);
}

function PostRow( {
	item,
	isOpen,
	isAwaited,
	onToggle,
	canSelect,
	isSelected,
	onSelect,
	visible,
	onAuthor,
	showAuthor = true,
} ) {
	const detailId = `pqm-detail-${ item.post_id }`;

	return (
		<tr className="pqm-post-row">
			{ canSelect && (
				<td className="pqm-cell-select">
					{ /* A post whose review is in flight cannot be selected;
					     one the viewer cannot edit is never offered (bug 153). */ }
					{ item.edit_link && (
						<input
							type="checkbox"
							aria-label={ sprintf(
								/* translators: %s: post title */
								__( 'Select: %s', 'postquality' ),
								postTitle( item.title )
							) }
							checked={ isSelected }
							disabled={ inFlight( item ) }
							onChange={ onSelect }
						/>
					) }
				</td>
			) }
			<td className="pqm-cell-title">
				<strong>
					{ item.edit_link ? (
						<a href={ item.edit_link }>
							{ postTitle( item.title ) }
						</a>
					) : (
						postTitle( item.title )
					) }
					{ /* Core's own post-state markup, as the Posts list renders "— Draft". */ }
					{ item.wp_post_status === 'pending' && (
						<>
							{ ' — ' }
							<span className="post-state">
								{ __( 'Pending', 'postquality' ) }
							</span>
						</>
					) }
				</strong>
				{ showAuthor && item.author && (
					<span className="pqm-cell-author pqm-muted">
						{ item.author_id > 0 && onAuthor ? (
							<Button
								variant="link"
								className="pqm-author-filter"
								aria-label={ sprintf(
									/* translators: %s: author display name */
									__(
										'Show only posts by %s',
										'postquality'
									),
									item.author
								) }
								onClick={ () =>
									onAuthor( item.author_id, item.author )
								}
							>
								{ item.author }
							</Button>
						) : (
							item.author
						) }
					</span>
				) }
			</td>
			{ visible.has( 'score' ) && (
				<td className="pqm-cell-score">
					<ScoreBadge score={ item.latest_score } />
				</td>
			) }
			{ visible.has( 'yoast' ) && (
				<td className="pqm-cell-yoast">
					<YoastBadges yoast={ item.yoast } />
				</td>
			) }
			{ visible.has( 'status' ) && (
				<td className="pqm-cell-status">
					{ /* A running review shows Processing; the stored latest_*
					     (and so score, order and membership) stay its last result. */ }
					<StatusBadge
						status={
							inFlight( item ) ? 'processing' : item.latest_status
						}
					/>
				</td>
			) }
			{ visible.has( 'progress' ) && (
				<td className="pqm-cell-progress">
					<ProgressPills commands={ item.commands || [] } />
				</td>
			) }
			{ visible.has( 'updated' ) && (
				<td className="pqm-cell-updated">
					{ item.modified_display || <NoDate /> }
				</td>
			) }
			{ visible.has( 'published' ) && (
				<td className="pqm-cell-published">
					{ item.published_display || <NoDate /> }
				</td>
			) }
			{ visible.has( 'reviewed' ) && (
				<td className="pqm-cell-date">
					{ item.latest_reviewed_display || (
						<em>{ __( 'Never', 'postquality' ) }</em>
					) }
				</td>
			) }
			<td className="pqm-cell-actions">
				{ /* Closed + actively awaited: wait for the result (mockup);
				     an open panel can always be hidden again. The toggle
				     returns when the server ends the run (a result, or failed
				     after 15 minutes, bug 142). No Details for a
				     post the viewer cannot read (bug 153). */ }
				{ item.can_read && (
					<Button
						variant="secondary"
						className="pqm-details-toggle"
						aria-expanded={ isOpen }
						aria-controls={ detailId }
						disabled={ ! isOpen && isAwaited }
						onClick={ onToggle }
					>
						{ isOpen
							? __( 'Hide details', 'postquality' )
							: __( 'Details', 'postquality' ) }
					</Button>
				) }
			</td>
		</tr>
	);
}

export default function PostReviewsTable() {
	const { perPage, hidden, setPerPage, setHidden, resetColumns } =
		useViewPrefs();
	const [ query, setQuery ] = useState( readQueryFromUrl );
	const [ items, setItems ] = useState( null );
	const [ loadedKey, setLoadedKey ] = useState( '' ); // the query the items answer
	const [ total, setTotal ] = useState( 0 );
	const [ pages, setPages ] = useState( 0 );
	const [ counts, setCounts ] = useState( null );
	const [ viewer, setViewer ] = useState( null );
	const [ yoastActive, setYoastActive ] = useState( false );
	const [ isLoading, setIsLoading ] = useState( true );
	const [ error, setError ] = useState( false );

	// Story 5.4 state: the open panel and the panel's refetch version.
	// The single-run plumbing (refetch trigger, busy post, polling, toasts)
	// is the kit's useSingleRun; a run start or completion bumps the panel.
	// The meta box's link (story 109) opens its post's panel.
	const [ openPostId, setOpenPostId ] = useState( query.post );
	const [ detailVersion, setDetailVersion ] = useState( 0 );
	const bumpDetail = () => setDetailVersion( ( v ) => v + 1 );
	const {
		refreshKey,
		refetch,
		settlePending,
		awaited,
		pendingPostId,
		startRun,
		trigger,
		startError,
		dismissStartError,
		toasts,
		addToast,
		removeToast,
	} = useSingleRun( items, loadedKey, {
		onStarted: bumpDetail,
		onSettled: bumpDetail,
	} );
	// Every refreshKey change is a run refetch (polling tick or
	// post-trigger): silent — no "Updating…" announcement every 3 s.
	const seenRefreshKey = useRef( refreshKey );
	// Story 5.5: selected post ids, page-local.
	const [ selected, setSelected ] = useState( () => new Set() );
	// PQM-47: the name of the author last clicked, so the label keeps it
	// when the narrowed list comes back empty.
	const [ pickedAuthor, setPickedAuthor ] = useState( null );

	useEffect( () => {
		let cancelled = false; // a newer request supersedes this one
		const silent = seenRefreshKey.current !== refreshKey;
		seenRefreshKey.current = refreshKey;
		const path = restPath( query, perPage );

		writeQueryToUrl( query );
		if ( ! silent ) {
			setIsLoading( true );
		}

		apiFetch( { path } )
			.then( ( data ) => {
				if ( cancelled ) {
					return;
				}
				setItems( ( data && data.items ) || [] );
				setLoadedKey( path );
				setTotal( ( data && data.total ) || 0 );
				setPages( ( data && data.pages ) || 0 );
				setCounts( ( data && data.counts ) || null );
				setViewer( ( data && data.viewer ) || null );
				setYoastActive( !! ( data && data.yoast_active ) );
				setIsLoading( false );
				settlePending( refreshKey );
			} )
			.catch( () => {
				if ( cancelled ) {
					return;
				}
				// A silent (polling) failure keeps the rows; the next tick
				// retries. The busy flag never outlives its request.
				settlePending( refreshKey );
				if ( ! silent ) {
					setError( true );
				}
			} );

		return () => {
			cancelled = true;
		};
	}, [ query, perPage, refreshKey, settlePending ] );

	// Selection is page-local: any filter, sort or page change clears it.
	useEffect( () => {
		setSelected( ( prev ) => ( prev.size ? new Set() : prev ) );
	}, [ query ] );

	// A row whose review went in flight leaves the selection for good, so it
	// does not come back ticked once the review completes.
	useEffect( () => {
		if ( ! items ) {
			return;
		}
		setSelected( ( prev ) => {
			const busy = items.filter(
				( item ) => prev.has( item.post_id ) && inFlight( item )
			);
			if ( ! busy.length ) {
				return prev;
			}
			const next = new Set( prev );
			busy.forEach( ( item ) => next.delete( item.post_id ) );
			return next;
		} );
	}, [ items ] );

	// Any filter or sort change restarts at page 1.
	const setStatus = ( status ) => setQuery( { ...query, status, paged: 1 } );
	/* eslint-disable camelcase -- REST query arg names. */
	const setBand = ( min_score, max_score ) =>
		setQuery( { ...query, min_score, max_score, paged: 1 } );
	/* eslint-enable camelcase */
	const setSort = ( orderby, order ) =>
		setQuery( { ...query, orderby, order, paged: 1 } );
	const setAuthor = ( author ) => setQuery( { ...query, author, paged: 1 } );
	const pickAuthor = ( id, name ) => {
		setPickedAuthor( { id, name } );
		setAuthor( id );
	};
	const setUpdated = ( updated ) =>
		setQuery( { ...query, updated, paged: 1 } );
	const setPage = ( paged ) => setQuery( { ...query, paged } );
	// PQM-56: a new size starts at page 1; the filters and the sort stay.
	const changePerPage = ( size ) => {
		setPerPage( size );
		setQuery( { ...query, paged: 1 } );
	};
	// Also "Show all posts" for the meta box's one-post link (story 109).
	const clearFilters = () =>
		setQuery( {
			...query,
			status: '',
			min_score: null,
			max_score: null,
			author: null,
			updated: '',
			post: null,
			paged: 1,
		} );
	const showAllPosts = __( 'Show all posts', 'postquality' );
	const toggleDetails = ( postId ) =>
		setOpenPostId( ( open ) => ( open === postId ? null : postId ) );

	if ( error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ __(
					'Could not load your posts. Check that the site REST API is reachable, then reload this page.',
					'postquality'
				) }
			</Notice>
		);
	}

	if ( items === null ) {
		return (
			<p>
				<Spinner /> { __( 'Loading posts…', 'postquality' ) }
			</p>
		);
	}

	// Bulk Review (5.5): same rule as the panel's Review button.
	const canBulk = canRender( viewer, 'review' );
	const visible = new Set(
		OPTIONAL_COLUMNS.filter(
			( key ) =>
				! hidden.includes( key ) && ( yoastActive || 'yoast' !== key )
		)
	);
	// The title and Actions always show; the detail row and the empty state span what is shown.
	const columns = 2 + visible.size + ( canBulk ? 1 : 0 );
	// PQM-48: the width under which Published leaves, from the columns kept (style.css).
	const published = visible.has( 'published' )
		? publishedLimit( visible )
		: null;
	const selectable = items.filter(
		( item ) => item.edit_link && ! inFlight( item )
	);
	const selection = selectable.filter( ( item ) =>
		selected.has( item.post_id )
	);
	const allSelected =
		selectable.length > 0 && selection.length === selectable.length;
	const toggleSelect = ( postId ) =>
		setSelected( ( prev ) => {
			const next = new Set( prev );
			if ( ! next.delete( postId ) ) {
				next.add( postId );
			}
			return next;
		} );
	const toggleSelectAll = () =>
		setSelected(
			allSelected
				? new Set()
				: new Set( selectable.map( ( item ) => item.post_id ) )
		);

	// PQM-47: the active author's name, from a listed row or the last click;
	// '' after a reload to an empty list (the label then names no one).
	// PQM-69: a viewer who sees their own posts only gets no author name, link or filter.
	const showAuthor = ! viewer || viewer.can_see_others !== false;
	const authorName =
		showAuthor && query.author !== null
			? items.find( ( item ) => item.author_id === query.author )
					?.author ||
				( pickedAuthor?.id === query.author ? pickedAuthor.name : '' )
			: '';

	const sortProps = {
		orderby: query.orderby,
		order: query.order,
		onSort: setSort,
	};

	return (
		<>
			{ viewer && viewer.can_trigger && ! isConnected( viewer ) && (
				<NotConnectedNotice
					canManage={ !! viewer.can_manage_settings }
				/>
			) }
			<FilterBar
				status={ query.status }
				minScore={ query.min_score }
				maxScore={ query.max_score }
				counts={ counts }
				viewer={ viewer }
				onStatusChange={ setStatus }
				onBandChange={ setBand }
				updated={ query.updated }
				onUpdatedChange={ setUpdated }
				authorId={ showAuthor ? query.author : null }
				authorName={ authorName }
				onAuthorClear={ () => setAuthor( null ) }
			>
				<ColumnsMenu
					hidden={ hidden }
					yoastActive={ yoastActive }
					onChange={ setHidden }
					onReset={ resetColumns }
				/>
			</FilterBar>
			{ canBulk && (
				<BulkBar
					selection={ selection }
					viewer={ viewer }
					startRun={ startRun }
					onStart={ () => setSelected( new Set() ) }
				/>
			) }
			{ /* The meta box's one-post link (story 109); an empty result
			     offers the same button in the table. */ }
			{ query.post !== null && items.length > 0 && (
				<p className="pqm-show-all">
					<Button variant="link" onClick={ clearFilters }>
						{ showAllPosts }
					</Button>
				</p>
			) }
			{ /* The page's one live region. Refetches keep the current rows
			     visible; the table only dims. Toasts render outside it —
			     SnackbarList announces its own notices. */ }
			<p className="pqm-table-updating" role="status" aria-live="polite">
				{ isLoading && (
					<>
						<Spinner /> { __( 'Updating…', 'postquality' ) }
					</>
				) }
			</p>
			<Toasts toasts={ toasts } onRemove={ removeToast } />
			{ /* A focusable, labelled region so keyboard users can scroll it
			     sideways once the table hits its minimum width. */ }
			<div
				className="pqm-table-scroll"
				role="region"
				aria-label={ __( 'Posts', 'postquality' ) }
				tabIndex={ 0 }
			>
				<table
					className={ `widefat fixed striped pqm-posts-table${
						published ? ` pqm-published-${ published }` : ''
					}${ isLoading ? ' is-loading' : '' }` }
					aria-busy={ isLoading }
				>
					<thead>
						<tr>
							{ canBulk && (
								<th scope="col" className="pqm-col-select">
									<input
										type="checkbox"
										aria-label={ __(
											'Select all posts',
											'postquality'
										) }
										checked={ allSelected }
										disabled={ selectable.length === 0 }
										onChange={ toggleSelectAll }
									/>
								</th>
							) }
							<SortableHeader
								column="title"
								label={ __( 'Post', 'postquality' ) }
								className="pqm-col-title"
								{ ...sortProps }
							/>
							{ visible.has( 'score' ) && (
								<SortableHeader
									column="score"
									label={ __( 'Score', 'postquality' ) }
									className="pqm-col-score"
									{ ...sortProps }
								/>
							) }
							{ visible.has( 'yoast' ) && (
								<th
									scope="col"
									className="pqm-col-yoast"
									aria-label={ __(
										'Yoast SEO',
										'postquality'
									) }
								>
									{ __( 'Yoast SEO', 'postquality' ) }
									<Dropdown
										className="pqm-yoast-help"
										contentClassName="pqm-yoast-help-content"
										popoverProps={ { focusOnMount: true } }
										renderToggle={ ( {
											isOpen,
											onToggle,
										} ) => (
											<Button
												icon="editor-help"
												size="small"
												label={ __(
													'About missing Yoast scores',
													'postquality'
												) }
												aria-expanded={ isOpen }
												onClick={ onToggle }
											/>
										) }
										renderContent={ () => (
											<>
												<p>
													{ __(
														'A dash means Yoast has stored no score for this post. Yoast stores its scores when the post is updated in the editor while Yoast is active. To get them, open the post in the editor and update it.',
														'postquality'
													) }
												</p>
												<p>
													{ __(
														'SEO — beside a readability score usually means the post has no focus keyphrase. Set one in the editor, then update the post.',
														'postquality'
													) }
												</p>
											</>
										) }
									/>
								</th>
							) }
							{ visible.has( 'status' ) && (
								<SortableHeader
									column="status"
									label={ __( 'Status', 'postquality' ) }
									className="pqm-col-status"
									{ ...sortProps }
								/>
							) }
							{ visible.has( 'progress' ) && (
								<th scope="col" className="pqm-col-progress">
									{ __( 'Agents run', 'postquality' ) }
								</th>
							) }
							{ visible.has( 'updated' ) && (
								<SortableHeader
									column="modified"
									label={ __( 'Updated', 'postquality' ) }
									className="pqm-col-updated"
									{ ...sortProps }
								/>
							) }
							{ visible.has( 'published' ) && (
								<SortableHeader
									column="date"
									label={ __( 'Published', 'postquality' ) }
									className="pqm-col-published"
									{ ...sortProps }
								/>
							) }
							{ visible.has( 'reviewed' ) && (
								<SortableHeader
									column="reviewed_at"
									label={ __(
										'Last reviewed',
										'postquality'
									) }
									className="pqm-col-date"
									{ ...sortProps }
								/>
							) }
							<th scope="col" className="pqm-col-actions">
								{ __( 'Actions', 'postquality' ) }
							</th>
						</tr>
					</thead>
					<tbody>
						{ items.length > 0 &&
							items.map( ( item ) => {
								// The meta box's link included (bug 153).
								const isOpen =
									openPostId === item.post_id &&
									!! item.can_read;
								const isAwaited = awaited.has( item.post_id );
								return (
									<Fragment key={ item.post_id }>
										<PostRow
											item={ item }
											isOpen={ isOpen }
											isAwaited={ isAwaited }
											onToggle={ () =>
												toggleDetails( item.post_id )
											}
											canSelect={ canBulk }
											isSelected={
												selected.has( item.post_id ) &&
												! inFlight( item )
											}
											onSelect={ () =>
												toggleSelect( item.post_id )
											}
											visible={ visible }
											onAuthor={ pickAuthor }
											showAuthor={ showAuthor }
										/>
										{ isOpen && (
											<tr
												className="pqm-expanded-row"
												id={ `pqm-detail-${ item.post_id }` }
											>
												<td colSpan={ columns }>
													<DetailPanel
														postId={ item.post_id }
														editLink={
															item.edit_link || ''
														}
														viewer={ viewer }
														busy={
															isAwaited ||
															pendingPostId ===
																item.post_id
														}
														starting={
															pendingPostId ===
															item.post_id
														}
														version={
															detailVersion
														}
														onTrigger={ (
															command
														) =>
															trigger(
																item.post_id,
																command
															)
														}
														onNotify={ addToast }
														title={ item.title }
														onDeleted={ () => {
															refetch();
															bumpDetail();
														} }
														startError={
															startError &&
															startError.postId ===
																item.post_id
																? startError.message
																: null
														}
														onDismissStartError={
															dismissStartError
														}
													/>
												</td>
											</tr>
										) }
									</Fragment>
								);
							} ) }
						{ items.length === 0 &&
							( hasActiveFilters( query ) || query.paged > 1 ? (
								<tr>
									<td
										colSpan={ columns }
										className="pqm-empty-filtered"
									>
										{ __(
											'No posts match these filters.',
											'postquality'
										) }{ ' ' }
										<Button
											variant="link"
											onClick={ clearFilters }
										>
											{ query.post !== null
												? showAllPosts
												: __(
														'Clear filters',
														'postquality'
													) }
										</Button>
									</td>
								</tr>
							) : (
								<tr>
									<td colSpan={ columns }>
										{ __(
											'No reviews found. Trigger a review to get started.',
											'postquality'
										) }
									</td>
								</tr>
							) ) }
					</tbody>
				</table>
			</div>
			<Pagination
				total={ total }
				page={ query.paged }
				pages={ pages }
				onChange={ setPage }
				perPage={ perPage }
				onPerPageChange={ changePerPage }
			/>
		</>
	);
}
