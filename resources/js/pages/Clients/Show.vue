<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, FileText, Plus } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useTrans } from '@/composables/useTrans';
import { index as clientsIndex } from '@/routes/clients';
import {
    create as invoicesCreate,
    index as invoicesIndex,
    show as invoiceShow,
} from '@/routes/invoices';

type InvoiceStatus = 'draft' | 'sent' | 'paid' | 'overdue';

type ClientInvoice = {
    id: number;
    number: string;
    status: InvoiceStatus;
    currency: string;
    issue_date: string | null;
    due_date: string | null;
    total: number;
};

type StatBucket = { count: number; amount: number };

const props = defineProps<{
    client: {
        id: number;
        name: string;
        email: string | null;
        phone: string | null;
        address: string | null;
        city: string | null;
        postal_code: string | null;
        country: string | null;
        business_id: string | null;
        tax_id: string | null;
        vat_id: string | null;
        iban: string | null;
        swift: string | null;
        notes: string | null;
        created_at: string | null;
    };
    stats: {
        total_count: number;
        paid: StatBucket;
        sent: StatBucket;
        overdue: StatBucket;
        draft: StatBucket;
    };
    recent_invoices: ClientInvoice[];
}>();

const { t, locale } = useTrans();

const statusClasses: Record<InvoiceStatus, string> = {
    draft: 'bg-muted text-muted-foreground border-transparent',
    sent: 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-transparent',
    paid: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-transparent',
    overdue: 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-transparent',
};

function formatMoney(value: number, currency = 'EUR') {
    return new Intl.NumberFormat(locale(), {
        style: 'currency',
        currency,
        minimumFractionDigits: 2,
    }).format(value);
}

function formatDate(value: string | null) {
    if (!value) {
        return '—';
    }
    return new Intl.DateTimeFormat(locale(), {
        year: 'numeric',
        month: 'numeric',
        day: 'numeric',
    }).format(new Date(value));
}

function initials(name: string) {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

const currency = computed(
    () => props.recent_invoices[0]?.currency ?? 'EUR',
);

const formattedAddress = computed(() => {
    const cityLine = [props.client.city, props.client.postal_code]
        .filter(Boolean)
        .join(' ');
    const parts = [props.client.address, cityLine].filter(Boolean);
    if (props.client.country && props.client.country !== 'SK') {
        parts.push(props.client.country);
    }
    return parts.join(', ');
});

const statCards = computed(() => [
    {
        key: 'paid' as const,
        label: t('Paid'),
        bucket: props.stats.paid,
    },
    {
        key: 'sent' as const,
        label: t('Awaiting payment'),
        bucket: props.stats.sent,
    },
    {
        key: 'overdue' as const,
        label: t('Overdue'),
        bucket: props.stats.overdue,
    },
]);

function invoiceWord(count: number) {
    if (count === 1) return t('invoice');
    if (count >= 2 && count <= 4) return t('invoices_few');
    return t('invoices');
}
</script>

<template>
    <Head :title="client.name" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-6 p-4 md:p-6"
    >
        <Button as-child variant="ghost" size="sm" class="w-fit">
            <Link :href="clientsIndex().url">
                <ArrowLeft /> {{ t('Back to clients') }}
            </Link>
        </Button>

        <header class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex min-w-0 items-center gap-4">
                <div
                    class="grid size-14 shrink-0 place-items-center rounded-full bg-muted text-sm font-medium"
                >
                    {{ initials(client.name) }}
                </div>
                <div class="min-w-0">
                    <h1
                        class="truncate text-2xl font-semibold tracking-tight md:text-3xl"
                    >
                        {{ client.name }}
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ t('Client since') }}
                        {{ formatDate(client.created_at) }}
                        <span class="mx-1">•</span>
                        {{ stats.total_count }}
                        {{ invoiceWord(stats.total_count) }}
                    </p>
                </div>
            </div>

            <Button as-child size="lg" class="shadow-sm">
                <Link :href="invoicesCreate().url">
                    <Plus /> {{ t('New invoice') }}
                </Link>
            </Button>
        </header>

        <section class="grid gap-4 md:grid-cols-3">
            <div
                v-for="card in statCards"
                :key="card.key"
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm dark:border-sidebar-border"
            >
                <p class="text-sm text-muted-foreground">
                    {{ card.label }}
                </p>
                <p
                    class="mt-2 text-2xl font-semibold tabular-nums md:text-3xl"
                >
                    {{ formatMoney(card.bucket.amount, currency) }}
                </p>
                <p class="mt-2 text-xs text-muted-foreground">
                    {{ card.bucket.count }} {{ invoiceWord(card.bucket.count) }}
                </p>
            </div>
        </section>

        <section class="grid items-start gap-4 md:grid-cols-[1fr_2fr]">
            <div
                class="space-y-4 rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm md:p-6 dark:border-sidebar-border"
            >
                <h2 class="text-base font-semibold">
                    {{ t('Contact') }}
                </h2>
                <div class="space-y-4">
                    <div>
                        <p class="text-xs text-muted-foreground">
                            {{ t('Email') }}
                        </p>
                        <p class="mt-0.5 text-sm break-words">
                            {{ client.email || '—' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            {{ t('Phone') }}
                        </p>
                        <p class="mt-0.5 text-sm">
                            {{ client.phone || '—' }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="space-y-4 rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm md:p-6 dark:border-sidebar-border"
            >
                <h2 class="text-base font-semibold">
                    {{ t('Billing details') }}
                </h2>
                <div
                    class="grid gap-x-6 gap-y-4 md:grid-cols-3"
                >
                    <div class="md:col-span-3">
                        <p class="text-xs text-muted-foreground">
                            {{ t('Address') }}
                        </p>
                        <p class="mt-0.5 text-sm">
                            {{ formattedAddress || '—' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            {{ t('Business ID') }}
                        </p>
                        <p class="mt-0.5 text-sm">
                            {{ client.business_id || '—' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            {{ t('Tax ID') }}
                        </p>
                        <p class="mt-0.5 text-sm">
                            {{ client.tax_id || '—' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            {{ t('VAT ID') }}
                        </p>
                        <p class="mt-0.5 text-sm">
                            {{ client.vat_id || '—' }}
                        </p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-xs text-muted-foreground">IBAN</p>
                        <p class="mt-0.5 text-sm break-all">
                            {{ client.iban || '—' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            SWIFT / BIC
                        </p>
                        <p class="mt-0.5 text-sm">
                            {{ client.swift || '—' }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section
            class="rounded-xl border border-sidebar-border/70 bg-card shadow-sm dark:border-sidebar-border"
        >
            <div
                class="flex items-center justify-between px-5 py-4 md:px-6"
            >
                <h2 class="text-base font-semibold">
                    {{ t('Recent invoices') }}
                </h2>
                <Link
                    :href="invoicesIndex().url"
                    class="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline"
                >
                    {{ t('Show all') }}
                    <ArrowRight class="size-3.5" />
                </Link>
            </div>

            <Table>
                <TableHeader>
                    <TableRow class="hover:bg-transparent">
                        <TableHead class="pl-5 md:pl-6">
                            {{ t('Number') }}
                        </TableHead>
                        <TableHead>{{ t('Status') }}</TableHead>
                        <TableHead>{{ t('Issued') }}</TableHead>
                        <TableHead>{{ t('Due') }}</TableHead>
                        <TableHead class="pr-5 text-right md:pr-6">
                            {{ t('Total') }}
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-if="recent_invoices.length === 0">
                        <TableCell :colspan="5" class="py-12">
                            <div
                                class="mx-auto flex max-w-sm flex-col items-center gap-3 text-center"
                            >
                                <div
                                    class="grid size-11 place-items-center rounded-full bg-muted"
                                >
                                    <FileText
                                        class="size-5 text-muted-foreground"
                                    />
                                </div>
                                <p class="text-sm text-muted-foreground">
                                    {{
                                        t('No invoices for this client yet.')
                                    }}
                                </p>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow
                        v-for="invoice in recent_invoices"
                        :key="invoice.id"
                        class="cursor-pointer"
                        @click="$inertia.visit(invoiceShow(invoice.id).url)"
                    >
                        <TableCell class="pl-5 text-sm md:pl-6">
                            {{ invoice.number }}
                        </TableCell>
                        <TableCell>
                            <Badge
                                variant="outline"
                                :class="[
                                    'capitalize',
                                    statusClasses[invoice.status],
                                ]"
                            >
                                {{ t(invoice.status) }}
                            </Badge>
                        </TableCell>
                        <TableCell class="text-muted-foreground">
                            {{ formatDate(invoice.issue_date) }}
                        </TableCell>
                        <TableCell class="text-muted-foreground">
                            {{ formatDate(invoice.due_date) }}
                        </TableCell>
                        <TableCell
                            class="pr-5 text-right font-medium tabular-nums md:pr-6"
                        >
                            {{ formatMoney(invoice.total, invoice.currency) }}
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </section>
    </div>
</template>
