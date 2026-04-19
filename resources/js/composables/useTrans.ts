import { usePage } from '@inertiajs/vue3';

type Translations = Record<string, string>;
type Replacements = Record<string, string | number>;

type InertiaPageProps = {
    translations?: Translations;
    locale?: string;
};

export function useTrans() {
    const page = usePage();

    function t(key: string, replace: Replacements = {}): string {
        const translations =
            (page.props as InertiaPageProps).translations ?? {};
        let message = translations[key] ?? key;

        for (const [token, value] of Object.entries(replace)) {
            message = message.replace(`:${token}`, String(value));
        }

        return message;
    }

    function locale(): string {
        return (page.props as InertiaPageProps).locale ?? 'en';
    }

    return { t, locale };
}
