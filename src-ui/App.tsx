import { useState } from 'react';
import {
	QueryClient,
	QueryClientProvider,
	useQuery,
} from '@tanstack/react-query';
import { RefreshCw } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { ModulesTable, toModuleRows } from '@/components/modules-table';
import { fetchStatus } from '@/lib/api';

function StatusPanel() {
	const { data, isPending, isError, error, refetch, isFetching } = useQuery( {
		queryKey: [ 'wc-plugin-boilerplate', 'status' ],
		queryFn: fetchStatus,
	} );

	return (
		<Card>
			<CardHeader className="flex flex-row items-center justify-between space-y-0">
				<CardTitle>Plugin Status</CardTitle>
				<Button
					variant="outline"
					size="sm"
					onClick={ () => void refetch() }
					disabled={ isFetching }
				>
					<RefreshCw className="mr-2 h-4 w-4" />
					Refresh
				</Button>
			</CardHeader>
			<CardContent>
				{ isPending && (
					<p role="status" aria-live="polite">
						Loading status…
					</p>
				) }
				{ isError && (
					<p
						role="alert"
						aria-live="assertive"
						className="text-destructive"
					>
						Failed to load status:{ ' ' }
						{ error instanceof Error
							? error.message
							: 'Unknown error' }
					</p>
				) }
				{ data && (
					<div className="space-y-4">
						<p className="text-sm text-muted-foreground">
							{ data.plugin } v{ data.version }
						</p>
						<ModulesTable data={ toModuleRows( data.modules ) } />
					</div>
				) }
			</CardContent>
		</Card>
	);
}

export function App() {
	const [ queryClient ] = useState(
		() =>
			new QueryClient( {
				defaultOptions: {
					queries: {
						retry: false,
					},
				},
			} )
	);

	return (
		<QueryClientProvider client={ queryClient }>
			<div className="wc-plugin-boilerplate-app space-y-4 p-4">
				<StatusPanel />
			</div>
		</QueryClientProvider>
	);
}

export default App;
