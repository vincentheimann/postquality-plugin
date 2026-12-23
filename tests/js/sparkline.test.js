/**
 * PQM-19: the Dashboard's score trend (src/dashboard/sparkline.js) gives each
 * week's value to keyboard and screen-reader users. The chart is one tab stop,
 * arrows/Home/End move the shown week, Escape clears it, and a hidden list
 * reads every week once. The WordPress externals are mocked.
 */
import { act } from 'react';
import { createRoot } from '@wordpress/element';

import Sparkline from '../../src/dashboard/sparkline';

jest.mock(
	'@wordpress/components',
	() => ( {
		VisuallyHidden: ( { as: Tag = 'div', children } ) => (
			<Tag className="components-visually-hidden">{ children }</Tag>
		),
	} ),
	{ virtual: true }
);

global.IS_REACT_ACT_ENVIRONMENT = true;

const TREND = [
	{ label: 'Nov 3', average: 60 },
	{ label: 'Nov 10', average: null },
	{ label: 'Nov 17', average: 70 },
	{ label: 'Nov 24', average: 75 },
];

let container;
let root;

function mount( trend ) {
	container = document.createElement( 'div' );
	document.body.appendChild( container );
	root = createRoot( container );
	act( () => root.render( <Sparkline trend={ trend } /> ) );
}

afterEach( () => {
	act( () => root.unmount() );
	container.remove();
} );

const chart = () => container.querySelector( '[role="img"]' );
const tip = () => container.querySelector( '[aria-hidden="true"]' );
const press = ( key ) =>
	act( () => {
		chart().dispatchEvent(
			new window.KeyboardEvent( 'keydown', { key, bubbles: true } )
		);
	} );
const focusChart = () => act( () => chart().focus() );

describe( 'Sparkline keyboard and screen reader access', () => {
	test( 'the chart is one tab stop and shows the latest week on focus', () => {
		mount( TREND );
		expect( chart().tabIndex ).toBe( 0 );
		expect( tip() ).toBeNull();
		focusChart();
		expect( tip().textContent ).toBe( 'Week ending Nov 24 — average 75' );
	} );

	test( 'arrows, Home and End move the shown week; Escape and blur clear it', () => {
		mount( TREND );
		focusChart();
		press( 'ArrowLeft' );
		expect( tip().textContent ).toBe( 'Week ending Nov 17 — average 70' );
		press( 'ArrowLeft' );
		expect( tip().textContent ).toBe( 'Week ending Nov 3 — average 60' );
		press( 'ArrowLeft' );
		expect( tip().textContent ).toBe( 'Week ending Nov 3 — average 60' );
		press( 'ArrowRight' );
		expect( tip().textContent ).toBe( 'Week ending Nov 17 — average 70' );
		press( 'End' );
		expect( tip().textContent ).toBe( 'Week ending Nov 24 — average 75' );
		press( 'Home' );
		expect( tip().textContent ).toBe( 'Week ending Nov 3 — average 60' );
		press( 'Escape' );
		expect( tip() ).toBeNull();
		press( 'ArrowRight' );
		expect( tip() ).not.toBeNull();
		act( () => chart().blur() );
		expect( tip() ).toBeNull();
	} );

	test( 'the summary stays and a hidden list reads each week with a value, oldest first', () => {
		mount( TREND );
		expect( chart().getAttribute( 'aria-label' ) ).toBe(
			'Average score trend over the last 4 weeks, from 60 to 75'
		);
		const items = [ ...container.querySelectorAll( 'ul li' ) ];
		expect( items.map( ( li ) => li.textContent ) ).toEqual( [
			'Week ending Nov 3 — average 60',
			'Week ending Nov 17 — average 70',
			'Week ending Nov 24 — average 75',
		] );
	} );

	test( 'a key with a modifier is left to the browser', () => {
		mount( TREND );
		focusChart();
		const event = new window.KeyboardEvent( 'keydown', {
			key: 'ArrowLeft',
			altKey: true,
			bubbles: true,
			cancelable: true,
		} );
		act( () => {
			chart().dispatchEvent( event );
		} );
		expect( event.defaultPrevented ).toBe( false );
		expect( tip().textContent ).toBe( 'Week ending Nov 24 — average 75' );
	} );

	test( 'the hidden list is outside the image, which hides its content', () => {
		mount( TREND );
		expect( chart().querySelector( 'ul' ) ).toBeNull();
		expect( container.querySelector( 'ul' ) ).not.toBeNull();
	} );

	test( 'hover shows the week under the pointer and leaving clears it', () => {
		mount( TREND );
		chart().getBoundingClientRect = () => ( { left: 0, width: 560 } );
		act( () => {
			chart().dispatchEvent(
				new window.MouseEvent( 'mousemove', {
					clientX: 10,
					bubbles: true,
				} )
			);
		} );
		expect( tip().textContent ).toBe( 'Week ending Nov 3 — average 60' );
		act( () => {
			chart().dispatchEvent(
				new window.MouseEvent( 'mouseout', { bubbles: true } )
			);
		} );
		expect( tip() ).toBeNull();
	} );

	test( 'with one point there is a note and nothing focusable', () => {
		mount( [ { label: 'Nov 3', average: 60 } ] );
		expect( container.textContent ).toContain( 'No score history yet' );
		expect( container.querySelector( '[tabindex]' ) ).toBeNull();
		expect( container.querySelector( 'ul' ) ).toBeNull();
	} );
} );
