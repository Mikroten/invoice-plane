<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Download, Pencil } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { useTrans } from '@/composables/useTrans';
import { index as invoicesIndex } from '@/routes/invoices';
import { show as clientShow } from '@/routes/clients';

type InvoiceStatus = 'draft' | 'sent' | 'paid' | 'overdue';

type Invoice = {
    id: number;
    number: string;
    status: InvoiceStatus;
    currency: string;
    issue_date: string | null;
    due_date: string | null;
    paid_at: string | null;
    subtotal: number;
    tax: number;
    total: number;
    notes: string | null;
    internal_note: string | null;
    variable_symbol: string;
    supplier: {
        name: string;
        email: string;
        iban: string | null;
        swift: string | null;
    };
    client: {
        id: number;
        name: string;
        email: string | null;
        phone: string | null;
        tax_id: string | null;
        address: string | null;
    };
    items: Array<{
        id: number;
        name: string;
        description: string | null;
        quantity: number;
        unit: string;
        unit_price: number;
        line_total: number;
    }>;
    pay_by_square_qr: string | null;
};

defineProps<{ invoice: Invoice }>();

const { t, locale } = useTrans();

const statusClasses: Record<InvoiceStatus, string> = {
    draft: 'bg-muted text-muted-foreground border-transparent',
    sent: 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-transparent',
    paid: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-transparent',
    overdue: 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-transparent',
};

function formatMoney(value: number, currency: string) {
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
        month: 'long',
        day: '2-digit',
    }).format(new Date(value));
}

function taxRate(subtotal: number, tax: number) {
    if (subtotal <= 0) {
        return 0;
    }
    return Math.round((tax / subtotal) * 100);
}
</script>

<template>
    <Head :title="invoice.number" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-6 p-4 md:p-6"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Button as-child variant="ghost" size="sm">
                <Link :href="invoicesIndex().url">
                    <ArrowLeft /> {{ t('Back to invoices') }}
                </Link>
            </Button>

            <div class="flex items-center gap-2">
                <Button variant="outline" size="sm" disabled>
                    <Pencil /> {{ t('Edit') }}
                </Button>
                <Button variant="outline" size="sm" disabled>
                    <Download /> {{ t('Download PDF') }}
                </Button>
            </div>
        </div>

        <article
            class="flex flex-col gap-8 rounded-2xl border border-sidebar-border/70 bg-card p-6 shadow-sm md:p-10 dark:border-sidebar-border"
        >
            <header
                class="flex flex-wrap items-start justify-between gap-4 border-b border-sidebar-border/70 pb-6 dark:border-sidebar-border"
            >
                <div class="space-y-1">
                    <p
                        class="text-xs font-medium tracking-widest text-muted-foreground uppercase"
                    >
                        {{ t('Invoice') }}
                    </p>
                    <h1
                        class="text-2xl font-semibold tracking-tight md:text-3xl"
                    >
                        {{ invoice.number }}
                    </h1>
                </div>
                <Badge
                    variant="outline"
                    :class="['capitalize', statusClasses[invoice.status]]"
                >
                    {{ t(invoice.status) }}
                </Badge>
            </header>

            <section class="grid gap-6 md:grid-cols-2">
                <div class="space-y-2">
                    <p
                        class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        {{ t('Supplier') }}
                    </p>
                    <p class="text-base font-medium">
                        {{ invoice.supplier.name }}
                    </p>
                    <dl class="grid gap-1 text-sm text-muted-foreground">
                        <div class="flex gap-2">
                            <dt class="w-24 shrink-0">{{ t('Email') }}</dt>
                            <dd>{{ invoice.supplier.email }}</dd>
                        </div>
                        <div class="flex gap-2">
                            <dt class="w-24 shrink-0">{{ t('Business ID') }}</dt>
                            <dd>—</dd>
                        </div>
                        <div class="flex gap-2">
                            <dt class="w-24 shrink-0">{{ t('Tax ID') }}</dt>
                            <dd>—</dd>
                        </div>
                        <div class="flex gap-2">
                            <dt class="w-24 shrink-0">{{ t('VAT ID') }}</dt>
                            <dd>—</dd>
                        </div>
                        <div class="flex gap-2">
                            <dt class="w-24 shrink-0">{{ t('Address') }}</dt>
                            <dd>—</dd>
                        </div>
                    </dl>
                </div>

                <div class="space-y-2">
                    <p
                        class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        {{ t('Client') }}
                    </p>
                    <Link
                        :href="clientShow(invoice.client.id).url"
                        class="block w-fit text-base font-medium hover:underline"
                    >
                        {{ invoice.client.name }}
                    </Link>
                    <dl class="grid gap-1 text-sm text-muted-foreground">
                        <div v-if="invoice.client.email" class="flex gap-2">
                            <dt class="w-24 shrink-0">{{ t('Email') }}</dt>
                            <dd>{{ invoice.client.email }}</dd>
                        </div>
                        <div v-if="invoice.client.phone" class="flex gap-2">
                            <dt class="w-24 shrink-0">{{ t('Phone') }}</dt>
                            <dd>{{ invoice.client.phone }}</dd>
                        </div>
                        <div class="flex gap-2">
                            <dt class="w-24 shrink-0">{{ t('Tax ID') }}</dt>
                            <dd>{{ invoice.client.tax_id || '—' }}</dd>
                        </div>
                        <div v-if="invoice.client.address" class="flex gap-2">
                            <dt class="w-24 shrink-0">{{ t('Address') }}</dt>
                            <dd class="whitespace-pre-line">
                                {{ invoice.client.address }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section
                class="grid gap-6 rounded-xl bg-muted/40 p-4 md:grid-cols-[1fr_auto] md:p-6"
            >
                <div class="grid gap-4 md:grid-cols-3 md:gap-6">
                    <div>
                        <p
                            class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                        >
                            {{ t('Issue date') }}
                        </p>
                        <p class="mt-1 text-sm font-medium">
                            {{ formatDate(invoice.issue_date) }}
                        </p>
                    </div>
                    <div>
                        <p
                            class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                        >
                            {{ t('Delivery date') }}
                        </p>
                        <p class="mt-1 text-sm font-medium">
                            {{ formatDate(invoice.issue_date) }}
                        </p>
                    </div>
                    <div>
                        <p
                            class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                        >
                            {{ t('Due date') }}
                        </p>
                        <p class="mt-1 text-sm font-medium">
                            {{ formatDate(invoice.due_date) }}
                        </p>
                    </div>
                    <div>
                        <p
                            class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                        >
                            {{ t('Payment method') }}
                        </p>
                        <p class="mt-1 text-sm font-medium">
                            {{ t('Bank transfer') }}
                        </p>
                    </div>
                    <div>
                        <p
                            class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                        >
                            {{ t('Variable symbol') }}
                        </p>
                        <p class="mt-1 text-sm font-medium">
                            {{ invoice.variable_symbol }}
                        </p>
                    </div>
                    <div>
                        <p
                            class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                        >
                            IBAN
                        </p>
                        <p class="mt-1 text-sm font-medium break-all">
                            {{ invoice.supplier.iban || '—' }}
                        </p>
                    </div>
                    <div v-if="invoice.supplier.swift">
                        <p
                            class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                        >
                            SWIFT / BIC
                        </p>
                        <p class="mt-1 text-sm font-medium">
                            {{ invoice.supplier.swift }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="invoice.pay_by_square_qr"
                    class="flex flex-col items-center gap-2 md:min-w-40"
                >
                    <img
                        :src="invoice.pay_by_square_qr"
                        :alt="t('PAY by square')"
                        class="size-40 rounded-lg border border-sidebar-border/70 bg-white p-2 dark:border-sidebar-border"
                    />
                    <p
                        class="text-center text-xs font-medium text-muted-foreground"
                    >
                        {{ t('PAY by square') }}
                    </p>
                </div>
            </section>

            <section class="space-y-3">
                <p
                    class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                >
                    {{ t('Items') }}
                </p>
                <div
                    class="overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
                >
                    <table class="w-full text-sm">
                        <thead class="bg-muted/40 text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2 text-left font-medium">
                                    {{ t('Name and description') }}
                                </th>
                                <th
                                    class="w-20 px-4 py-2 text-right font-medium"
                                >
                                    {{ t('Qty') }}
                                </th>
                                <th
                                    class="w-24 px-4 py-2 text-left font-medium"
                                >
                                    {{ t('Unit') }}
                                </th>
                                <th
                                    class="w-36 px-4 py-2 text-right font-medium"
                                >
                                    {{ t('Unit price') }}
                                </th>
                                <th
                                    class="w-36 px-4 py-2 text-right font-medium"
                                >
                                    {{ t('Amount') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="item in invoice.items"
                                :key="item.id"
                                class="border-t border-sidebar-border/70 dark:border-sidebar-border"
                            >
                                <td class="px-4 py-3">
                                    <p class="font-medium">{{ item.name }}</p>
                                    <p
                                        v-if="item.description"
                                        class="mt-0.5 text-xs text-muted-foreground"
                                    >
                                        {{ item.description }}
                                    </p>
                                </td>
                                <td
                                    class="px-4 py-3 text-right tabular-nums"
                                >
                                    {{ item.quantity }}
                                </td>
                                <td
                                    class="px-4 py-3 text-muted-foreground"
                                >
                                    {{ item.unit }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right tabular-nums"
                                >
                                    {{ formatMoney(item.unit_price, invoice.currency) }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right font-medium tabular-nums"
                                >
                                    {{ formatMoney(item.line_total, invoice.currency) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="flex flex-wrap items-start gap-6">
                <div
                    v-if="invoice.notes"
                    class="max-w-sm flex-1 space-y-1"
                >
                    <p
                        class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        {{ t('Note') }}
                    </p>
                    <p class="text-sm whitespace-pre-line">
                        {{ invoice.notes }}
                    </p>
                </div>
                <dl
                    class="ml-auto w-full max-w-sm space-y-2 text-sm"
                >
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">
                            {{ t('Tax base') }}
                        </dt>
                        <dd class="font-medium tabular-nums">
                            {{ formatMoney(invoice.subtotal, invoice.currency) }}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">
                            {{
                                t('VAT (:rate %)', {
                                    rate: taxRate(invoice.subtotal, invoice.tax),
                                })
                            }}
                        </dt>
                        <dd class="font-medium tabular-nums">
                            {{ formatMoney(invoice.tax, invoice.currency) }}
                        </dd>
                    </div>
                    <div
                        class="flex justify-between border-t border-sidebar-border/70 pt-2 text-base dark:border-sidebar-border"
                    >
                        <dt class="font-semibold">
                            {{ t('Total due') }}
                        </dt>
                        <dd class="font-semibold tabular-nums">
                            {{ formatMoney(invoice.total, invoice.currency) }}
                        </dd>
                    </div>
                </dl>
            </section>
        </article>

        <aside
            v-if="invoice.internal_note"
            class="rounded-xl border border-dashed border-sidebar-border bg-card p-5"
        >
            <div class="flex items-center justify-between gap-3">
                <p
                    class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                >
                    {{ t('Internal note') }}
                </p>
                <p class="text-[10px] text-muted-foreground">
                    {{ t("Won't be shown on the document") }}
                </p>
            </div>
            <p class="mt-2 text-sm whitespace-pre-line">
                {{ invoice.internal_note }}
            </p>
        </aside>
    </div>
</template>
