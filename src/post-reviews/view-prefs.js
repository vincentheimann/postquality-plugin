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
