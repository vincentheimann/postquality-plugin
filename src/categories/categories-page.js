/**
 * Categories page (PQM-40), Pro build only.
 *
 * Lists the categories the latest Categories pass proposes for published
 * posts, from GET post-quality/v1/categories/proposals, and runs the pass
 * in batches through POST post-quality/v1/categories/pass: one request per
 * batch, the server's `next_after_id` and `started_at` sent back, the
 * running totals kept here and sent with each batch (the last one ends the
 * pass with its marker row). A post that could not be read is listed with
 * its reason; "Run again for the posts not read" re-runs only those. The
 * page proposes only: nothing on it changes a post, and it has no author
 * column, count, ranking or score (North Star).
 */
import apiFetch from '@wordpress/api-fetch';
import { Button, Notice, SelectControl, Spinner } from '@wordpress/components';
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

import './style.css';

export const PROPOSALS_PATH = '/post-quality/v1/categories/proposals';
export const PASS_PATH = '/post-quality/v1/categories/pass';
const PER_PAGE = 20;

/**
 * "the title, 2 headings and 3 times in the text" from a name's `where` map.
 * @param {Object} where The name's places and counts.
 */
export function whereText( where = {} ) {
	const parts = [];
	if ( where.title ) {
		parts.push( __( 'the title', 'postquality' ) );
	}
	if ( where.headings ) {
		parts.push(
			sprintf(
				/* translators: %d: how many headings */
				_n(
					'%d heading',
					'%d headings',
					where.headings,
					'postquality'
				),
				where.headings
			)
		);
	}
	if ( where.text ) {
		parts.push(
			sprintf(
				/* translators: %d: how many times */
				_n(
					'%d time in the text',
					'%d times in the text',
					where.text,
					'postquality'
				),
				where.text
			)
		);
	}
	return parts.length > 1
		? `${ parts.slice( 0, -1 ).join( ', ' ) } ${ __(
				'and',
				'postquality'
			) } ${ parts[ parts.length - 1 ] }`
		: parts.join( '' );
}

function Row( { item } ) {
	return (
		<tr>
			<td>
				{ item.edit_link ? (
					<a href={ item.edit_link }>{ item.title }</a>
				) : (
					item.title
				) }
			</td>
			<td>{ item.term_name }</td>
			<td className="pqm-categories-names">
				{ item.names.map( ( found ) => (
					<div key={ found.name }>
						<strong>{ found.name }</strong>{ ' ' }
						<span className="pqm-categories-where">
							{ whereText( found.where ) }
						</span>
					</div>
				) ) }
			</td>
			<td>{ item.reason }</td>
		</tr>
	);
}

export default function CategoriesPage() {
	const [ items, setItems ] = useState( [] );
	const [ next, setNext ] = useState( 0 );
	const [ categories, setCategories ] = useState( [] );
	const [ canRun, setCanRun ] = useState( false );
	const [ termId, setTermId ] = useState( 0 );
	const [ loading, setLoading ] = useState( true );
	const [ loadError, setLoadError ] = useState( false );
	const [ running, setRunning ] = useState( false );
	const [ progress, setProgress ] = useState( null ); // { read }
	const [ notRead, setNotRead ] = useState( [] );
	// Whether the last whole pass reached its end: only then may "Run again"
	// complete it (a pass stopped half-way has posts it never reached).
	const [ passEnded, setPassEnded ] = useState( false );
	const [ message, setMessage ] = useState( null ); // { status, text }
	const startedAt = useRef( '' );
	const totals = useRef( { read: 0, not_read: 0, with_proposals: 0 } );

	const load = useCallback( ( { term = 0, before = 0 } = {} ) => {
		setLoading( true );
		setLoadError( false );
		const path = addQueryArgs( PROPOSALS_PATH, {
			per_page: PER_PAGE,
			...( term ? { term_id: term } : {} ),
			...( before ? { before_id: before } : {} ),
		} );
		return apiFetch( { path } )
			.then( ( data ) => {
				setItems( ( prev ) =>
					before
						? [ ...prev, ...( data.items || [] ) ]
						: data.items || []
				);
				setNext( data.next || 0 );
				setCategories( data.categories || [] );
				setCanRun( !! data.can_run );
			} )
			.catch( () => setLoadError( true ) )
			.finally( () => setLoading( false ) );
	}, [] );

	useEffect( () => {
		load( { term: termId } );
	}, [ load, termId ] );

	/**
	 * Batches until the server says done. `only` re-runs just those posts, a
	 * batch at a time: each answer's `rest` is what is left to send.
	 * A request that fails ends the pass where it stands: the posts read so
	 * far keep their rows and no marker is written.
	 * @param {number[]|null} only Post ids to re-read, or null for the whole pass.
	 */
	const runPass = async ( only = null ) => {
		setRunning( true );
		setMessage( null );
		if ( ! only ) {
			startedAt.current = '';
			totals.current = { read: 0, not_read: 0, with_proposals: 0 };
			setNotRead( [] );
			setPassEnded( false );
		}
		let after = 0;
		let unread = [];
		let pending = only;
		if ( only ) {
			// Those posts are re-read now: they no longer count as unread.
			totals.current = { ...totals.current, not_read: 0 };
		}
		let done = false;
		try {
			while ( ! done ) {
				const data = {
					totals: totals.current,
					...( startedAt.current
						? { started_at: startedAt.current }
						: {} ),
					...( only ? { only: pending } : { after_id: after } ),
				};

				const answer = await apiFetch( {
					path: PASS_PATH,
					method: 'POST',
					data,
				} );
				if ( answer.no_names ) {
					setMessage( {
						status: 'info',
						text: __(
							'No category has names yet. Open Posts, Categories, edit a category and write the names that point to it, one per line.',
							'postquality'
						),
					} );
					break;
				}
				startedAt.current = answer.started_at;
				unread = [ ...unread, ...answer.not_read ];
				totals.current = {
					read: totals.current.read + answer.read,
					not_read: unread.length,
					with_proposals:
						totals.current.with_proposals + answer.with_proposals,
				};
				after = answer.next_after_id;
				pending = answer.rest || [];
				done = answer.done;
				setProgress( { read: totals.current.read } );
			}
			setNotRead( unread );
			if ( done && ! only ) {
				setPassEnded( true );
			}
			if ( done ) {
				setMessage( {
					status: unread.length ? 'warning' : 'success',
					text: unread.length
						? __(
								'The pass read what it could. Some posts could not be read: see below.',
								'postquality'
							)
						: __(
								'The pass is complete. No post was changed.',
								'postquality'
							),
				} );
			}
		} catch ( error ) {
			// A re-run that fails keeps listing the posts it had not re-read yet.
			setNotRead(
				only
					? [
							...unread,
							...notRead.filter( ( post ) =>
								pending.includes( post.post_id )
							),
						]
					: unread
			);
			setMessage( {
				status: 'error',
				text:
					( error && error.message ) ||
					__(
						'The pass stopped before the end. The posts already read keep their proposals; run the pass again to read every post.',
						'postquality'
					),
			} );
		}
		setRunning( false );
		setProgress( null );
		load( { term: termId } );
	};

	if ( loadError ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ __(
					'Could not load the proposals. Check that the site REST API is reachable, then reload this page.',
					'postquality'
				) }
			</Notice>
		);
	}

	return (
		<div className="pqm-categories">
			<p>
				{ __(
					'These are categories the posts seem to belong to, found from the names you gave each category. Nothing here changes a post: you decide, in the post, what to add.',
					'postquality'
				) }
			</p>

			<div className="pqm-categories-toolbar">
				<SelectControl
					label={ __( 'Category', 'postquality' ) }
					value={ String( termId ) }
					options={ [
						{
							label: __( 'All categories', 'postquality' ),
							value: '0',
						},
						...categories.map( ( c ) => ( {
							label: c.name,
							value: String( c.term_id ),
						} ) ),
					] }
					onChange={ ( value ) => setTermId( Number( value ) ) }
					__nextHasNoMarginBottom
				/>
				{ canRun && (
					<Button
						variant="primary"
						onClick={ () => runPass() }
						disabled={ running }
					>
						{ __( 'Run the Categories pass', 'postquality' ) }
					</Button>
				) }
			</div>

			{ running && progress && (
				<p className="pqm-categories-progress" role="status">
					<Spinner />{ ' ' }
					{ sprintf(
						/* translators: %d: posts read so far */
						_n(
							'%d post read so far…',
							'%d posts read so far…',
							progress.read,
							'postquality'
						),
						progress.read
					) }
				</p>
			) }

			{ message && (
				<Notice
					status={ message.status }
					onRemove={ () => setMessage( null ) }
				>
					{ message.text }
				</Notice>
			) }

			{ notRead.length > 0 && (
				<div className="pqm-categories-not-read">
					<h2>{ __( 'Posts not read', 'postquality' ) }</h2>
					<ul>
						{ notRead.map( ( post ) => (
							<li key={ post.post_id }>
								{ post.title } – { post.reason }
							</li>
						) ) }
					</ul>
					{ canRun && passEnded && (
						<Button
							variant="secondary"
							disabled={ running }
							onClick={ () =>
								runPass( notRead.map( ( p ) => p.post_id ) )
							}
						>
							{ __(
								'Run again for the posts not read',
								'postquality'
							) }
						</Button>
					) }
				</div>
			) }

			{ loading && items.length === 0 && <Spinner /> }

			{ ! loading && items.length === 0 && (
				<p>
					{ categories.length === 0
						? __(
								'No category has names yet. Open Posts, Categories, edit a category and write the names that point to it, one per line.',
								'postquality'
							)
						: __(
								'No proposals yet. Run the Categories pass to look for them.',
								'postquality'
							) }
				</p>
			) }

			{ items.length > 0 && (
				<table className="widefat fixed striped pqm-categories-table">
					<thead>
						<tr>
							<th>{ __( 'Post', 'postquality' ) }</th>
							<th>
								{ __( 'Proposed category', 'postquality' ) }
							</th>
							<th>{ __( 'Names found', 'postquality' ) }</th>
							<th>{ __( 'Reason', 'postquality' ) }</th>
						</tr>
					</thead>
					<tbody>
						{ items.map( ( item ) => (
							<Row
								key={ `${ item.row_id }-${ item.term_id }` }
								item={ item }
							/>
						) ) }
					</tbody>
				</table>
			) }

			{ next > 0 && (
				<div className="pqm-categories-more">
					<Button
						variant="secondary"
						disabled={ loading }
						onClick={ () => load( { term: termId, before: next } ) }
					>
						{ __( 'Show more', 'postquality' ) }
					</Button>
				</div>
			) }
		</div>
	);
}
