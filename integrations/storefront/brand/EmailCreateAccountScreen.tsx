import React, { useEffect, useState } from 'react';
import { ScrollView } from 'react-native';
import { useNavigation, useRoute } from '@react-navigation/native';
import { YStack } from 'tamagui';
import { useAuth } from '../src/contexts/AuthContext';
import { setAuthRedirect, takeAuthRedirect } from '../src/navigation/auth-redirect';
import { Button, TextField, UIText } from '../src/ui';

/** Use the installed API's verified email registration; no new identity store. */
export default function EmailCreateAccountScreen({ DefaultScreen }: any) {
    const navigation = useNavigation<any>();
    const route = useRoute<any>();
    const { requestCreationCode, verifyAccountCreation } = useAuth() as any;
    const [name, setName] = useState('');
    const [email, setEmail] = useState('');
    const [phone, setPhone] = useState('');
    const [code, setCode] = useState('');
    const [sent, setSent] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [phoneMode, setPhoneMode] = useState(false);
    useEffect(() => {
        if (route.params?.redirect) setAuthRedirect(route.params.redirect);
    }, [route.params?.redirect]);
    if (phoneMode) return <DefaultScreen />;
    const submit = async () => {
        if (busy) return;
        setError('');
        if (!name.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim()) || !/^\+[1-9]\d{7,14}$/.test(phone.trim())) {
            setError('Enter your name, email and phone with country code, for example +919876543210.');
            return;
        }
        setBusy(true);
        try {
            if (!sent) {
                await requestCreationCode(email.trim(), 'email');
                setSent(true);
            } else {
                await verifyAccountCreation(email.trim(), code.trim(), { name: name.trim(), email: email.trim(), phone: phone.trim() });
                const redirect = takeAuthRedirect();
                if (redirect) navigation.navigate(redirect.route, redirect.params);
            }
        } catch (failure: any) {
            setError(failure?.message || 'Unable to create your account. Please try again.');
        } finally {
            setBusy(false);
        }
    };
    return <ScrollView contentContainerStyle={{ flexGrow: 1 }} keyboardShouldPersistTaps='handled'>
        <YStack flex={1} padding={24} gap={18} backgroundColor='$background'>
            <UIText variant='title'>Create your shopping account</UIText>
            <UIText>We will email you a verification code. Your phone is used to contact you about orders.</UIText>
            <TextField accessibilityLabel='Customer name' placeholder='Name' value={name} onChangeText={setName} editable={!sent} />
            <TextField accessibilityLabel='Customer email' placeholder='Email' value={email} onChangeText={setEmail} keyboardType='email-address' autoCapitalize='none' editable={!sent} />
            <TextField accessibilityLabel='Customer phone' placeholder='Phone with country code' value={phone} onChangeText={setPhone} keyboardType='phone-pad' editable={!sent} />
            {sent && <>
                <UIText>Enter the code sent to {email}.</UIText>
                <TextField accessibilityLabel='Email verification code' value={code} onChangeText={setCode} keyboardType='number-pad' autoComplete='one-time-code' />
            </>}
            {!!error && <UIText tone='error' accessibilityRole='alert'>{error}</UIText>}
            <Button onPress={submit} loading={busy} disabled={sent && !code.trim()}>{sent ? 'Verify and create account' : 'Send email code'}</Button>
            {sent && <Button variant='ghost' onPress={() => { setSent(false); setCode(''); }}>Change details or resend code</Button>}
            <Button variant='outline' onPress={() => setPhoneMode(true)}>Use phone verification</Button>
            <Button variant='ghost' onPress={() => navigation.navigate('Login')}>Sign in instead</Button>
        </YStack>
    </ScrollView>;
}
