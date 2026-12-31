import { expect, test } from '@playwright/test';

test.describe('WC Plugin Boilerplate admin app', () => {
	test('public REST health endpoint responds', async ({ request }) => {
		const response = await request.get('/wp-json/wc-plugin-boilerplate/v1/health');

		expect(response.ok()).toBeTruthy();
		expect(await response.json()).toEqual({ status: 'ok' });
	});

	test('React app mounts on the WooCommerce admin page', async ({ page }) => {
		await page.goto(
			'/studio-auto-login?redirect_to=%2Fwp-admin%2Fadmin.php%3Fpage%3Dwc-plugin-boilerplate',
		);

		const root = page.locator('#wc-plugin-boilerplate-root');

		await expect(root).toBeVisible();
		await expect(root.getByText('Plugin Status')).toBeVisible();
		await expect(root.getByRole('cell', { name: 'Pricing', exact: true })).toBeVisible();
		await expect(root.getByRole('cell', { name: 'Cli', exact: true })).toBeVisible();

		const status = await page.evaluate(async () => {
			const apiFetch = (window as any).wp.apiFetch;
			return apiFetch({ path: '/wc-plugin-boilerplate/v1/status' });
		});

		expect(status.plugin).toBe('wc-plugin-boilerplate');
		expect(status.modules).toContain('pricing');
	});
});
