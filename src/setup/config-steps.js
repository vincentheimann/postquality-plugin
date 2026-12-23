/**
 * Configuration steps (story 55) — after the first review, the setup dialog
 * walks the Blog Profile, the Editorial Standards and scheduled reviews.
 * Each body shows the stored choice from GET /setup and follows the
 * Settings page's control model (story 26): a preset is a read-only choice
 * whose text shows muted, Custom is the one editable path and starts from
 * the stored custom text. A body saves through `onSave( data )` (the
 * dialog posts it to POST /setup/settings, ticks the step and moves on);
 * Skip lives in the dialog's footer and writes no setting.
 */
import {
	Button,
	Notice,
	RadioControl,
	TextareaControl,
} from '@wordpress/components';
import { createInterpolateElement, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { commandLabel } from '../kit/copy';

const SETTINGS_URL = 'admin.php?page=postquality-settings';
// The same address as PHP's POSTQUALITY_PRICING_URL; the render-matrix harness fails when they differ.
const PRICING_URL = 'https://postquality.com/pricing/';

/**
 * A preset choice with its Custom text (Blog Profile, Editorial Standards).
 *
 * @param {Object}                 props
 * @param {string}                 props.why         One-line reason the setting matters.
 * @param {string}                 props.label       Radio group label.
 * @param {string}                 props.textLabel   Custom textarea label.
 * @param {Array}                  props.options     `[{ value, label, text }]` from GET /setup.
 * @param {string}                 props.choiceKey   Settings key of the radio.
 * @param {string}                 props.textKey     Settings key of the Custom text.
 * @param {Object}                 props.state       GET /setup state.
 * @param {string}                 props.placeholder Custom textarea placeholder.
 * @param {string}                 props.emptyHint   What the AI assumes for an empty text.
 * @param {boolean}                props.saving      Whether a save is in flight.
 * @param {(data: Object) => void} props.onSave      Saves `data` and moves on.
 * @return {Element} The step body.
 */
function PresetChoice( {
	why,
	label,
	textLabel,
	options,
	choiceKey,
	textKey,
	state,
	placeholder,
	emptyHint,
	saving,
	onSave,
} ) {
	const [ choice, setChoice ] = useState( state[ choiceKey ] );
	const [ text, setText ] = useState( state[ textKey ] );
	const preset = options.find( ( item ) => item.value === choice );
	const isCustom = choice === 'custom' || ! preset;

	// A preset saves its key alone; Custom saves the key and its text.
	const save = () =>
		onSave(
			isCustom
				? { [ choiceKey ]: 'custom', [ textKey ]: text }
				: { [ choiceKey ]: choice }
		);

	return (
		<>
			<p>{ why }</p>
			<RadioControl
				label={ label }
				selected={ isCustom ? 'custom' : choice }
				options={ options.map( ( item ) => ( {
					value: item.value,
					label: item.label,
				} ) ) }
				onChange={ setChoice }
			/>
			{ isCustom ? (
				<TextareaControl
					label={ textLabel }
					help={ emptyHint }
					value={ text }
					onChange={ setText }
					placeholder={ placeholder }
					rows={ 4 }
					__nextHasNoMarginBottom
				/>
			) : (
				<p className="pqm-muted pqm-setup-preset" aria-live="polite">
					{ preset.text }
				</p>
			) }
			<div className="pqm-setup-save">
				<Button
					variant="primary"
					onClick={ save }
					isBusy={ saving }
					disabled={ saving }
				>
					{ __( 'Save and continue', 'postquality' ) }
				</Button>
			</div>
		</>
	);
}

function Profile( props ) {
	return (
		<PresetChoice
			{ ...props }
			why={ __(
				'Who you write for. Reviews and rewrites then judge your posts for your niche and your readers.',
				'postquality'
			) }
			label={ __( 'Blog Profile', 'postquality' ) }
			textLabel={ __( 'Website Context', 'postquality' ) }
			options={ props.state.profiles }
			choiceKey="blog_profile"
			textKey="website_context"
			placeholder={ __(
				'e.g. A blog about home automation for tech-savvy homeowners. Readers want hands-on tutorials, honest product experiences, and privacy-friendly setups.',
				'postquality'
			) }
			emptyHint={ __(
				'Describe your site and readers in two or three sentences. Empty: the AI assumes "a general audience blog".',
				'postquality'
			) }
		/>
	);
}

function Standards( props ) {
	return (
		<PresetChoice
			{ ...props }
			why={ __(
				"Advice on voice and style, sent with each review. It advises; each post keeps its author's own voice.",
				'postquality'
			) }
			label={ __( 'Editorial Standards', 'postquality' ) }
			textLabel={ __( 'Your Editorial Standards', 'postquality' ) }
			options={ props.state.voice_presets }
			choiceKey="brand_voice_preset"
			textKey="brand_voice"
			placeholder={ __(
				'e.g. Active voice, short paragraphs, no buzzwords. Back every statistic with a source.',
				'postquality'
			) }
			emptyHint={ __(
				'Empty: no advice on voice or style is sent, and each post is read in its own voice.',
				'postquality'
			) }
		/>
	);
}

/**
 * Scheduled reviews: one click turns them on with the stored knobs (the
 * defaults on a new site), for a pro site and a user who manages agents.
 *
 * @param {Object}                 props
 * @param {Object}                 props.state  GET /setup state.
 * @param {boolean}                props.saving Whether a save is in flight.
 * @param {(data: Object) => void} props.onSave Saves `data` and moves on.
 * @return {Element} The step body.
 */
function Schedule( { state, saving, onSave } ) {
	const why = (
		<p>
			{ __(
				'Scheduled reviews re-check your posts in the background, so older posts stay sharp without a click.',
				'postquality'
			) }
		</p>
	);
	// Role first, then plan — like the Settings page (hidden beats locked).
	if ( ! state.can_manage_agents ) {
		return (
			<>
				{ why }
				<Notice status="info" isDismissible={ false }>
					{ __(
						'Scheduled reviews are set in Settings → Automation, which your role does not include. Ask an administrator to turn them on.',
						'postquality'
					) }
				</Notice>
			</>
		);
	}

	// PQM-45: what Pro gives here, in one sentence, and one link. The Free
	// build never shows this step (steps.js), so the line reaches a Pro build
	// without a working license only.
	if ( ! state.is_pro ) {
		return (
			<>
				{ why }
				<Notice status="info" isDismissible={ false }>
					{ state.cron_enabled
						? __(
								'Scheduled reviews are set up on this site. With Pro you choose how often they run and which posts they pick.',
								'postquality'
							)
						: __(
								'With Pro, scheduled reviews run every day or every week: first on the posts not reviewed yet, then on those that score low or were reviewed long ago.',
								'postquality'
							) }{ ' ' }
					<a href={ PRICING_URL }>
						{ __( 'Get Pro', 'postquality' ) }
					</a>
				</Notice>
			</>
		);
	}

	const knobs = sprintf(
		/* translators: 1: agent label, e.g. "Review"; 2: "every day" or "every week"; 3: posts per run; 4: score 0–100; 5: days */
		__(
			'%1$s runs %2$s on up to %3$d posts: first those it has not run on yet, then those whose latest result scores below %4$d and that were updated since, and those whose latest result is older than %5$d days.',
			'postquality'
		),
		commandLabel( state.cron_command ),
		state.cron_frequency === 'weekly'
			? __( 'every week', 'postquality' )
			: __( 'every day', 'postquality' ),
		state.cron_batch_size,
		state.cron_min_score,
		state.cron_max_age_days
	);
	const enabled = state.cron_enabled;

	return (
		<>
			{ why }
			<p>
				{ enabled
					? __( 'Scheduled reviews are on.', 'postquality' )
					: __(
							'Turn them on with these settings:',
							'postquality'
						) }{ ' ' }
				{ knobs }
			</p>
			<p>
				{ createInterpolateElement(
					__(
						'Tune them any time in <a>Settings → Automation</a>.',
						'postquality'
					),
					// eslint-disable-next-line jsx-a11y/anchor-has-content -- the text comes from the translation.
					{ a: <a href={ `${ SETTINGS_URL }#pqm-cron-settings` } /> }
				) }
			</p>
			{ ! enabled && (
				<div className="pqm-setup-save">
					<Button
						variant="primary"
						onClick={ () => onSave( { cron_enabled: true } ) }
						isBusy={ saving }
						disabled={ saving }
					>
						{ __( 'Turn on scheduled reviews', 'postquality' ) }
					</Button>
				</div>
			) }
		</>
	);
}

/** The three configuration steps, in order (the dialog appends them). */
export const CONFIG_STEPS = [
	{
		key: 'profile',
		title: __( 'Choose your Blog Profile', 'postquality' ),
		config: true,
		Body: Profile,
	},
	{
		key: 'standards',
		title: __( 'Set your Editorial Standards', 'postquality' ),
		config: true,
		Body: Standards,
	},
	{
		key: 'schedule',
		title: __( 'Turn on scheduled reviews', 'postquality' ),
		config: true,
		Body: Schedule,
	},
];
