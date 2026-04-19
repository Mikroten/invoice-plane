<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ArrowUpDown, Plus, Receipt } from 'lucide-vue-next';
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
import {
    create as invoicesCreate,
    index as invoicesIndex,
    show as invoiceShow,
} from '@/routes/invoices';

type InvoiceStatus = 'draft' | 'sent' | 'paid' | 'overdue';

type Invoice = {
    id: number;
    number: string;
    status: InvoiceStatus;
    currency: string;
    issue_date: string | null;
    due_date: string | null;
    total: number;
    client: { id: number; name: string } | null;
};

type SortableColumn = 'number' | 'status' | 'issue_date' | 'due_date' | 'total';

const props = defineProps<{
    invoices: Invoice[];
    sort: SortableColumn;
    direction: 'asc' | 'desc';
}>();

const { t, locale } = useTrans();

const statusClasses: Record<InvoiceStatus, string> = {
    draft: 'bg-muted text-muted-foreground border-transparent',
    sent: 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-transparent',
    paid: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-transparent',
    overdue: 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-transparent',
};

const columns = computed<
    { key: SortableColumn; label: string; align?: 'right' }[]
>(() => [
    { key: 'number', label: t('Number') },
    { key: 'status', label: t('Status') },
    { key: 'issue_date', label: t('Issued') },
    { key: 'due_date', label: t('Due') },
    { key: 'total', label: t('Total'), align: 'right' },
]);

function toggleSort(column: SortableColumn) {
    const nextDirection =
        props.sort === column && props.direction === 'asc' ? 'desc' : 'asc';
    router.get(
        invoicesIndex().url,
        { sort: column, direction: nextDirection },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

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
        month: 'short',
        day: '2-digit',
    }).format(new Date(value));
}

const isEmpty = computed(() => props.invoices.length === 0);
</script>

<template>
    <Head :title="t('Invoices')" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-6 p-4 md:p-6"
    >
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1
                    class="text-2xl font-semibold tracking-tight md:text-3xl"
                >
                    {{ t('Invoices') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{
                        t(
                            "Keep track of what's sent, what's paid, and what's still floating.",
                        )
                    }}
                </p>
            </div>

            <Button as-child size="lg" class="shadow-sm">
                <Link :href="invoicesCreate().url">
                    <Plus /> {{ t('New invoice') }}
                </Link>
            </Button>
        </header>

        <section
            class="rounded-xl border border-sidebar-border/70 bg-card shadow-sm dark:border-sidebar-border"
        >
            <Table>
                <TableHeader>
                    <TableRow class="hover:bg-transparent">
                        <TableHead class="pl-4">{{ t('Client') }}</TableHead>
                        <TableHead
                            v-for="col in columns"
                            :key="col.key"
                            :class="[col.align === 'right' ? 'text-right' : '']"
                        >
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 font-medium text-muted-foreground transition-colors hover:text-foreground"
                                :class="[
                                    col.align === 'right' ? 'ml-auto' : '',
                                ]"
                                @click="toggleSort(col.key)"
                            >
                                {{ col.label }}
                                <ArrowUp
                                    v-if="
                                        sort === col.key &&
                                        direction === 'asc'
                                    "
                                    class="size-3.5"
                                />
                                <ArrowDown
                                    v-else-if="sort === col.key"
                                    class="size-3.5"
                                />
                                <ArrowUpDown
                                    v-else
                                    class="size-3.5 opacity-40"
                                />
                            </button>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-if="isEmpty">
                        <TableCell
                            :colspan="columns.length + 1"
                            class="py-16"
                        >
                            <div
                                class="mx-auto flex max-w-sm flex-col items-center gap-3 text-center"
                            >
                                <div
                                    class="grid size-12 place-items-center rounded-full bg-primary/10 text-primary"
                                >
                                    <Receipt class="size-5" />
                                </div>
                                <div class="space-y-1">
                                    <p class="text-base font-medium">
                                        {{ t('No invoices yet') }}
                                    </p>
                                    <p class="text-sm text-muted-foreground">
                                        {{
                                            t(
                                                'Send your first paper boat down the stream.',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Button as-child class="mt-2">
                                    <Link :href="invoicesCreate().url">
                                        <Plus /> {{ t('New invoice') }}
                                    </Link>
                                </Button>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow
                        v-for="invoice in invoices"
                        :key="invoice.id"
                        class="group cursor-pointer"
                        @click="$inertia.visit(invoiceShow(invoice.id).url)"
                    >
                        <TableCell class="pl-4 font-medium">
                            {{ invoice.client?.name || t('Unknown client') }}
                        </TableCell>
                        <TableCell class="text-sm">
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
                            class="text-right font-medium tabular-nums"
                        >
                            {{ formatMoney(invoice.total, invoice.currency) }}
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </section>
    </div>
</template>
