import { defineStorefrontExtensions } from '../src/extensions';

export default defineStorefrontExtensions({
    screens: {
        'auth.login': { load: () => import('./EmailSignInScreen') },
        'auth.createAccount': { load: () => import('./EmailCreateAccountScreen') },
        cart: { load: () => import('./CashCartScreen') },
        checkout: { load: () => import('./CashCheckoutScreen') },
    },
});
