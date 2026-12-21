/**
 * n8n Instance section (n8n provisioning, entry 1) — an island on the PHP
 * n8n Workflow page, reused by the setup wizard (entry 6), which passes
 * `onChange`. The Administrator enters the instance's address and an n8n
 * API key; the server probes the instance and stores both only when the
 * probe passes (POST /n8n/connection). The key is write-only: the server
 * never sends it back, only its last four characters (`key_hint`), so the
 * field always starts empty, with the hint as its masked placeholder, and
 * the page shows "set, ending in …" or "not set". The state comes from GET
 * /n8n/connection, which calls nothing on n8n: a reload shows the stored
 * key's last probe. Story 74: that probe is passing or refused (a refusal
 * of the stored key replaces it on the server), `connected` is the one
 * predicate, and a stored refusal shows as an error Notice above the open
 * form. Forget (DELETE) removes the key and keeps the address.
 * The setup wizard (entry 6) passes `onChange`, called with the stored
 * state after every call that reads or changes it, a failed probe included
 * (the server may have recorded a refusal); the page mount passes none and
 * re-reads the page's body instead when `connected` flips.
 * Entry 8: with a passing key and a saved webhook URL but no setup map
 * (`adoptable`), the section offers to manage the hand-made workflow: GET
 * /n8n/adoption shows what the plugin found by name, in place of the offer,
 * and the owner's confirm (POST) stores the setup map; n8n is only read.
 * With a setup map (`setup`), the section says since when the plugin
 * manages the workflow and what that means; the token rotation (entry 10)
 * and the workflow update are PHP buttons on the page (story 67). A
 * confirmed adoption asks the page to re-read its body, as the reply
 * carries none.
 * Story 71: under the managed line, Start over opens a Modal that says what
 * is cleared here (the map, the webhook URL, the last test and, since bug
 * 144, the setup guide's progress; the key stays)
 * and, when the map is the connected instance's and the key passes, offers
 * to delete the workflow and its credentials in n8n too — the box always
 * starts unticked (story 167); for an adopted setup its help line adds that
 * the objects were made by hand. A map
 * made on another instance (`setup.same_instance` false) names both hosts
 * instead and offers no removal. The confirm is DELETE /n8n/setup; its
 * reply carries the island's state and its `message` and `tone`: the page
 * re-reads its body (state 2) and writes the message as its outcome line
 * (bug 143). Forget key does the same with its own reply line, so the
 * page says why it changed, state 1 included. The managed line follows
 * `rotatable` (Update workflow and Rotate token offered) and `connected`
 * (without a working key they wait for one).
 * Story 76: on the page, Update workflow on an adopted map asks here first
 * (pqm-admin.js dispatches CONFIRM_ACTION_EVENT, the island prevents it and
 * opens a Modal; the confirm posts POST /n8n/workflow and swaps the body).
 * Two blocks that never swap (plan-n8n-connection-states): the connection
 * block shows connected (a summary, Check again, Change, Forget key),
 * changing (the fields, Save and check, Cancel) or connecting (the fields,
 * Connect); the adoption block below it shows the managed line, the
 * proposal or the offer, each in place. `variant` is the submit's and the
 * confirm's: 'secondary' on the page (the status block holds the one
 * primary action), 'primary' inside the setup dialog.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	CheckboxControl,
	Modal,
	Notice,
	TextControl,
} from '@wordpress/components';
import {
	createInterpolateElement,
	Fragment,
	useEffect,
	useRef,
	useState,
} from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import swapStatusBlock, {
	CONFIRM_ACTION_EVENT,
	WORKFLOW_REFRESH_EVENT,
	requestWorkflowRefresh,
} from '../kit/swap-status-block';
import './style.css';

/**
 * The scopes the setup uses on n8n's public API (story 169), grouped as n8n
 * groups them; the probe in PostQuality_N8n::SCOPE_PROBES tests the same ten.
 */
const SCOPE_GROUPS = [
	[
		/* translators: n8n's name for the group of workflow scopes; n8n shows it in English. */
		__( 'Workflow:', 'postquality' ),
		[
			'workflow:list',
			'workflow:read',
			'workflow:create',
			'workflow:update',
			'workflow:activate',
			'workflow:deactivate',
			'workflow:delete',
		],
	],
	[
		/* translators: n8n's name for the group of credential scopes; n8n shows it in English. */
		__( 'Credential:', 'postquality' ),
		[ 'credential:create', 'credential:update', 'credential:delete' ],
	],
];

/**
 * n8n's API key page at the typed address, or null while the address would not
 * be accepted (the server's rule: https, or http on a local address).
 *
 * @param {string} address What the owner typed in the n8n address field.
 * @return {?string} The link, or null.
 */
function apiKeysPage( address ) {
	// As the server reads it: a scheme, "//", a host; http only on a local host AS TYPED.
	const typed = /^(https?):\/\/([^/?#\s@]+)/i.exec( address.trim() );
	if ( ! typed ) {
		return null;
	}
	const host = typed[ 2 ].replace( /:\d*$/, '' ).toLowerCase();
	const local = [ 'localhost', '127.0.0.1', '[::1]' ].includes( host );
	if ( 'http' === typed[ 1 ].toLowerCase() && ! local ) {
		return null;
	}
	try {
		return new URL( address.trim() ).origin + '/settings/api';
	} catch {
		return null;
	}
}

const PATH = '/post-quality/v1/n8n/connection';
const ADOPTION_PATH = '/post-quality/v1/n8n/adoption';
const SETUP_PATH = '/post-quality/v1/n8n/setup';

/**
 * A credential as the proposal shows it: n8n's name, else its id.
 *
 * @param {Object} credential `{ id, name }`.
 * @return {string} What to show.
 */
const credentialName = ( credential ) => credential.name || credential.id;

/**
 * The date of a Unix timestamp, in the viewer's locale.
 *
 * @param {number} at Seconds.
 * @return {string} The date.
 */
const dateOf = ( at ) => new Date( at * 1000 ).toLocaleDateString();

/**
 * Connected: the server's one predicate (story 74: PostQuality_N8n::connected(), a
 * key stored and its last probe passing).
 *
 * @param {Object} data The stored state.
 * @return {boolean} Whether the section shows the summary.
 */
const isConnected = ( data ) => !! data.connected;

/**
 * The REST error's own message, or the generic one.
 *
 * @param {Object} err apiFetch rejection.
 * @return {string} Message to show.
 */
function errorMessage( err ) {
	return (
		( err && err.message ) ||
		__(
			"Could not reach this site's REST API. Reload the page and try again.",
			'postquality'
		)
	);
}

/**
 * @param {Object}                     props
 * @param {((state: Object) => void)=} props.onChange `( { base_url, key_set, key_hint, probe, connected, setup, adoptable, rotatable } )` after a call that read or stored the state.
 * @param {string=}                    props.variant  The submit's and the confirm's Button variant: 'primary' (default) or 'secondary'.
 * @return {Element|null} The section.
 */
export default function N8nConnection( { onChange, variant = 'primary' } ) {
	const [ state, setState ] = useState( null ); // { base_url, key_set, key_hint, probe, connected, setup, adoptable, rotatable }
	const [ loadError, setLoadError ] = useState( '' );
	const [ url, setUrl ] = useState( '' );
	const [ key, setKey ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	// Each block's last cause, shown in the block that made the call.
	const [ failure, setFailure ] = useState( {} ); // { connection?, adoption? }
	const [ changing, setChanging ] = useState( false ); // Change pressed on a connected site
	const [ proposal, setProposal ] = useState( null ); // GET /n8n/adoption, while open
	// Story 71: the Start over Modal, and its removal checkbox.
	const [ startingOver, setStartingOver ] = useState( false );
	const [ removeToo, setRemoveToo ] = useState( false );
	const startOverButtonRef = useRef( null );
	// Story 76: the Update workflow Modal, and the page button that asked (focus returns there).
	const [ confirmingUpdate, setConfirmingUpdate ] = useState( false );
	const updateButtonRef = useRef( null );
	// Where keyboard focus goes after a state change: the pressed button unmounts.
	const [ focusTo, setFocusTo ] = useState( null ); // 'change' | 'summary' | 'proposal' | 'closed'
	const formRef = useRef( null );
	const changeRef = useRef( null );
	const proposalRef = useRef( null );
	const offerRef = useRef( null );
	const managedRef = useRef( null );

	// change: the address field. summary: the Change button. proposal: the
	// proposal. closed: the offer button when it shows again, else the managed line.
	useEffect( () => {
		if ( ! focusTo ) {
			return;
		}
		const targets = {
			change: () =>
				formRef.current && formRef.current.querySelector( 'input' ),
			summary: () => changeRef.current,
			proposal: () => proposalRef.current,
			closed: () => offerRef.current || managedRef.current,
		};
		const target = targets[ focusTo ]();
		if ( target ) {
			target.focus();
		}
		setFocusTo( null );
	}, [ focusTo ] );

	// One read on mount; a new `onChange` prop never re-reads.
	useEffect( () => {
		apiFetch( { path: PATH } ).then(
			( data ) => {
				setState( data );
				setUrl( data.base_url );
				if ( onChange ) {
					onChange( data );
				}
			},
			( err ) => setLoadError( errorMessage( err ) )
		);
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [] );

	// Story 76: the page's Update workflow on an adopted map asks here first,
	// from mount: an event before the state arrives opens the Modal once the
	// managed block (its home) renders. The wizard never listens.
	useEffect( () => {
		if ( variant !== 'secondary' ) {
			return;
		}
		const ask = ( event ) => {
			if ( event.detail && event.detail.action === 'update' ) {
				event.preventDefault();
				updateButtonRef.current = event.detail.element;
				setConfirmingUpdate( true );
			}
		};
		document.addEventListener( CONFIRM_ACTION_EVENT, ask );
		return () => document.removeEventListener( CONFIRM_ACTION_EVENT, ask );
	}, [ variant ] );

	if ( loadError ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ loadError }
			</Notice>
		);
	}
	if ( ! state ) {
		return null;
	}

	const connected = isConnected( state );
	// Story 74: the stored key's last probe was refused; the form stays open under its Notice.
	const refusal = ! connected && state.key_set && !! state.probe;
	// A form shows while nothing passes, or while the owner changes a passing connection.
	const formOpen = changing || ! connected;

	/**
	 * Set one block's failure Notice; the other block's stays.
	 *
	 * @param {string} block   'connection' | 'adoption'.
	 * @param {string} message The cause, '' to drop it.
	 */
	const failIn = ( block, message ) =>
		setFailure( ( current ) => ( { ...current, [ block ]: message } ) );
	const clearFailure = ( block ) => failIn( block, '' );

	/**
	 * One REST call: busy while it runs, a refusal in the failure Notice of
	 * the block that made it; the other block's cause stays.
	 *
	 * @param {string}                   block   'connection' | 'adoption'.
	 * @param {Object}                   options apiFetch options.
	 * @param {(data: Object) => void}   done    `( data )` on success.
	 * @param {((err: Object) => void)=} refused `( err )` after a refusal.
	 */
	const call = ( block, options, done, refused ) => {
		setBusy( true );
		clearFailure( block );
		apiFetch( options ).then(
			( data ) => {
				setBusy( false );
				done( data );
			},
			( err ) => {
				setBusy( false );
				failIn( block, errorMessage( err ) );
				if ( refused ) {
					refused( err );
				}
			}
		);
	};

	/**
	 * The reply is the stored state. Nothing to adopt any more (Forget key):
	 * an open proposal closes with the offer. The fields stay as typed: the
	 * adoption block never rewrites the connection block's form.
	 *
	 * @param {Object} data The stored state.
	 */
	const stored = ( data ) => {
		setState( data );
		if ( ! data.adoptable ) {
			setProposal( null );
		}
		if ( onChange ) {
			onChange( data );
		}
	};

	/**
	 * One call to the connection route. A POST reply's `probe` is this run's
	 * result. A failed one is stored all the same (story 74: the server may
	 * have recorded a refusal of the stored key): still connected, the
	 * passing probe stays shown and the failure goes in the Notice; a stored
	 * refusal shows in its own Notice above the form. A passing one shows
	 * the summary; Forget shows the fields again. On the page, a flip of
	 * `connected` re-reads the page's body: Update, Rotate and the adoption
	 * offer follow it; Forget always re-reads it, with its reply as the
	 * outcome line (bug 143: after Start over the page drops to state 1,
	 * where this section is not shown).
	 *
	 * @param {Object} options apiFetch options beyond the path.
	 */
	const send = ( options ) =>
		call( 'connection', { path: PATH, ...options }, ( data ) => {
			const forgot = options.method === 'DELETE';
			if (
				! onChange &&
				( forgot || isConnected( data ) !== isConnected( state ) )
			) {
				requestWorkflowRefresh(
					WORKFLOW_REFRESH_EVENT,
					'pqm-n8n-connection',
					forgot
						? {
								message: __(
									'The n8n API key is removed from this site.',
									'postquality'
								),
								tone: 'success',
							}
						: undefined
				);
			}
			if ( data.probe && ! data.probe.ok ) {
				stored(
					isConnected( data ) && isConnected( state )
						? { ...data, probe: state.probe }
						: data
				);
				// No key stored: no stored-refusal Notice, so the cause shows here.
				if ( isConnected( data ) || ! data.key_set ) {
					failIn( 'connection', data.probe.message );
				}
				return;
			}
			stored( data );
			setUrl( data.base_url );
			setKey( '' );
			// A new connection: a proposal read from the previous one closes.
			if ( changing ) {
				setProposal( null );
			}
			setChanging( false );
			if ( ! isConnected( data ) ) {
				setFocusTo( 'change' ); // the fields replaced the summary
			} else if ( formOpen ) {
				setFocusTo( 'summary' ); // the summary replaced the form
			}
		} );

	const connect = ( event ) => {
		event.preventDefault();
		const data = { base_url: url.trim() };
		if ( key.trim() ) {
			data.api_key = key.trim();
		}
		send( { method: 'POST', data } );
	};

	// Change opens the fields over the stored address, the key empty (write-only).
	const change = () => {
		setUrl( state.base_url );
		setKey( '' );
		setChanging( true );
		setFocusTo( 'change' );
	};
	const cancelChange = () => {
		setUrl( state.base_url );
		setKey( '' );
		setChanging( false );
		clearFailure( 'connection' );
		setFocusTo( 'summary' );
	};

	// Entry 8: what the plugin would manage (one read of n8n), then the owner's confirm.
	const look = () =>
		call( 'adoption', { path: ADOPTION_PATH }, ( data ) => {
			setProposal( data );
			setFocusTo( 'proposal' );
		} );
	const adopt = () =>
		call(
			'adoption',
			{
				path: ADOPTION_PATH,
				method: 'POST',
				data: { workflow_id: proposal.workflow.id },
			},
			( data ) => {
				setProposal( null );
				stored( data );
				setFocusTo( 'closed' );
				// The reply is the island's state, not the page's body: the
				// page re-reads it (Update and Rotate are offered from now on).
				requestWorkflowRefresh( WORKFLOW_REFRESH_EVENT );
			},
			// Refused (n8n changed since, or the read failed): the offer again, to look again.
			() => {
				setProposal( null );
				setFocusTo( 'closed' );
			}
		);

	const cancelProposal = () => {
		setProposal( null );
		clearFailure( 'adoption' );
		setFocusTo( 'closed' );
	};

	// The stored key's last 4 characters, empty for a short key (server rule).
	const hint = ( state.key_set && state.key_hint ) || '';
	let keyState = __( 'API key: not set', 'postquality' );
	let keyStateSentence = '';
	if ( hint ) {
		keyState = sprintf(
			/* translators: %s: the stored key's last four characters */
			__( 'API key: set, ending in %s', 'postquality' ),
			hint
		);
		keyStateSentence = __( 'Type a new key to replace it.', 'postquality' );
	} else if ( state.key_set ) {
		keyState = __( 'API key: set', 'postquality' );
		keyStateSentence = __(
			'A key is stored. Type a new key to replace it.',
			'postquality'
		);
	}
	// Story 169: the hint names the scopes the setup needs, in every state; the
	// link follows the address as it is typed (before any save).
	const keysPage = apiKeysPage( url );
	const keyHelp = (
		<>
			{ keyStateSentence && <>{ keyStateSentence } </> }
			{ createInterpolateElement(
				__(
					'Create one in n8n under <a>Settings → n8n API</a>. Use a key for this site alone, with an expiration date, and choose Custom with these scopes:',
					'postquality'
				),
				{
					a: keysPage ? (
						// eslint-disable-next-line jsx-a11y/anchor-has-content -- content comes from the translated string.
						<a href={ keysPage } target="_blank" rel="noreferrer" />
					) : (
						<span />
					),
				}
			) }
			{ SCOPE_GROUPS.map( ( [ label, scopes ] ) => (
				<Fragment key={ scopes[ 0 ] }>
					{ ' ' }
					<span className="pqm-n8n-scopes">
						{ label }
						{ scopes.map( ( scope ) => (
							<Fragment key={ scope }>
								{ ' ' }
								<code>{ scope }</code>
							</Fragment>
						) ) }
					</span>
				</Fragment>
			) ) }
		</>
	);
	// The stored key is re-used for the stored address only (server rule).
	const canSubmit =
		!! url.trim() &&
		( !! key.trim() || ( state.key_set && url.trim() === state.base_url ) );
	// One primary at most: the open form's submit, else the proposal's confirm
	// (`variant`: secondary on the page, where the status block holds the one
	// primary action).
	const primary = variant;
	const confirmVariant = formOpen ? 'secondary' : primary;

	// Story 71: the instance the map was made on, as the page names it; the connected one when the map has none.
	const mapHost =
		( state.setup && state.setup.host ) ||
		state.base_url.replace( /^https?:\/\//, '' );
	const otherInstance = !! state.setup && state.setup.same_instance === false;
	// The removal is offered only where the map's ids mean something: the connected instance, a key that passes.
	const canRemove = !! state.setup && ! otherInstance && connected;
	const openStartOver = () => {
		// Owner, 2026-12-14 (story 167): unticked always, wizard-made or adopted.
		setRemoveToo( false );
		setStartingOver( true );
	};
	// Cancel, the close button and Escape send nothing; focus back on Start over.
	const cancelStartOver = () => {
		setStartingOver( false );
		const button = startOverButtonRef.current;
		if ( button && button.isConnected ) {
			button.focus();
		}
	};
	// DELETE /n8n/setup: the reply is the island's state and its message; the
	// page re-reads its body (state 2), writes the message as its outcome line
	// and opens and focuses this disclosure — a swap from inside the island
	// would unmount it under a destructive confirmation.
	const startOver = () =>
		call(
			'adoption',
			{
				path: SETUP_PATH,
				method: 'DELETE',
				data: { remove_from_n8n: canRemove && removeToo },
			},
			( data ) => {
				setStartingOver( false );
				stored( data );
				requestWorkflowRefresh(
					WORKFLOW_REFRESH_EVENT,
					'pqm-n8n-connection',
					data.message
						? { message: data.message, tone: data.tone }
						: undefined
				);
			},
			// Refused: the Modal closes, the cause shows in the adoption block's Notice.
			() => {
				setStartingOver( false );
				setFocusTo( 'closed' );
			}
		);

	// Story 76: Cancel or the dialog's close sends nothing; focus back on the page's button.
	const cancelUpdate = () => {
		setConfirmingUpdate( false );
		const button = updateButtonRef.current;
		if ( button && button.isConnected ) {
			button.focus();
		}
	};
	// The swapped body's primary, else its status block (swapWorkflowStatus()'s rule in pqm-admin.js).
	const swapAndFocus = ( html ) => {
		swapStatusBlock( html );
		const status = document.querySelector(
			'#pqm-workflow-body .pqm-workflow-status'
		);
		const primaryButton =
			status && status.querySelector( '.button-primary' );
		if ( primaryButton ) {
			primaryButton.focus();
		} else if ( status ) {
			status.setAttribute( 'tabindex', '-1' );
			status.focus();
		}
	};
	// The same POST the button makes. A reply's body (passing, or a refusal
	// carrying it, story 74) is swapped in, which remounts the island; a
	// refusal without one closes the Modal, its cause in the adoption block.
	const confirmUpdate = () =>
		call(
			'adoption',
			{
				path: '/post-quality/v1/n8n/workflow',
				method: 'POST',
				data: {},
			},
			( data ) => swapAndFocus( data.status_html ),
			( err ) => {
				if ( err && err.data && err.data.status_html ) {
					swapAndFocus( err.data.status_html );
				} else {
					setConfirmingUpdate( false );
					setFocusTo( 'closed' );
				}
			}
		);

	let managed = '';
	if ( otherInstance ) {
		managed = sprintf(
			/* translators: 1: the n8n host the setup was made on; 2: the connected n8n host */
			__(
				'The plugin set this workflow up on %1$s; you are connected to %2$s now. Update workflow and Rotate token stay off until you connect %1$s again or start over.',
				'postquality'
			),
			mapHost,
			state.base_url.replace( /^https?:\/\//, '' )
		);
	} else if ( state.setup && state.rotatable ) {
		managed = state.setup.wizard_created
			? sprintf(
					/* translators: %s: date */
					__(
						'The plugin set this workflow up on %s. It can update the workflow and rotate the webhook token from this page.',
						'postquality'
					),
					dateOf( state.setup.at )
				)
			: sprintf(
					/* translators: %s: date */
					__(
						'The plugin has managed this workflow since %s: it can update the workflow and rotate the webhook token from this page. Nothing in n8n changed.',
						'postquality'
					),
					dateOf( state.setup.at )
				);
	} else if ( state.setup ) {
		// Bug 143: the page offers no Update or Rotate now (managed_blocked()); say only what holds.
		managed = state.setup.wizard_created
			? sprintf(
					/* translators: %s: date */
					__(
						'The plugin set this workflow up on %s.',
						'postquality'
					),
					dateOf( state.setup.at )
				)
			: sprintf(
					/* translators: %s: date */
					__(
						'The plugin has managed this workflow since %s.',
						'postquality'
					),
					dateOf( state.setup.at )
				);
		if ( ! connected ) {
			managed +=
				' ' +
				__(
					'Updating the workflow and rotating the webhook token wait for a working n8n API key.',
					'postquality'
				);
		}
	}

	/**
	 * The failure Notice, in the block whose call failed.
	 *
	 * @param {string} block 'connection' | 'adoption'.
	 * @return {Element|null} The Notice.
	 */
	const failureIn = ( block ) =>
		failure[ block ] ? (
			<Notice status="error" isDismissible={ false }>
				{ failure[ block ] }
			</Notice>
		) : null;

	// In the summary, and in the form while a stored key does not pass.
	const recheckButton = (
		<Button
			variant="secondary"
			type="button"
			className="pqm-n8n-recheck"
			disabled={ busy }
			onClick={ () => send( { method: 'POST' } ) }
		>
			{ __( 'Check again', 'postquality' ) }
		</Button>
	);
	const forgetButton = (
		<Button
			variant="secondary"
			isDestructive
			type="button"
			className="pqm-n8n-forget"
			disabled={ busy }
			onClick={ () => send( { method: 'DELETE' } ) }
		>
			{ __( 'Forget key', 'postquality' ) }
		</Button>
	);

	const form = (
		<form
			className="pqm-n8n-connection-form"
			onSubmit={ connect }
			ref={ formRef }
		>
			<TextControl
				label={ __( 'n8n address', 'postquality' ) }
				help={ __(
					'The address you open n8n at. Only the domain is kept.',
					'postquality'
				) }
				type="url"
				value={ url }
				onChange={ setUrl }
				placeholder="https://n8n.example.com"
				__nextHasNoMarginBottom
			/>
			<TextControl
				label={ __( 'n8n API key', 'postquality' ) }
				help={ keyHelp }
				type="password"
				autoComplete="new-password"
				placeholder={ hint ? '••••••••' + hint : undefined }
				value={ key }
				onChange={ setKey }
				__nextHasNoMarginBottom
			/>
			<div className="pqm-n8n-connection-actions">
				<Button
					variant={ primary }
					type="submit"
					isBusy={ busy }
					disabled={ busy || ! canSubmit }
				>
					{ changing
						? __( 'Save and check', 'postquality' )
						: __( 'Connect', 'postquality' ) }
				</Button>
				{ changing && (
					<Button
						variant="secondary"
						type="button"
						className="pqm-n8n-change-cancel"
						disabled={ busy }
						onClick={ cancelChange }
					>
						{ __( 'Cancel', 'postquality' ) }
					</Button>
				) }
				{ ! changing && state.key_set && (
					<>
						{ recheckButton }
						{ forgetButton }
					</>
				) }
			</div>
		</form>
	);

	const summary = (
		<div className="pqm-n8n-connection-actions pqm-n8n-summary">
			{ recheckButton }
			<Button
				variant="secondary"
				type="button"
				className="pqm-n8n-change"
				ref={ changeRef }
				disabled={ busy }
				onClick={ change }
			>
				{ __( 'Change', 'postquality' ) }
			</Button>
			{ forgetButton }
		</div>
	);

	let adoption = null;
	if ( managed ) {
		adoption = (
			<>
				<p className="pqm-n8n-managed" tabIndex="-1" ref={ managedRef }>
					{ managed }
				</p>
				{ /* The page only: inside the setup wizard (variant primary) a second Modal would open over it. */ }
				{ variant === 'secondary' && (
					<Button
						variant="secondary"
						isDestructive
						type="button"
						className="pqm-n8n-start-over"
						ref={ startOverButtonRef }
						disabled={ busy }
						onClick={ openStartOver }
					>
						{ __( 'Start over', 'postquality' ) }
					</Button>
				) }
				{ variant === 'secondary' && startingOver && (
					<Modal
						title={ __(
							'Start the n8n setup over?',
							'postquality'
						) }
						className="pqm-n8n-start-over-modal"
						size="medium"
						focusOnMount="firstContentElement"
						onRequestClose={ cancelStartOver }
					>
						<p>
							{ __(
								"This site forgets its n8n setup: the workflow, the webhook URL and the setup guide's progress.",
								'postquality'
							) }
						</p>
						<p>
							{ __(
								'Your n8n API key stays, so you can set n8n up again right away.',
								'postquality'
							) }
						</p>
						{ canRemove ? (
							<CheckboxControl
								label={ sprintf(
									/* translators: %s: the n8n host that holds the workflow and credentials */
									__(
										'Also delete the workflow and its credentials on %s',
										'postquality'
									),
									mapHost
								) }
								help={
									state.setup.wizard_created
										? __(
												'n8n cannot restore them.',
												'postquality'
											)
										: __(
												'You made them by hand in n8n, and n8n cannot restore them.',
												'postquality'
											)
								}
								checked={ removeToo }
								onChange={ setRemoveToo }
								__nextHasNoMarginBottom
							/>
						) : (
							<p className="pqm-n8n-start-over-stays">
								{ otherInstance
									? sprintf(
											/* translators: %s: the n8n host the setup was made on */
											__(
												'Your workflow and credentials stay on %s. The plugin is not connected to it.',
												'postquality'
											),
											mapHost
										)
									: sprintf(
											/* translators: %s: the n8n host the setup was made on */
											__(
												'Your workflow and credentials stay on %s.',
												'postquality'
											),
											mapHost
										) }
							</p>
						) }
						<div className="pqm-n8n-connection-actions">
							<Button
								variant="tertiary"
								type="button"
								className="pqm-n8n-start-over-cancel"
								disabled={ busy }
								onClick={ cancelStartOver }
							>
								{ __( 'Cancel', 'postquality' ) }
							</Button>
							<Button
								variant="primary"
								isDestructive={ canRemove && removeToo }
								type="button"
								className="pqm-n8n-start-over-confirm"
								isBusy={ busy }
								disabled={ busy }
								onClick={ startOver }
							>
								{ canRemove && removeToo
									? __(
											'Start over and delete in n8n',
											'postquality'
										)
									: __( 'Start over', 'postquality' ) }
							</Button>
						</div>
					</Modal>
				) }
				{ variant === 'secondary' && confirmingUpdate && (
					<Modal
						title={ __( 'Replace the workflow?', 'postquality' ) }
						className="pqm-n8n-update-modal"
						onRequestClose={ cancelUpdate }
					>
						<p>
							{ __(
								"This replaces every node, connection and setting of the workflow with this plugin's template. Its credentials, webhook path and name stay.",
								'postquality'
							) }
						</p>
						<p>
							{ __(
								'n8n keeps its own version history.',
								'postquality'
							) }
						</p>
						<div className="pqm-n8n-connection-actions">
							<Button
								variant="primary"
								type="button"
								className="pqm-n8n-update-confirm"
								isBusy={ busy }
								disabled={ busy }
								onClick={ confirmUpdate }
							>
								{ __( 'Update workflow', 'postquality' ) }
							</Button>
							<Button
								variant="secondary"
								type="button"
								className="pqm-n8n-update-cancel"
								disabled={ busy }
								onClick={ cancelUpdate }
							>
								{ __( 'Cancel', 'postquality' ) }
							</Button>
						</div>
					</Modal>
				) }
			</>
		);
	} else if ( proposal ) {
		adoption = (
			<div className="pqm-n8n-proposal" tabIndex="-1" ref={ proposalRef }>
				<p>
					{ sprintf(
						/* translators: 1: the n8n workflow's name; 2: its webhook path */
						__(
							'Found at your webhook URL: %1$s, listening on /webhook/%2$s.',
							'postquality'
						),
						proposal.workflow.name,
						proposal.workflow.path
					) }
				</p>
				<ul className="pqm-n8n-proposal-credentials">
					<li>
						{ sprintf(
							/* translators: %s: an n8n credential's name */
							__( 'Webhook token: %s', 'postquality' ),
							credentialName( proposal.credentials.webhook )
						) }
					</li>
					<li>
						{ sprintf(
							/* translators: %s: an n8n credential's name */
							__( 'Anthropic: %s', 'postquality' ),
							credentialName( proposal.credentials.anthropic )
						) }
					</li>
					{ /* Pro build only: the server sends rewrite_ready there. */ }
					{ 'rewrite_ready' in proposal && (
						<li>
							{ proposal.credentials.wordpress
								? sprintf(
										/* translators: %s: an n8n credential's name */
										__( 'WordPress: %s', 'postquality' ),
										credentialName(
											proposal.credentials.wordpress
										)
									)
								: __(
										'WordPress: none. Rewrite stays off until a credential is set on Update WP Post (Rewrite).',
										'postquality'
									) }
						</li>
					) }
				</ul>
				<p>{ __( 'Nothing in n8n changes.', 'postquality' ) }</p>
				<div className="pqm-n8n-connection-actions">
					<Button
						variant={ confirmVariant }
						type="button"
						className="pqm-n8n-adopt-confirm"
						isBusy={ busy }
						disabled={ busy }
						onClick={ adopt }
					>
						{ __( 'Manage this workflow', 'postquality' ) }
					</Button>
					<Button
						variant="secondary"
						type="button"
						className="pqm-n8n-adopt-cancel"
						disabled={ busy }
						onClick={ cancelProposal }
					>
						{ __( 'Cancel', 'postquality' ) }
					</Button>
				</div>
			</div>
		);
	} else if ( state.adoptable ) {
		adoption = (
			<div className="pqm-n8n-adoption-offer">
				<p>
					{ __(
						'Your workflow was set up by hand. Let the plugin manage it, and you can update it and rotate the webhook token from this page later. Nothing in n8n changes.',
						'postquality'
					) }
				</p>
				<Button
					variant="secondary"
					type="button"
					className="pqm-n8n-adopt"
					ref={ offerRef }
					isBusy={ busy }
					disabled={ busy }
					onClick={ look }
				>
					{ __(
						'Let the plugin manage this workflow',
						'postquality'
					) }
				</Button>
			</div>
		);
	}
	const adoptionFailure = failureIn( 'adoption' );

	return (
		<div className="pqm-n8n-connection">
			<div className="pqm-n8n-connection-block">
				{ formOpen && (
					<p>
						{ __(
							'Connect your n8n instance with an n8n API key. The plugin checks whether it can set up the workflow there; the check changes nothing in n8n.',
							'postquality'
						) }
					</p>
				) }
				{ connected || refusal ? (
					<Notice
						status={ connected ? 'success' : 'error' }
						isDismissible={ false }
					>
						{ state.probe.message }{ ' ' }
						{ sprintf(
							/* translators: %s: date and time of the last check */
							__( 'Checked %s.', 'postquality' ),
							new Date( state.probe.at * 1000 ).toLocaleString()
						) }
					</Notice>
				) : null }
				<p className="pqm-n8n-key-state">
					{ formOpen
						? keyState
						: sprintf(
								/* translators: 1: the n8n instance's host; 2: the stored key's state, e.g. "API key: set, ending in ab12" */
								__( 'n8n at %1$s · %2$s', 'postquality' ),
								state.base_url.replace( /^https?:\/\//, '' ),
								keyState
							) }
				</p>
				{ formOpen ? form : summary }
				{ failureIn( 'connection' ) }
			</div>
			{ ( adoption || adoptionFailure ) && (
				<div className="pqm-n8n-adoption">
					{ adoption }
					{ adoptionFailure }
				</div>
			) }
		</div>
	);
}
