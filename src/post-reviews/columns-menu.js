/**
 * ColumnsMenu (PQM-48) — the "Columns" menu in the Post Reviews top bar: one
 * native checkbox per optional column and a "Reset columns" button. The
 * selection checkbox, Post and Actions are not listed: without them a row
 * cannot be identified or acted on. Yoast SEO is listed only while Yoast is
 * active.
 */
import { Button, Dropdown } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { OPTIONAL_COLUMNS } from './view-prefs';

export const COLUMN_LABELS = {
	score: __( 'Score', 'postquality' ),
	yoast: __( 'Yoast SEO', 'postquality' ),
	status: __( 'Status', 'postquality' ),
	progress: __( 'Agents run', 'postquality' ),
	updated: __( 'Updated', 'postquality' ),
	published: __( 'Published', 'postquality' ),
	reviewed: __( 'Last reviewed', 'postquality' ),
};

export default function ColumnsMenu( {
	hidden,
	yoastActive,
	onChange,
	onReset,
} ) {
	const listed = OPTIONAL_COLUMNS.filter(
		( key ) => yoastActive || 'yoast' !== key
	);

	return (
		<Dropdown
			className="pqm-columns-menu"
			contentClassName="pqm-columns-menu-content"
			popoverProps={ { placement: 'bottom-start' } }
			renderToggle={ ( { isOpen, onToggle } ) => (
				<Button
					variant="secondary"
					size="compact"
					aria-expanded={ isOpen }
					onClick={ onToggle }
				>
					{ __( 'Columns', 'postquality' ) }
				</Button>
			) }
			renderContent={ () => (
				<fieldset className="pqm-columns-fieldset">
					<legend>{ __( 'Show columns', 'postquality' ) }</legend>
					{ listed.map( ( key ) => (
						<label
							key={ key }
							className="pqm-columns-option"
							htmlFor={ `pqm-column-${ key }` }
						>
							<input
								id={ `pqm-column-${ key }` }
								type="checkbox"
								checked={ ! hidden.includes( key ) }
								onChange={ ( event ) =>
									onChange(
										event.target.checked
											? hidden.filter(
													( k ) => k !== key
												)
											: [ ...hidden, key ]
									)
								}
							/>
							{ COLUMN_LABELS[ key ] }
						</label>
					) ) }
					<Button variant="link" onClick={ onReset }>
						{ __( 'Reset columns', 'postquality' ) }
					</Button>
				</fieldset>
			) }
		/>
	);
}
