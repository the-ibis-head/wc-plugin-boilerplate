import {
	createColumnHelper,
	tableFeatures,
	useTable,
} from '@tanstack/react-table';

import { formatModuleName } from '@/lib/api';

export type ModuleRow = {
	slug: string;
	name: string;
};

const features = tableFeatures( {} );
const columnHelper = createColumnHelper< typeof features, ModuleRow >();
const columns = columnHelper.columns( [
	columnHelper.accessor( 'name', { header: 'Module' } ),
	columnHelper.accessor( 'slug', { header: 'Slug' } ),
] );

type ModulesTableProps = {
	data: ModuleRow[];
};

export function ModulesTable( { data }: ModulesTableProps ) {
	const table = useTable( { features, columns, data } );

	if ( data.length === 0 ) {
		return (
			<p className="text-sm text-muted-foreground">
				No modules registered.
			</p>
		);
	}

	return (
		<table className="w-full border-collapse text-left text-sm">
			<thead>
				{ table.getHeaderGroups().map( ( group ) => (
					<tr key={ group.id } className="border-b">
						{ group.headers.map( ( header ) => (
							<th
								key={ header.id }
								className="px-2 py-2 font-semibold"
							>
								{ header.isPlaceholder ? null : (
									<table.FlexRender header={ header } />
								) }
							</th>
						) ) }
					</tr>
				) ) }
			</thead>
			<tbody>
				{ table.getRowModel().rows.map( ( row ) => (
					<tr key={ row.id } className="border-b last:border-b-0">
						{ row.getAllCells().map( ( cell ) => (
							<td key={ cell.id } className="px-2 py-2">
								<table.FlexRender cell={ cell } />
							</td>
						) ) }
					</tr>
				) ) }
			</tbody>
		</table>
	);
}

export function toModuleRows( modules: string[] ): ModuleRow[] {
	return modules.map( ( slug ) => ( {
		slug,
		name: formatModuleName( slug ),
	} ) );
}
