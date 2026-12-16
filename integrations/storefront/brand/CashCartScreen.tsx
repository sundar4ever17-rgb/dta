import React, { useMemo } from 'react';
import { NavigationContext, useNavigation, useRoute } from '@react-navigation/native';
import Config from '../src/env';

/** Keep the official cart, including its availability and minimum-order checks. */
export default function CashCartScreen({ DefaultScreen }: any) {
    const navigation = useNavigation<any>();
    const route = useRoute();
    const cartNavigation = useMemo(() => ({
        ...navigation,
        navigate: (name: any, ...args: any[]) => {
            // v0.1.6 sends every non-QPay/PayPal cart directly to StripeCheckout.
            if (Config.PAYMENT_GATEWAY === 'cash' && name === 'StripeCheckout') {
                return navigation.navigate('Checkout', ...args);
            }
            return navigation.navigate(name, ...args);
        },
    }), [navigation]);
    return <NavigationContext.Provider value={cartNavigation}>
        <DefaultScreen route={route} navigation={cartNavigation} />
    </NavigationContext.Provider>;
}
