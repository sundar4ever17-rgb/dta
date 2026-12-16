import React, { useEffect, useState } from 'react';
import { ScrollView } from 'react-native';
import { YStack } from 'tamagui';
import { Customer } from '@fleetbase/storefront';
import { useNavigation, useRoute } from '@react-navigation/native';
import { useAuth } from '../src/contexts/AuthContext';
import useStorefront from '../src/hooks/use-storefront';
import { setAuthRedirect, takeAuthRedirect } from '../src/navigation/auth-redirect';
import { Button, TextField, UIText } from '../src/ui';

export default function EmailSignInScreen({ DefaultScreen }: any) {
    const navigation = useNavigation<any>();
    const route = useRoute<any>();
    const [phoneMode, setPhoneMode] = useState(false);
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const { adapter } = useStorefront();
    const { createCustomerSession } = useAuth() as any;
    useEffect(() => {
        if (route?.params?.redirect) setAuthRedirect(route.params.redirect);
    }, [route?.params?.redirect]);
    if (phoneMode) return <DefaultScreen navigation={navigation} route={route} />;
    const signIn = async () => {
        if (busy || !email.trim() || !password) return;
        setBusy(true);
        setError('');
        try {
            const raw: any = await adapter.post('customers/login', { identity: email.trim(), password });
            await createCustomerSession(new Customer(raw.customer ?? raw.data ?? raw, adapter));
            const redirect = takeAuthRedirect();
            if (redirect) navigation.navigate(redirect.route, redirect.params);
        } catch (failure: any) {
            setError(failure?.message || 'Unable to sign in. Check your email and password.');
        } finally {
            setBusy(false);
        }
    };
    return (
        <ScrollView contentContainerStyle={{ flexGrow: 1 }} keyboardShouldPersistTaps='handled'>
            <YStack flex={1} padding={24} gap={20} backgroundColor='$background'>
                <UIText variant='title'>Sign in to shop</UIText>
                <UIText>Use your existing customer email and password.</UIText>
                <YStack gap={8}>
                    <UIText>Email</UIText>
                    <TextField value={email} onChangeText={setEmail} autoCapitalize='none' keyboardType='email-address' accessibilityLabel='Customer email' />
                </YStack>
                <YStack gap={8}>
                    <UIText>Password</UIText>
                    <TextField value={password} onChangeText={setPassword} secureTextEntry accessibilityLabel='Customer password' />
                </YStack>
                {!!error && <UIText tone='error' accessibilityRole='alert'>{error}</UIText>}
                <Button onPress={signIn} loading={busy} disabled={!email.trim() || !password}>Sign in</Button>
                <Button variant='outline' onPress={() => setPhoneMode(true)}>Use phone verification</Button>
                <Button variant='ghost' onPress={() => navigation.navigate('CreateAccount')}>Create an account</Button>
            </YStack>
        </ScrollView>
    );
}
