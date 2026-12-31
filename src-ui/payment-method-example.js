/**
 * WooCommerce Blocks payment method integration for the Example Gateway.
 *
 * This script is registered by
 * ThothProcess\Gateways\Blocks\ExampleGatewayBlocks.
 */

const wcBlocksRegistry = window.wc?.wcBlocksRegistry;
const wcSettings = window.wc?.wcSettings;
const wpElement = window.wp?.element;
const wpHtmlEntities = window.wp?.htmlEntities;
const wpI18n = window.wp?.i18n;

if ( wcBlocksRegistry && wcSettings && wpElement && wpHtmlEntities && wpI18n ) {
	const paymentMethodData = wcSettings.getPaymentMethodData(
		'wc_plugin_boilerplate_example',
		{}
	);
	const title =
		wpHtmlEntities.decodeEntities( paymentMethodData?.title || '' ) ||
		wpI18n.__( 'Example Gateway', 'wc-plugin-boilerplate' );
	const description = wpHtmlEntities.decodeEntities(
		paymentMethodData?.description || ''
	);

	const Content = () => wpElement.createElement( 'div', null, description );

	const Label = () => wpElement.createElement( 'span', null, title );

	wcBlocksRegistry.registerPaymentMethod( {
		name: 'wc_plugin_boilerplate_example',
		label: wpElement.createElement( Label ),
		content: wpElement.createElement( Content ),
		edit: wpElement.createElement( Content ),
		canMakePayment: () => true,
		ariaLabel: title,
		supports: {
			features: paymentMethodData?.supports ?? [ 'products' ],
		},
	} );
}
