import { usePage } from '@inertiajs/react';
import { catalogs, type TranslationKey } from '@/i18n/catalogs';

export type Locale = keyof typeof catalogs;

export function translate(
    key: TranslationKey,
    locale: string,
    values: Record<string, string | number> = {},
): string {
    const catalog = catalogs[locale as Locale] ?? catalogs.en;
    let message: string = catalog[key] ?? catalogs.en[key];
    for (const [name, value] of Object.entries(values))
        message = message.replaceAll(`:${name}`, String(value));
    return message;
}

export function useT() {
    const locale = (usePage().props as { locale?: string }).locale ?? 'en';
    return (key: TranslationKey, values?: Record<string, string | number>) =>
        translate(key, locale, values);
}

const rawTextKeys: Record<string, TranslationKey> = {
    'Log in to your account': 'auth.login_title',
    'Enter your email and password below to log in': 'auth.login_description',
    'Create an account': 'auth.register_title',
    'Enter your details below to create your account':
        'auth.register_description',
    'Forgot password': 'auth.forgot_title',
    'Enter your email to receive a password reset link':
        'auth.forgot_description',
};

export function translateRaw(text: string, locale: string): string {
    const key = rawTextKeys[text];
    return key ? translate(key, locale) : text;
}
