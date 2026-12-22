/**
 * usePolling (story 5.4, DESIGN.md D6) — the one polling loop, shared by
 * Post Reviews and the Dashboard queue (story 5.6, moved into the kit).
 * It watches the list's server-derived `in_flight`
 * field: while any listed post has a command in flight, one 3-second
 * interval asks the table to refetch the current query silently. Because
 * the signal is server state, not label text, the loop resumes by itself
 * after a reload, for any command and any locale.
 *
 * Completion is a server fact seen on a refetch of the *same* query: the
 * command left `in_flight` (its result row arrived), or the post left the
 * list altogether (its result changed its status / score and the current
 * filter, sort or page no longer holds it — the placeholder itself never
 * moves a post, see PostQuality_DB::latest_review_subquery()). Either way
 * `onSettled( postId, command )` fires once. A change of `listKey` (the
 * user navigated: filter, sort, page) resets tracking and forgets.
 *
 * There is no client-side limit (bug 142): the server ends a run in
 * flight 15 minutes after it started (PostQuality_DB::RUN_TIMEOUT), so only
 * the server's `in_flight` ends the wait. A new trigger calls
 * `arm( postId, command )` at the accepted start, so the next list response
 * without that run settles it, even when the result was stored before the
 * first refetch ever listed it in flight.
 */
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';

export const POLL_INTERVAL = 3000;

const keyOf = ( postId, command ) => `${ postId }:${ command }`;

function sameSet( a, b ) {
	if ( a.size !== b.size ) {
		return false;
	}
	for ( const value of a ) {
		if ( ! b.has( value ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Post ids with at least one tracked entry.
 *
 * @param {Map} tracked Tracked entries, key → `{ postId, command }`.
 * @return {Set<number>} Awaited post ids.
 */
function awaitedPosts( tracked ) {
	const set = new Set();
	tracked.forEach( ( entry ) => {
		set.add( entry.postId );
	} );
	return set;
}

/**
 * @param {Array|null} items    Current list items (`post_id`, `in_flight`).
 * @param {string}     listKey  Identity of the query the items answer; a change resets tracking.
 * @param {Object}     handlers `onTick()`, `onSettled( postId, command )`.
 * @return {{awaited: Set<number>, arm: (postId: number, command: string) => void}} Actively awaited post ids; `arm( postId, command )` tracks a run at its accepted start.
 */
export default function usePolling( items, listKey, handlers ) {
	const tracked = useRef( new Map() ); // key → { postId, command }
	const trackedKey = useRef( listKey );
	const [ awaited, setAwaited ] = useState( () => new Set() );

	// Latest handlers without re-arming the interval on every render.
	const latest = useRef( handlers );
	latest.current = handlers;

	const publish = useCallback( () => {
		const next = awaitedPosts( tracked.current );
		setAwaited( ( prev ) => ( sameSet( prev, next ) ? prev : next ) );
	}, [] );

	// Reconcile the tracked set with every list response.
	useEffect( () => {
		if ( ! items ) {
			return;
		}

		if ( trackedKey.current !== listKey ) {
			tracked.current.clear(); // the user navigated: forget, never "complete"
			trackedKey.current = listKey;
		}

		const listed = new Map(
			items.map( ( item ) => [
				item.post_id,
				new Set( item.in_flight || [] ),
			] )
		);
		const settled = [];

		tracked.current.forEach( ( entry, key ) => {
			const flights = listed.get( entry.postId );
			// Same query: the post left the list or the command left
			// in_flight — both mean its result row landed.
			if ( ! flights || ! flights.has( entry.command ) ) {
				tracked.current.delete( key );
				settled.push( entry );
			}
		} );

		listed.forEach( ( flights, postId ) => {
			flights.forEach( ( command ) => {
				const key = keyOf( postId, command );
				if ( ! tracked.current.has( key ) ) {
					tracked.current.set( key, { postId, command } );
				}
			} );
		} );

		publish();

		settled.forEach( ( entry ) =>
			latest.current.onSettled( entry.postId, entry.command )
		);
	}, [ items, listKey, publish ] );

	// One interval while anything is actively awaited.
	useEffect( () => {
		if ( awaited.size === 0 ) {
			return;
		}

		const id = setInterval( () => {
			if ( tracked.current.size > 0 ) {
				latest.current.onTick();
			}
		}, POLL_INTERVAL );

		return () => clearInterval( id );
	}, [ awaited, publish ] );

	// A new trigger, at its accepted start: track the key at once, so the
	// next list response that does not list it in flight settles it.
	const arm = useCallback(
		( postId, command ) => {
			tracked.current.set( keyOf( postId, command ), {
				postId,
				command,
			} );
			publish();
		},
		[ publish ]
	);

	return { awaited, arm };
}
