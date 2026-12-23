/**
 * The Danger Zone island (PQM-16): three actions on Settings → Danger Zone,
 * each behind a Modal that says what goes, how much, and what stays. Delete
 * all reviews and Delete all plugin data stay disabled until the site's host
 * is typed (the server checks it again); Reset settings needs the confirm
 * only. Delete all plugin data offers, only when the server says a setup
 * made on the connected n8n exists, an unticked box to remove its workflow
 * and credentials. The outcome is written in the Modal; closing it reloads
 * the page to its fresh state. Never window.confirm().
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	CheckboxControl,
	Modal,
	Notice,
	TextControl,
} from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

import './style.css';

const BASE = '/post-quality/v1/danger-zone';

/**
 * Whether what was typed is the site's host (case and outer spaces ignored).
 *
 * @param {string} typed What the Administrator typed.
 * @param {string} host  The site's host.
 * @return {boolean} True when the confirm may be enabled.
 */
export function hostTyped( typed, host ) {
	return (
		'' !== host && typed.trim().toLowerCase() === host.trim().toLowerCase()
	);
}

function List( { items } ) {
	return (
		<ul className="pqm-danger-list">
			{ items.map( ( item ) => (
				<li key={ item }>{ item }</li>
			) ) }
		</ul>
	);
}

/**
 * A text or list that depends on the site: a function of the state, else itself.
 *
 * @param {*}      value A value, or a function of the state.
 * @param {Object} state The summary the server gave.
 * @return {*} The value.
 */
function resolve( value, state ) {
	return typeof value === 'function' ? value( state ) : value;
}

function ActionModal( { action, state, onClose } ) {
	const [ typed, setTyped ] = useState( '' );
	const [ removeN8n, setRemoveN8n ] = useState( false );
	const [ busy, setBusy ] = useState( false );
	const [ outcome, setOutcome ] = useState( null );
	const [ error, setError ] = useState( '' );

	const ready = ! action.typed || hostTyped( typed, state.host );
	const done = null !== outcome;

	const run = () => {
		setBusy( true );
		setError( '' );
		const data = { confirm: typed };
		if ( action.n8n ) {
			data.remove_from_n8n = removeN8n;
		}
		apiFetch( { path: BASE + action.path, method: 'POST', data } )
			.then( ( reply ) => setOutcome( reply ) )
			.catch( ( e ) =>
				setError(
					e?.message ||
						__(
							'The request did not go through. Nothing was confirmed as deleted: reload the page to see the current state.',
							'postquality'
						)
				)
			)
			.finally( () => setBusy( false ) );
	};

	const close = () => {
		if ( done ) {
			window.location.reload();
			return;
		}
		onClose();
	};

	return (
		<Modal
			title={ action.title }
			onRequestClose={ close }
			className="pqm-danger-modal"
			size="medium"
		>
			{ done ? (
				<>
					<Notice
						status={
							'warning' === outcome.tone ? 'warning' : 'success'
						}
						isDismissible={ false }
					>
						{ outcome.message }
					</Notice>
					<div className="pqm-danger-buttons">
						<Button variant="primary" onClick={ close }>
							{ __( 'Close and reload', 'postquality' ) }
						</Button>
					</div>
				</>
			) : (
				<>
					<p>
						<strong>
							{ __( 'This will remove:', 'postquality' ) }
						</strong>
					</p>
					<List items={ action.removes( state ) } />
					<p>
						<strong>{ __( 'This stays:', 'postquality' ) }</strong>
					</p>
					<List items={ resolve( action.stays, state ) } />
					{ action.irreversible && (
						<p className="pqm-danger-irreversible">
							{ __(
								'This cannot be undone. Download the reviews first if you may want them.',
								'postquality'
							) }
						</p>
					) }
					{ action.n8n && state.n8n.offer && (
						<CheckboxControl
							label={ __(
								'Also remove the workflow and credentials the plugin created in n8n',
								'postquality'
							) }
							help={ sprintf(
								/* translators: %s: the n8n address */
								__(
									'Only what the plugin created on %s, by the ids it stored. Left unticked, n8n is not touched.',
									'postquality'
								),
								state.n8n.host
							) }
							checked={ removeN8n }
							onChange={ setRemoveN8n }
						/>
					) }
					{ action.typed && (
						<TextControl
							label={ sprintf(
								/* translators: %s: the site's host, to type */
								__( 'Type %s to confirm', 'postquality' ),
								state.host
							) }
							value={ typed }
							onChange={ setTyped }
							autoComplete="off"
							__nextHasNoMarginBottom
						/>
					) }
					{ error && (
						<Notice status="error" isDismissible={ false }>
							{ error }
						</Notice>
					) }
					<div className="pqm-danger-buttons">
						<Button variant="tertiary" onClick={ close }>
							{ __( 'Cancel', 'postquality' ) }
						</Button>
						<Button
							variant="primary"
							isDestructive
							isBusy={ busy }
							disabled={ ! ready || busy }
							onClick={ run }
						>
							{ action.confirm }
						</Button>
					</div>
				</>
			) }
		</Modal>
	);
}

const ACTIONS = [
	{
		key: 'reviews',
		path: '/reviews',
		typed: true,
		irreversible: true,
		title: __( 'Delete all reviews', 'postquality' ),
		description: __(
			'Empties the table of review results. Settings, the n8n connection and the quota counters stay.',
			'postquality'
		),
		button: __( 'Delete all reviews…', 'postquality' ),
		confirm: __( 'Delete all reviews', 'postquality' ),
		removes: ( state ) => [
			sprintf(
				/* translators: %d: number of review results */
				_n(
					'%d review result (every command, every post)',
					'%d review results (every command, every post)',
					state.reviews,
					'postquality'
				),
				state.reviews
			),
		],
		stays: [
			__( 'Your posts and their content', 'postquality' ),
			__(
				'Settings, the webhook token and the n8n connection',
				'postquality'
			),
			__(
				'Monthly quota counters, role choices and the schedule',
				'postquality'
			),
			__(
				'A review still running is saved as a new result when it arrives',
				'postquality'
			),
		],
	},
	{
		key: 'settings',
		path: '/settings',
		typed: false,
		irreversible: false,
		title: __( 'Reset settings', 'postquality' ),
		description: __(
			'Writes the default settings. The webhook token and the n8n Webhook URL stay, so the connection keeps working.',
			'postquality'
		),
		button: __( 'Reset settings…', 'postquality' ),
		confirm: __( 'Reset settings', 'postquality' ),
		removes: () => [
			__(
				'Every setting you changed (models, instructions, voice, Editorial Standards, quota, schedule) goes back to its default',
				'postquality'
			),
			__( 'The setup guide starts again', 'postquality' ),
			__(
				'Scheduled reviews are off again, as by default',
				'postquality'
			),
		],
		stays: [
			__( 'Review results', 'postquality' ),
			__( 'The webhook token and the n8n Webhook URL', 'postquality' ),
			__(
				'The n8n connection (address and key) and the setup the plugin made',
				'postquality'
			),
			__( 'Role choices and monthly counters', 'postquality' ),
		],
	},
	{
		key: 'data',
		path: '/data',
		typed: true,
		n8n: true,
		irreversible: true,
		title: __( 'Delete all plugin data', 'postquality' ),
		description: ( state ) =>
			state.multisite
				? __(
						'Removes what the plugin stores for this site, then sets it up again, as after a fresh activation. The monthly counters and dismissed notices of users stay: every site of the network shares them.',
						'postquality'
					)
				: __(
						'Removes everything the plugin stores, as deleting it would, then sets it up again, as after a fresh activation.',
						'postquality'
					),
		button: __( 'Delete all plugin data…', 'postquality' ),
		confirm: __( 'Delete all plugin data', 'postquality' ),
		removes: ( state ) => [
			sprintf(
				/* translators: %d: number of review results */
				_n(
					'%d review result and the table that holds it (an empty one is created again)',
					'%d review results and the table that holds them (an empty one is created again)',
					state.reviews,
					'postquality'
				),
				state.reviews
			),
			__(
				'All settings, the n8n address and API key, the setup the plugin made and the setup guide',
				'postquality'
			),
			...( state.multisite
				? []
				: [
						sprintf(
							/* translators: %d: number of users */
							_n(
								'The monthly counter of %d user',
								'The monthly counters of %d users',
								state.quota_users,
								'postquality'
							),
							state.quota_users
						),
					] ),
			__(
				'The role choices on Settings → Roles: they return to the defaults',
				'postquality'
			),
			state.multisite
				? __( 'The review schedule', 'postquality' )
				: __(
						'The review schedule, and the dismissed notices',
						'postquality'
					),
			__(
				'The webhook token changes: the workflow in n8n stops being accepted until you set n8n up again',
				'postquality'
			),
		],
		stays: ( state ) => [
			__(
				'Your posts and their content, including inserted Takeaways and Sources blocks',
				'postquality'
			),
			__( 'Freemius’s own record and your license', 'postquality' ),
			__(
				'Anything in n8n, unless you tick the box below',
				'postquality'
			),
			...( state.multisite
				? [
						__(
							'On this network: the monthly counters and dismissed notices of users, which every site of the network shares, and the data of the other sites',
							'postquality'
						),
					]
				: [] ),
		],
	},
];

export default function DangerZone( { state } ) {
	const [ open, setOpen ] = useState( null );

	return (
		<div className="pqm-danger-zone">
			{ ACTIONS.map( ( action ) => (
				<div
					className="notice notice-error inline pqm-danger-row"
					key={ action.key }
				>
					<h3>{ action.title }</h3>
					<p>{ resolve( action.description, state ) }</p>
					<Button
						variant="secondary"
						isDestructive
						onClick={ () => setOpen( action ) }
					>
						{ action.button }
					</Button>
				</div>
			) ) }
			{ open && (
				<ActionModal
					action={ open }
					state={ state }
					onClose={ () => setOpen( null ) }
				/>
			) }
		</div>
	);
}
