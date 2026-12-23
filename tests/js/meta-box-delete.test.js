/**
 * PQM-82: "Delete results" in the post editor's PostQuality box, run in
 * jsdom. No button without stored results or without the right to edit the
 * post (`canEdit`); a draft and a private post get it; Cancel sends
 * nothing; Confirm sends DELETE /reviews/{id}, then the box reads as never
 * reviewed without a reload, the live region speaks the outcome and focus
 * lands on the box; a refusal (409 while a run is in flight) shows the
 * server's message and keeps the results; the button is off while a run is
 * awaited. The WordPress externals are mocked as in meta-box.test.js; the
 * Modal mock renders its title and a close control.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

import MetaBox from '../../src/meta-box/meta-box';

jest.mock( '@wordpress/api-fetch', () => jest.fn(), { virtual: true } );
jest.mock( '@wordpress/url', () => ( { addQueryArgs: ( path ) => path } ), {
	virtual: true,
} );
jest.mock(
	'@wordpress/components',
	() => ( {
		Button: ( { children, isBusy, isDestructive, variant, ...props } ) => (
			<button { ...props }>{ children }</button>
		),
		Dashicon: () => null,
		Modal: ( { title, children, onRequestClose } ) => (
			<div className="mock-modal">
				<h1>{ title }</h1>
				<button className="mock-modal-close" onClick={ onRequestClose }>
					×
				</button>
				{ children }
			</div>
		),
		Notice: ( { status, children } ) => (
			<div className={ 'mock-notice-' + status }>{ children }</div>
		),
		Spinner: () => null,
		VisuallyHidden: ( { children } ) => <span>{ children }</span>,
	} ),
	{ virtual: true }
);
jest.mock(
	'@wordpress/data',
	() => {
		const store = () => ( {
			getCurrentPostAttribute: () => mockStatus,
			isEditedPostDirty: () => false,
			didPostSaveRequestFail: () => false,
		} );
		const select = ( name ) =>
			name === 'core/editor' ? store() : undefined;
		return {
			select,
			useSelect: ( mapSelect ) => mapSelect( select ),
			dispatch: () => ( { savePost: () => Promise.resolve() } ),
		};
	},
	{ virtual: true }
);

const POSTS = '/post-quality/v1/posts';
const REVIEWS = '/post-quality/v1/reviews/7';
const VIEWER = {
	can_trigger: true,
	quota: null,
	gated_commands: [],
	hidden_commands: [],
	connected: true,
	can_manage_settings: true,
};
const DONE = {
	command: 'review',
	status: 'needs_revision',
	overall_score: 64,
	result_data: { top_edits: [ 'Shorten the intro.' ] },
	reviewed_at: '2026-11-01 10:00:00',
	reviewed_at_display: '2026-11-01 10:00',
};

let mockStatus;
let root;
let stored;

async function mount( props = {}, replies = {} ) {
	document.body.innerHTML = '<div id="root"></div>';
	apiFetch.mockReset();
	apiFetch.mockImplementation( ( { path, method = 'GET' } ) => {
		const reply = {
			[ `GET ${ POSTS }` ]: { items: [], viewer: VIEWER },
			[ `GET ${ REVIEWS }` ]: () => stored,
			[ `DELETE ${ REVIEWS }` ]: () => {
				stored = [];
				return { deleted: 1 };
			},
			...replies,
		}[ `${ method } ${ path }` ];
		const value = typeof reply === 'function' ? reply() : reply;
		return value && value.reject
			? Promise.reject( value.reject )
			: Promise.resolve( value );
	} );
	root = createRoot( document.getElementById( 'root' ) );
	await act( async () => {
		root.render(
			<MetaBox
				postId={ 7 }
				status={ mockStatus }
				isBlockEditor
				reviewsUrl="/x"
				canEdit
				title="My draft"
				{ ...props }
			/>
		);
	} );
	await flush();
}

async function flush() {
	await act( async () => {
		for ( let i = 0; i < 50; i++ ) {
			await Promise.resolve();
		}
	} );
}

const button = ( label ) =>
	[ ...document.querySelectorAll( 'button' ) ].find(
		( b ) => b.textContent === label
	);
const deletes = () =>
	apiFetch.mock.calls.filter( ( [ { method } ] ) => method === 'DELETE' );
const text = () => document.body.textContent;

async function click( node ) {
	await act( async () => {
		node.click();
	} );
	await flush();
}

beforeAll( () => {
	global.IS_REACT_ACT_ENVIRONMENT = true;
	window.postqualityCommandLabels = { review: 'Review' };
} );
beforeEach( () => {
	mockStatus = 'draft';
	stored = [ DONE ];
} );
afterEach( () => {
	act( () => root.unmount() );
} );
afterAll( () => {
	delete window.postqualityCommandLabels;
} );

test( 'no stored result: no button', async () => {
	stored = [];
	await mount();
	expect( button( 'Delete results' ) ).toBeUndefined();
} );

test( 'a user who may not edit the post: no button, the result still shows', async () => {
	await mount( { canEdit: false } );
	expect( button( 'Delete results' ) ).toBeUndefined();
	expect( text() ).toContain( 'Shorten the intro.' );
} );

test.each( [ 'draft', 'private', 'pending', 'publish' ] )(
	'a %s post with results and the right to edit: the button is offered',
	async ( postStatus ) => {
		mockStatus = postStatus;
		await mount();
		expect( button( 'Delete results' ) ).toBeDefined();
	}
);

test( 'Cancel sends nothing and closes the confirmation', async () => {
	await mount();
	await click( button( 'Delete results' ) );
	expect( text() ).toContain( 'Delete results of this post?' );
	expect( text() ).toContain(
		'Every PostQuality result of "My draft" will be deleted for good. This cannot be undone. The post itself is not changed.'
	);
	await click( button( 'Cancel' ) );
	expect( deletes() ).toHaveLength( 0 );
	expect( document.querySelector( '.mock-modal' ) ).toBeNull();
	expect( text() ).toContain( 'Shorten the intro.' );
} );

test( 'Confirm sends DELETE; the box reads never reviewed, speaks, and takes focus', async () => {
	await mount();
	await click( button( 'Delete results' ) );
	const confirm = [ ...document.querySelectorAll( 'button' ) ].filter(
		( b ) => b.textContent === 'Delete results'
	)[ 1 ];
	await click( confirm );

	expect( deletes() ).toEqual( [ [ { path: REVIEWS, method: 'DELETE' } ] ] );
	expect( document.querySelector( '.mock-modal' ) ).toBeNull();
	expect( text() ).not.toContain( 'Shorten the intro.' );
	expect( text() ).toContain( 'Not reviewed yet.' );
	expect( button( 'Delete results' ) ).toBeUndefined();
	expect( document.querySelector( '[role="status"]' ).textContent ).toBe(
		'Results deleted. The post is unchanged.'
	);
	expect( document.activeElement ).toBe(
		document.querySelector( '.pqm-meta-box' )
	);
} );

test( 'a refusal (409 while a run is in flight) shows its message and keeps the results', async () => {
	await mount(
		{},
		{
			'DELETE /post-quality/v1/reviews/7': {
				reject: {
					message:
						'A command is still running on this post. Wait for it to finish, then delete the results.',
				},
			},
		}
	);
	await click( button( 'Delete results' ) );
	const confirm = [ ...document.querySelectorAll( 'button' ) ].filter(
		( b ) => b.textContent === 'Delete results'
	)[ 1 ];
	await click( confirm );

	expect( text() ).toContain( 'A command is still running on this post.' );
	expect( document.querySelector( '.mock-modal' ) ).not.toBeNull();
	expect( text() ).toContain( 'Shorten the intro.' );
} );

test( 'a run awaited when the page opens: the button is off', async () => {
	stored = [
		{
			command: 'review',
			status: 'processing',
			overall_score: 0,
			result_data: null,
			reviewed_at: new Date()
				.toISOString()
				.slice( 0, 19 )
				.replace( 'T', ' ' ),
		},
	];
	await mount();
	expect( button( 'Delete results' ).disabled ).toBe( true );
} );
