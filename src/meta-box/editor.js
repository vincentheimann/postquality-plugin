/**
 * The post editor around the PostQuality meta box (story 109): the post's
 * saved status, its unsaved changes and saving it. In the block editor this
 * reads the `core/editor` store by its name — `@wordpress/editor` is never
 * imported, so the bundle depends on `wp-data` only; in the Classic Editor,
 * where that store does not exist, it asks `wp.autosave`, and saving stays
 * the editor's own (it reloads the page). How both behave on WordPress 6.6
 * and 7.1: memory/admin-ui-rebuild.md (story 109).
 */
import { dispatch, select, useSelect } from '@wordpress/data';

const EDITOR_STORE = 'core/editor';

/** The statuses a Review run accepts (POST /trigger-review answers 404 for any other; a draft runs Review only, PQM-46). */
export const REVIEWABLE = [ 'draft', 'publish', 'pending' ];

/** The statuses Post Reviews lists: only these have a full review to open (a draft has none). */
export const LISTED = [ 'publish', 'pending' ];

/** A post never saved: the block editor's "Save and review" saves it as a draft first. */
export const NEW_POST = 'auto-draft';

/**
 * The block editor's saved status and unsaved-changes flag, kept live; null
 * in the Classic Editor (the page reloads on save, so the status printed
 * with the page is the saved one).
 *
 * @param {boolean} isBlockEditor Whether the screen runs the block editor.
 * @return {{status: string, dirty: boolean}|null} The editor's state.
 */
export function useBlockEditor( isBlockEditor ) {
	return useSelect(
		( registrySelect ) => {
			const editor = isBlockEditor && registrySelect( EDITOR_STORE );
			return editor
				? {
						status: editor.getCurrentPostAttribute( 'status' ),
						dirty: editor.isEditedPostDirty(),
					}
				: null;
		},
		[ isBlockEditor ]
	);
}

/**
 * Block editor: save the post, then say whether a review may run — the
 * save went through, nothing is left unsaved and the post is a draft,
 * published or pending (a new post is saved as a draft by the save).
 * `savePost()` keeps the post's status, resolves once
 * the post and the meta boxes are saved, never rejects and does nothing
 * while another save runs; a failed save leaves the editor's own message.
 *
 * @return {Promise<boolean>} Whether the review may start.
 */
export async function saveBlockEditor() {
	await dispatch( EDITOR_STORE ).savePost();
	const editor = select( EDITOR_STORE );
	return (
		! editor.didPostSaveRequestFail() &&
		! editor.isEditedPostDirty() &&
		REVIEWABLE.includes( editor.getCurrentPostAttribute( 'status' ) )
	);
}

/**
 * Block editor: whether the post is still a new post, never saved. After a
 * save this means the editor did not save it: `savePost()` returns at once
 * for a post that is not saveable (no title and no text).
 *
 * @return {boolean} Still a new post.
 */
export function blockEditorIsNew() {
	return (
		select( EDITOR_STORE ).getCurrentPostAttribute( 'status' ) === NEW_POST
	);
}

/**
 * Block editor: whether the post must be saved before a run, because it
 * has unsaved changes or was never saved (a new post).
 *
 * @return {boolean} A save is due.
 */
export function blockEditorNeedsSave() {
	const editor = select( EDITOR_STORE );
	return (
		editor.isEditedPostDirty() ||
		editor.getCurrentPostAttribute( 'status' ) === NEW_POST
	);
}

/**
 * Classic Editor: whether the title, content or excerpt has unsaved
 * changes (`wp.autosave.server.postChanged()`).
 *
 * @return {boolean} Unsaved changes.
 */
export function classicEditorDirty() {
	const server = window.wp && window.wp.autosave && window.wp.autosave.server;
	return !! ( server && server.postChanged() );
}
