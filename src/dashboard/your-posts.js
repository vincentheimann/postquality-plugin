/**
 * YourPosts (PQM-30) — the Dashboard card "Your posts": up to five of the
 * viewer's OWN posts with a successful review, each with the next step its
 * latest review suggests (the first of its `top_edits`, read from the stored
 * review: no AI call), then its score, then Review (only where the viewer may
 * run it) and Open in Editor. A post whose review found it ready to ship
 * says so before its step, which is then optional; a post the viewer may not
 * read today (`can_read` false) shows no step. North Star: a second reader for the author;
 * the list is the author's own and says nothing about anyone else.
 *
 * Data: GET /posts?mine=1&reviewed=1&orderby=priority&per_page=5. `mine`
 * is chosen by the server from the signed-in user; nothing here names a person.
 * Shown only on a blog with two authors or more (`multiAuthor`, from
 * GET /dashboard) and only with at least one listed post.
 */
import {
	Button,
	Card,
	CardBody,
	CardHeader,
	Notice,
} from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

import { OPEN_IN_EDITOR, commandLabel, postTitle } from '../kit/copy';
import ScoreBadge from '../kit/score-badge';

/**
 * @param {Object}                      props
 * @param {boolean}                     props.multiAuthor         The blog has two authors or more.
 * @param {Array}                       props.items               The viewer's own posts, in priority order.
 * @param {boolean}                     props.canReview           Whether the viewer may run Review.
 * @param {(postId: number) => boolean} props.isBusy              Trigger pending or result awaited.
 * @param {(postId: number) => boolean} props.isStarting          Start request pending.
 * @param {(postId: number) => void}    props.onReview            Runs Review on the post.
 * @param {Object|null}                 props.startError          The last failed start, or null.
 * @param {() => void}                  props.onDismissStartError Closes the failed-start notice.
 */
export default function YourPosts( {
	multiAuthor,
	items,
	canReview,
	isBusy,
	isStarting,
	onReview,
	startError,
	onDismissStartError,
} ) {
	if ( ! multiAuthor || ! items || items.length === 0 ) {
		return null;
	}

	return (
		<Card className="pqm-dash-card pqm-your-posts">
			<CardHeader>
				<h2 className="pqm-dash-heading">
					{ __( 'Your posts', 'postquality' ) }
				</h2>
			</CardHeader>
			<CardBody>
				<p className="pqm-muted pqm-your-posts-lead">
					{ __(
						'Your own posts, each with the next step its latest review suggests. Everyone sees only their own posts here.',
						'postquality'
					) }
				</p>
				<ol className="pqm-queue">
					{ items.map( ( item ) => (
						<li key={ item.post_id } className="pqm-queue-row">
							<span className="pqm-queue-title">
								<strong>{ postTitle( item.title ) }</strong>
								{ /* No step where the viewer may not read the post (the server sends none). */ }
								{ item.can_read !== false && (
									<span className="pqm-queue-meta">
										<span className="pqm-muted">
											{ item.latest_status === 'ship'
												? __(
														'Ready to ship. An optional next step:',
														'postquality'
													)
												: __(
														'Next step:',
														'postquality'
													) }
										</span>{ ' ' }
										{ item.next_step ||
											__(
												'This review came back without suggested edits.',
												'postquality'
											) }
									</span>
								) }
							</span>
							<ScoreBadge score={ item.latest_score } />
							<span className="pqm-queue-actions">
								{ canReview && item.edit_link && (
									<Button
										variant="secondary"
										disabled={ isBusy( item.post_id ) }
										isBusy={ isStarting( item.post_id ) }
										aria-label={ sprintf(
											/* translators: %s: post title */
											__( 'Review: %s', 'postquality' ),
											postTitle( item.title )
										) }
										onClick={ () =>
											onReview( item.post_id )
										}
									>
										{ commandLabel( 'review' ) }
									</Button>
								) }
								{ item.edit_link && (
									<Button
										variant="secondary"
										href={ item.edit_link }
										aria-label={ sprintf(
											/* translators: %s: post title */
											__(
												'Open in Editor: %s',
												'postquality'
											),
											postTitle( item.title )
										) }
									>
										{ OPEN_IN_EDITOR }
									</Button>
								) }
							</span>
							{ startError &&
								startError.postId === item.post_id && (
									<Notice
										status="warning"
										className="pqm-start-error"
										isDismissible
										onRemove={ onDismissStartError }
									>
										{ startError.message }
									</Notice>
								) }
						</li>
					) ) }
				</ol>
			</CardBody>
		</Card>
	);
}
