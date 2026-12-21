/**
 * Setup steps (story 36; n8n provisioning, entry 6). Two paths lead to the
 * first review and the three configuration steps (story 55,
 * config-steps.js):
 * - the key path: Connect your n8n (the n8n Instance island, reused), then
 *   Set up the workflow (the Anthropic key, sent once to POST
 *   /n8n/provision and never kept);
 * - the manual path, once the owner chose it, a connection check offered
 *   it, or the saved workflow was made by hand (`state.manual`, GET
 *   /setup's rule): one step, Set up by hand. It
 *   links to the Set up by hand disclosure of the n8n Workflow page, the
 *   one place for the manual steps, and keeps the paste-URL body so the
 *   setup can still finish; after the stored choice it leads back to the
 *   key path (story 106).
 * Free and Pro run the same n8n steps; the Free build has no schedule step.
 */
import apiFetch from '@wordpress/api-fetch';
import { Button, Notice, TextControl } from '@wordpress/components';
import { createInterpolateElement, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import swapStatusBlock from '../kit/swap-status-block';
import N8nConnection from '../n8n-connection';
import { CONFIG_STEPS } from './config-steps';

const CONNECT_PATH = '/post-quality/v1/setup/connect';
const PROVISION_PATH = '/post-quality/v1/n8n/provision';

/** The Set up by hand disclosure on the n8n Workflow page (PostQuality_Admin::render_workflow_body()). */
export const BY_HAND_ID = 'pqm-by-hand';

/**
 * Whether the stored n8n key passed its last check: the server's one
 * predicate (story 74, `n8n.connected`).
 *
 * @param {Object} state GET /setup state.
 * @return {boolean} Passing.
 */
export function keyPasses( state ) {
	return !! ( state.n8n && state.n8n.connected );
}

/**
 * Save the webhook URL and ping it (POST /setup/connect).
 *
 * @param {Object}                                 props
 * @param {Object}                                 props.state       GET /setup state.
 * @param {(url: string, pingOk: boolean) => void} props.onConnected Once the URL is stored.
 * @return {Element} The connect form and its outcome.
 */
export function Connect( { state, onConnected } ) {
	const [ url, setUrl ] = useState( state.webhook_url || '' );
	const [ busy, setBusy ] = useState( false );
	const [ outcome, setOutcome ] = useState( null ); // { status, message }

	const submit = ( event ) => {
		event.preventDefault();
		setBusy( true );
		setOutcome( null );
		apiFetch( {
			path: CONNECT_PATH,
			method: 'POST',
			data: { webhook_url: url.trim() },
		} ).then(
			( data ) => {
				setBusy( false );
				// An older workflow answered: connected (the step ticks),
				// but never shown as a success.
				let status = 'success';
				if ( ! data.ping_ok ) {
					status = 'error';
				} else if ( data.outdated ) {
					status = 'warning';
				}
				setOutcome( { status, message: data.message } );
				swapStatusBlock( data.status_html );
				if ( data.saved ) {
					onConnected( url.trim(), !! data.ping_ok );
				}
			},
			( err ) => {
				setBusy( false );
				setOutcome( {
					status: 'error',
					message:
						( err && err.message ) ||
						__(
							'Could not reach the site REST API. Reload the page and try again.',
							'postquality'
						),
				} );
			}
		);
	};

	return (
		<>
			<p>
				{ __(
					'Paste the production URL and save. The plugin stores it and sends a test ping.',
					'postquality'
				) }
			</p>
			<form className="pqm-setup-connect" onSubmit={ submit }>
				<TextControl
					label={ __( 'Production webhook URL', 'postquality' ) }
					type="url"
					value={ url }
					onChange={ setUrl }
					placeholder={ `https://your-n8n.example.com/webhook/${ state.webhook_path }` }
					__nextHasNoMarginBottom
				/>
				<Button
					variant="primary"
					type="submit"
					isBusy={ busy }
					disabled={ busy || ! url.trim() }
				>
					{ __( 'Save and test', 'postquality' ) }
				</Button>
			</form>
			{ outcome && (
				<Notice status={ outcome.status } isDismissible={ false }>
					{ outcome.message }
				</Notice>
			) }
			<p className="pqm-muted">
				{ __(
					'A ping answered by an up-to-date workflow proves this site reaches n8n, the webhook credential is right and n8n can call this site back: the whole round trip.',
					'postquality'
				) }
			</p>
		</>
	);
}

/**
 * Connect your n8n: the n8n Instance island, which tells the dialog its
 * state, and the way to the manual path while the step is open (once the
 * key passes, it outranks the manual choice).
 *
 * @param {Object}                  props
 * @param {Object}                  props.state       GET /setup state.
 * @param {(state: Object) => void} props.onN8nChange The island's `onChange`.
 * @param {() => void}              props.onByHand    Stores the manual choice and opens the Set up by hand section.
 * @param {boolean}                 props.saving      Whether a progress save is in flight.
 * @return {Element} The step body.
 */
function ConnectN8n( { state, onN8nChange, onByHand, saving } ) {
	const done = !! state.connected || keyPasses( state );
	return (
		<>
			<p>
				{ __(
					'The plugin sets the workflow up in your n8n for you: the credentials, the workflow and its publication. It needs three values: your n8n address, an n8n API key (the field below says where to create one), and an Anthropic API key in the next step.',
					'postquality'
				) }
			</p>
			<p className="pqm-muted">
				{ __(
					"No n8n yet? Run it on your own server (n8n's self-hosting guide is at docs.n8n.io/hosting). Both sides must reach each other: this site calls n8n, and n8n calls back this site's REST API, so an n8n on another network cannot reach a local or password-protected site.",
					'postquality'
				) }
			</p>
			<N8nConnection onChange={ onN8nChange } />
			{ ! done && (
				<p>
					<Button
						variant="link"
						className="pqm-setup-by-hand"
						onClick={ onByHand }
						disabled={ saving }
					>
						{ __( 'Set up by hand instead', 'postquality' ) }
					</Button>
				</p>
			) }
		</>
	);
}

/**
 * Set up the workflow: the Anthropic key, typed once and sent to POST
 * /n8n/provision. The field empties after the request, whatever its
 * answer; the key is kept nowhere else. A workflow set up whose ping
 * failed (now, or on an earlier visit: the step stays open), or a setup
 * map without a saved URL, leads to the paste-URL body.
 *
 * @param {Object}                                 props
 * @param {Object}                                 props.state         GET /setup state.
 * @param {(reply: Object) => void}                props.onProvisioned Once the workflow is set up.
 * @param {(url: string, pingOk: boolean) => void} props.onConnected   Connect's `onConnected`.
 * @return {Element} The step body.
 */
function Provision( { state, onProvisioned, onConnected } ) {
	const [ key, setKey ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ outcome, setOutcome ] = useState( null ); // { status, message, pingOk }

	if ( outcome ) {
		return (
			<>
				<Notice status={ outcome.status } isDismissible={ false }>
					{ outcome.message }
				</Notice>
				{ ! outcome.pingOk && (
					<Connect state={ state } onConnected={ onConnected } />
				) }
			</>
		);
	}

	if ( state.connected && state.steps.provision ) {
		return (
			<p>
				{ __(
					'A webhook URL is saved on this site. Test it any time on the n8n Workflow page.',
					'postquality'
				) }
			</p>
		);
	}

	if ( state.connected ) {
		return (
			<>
				<p>
					{ __(
						'Your webhook URL is saved, but its last test ping did not get through. In n8n, double-click the Webhook Trigger, choose "Production URL" and copy the address, then save and test it here.',
						'postquality'
					) }
				</p>
				<Connect state={ state } onConnected={ onConnected } />
			</>
		);
	}

	if ( state.provisioned ) {
		return (
			<>
				<p>
					{ __(
						'Your workflow is already set up in n8n, but its URL is not saved on this site. In n8n, double-click the Webhook Trigger, choose "Production URL" and copy the address.',
						'postquality'
					) }
				</p>
				<Connect state={ state } onConnected={ onConnected } />
			</>
		);
	}

	const submit = ( event ) => {
		event.preventDefault();
		setBusy( true );
		setError( '' );
		apiFetch( {
			path: PROVISION_PATH,
			method: 'POST',
			data: { anthropic_key: key.trim() },
		} ).then(
			( reply ) => {
				setBusy( false );
				setKey( '' );
				// Set up, but the ping failed or Rewrite stays off: never a
				// plain success.
				const status =
					reply.ping_ok && reply.rewrite_ready !== false
						? 'success'
						: 'warning';
				setOutcome( {
					status,
					message: reply.message,
					pingOk: !! reply.ping_ok,
				} );
				swapStatusBlock( reply.status_html );
				onProvisioned( reply );
			},
			( err ) => {
				setBusy( false );
				// The key is never stored, so the field clears; where a
				// retry can pass, the message says to type it again.
				setKey( '' );
				const code = err && err.code;
				const step = err && err.data && err.data.step;
				const retype =
					code === 'pqm_provider_key_invalid' ||
					code === 'pqm_provider_unreachable' ||
					( code === 'pqm_provision_failed' &&
						step !== 'template' &&
						step !== 'link' );
				const message =
					( err && err.message ) ||
					__(
						'Could not reach the site REST API. Reload the page and try again.',
						'postquality'
					);
				setError(
					retype
						? message +
								' ' +
								__( 'Enter the key again.', 'postquality' )
						: message
				);
			}
		);
	};

	return (
		<>
			<p>
				{ __(
					'Enter your Anthropic API key. The plugin checks it with Anthropic, then creates the credentials and the workflow in your n8n, publishes the workflow and sends a test ping. The key goes into the n8n credential of the Claude nodes; this site never stores it.',
					'postquality'
				) }
			</p>
			{ state.leftovers_elsewhere ? (
				// Story 71: a record of another instance is dropped, not removed.
				<Notice status="info" isDismissible={ false }>
					{ sprintf(
						/* translators: %s: the n8n host an earlier setup ran on */
						__(
							'An earlier setup left a workflow or credentials on %s. The plugin does not touch another instance: remove them there by hand.',
							'postquality'
						),
						state.leftovers_elsewhere
					) }
				</Notice>
			) : (
				state.leftovers && (
					<Notice status="info" isDismissible={ false }>
						{ __(
							'An earlier setup left a workflow or credentials in n8n. Setting up removes them first.',
							'postquality'
						) }
					</Notice>
				)
			) }
			<form className="pqm-setup-connect" onSubmit={ submit }>
				<TextControl
					label={ __( 'Anthropic API key', 'postquality' ) }
					aria-describedby="pqm-setup-key-help"
					type="password"
					autoComplete="new-password"
					value={ key }
					onChange={ setKey }
					disabled={ busy }
					__nextHasNoMarginBottom
				/>
				<Button
					variant="primary"
					type="submit"
					isBusy={ busy }
					disabled={ busy || ! key.trim() }
				>
					{ __( 'Set up the workflow', 'postquality' ) }
				</Button>
				{ /* Bug 115: the help line follows the button, so the button meets the input's bottom. */ }
				<div id="pqm-setup-key-help" className="pqm-setup-help">
					<p>
						{ createInterpolateElement(
							__(
								'Create one on the <a>API keys page of the Claude Console</a>. In the Create key dialog:',
								'postquality'
							),
							{
								a: (
									// eslint-disable-next-line jsx-a11y/anchor-has-content -- content comes from the translated string.
									<a
										href="https://platform.claude.com/keys/api-keys"
										target="_blank"
										rel="noreferrer"
									/>
								),
							}
						) }
					</p>
					<ul className="pqm-key-choices">
						<li>
							{ __(
								'If it first offers other ways to connect, click "Somewhere else".',
								'postquality'
							) }
						</li>
						<li>
							{ __(
								'Scope: one workspace, not Organization. The workflow cannot use a key scoped to Organization.',
								'postquality'
							) }
						</li>
						<li>
							{ __(
								'Expires: cannot be changed later, and reviews stop when the key expires.',
								'postquality'
							) }
						</li>
						<li>
							{ __(
								'Linked account: a key linked to you stops working if you leave the organization. For a site a team runs, an organization admin can link it to a service account. Avoid "Not linked".',
								'postquality'
							) }
						</li>
					</ul>
				</div>
				{ state.application_password_user && (
					// Pro (bug 73): whose Application Password the setup creates, and that it is revoked with the setup.
					<p className="pqm-muted">
						{ sprintf(
							/* translators: %s: the current user's display name */
							__(
								'n8n saves rewrites as %s through an Application Password created for it on that profile; the plugin revokes it when the setup is removed.',
								'postquality'
							),
							state.application_password_user
						) }
					</p>
				) }
			</form>
			{ error && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }
		</>
	);
}

/**
 * Set up by hand: why (a stored choice, a failed check, or a workflow made
 * by hand: a saved URL without the plugin's setup), the way to the page's
 * Set up by hand disclosure (the steps live there, never here), the paste-URL body, and,
 * while no webhook URL is saved, the way back to the key path: after the
 * stored choice, "Use the guided setup instead" (story 106), which removes
 * it; after a failed check, the key path behind "Connect by key instead" —
 * a passing check there outranks the reason. A hand-made workflow (a URL
 * saved) keeps this path whatever the key (adoption, 6.8), so neither is
 * offered there.
 *
 * @param {Object}                                 props
 * @param {Object}                                 props.state              GET /setup state.
 * @param {(url: string, pingOk: boolean) => void} props.onConnected        Connect's `onConnected`.
 * @param {(state: Object) => void}                props.onN8nChange        The island's `onChange`.
 * @param {() => void}                             props.onGuided           Removes the stored choice and leads to the key path.
 * @param {() => void}                             props.onShowWorkflowFile Closes the dialog on the page's Set up by hand disclosure.
 * @param {boolean}                                props.saving             Whether a progress save is in flight.
 * @return {Element} The step body.
 */
function Manual( {
	state,
	onConnected,
	onN8nChange,
	onGuided,
	onShowWorkflowFile,
	saving,
} ) {
	const reason = state.manual_reason;
	const chosen = !! reason && reason.kind === 'choice' && ! state.connected;
	let why = '';
	if ( reason && reason.kind === 'probe' ) {
		why = sprintf(
			/* translators: 1: date of the check, 2: why it did not pass, e.g. "The public API is turned off on this instance." */
			__(
				'On %1$s, the n8n connection check did not pass: %2$s',
				'postquality'
			),
			reason.at,
			reason.message
		);
	} else if ( reason && reason.kind === 'choice' ) {
		why = __( 'You chose to set up n8n by hand.', 'postquality' );
	} else if ( ! reason && state.connected && ! state.provisioned ) {
		why = __( "This site's workflow was set up by hand.", 'postquality' );
	}

	return (
		<>
			{ why && (
				<Notice status="info" isDismissible={ false }>
					{ why }
				</Notice>
			) }
			{ chosen && (
				<p>
					<Button
						variant="link"
						className="pqm-setup-guided"
						onClick={ onGuided }
						disabled={ saving }
					>
						{ __( 'Use the guided setup instead', 'postquality' ) }
					</Button>
				</p>
			) }
			<p>
				{ createInterpolateElement(
					__(
						'The steps are under <a>Set up by hand</a> on this page: import the workflow, create its credentials, pick them in the nodes, then publish it. Once it is published, paste its production URL here.',
						'postquality'
					),
					{
						a: (
							// eslint-disable-next-line jsx-a11y/anchor-has-content -- content comes from the translated string.
							<a
								href={ `#${ BY_HAND_ID }` }
								onClick={ onShowWorkflowFile }
							/>
						),
					}
				) }
			</p>
			<Connect state={ state } onConnected={ onConnected } />
			{ ! state.connected && ! chosen && (
				<details className="pqm-setup-by-key">
					<summary>
						{ __( 'Connect by key instead', 'postquality' ) }
					</summary>
					<N8nConnection onChange={ onN8nChange } />
				</details>
			) }
		</>
	);
}

/** The n8n steps: the key path's two, or the manual path's one. */
const KEY_PATH = [ 'n8n', 'provision' ];
const MANUAL_PATH = [ 'manual' ];

/**
 * Every step, in order. The n8n steps and `review` are ticked by the plugin
 * (a passing check, a saved URL, the first result; `review` can also be
 * skipped, story 172); `config` steps are
 * ticked when saved or skipped.
 */
export const STEPS = [
	{
		key: 'n8n',
		title: __( 'Connect your n8n', 'postquality' ),
		Body: ConnectN8n,
	},
	{
		key: 'provision',
		title: __( 'Set up the workflow', 'postquality' ),
		Body: Provision,
	},
	{
		key: 'manual',
		title: __( 'Set up by hand', 'postquality' ),
		Body: Manual,
	},
	{
		key: 'review',
		title: __( 'Run your first review', 'postquality' ),
		Body: null, // FirstReview, rendered by the dialog (it owns completion).
	},
	...CONFIG_STEPS,
];

/**
 * The steps this site walks: the manual path once `state.manual` is set
 * (GET /setup decides it; the dialog re-reads it after the connection
 * changes), else the key path;
 * the Free build (story 54) has no schedule step, and a progress key of a
 * step it leaves out is ignored.
 *
 * @param {Object} state GET /setup state.
 * @return {Object[]} Step entries, in order.
 */
export function stepsFor( state ) {
	const n8nSteps = state.manual ? MANUAL_PATH : KEY_PATH;
	return STEPS.filter( ( step ) => {
		if (
			KEY_PATH.includes( step.key ) ||
			MANUAL_PATH.includes( step.key )
		) {
			return n8nSteps.includes( step.key );
		}
		return state.build !== 'free' || step.key !== 'schedule';
	} );
}

/**
 * Closing panel once the setup is complete. A setup completed by skipping
 * the first review (story 172) offers the review: primary button, with Open
 * Post Reviews beside it.
 *
 * @param {Object}      props
 * @param {boolean}     props.reviewSkipped Whether the first review is skipped.
 * @param {() => void=} props.onRunReview   Opens the first-review step.
 * @return {Element} Panel body.
 */
export function NextSteps( { reviewSkipped, onRunReview } ) {
	if ( reviewSkipped ) {
		return (
			<>
				<p>
					{ __(
						'Setup complete. Your first review has not run yet: run it now, or later from Post Reviews or the n8n Workflow page.',
						'postquality'
					) }
				</p>
				<div className="pqm-confirm-actions">
					<Button variant="primary" onClick={ onRunReview }>
						{ __( 'Run your first review', 'postquality' ) }
					</Button>
					<Button
						variant="secondary"
						href="admin.php?page=postquality-posts"
					>
						{ __( 'Open Post Reviews', 'postquality' ) }
					</Button>
				</div>
			</>
		);
	}
	return (
		<>
			<p>
				{ __(
					'Setup complete. Reviews now run from Post Reviews and the Dashboard.',
					'postquality'
				) }
			</p>
			<Button variant="primary" href="admin.php?page=postquality-posts">
				{ __( 'Open Post Reviews', 'postquality' ) }
			</Button>
		</>
	);
}
