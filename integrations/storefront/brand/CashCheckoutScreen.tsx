import React, { useEffect, useRef, useState } from 'react';
import Config from '../src/env';
import { useAuth } from '../src/contexts/AuthContext';
import useStorefront from '../src/hooks/use-storefront';
import useCart from '../src/hooks/use-cart';
import useCurrentLocation from '../src/hooks/use-current-location';
import useStoreLocations from '../src/hooks/use-store-locations';
import useStorefrontInfo from '../src/hooks/use-storefront-info';
import useStorage from '../src/hooks/use-storage';
import useFooterOffset from '../src/hooks/use-footer-offset';
import CheckoutLayout from '../src/components/checkout/CheckoutLayout';
import { captureWithRetry, unavailableItemsFromError } from '../src/commerce/checkout-capture';
import { checkoutRequirements } from '../src/commerce/checkout-requirements';
import { getServiceQuote } from '../src/utils/checkout';
import { firstRouteName, wasAccessedFromCartModal } from '../src/utils';
import { addOrderToHistoryCache } from '../src/utils/order-history-cache';
import { YStack } from 'tamagui';
import { UIText } from '../src/ui';
import { useLanguage } from '../src/contexts/LanguageContext';
import { useNavigation } from '@react-navigation/native';
import { calculateTip } from '../src/utils/math';

export default function CashCheckoutScreen(props: any) {
    if (Config.PAYMENT_GATEWAY !== 'cash') return <props.DefaultScreen {...props} />;
    return <CashCheckout {...props} />;
}

function CashCheckout(_: any) {
    const navigation = useNavigation<any>();
    const { storefront } = useStorefront();
    const { t } = useLanguage();
    const { customer } = useAuth() as any;
    const [cart, updateCart] = useCart();
    const { info } = useStorefrontInfo();
    const { currentLocation: deliveryLocation, updateDefaultLocation } = useCurrentLocation();
    const { currentStoreLocation } = useStoreLocations();
    const [isPickup, setPickup] = useState(Config.PRIORITIZE_PICKUP === 'true');
    const [serviceQuote, setQuote] = useState<any>(null);
    const [quoteFailed, setQuoteFailed] = useState(false);
    const [busy, setBusy] = useState(false);
    const inFlight = useRef(false);
    const [error, setError] = useState('');
    const [orderNotes, setOrderNotes] = useState('');
    const [tipOptions, setTipOptions] = useState<any>({});
    const [pending, setPending] = useStorage<any>(`integration_cash_checkout_${customer?.id ?? 'guest'}`, null);
    const footerOffset = useFooterOffset(wasAccessedFromCartModal(navigation));
    const itemsKey = JSON.stringify((cart?.contents() ?? []).map((item: any) => item.serialize?.() ?? item));
    useEffect(() => {
        setQuote(null);
        setQuoteFailed(false);
        if (isPickup || !currentStoreLocation || !deliveryLocation || !cart?.id) return;
        let active = true;
        getServiceQuote(currentStoreLocation, deliveryLocation, cart).then(quote => {
            if (active) setQuote(quote);
        }).catch(() => { if (active) setQuoteFailed(true); });
        return () => { active = false; };
    }, [isPickup, currentStoreLocation?.id, deliveryLocation?.id, itemsKey]);
    const subtotal = cart?.subtotal() ?? 0;
    const fee = isPickup ? 0 : Number(serviceQuote?.getAttribute?.('amount') ?? 0);
    const tip = tipOptions.leavingTip ? calculateTip(tipOptions.tip, subtotal) : 0;
    const deliveryTip = !isPickup && tipOptions.leavingDeliveryTip ? calculateTip(tipOptions.deliveryTip, subtotal) : 0;
    const minimum = info?.options?.required_checkout_min ? Number(info.options.required_checkout_min_amount ?? 0) : 0;
    const requirements = checkoutRequirements({ customer, location: deliveryLocation, isPickup });
    const quantity = (cart?.contents() ?? []).reduce((count: number, item: any) => count + Number(item.quantity ?? 0), 0);
    const ready = Boolean(customer && cart?.id && quantity > 0 && !requirements.needsPhone && !requirements.needsAddress && (isPickup || serviceQuote) && subtotal >= minimum);
    const placeOrder = async () => {
        if (inFlight.current || !ready) return;
        inFlight.current = true;
        setBusy(true);
        setError('');
        try {
            let checkout = pending;
            if (!checkout?.token) {
                checkout = await storefront.checkout.initialize(customer, cart, serviceQuote, 'cash', {
                    cash: true, pickup: isPickup, tip: tipOptions.leavingTip ? tipOptions.tip : false,
                    deliveryTip: !isPickup && tipOptions.leavingDeliveryTip ? tipOptions.deliveryTip : false,
                });
                setPending(checkout);
            }
            const order = await captureWithRetry(() => storefront.checkout.captureOrder(checkout.token, { notes: orderNotes }));
            setPending(null);
            addOrderToHistoryCache(customer.id, order);
            // The order already exists: a cart refresh failure must not turn it
            // into a failed checkout or invite the customer to place it again.
            try { updateCart(await cart.empty()); } catch { /* Receipt remains available. */ }
            navigation.reset({ index: 1, routes: [{ name: firstRouteName(navigation) }, { name: 'Order', params: { order: order.serialize(), justPlaced: true } }] });
        } catch (failure: any) {
            const unavailable = unavailableItemsFromError(failure);
            setError(unavailable ? 'Some items are unavailable. Update your cart and try again.' : (failure?.message || 'Unable to place the order. Please try again.'));
        } finally {
            inFlight.current = false;
            setBusy(false);
        }
    };
    const checkout: any = {
        cart, customer, subtotal, totalAmount: subtotal + fee + tip + deliveryTip, serviceQuote, deliveryLocation,
        lineItems: [{ name: t('lineItems.cartSubtotal'), value: subtotal }, ...(isPickup ? [] : [{ name: t('lineItems.serviceFee'), value: fee }]), ...(tip ? [{ name: t('lineItems.tip'), value: tip }] : []), ...(deliveryTip ? [{ name: t('lineItems.deliveryTip'), value: deliveryTip }] : [])],
        isPickup, isPickupEnabled: info?.options?.pickup_enabled === true, setPickup: (value: any) => setPickup(Boolean(value)),
        setTipOptions: (next: any) => setTipOptions((current: any) => ({ ...current, ...next })), handleDeliveryLocationChange: updateDefaultLocation, orderNotes, setOrderNotes,
        isServiceQuoteUnavailable: quoteFailed, isBelowMinimum: subtotal < minimum, minimumCheckoutAmount: minimum,
        isLoading: busy, isNotReady: !ready,
    };
    return <CheckoutLayout checkout={checkout} paymentReady onPlaceOrder={placeOrder} footerOffset={footerOffset} payment={
        <YStack gap={8}>
            <UIText>Pay cash {isPickup ? 'when you collect your order' : 'on delivery'}.</UIText>
            {!!pending && <UIText>Your order is awaiting confirmation. Retry to confirm the same order.</UIText>}
            {!!error && <UIText tone='error' accessibilityRole='alert'>{error}</UIText>}
        </YStack>
    } />;
}
