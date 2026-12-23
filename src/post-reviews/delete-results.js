/**
 * DeleteResults (PQM-52) — the "Delete results" action of a post's detail
 * panel. A destructive button, apart from the run buttons, opens one
 * confirmation Modal in plain words: it names the post, says every
 * PostQuality result of it is deleted for good and cannot be undone, and
 * that the post itself is not changed. Cancel sends nothing; Delete sends
 * DELETE /reviews/{post_id}, then tells the page to refresh. The server
 * decides who may delete and refuses a post with a command in flight (its
 * message shows in the Modal); the button is only offered for a post the
 * viewer may edit (the panel passes no button otherwise).
 */
import apiFetch from '@wordpress/api-fetch';
import { Button, Modal, Notice } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { postTitle } from '../kit/copy';
import { reviewsPath } from '../kit/runs';

/**
 * @param {Object}                                    props
 * @param {number}                                    props.postId    Post whose results to delete.
 * @param {string}                                    props.title     The post's title, named in the confirmation.
 * @param {boolean}                                   props.disabled  True while a command of the post runs or starts.
 * @param {() => void}                                props.onDeleted Called once the server deleted the rows.
 * @param {(content: string, status: string) => void} props.onNotify  The page's toast.
 */
export default function DeleteResults( {
	postId,
	title,
	disabled,
	onDeleted,
	onNotify,
} ) {
	const [ confirming, setConfirming ] = useState( false );
	const [ deleting, setDeleting ] = useState( false );
	const [ error, setError ] = useState( '' );

	const close = () => {
		setConfirming( false );
		setError( '' );
	};

	const confirm = async () => {
		setDeleting( true );
		setError( '' );
		try {
			await apiFetch( { path: reviewsPath( postId ), method: 'DELETE' } );
		} catch ( failure ) {
			setError(
				( failure && failure.message ) ||
					__(
						'The results could not be deleted. Try again.',
						'postquality'
					)
			);
			setDeleting( false );
			return;
		}
		setDeleting( false );
		setConfirming( false );
		onNotify(
			__( 'Results deleted. The post is unchanged.', 'postquality' ),
			'success'
		);
		onDeleted();
	};

	return (
		<>
			<Button
				variant="secondary"
				isDestructive
				className="pqm-delete-results"
				disabled={ disabled }
				onClick={ () => setConfirming( true ) }
			>
				{ __( 'Delete results', 'postquality' ) }
			</Button>
			{ confirming && (
				<Modal
					title={ __(
						'Delete results of this post?',
						'postquality'
					) }
					onRequestClose={ deleting ? () => {} : close }
				>
					<p>
						{ sprintf(
							/* translators: %s: post title */
							__(
								'Every PostQuality result of "%s" will be deleted for good. This cannot be undone. The post itself is not changed.',
								'postquality'
							),
							postTitle( title )
						) }
					</p>
					{ error && (
						<Notice status="error" isDismissible={ false }>
							{ error }
						</Notice>
					) }
					<div className="pqm-confirm-actions">
						<Button
							variant="tertiary"
							disabled={ deleting }
							onClick={ close }
						>
							{ __( 'Cancel', 'postquality' ) }
						</Button>
						<Button
							variant="primary"
							isDestructive
							isBusy={ deleting }
							disabled={ deleting }
							onClick={ confirm }
						>
							{ __( 'Delete results', 'postquality' ) }
						</Button>
					</div>
				</Modal>
			) }
		</>
	);
}
