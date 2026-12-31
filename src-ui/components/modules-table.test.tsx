import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { ModulesTable, toModuleRows } from './modules-table';

describe( 'ModulesTable', () => {
	it( 'renders module names and slugs', () => {
		render(
			<ModulesTable data={ toModuleRows( [ 'pricing', 'payments' ] ) } />
		);

		expect(
			screen.getByRole( 'columnheader', { name: 'Module' } )
		).toBeInTheDocument();
		expect(
			screen.getByRole( 'columnheader', { name: 'Slug' } )
		).toBeInTheDocument();
		expect(
			screen.getByRole( 'cell', { name: 'Pricing' } )
		).toBeInTheDocument();
		expect(
			screen.getByRole( 'cell', { name: 'pricing' } )
		).toBeInTheDocument();
		expect(
			screen.getByRole( 'cell', { name: 'Payments' } )
		).toBeInTheDocument();
		expect(
			screen.getByRole( 'cell', { name: 'payments' } )
		).toBeInTheDocument();
	} );

	it( 'renders an empty state', () => {
		render( <ModulesTable data={ [] } /> );

		expect(
			screen.getByText( 'No modules registered.' )
		).toBeInTheDocument();
	} );
} );
