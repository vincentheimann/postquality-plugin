/**
 * ScoreBadge (story 5.2) — numeric score chip: 71+ green, 41–70 orange,
 * 1–40 red, 0 or none grey. The `pqm-score-badge` / `pqm-score-*` rules live
 * in the kit's style.css; pqm-admin.css (Settings and n8n Workflow only)
 * no longer carries them since story 5.7.
 *
 * Story 5.10: an optional `label` renders "label value" (the Yoast pair)
 * and an optional `title` becomes the span's tooltip.
 *
 * Story 173: an optional `srText` replaces the visible text for screen
 * readers (the Yoast badges pass it for a missing score).
 */
import { VisuallyHidden } from '@wordpress/components';

function scoreClass( score ) {
	if ( score === null || score === undefined ) {
		return 'none';
	}
	if ( score >= 71 ) {
		return 'green';
	}
	if ( score >= 41 ) {
		return 'orange';
	}
	if ( score > 0 ) {
		return 'red';
	}
	return 'none';
}

export default function ScoreBadge( { score, label, title, srText } ) {
	const value = score === null || score === undefined ? '—' : score;
	const text = label ? `${ label } ${ value }` : value;

	// Story 173: only the Yoast badges pass `srText`; a missing score then
	// reads as words, not a bare dash. Without it the badge renders as before.
	return (
		<span
			className={ `pqm-score-badge pqm-score-${ scoreClass( score ) }` }
			title={ title }
		>
			{ srText ? (
				<>
					<span aria-hidden="true">{ text }</span>
					<VisuallyHidden>{ srText }</VisuallyHidden>
				</>
			) : (
				text
			) }
		</span>
	);
}
