/**
 * The Post Reviews view choices (PQM-56 posts per page, PQM-48 columns):
 * remembered for each user in WordPress's own preferences store
 * (`@wordpress/preferences`, which core connects to the user meta
 * `<prefix>persisted_preferences` on every admin page that loads it). One
 * scope, two keys: `perPage` and `hiddenColumns`. Nothing the plugin names
 * is stored besides the scope; uninstall removes it
 * (PostQuality_Activator::VIEW_PREFERENCES_SCOPE).
 *
 * A stored value is checked against the fixed lists below on every read: a
 * missing or unknown one reads as the default.
 */
import { useDispatch, useSelect } from '@wordpress/data';
import { store as preferencesStore } from '@wordpress/preferences';

export const SCOPE = 'postquality/post-reviews';

/** The page sizes the screen offers; the route's own maximum is 100. */
export const PAGE_SIZES = [ 20, 50, 100 ];
export const DEFAULT_PER_PAGE = 20;

/**
 * The optional columns, in table order. Post, Actions and the selection
 * checkbox are always shown and never listed.
 */
export const OPTIONAL_COLUMNS = [
	'score',
	'yoast',
	'status',
	'progress',
	'updated',
	'published',
	'reviewed',
];
/** Today's columns plus Published, which is off until a user switches it on. */
export const DEFAULT_HIDDEN = [ 'published' ];

/**
 * The room (em at the table's 14px) each optional column takes: its width in
 * style.css plus 20px of padding, rounded down.
 */
const COLUMN_ROOM = {
	score: 7,
	yoast: 10.5,
	status: 12,
	progress: 17,
	updated: 11.75,
	reviewed: 14,
};

/**
 * The container widths (em) at which style.css can drop Published, widest
 * first; each has its rule `.pqm-published-<width>`.
 */
export const PUBLISHED_LIMITS = [
	117, 113, 109, 105, 101, 97, 93, 89, 85, 81, 77, 73, 69, 65, 61, 57, 53,
];

/**
 * PQM-48: the container width (em) under which Published leaves, so it
 * leaves first (before any column the user keeps that the width rules drop:
 * Agents run under 104.5em, Updated under 87.5em with the Yoast column or
 * 76.5em without, Yoast SEO under 75.5em, Last reviewed under 65em) and only
 * when the columns the user keeps leave it no room. With every column on, it
 * needs 116.5em; each column switched off (or Yoast SEO absent) gives its room
 * back. Rounded up to one of PUBLISHED_LIMITS; null when the table's own
 * minimum width (51em) already covers it.
 *
 * @param {Set<string>} visible The optional columns shown.
 * @return {number|null} One of PUBLISHED_LIMITS, or null.
 */
export function publishedLimit( visible ) {
	let floor = 0;
	if ( visible.has( 'progress' ) ) {
		floor = 104.5;
	} else if ( visible.has( 'updated' ) ) {
		floor = visible.has( 'yoast' ) ? 87.5 : 76.5;
	} else if ( visible.has( 'yoast' ) ) {
		floor = 75.5;
	} else if ( visible.has( 'reviewed' ) ) {
		floor = 65;
	}
	let room = 116.5;
	Object.keys( COLUMN_ROOM ).forEach( ( key ) => {
		if ( ! visible.has( key ) ) {
			room -= COLUMN_ROOM[ key ];
		}
	} );
	const limit = Math.max( floor, room );
	if ( limit <= 51 ) {
		return null;
	}
	return PUBLISHED_LIMITS.filter( ( width ) => width >= limit ).pop() ?? null;
}

/**
 * @param {unknown} value A stored page size.
 * @return {number} The size, or 20 for anything not in PAGE_SIZES.
 */
export function readPerPage( value ) {
	return PAGE_SIZES.includes( value ) ? value : DEFAULT_PER_PAGE;
}

/**
 * @param {unknown} value A stored list of hidden column keys.
 * @return {string[]} The known keys of it; the default set when it is not a list.
 */
export function readHidden( value ) {
	return Array.isArray( value )
		? OPTIONAL_COLUMNS.filter( ( key ) => value.includes( key ) )
		: DEFAULT_HIDDEN;
}

export default function useViewPrefs() {
	const perPage = readPerPage(
		useSelect(
			( select ) => select( preferencesStore ).get( SCOPE, 'perPage' ),
			[]
		)
	);
	const hidden = readHidden(
		useSelect(
			( select ) =>
				select( preferencesStore ).get( SCOPE, 'hiddenColumns' ),
			[]
		)
	);
	const { set } = useDispatch( preferencesStore );

	return {
		perPage,
		hidden,
		setPerPage: ( size ) => set( SCOPE, 'perPage', readPerPage( size ) ),
		setHidden: ( keys ) =>
			set( SCOPE, 'hiddenColumns', readHidden( keys ) ),
		resetColumns: () => set( SCOPE, 'hiddenColumns', DEFAULT_HIDDEN ),
	};
}
