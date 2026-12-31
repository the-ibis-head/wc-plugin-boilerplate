import { render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import apiFetch from '@wordpress/api-fetch';

import { App } from './App';
import { formatModuleName } from './lib/api';

vi.mock( '@wordpress/api-fetch', () => ( {
	default: vi.fn(),
} ) );

const mockedApiFetch = vi.mocked( apiFetch );

describe( 'App', () => {
	beforeEach( () => {
		mockedApiFetch.mockReset();
	} );

	it( 'renders plugin status and modules from the REST endpoint', async () => {
		mockedApiFetch.mockResolvedValue( {
			plugin: 'wc-plugin-boilerplate',
			version: '0.1.0',
			modules: [ 'pricing', 'payments' ],
		} );

		render( <App /> );

		expect( await screen.findByText( 'Pricing' ) ).toBeInTheDocument();
		expect( screen.getByText( 'Payments' ) ).toBeInTheDocument();
		expect(
			screen.getByText( 'wc-plugin-boilerplate v0.1.0' )
		).toBeInTheDocument();
		expect( mockedApiFetch ).toHaveBeenCalledWith( {
			path: '/wc-plugin-boilerplate/v1/status',
		} );
	} );

	it( 'renders an empty state when no modules are registered', async () => {
		mockedApiFetch.mockResolvedValue( {
			plugin: 'wc-plugin-boilerplate',
			version: '0.1.0',
			modules: [],
		} );

		render( <App /> );

		expect(
			await screen.findByText( 'No modules registered.' )
		).toBeInTheDocument();
	} );

	it( 'renders an error message when the REST request fails', async () => {
		mockedApiFetch.mockRejectedValue( new Error( 'Request failed' ) );

		render( <App /> );

		expect( await screen.findByRole( 'alert' ) ).toHaveTextContent(
			'Request failed'
		);
	} );
} );

describe( 'formatModuleName', () => {
	it( 'capitalizes the module slug', () => {
		expect( formatModuleName( 'inventory' ) ).toBe( 'Inventory' );
	} );
} );
