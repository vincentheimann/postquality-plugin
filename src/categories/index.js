/**
 * Categories page entry (PQM-40), Pro build only: its own bundle, built into
 * admin/build/pro/ (listed in the main file's `@fs_premium_only` header) so
 * the Free build holds no trace of it (ADR 0014). Mounts on the root
 * the PHP page renders.
 */
import { createRoot } from '@wordpress/element';

import CategoriesPage from './categories-page';

const root = document.getElementById( 'pqm-categories-root' );
if ( root ) {
	createRoot( root ).render( <CategoriesPage /> );
}
