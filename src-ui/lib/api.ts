import apiFetch from '@wordpress/api-fetch';

export type StatusResponse = {
	plugin: string;
	version: string;
	modules: string[];
};

export function fetchStatus(): Promise< StatusResponse > {
	return apiFetch< StatusResponse >( {
		path: '/wc-plugin-boilerplate/v1/status',
	} );
}

export function formatModuleName( slug: string ): string {
	return slug.charAt( 0 ).toUpperCase() + slug.slice( 1 );
}
