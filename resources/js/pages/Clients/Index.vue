<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ArrowUpDown, Plus, Users } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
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
    create as clientsCreate,
    index as clientsIndex,
    show as clientShow,
} from '@/routes/clients';

type Client = {
    id: number;
    name: string;
    email: string | null;
    invoices_count: number;
    created_at: string | null;
};

type SortableColumn = 'name' | 'email' | 'created_at';

const props = defineProps<{
    clients: Client[];
    sort: SortableColumn;
    direction: 'asc' | 'desc';
}>();

const { t, locale } = useTrans();

const columns = computed<{ key: SortableColumn; label: string }[]>(() => [
    { key: 'name', label: t('Name') },
    { key: 'email', label: t('Email') },
    { key: 'created_at', label: t('Added') },
]);

function toggleSort(column: SortableColumn) {
    const nextDirection =
        props.sort === column && props.direction === 'asc' ? 'desc' : 'asc';
    router.get(
        clientsIndex().url,
        { sort: column, direction: nextDirection },
        { preserveState: true, preserveScroll: true, replace: true },
    );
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

function initials(name: string) {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

const isEmpty = computed(() => props.clients.length === 0);
</script>

<template>
    <Head :title="t('Clients')" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-6 p-4 md:p-6"
    >
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1
                    class="text-2xl font-semibold tracking-tight md:text-3xl"
                >
                    {{ t('Clients') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ t("Everyone you've ever sent a paper boat to.") }}
                </p>
            </div>

            <Button as-child size="lg" class="shadow-sm">
                <Link :href="clientsCreate().url">
                    <Plus /> {{ t('New client') }}
                </Link>
            </Button>
        </header>

        <section
            class="rounded-xl border border-sidebar-border/70 bg-card shadow-sm dark:border-sidebar-border"
        >
            <Table>
                <TableHeader>
                    <TableRow class="hover:bg-transparent">
                        <TableHead
                            v-for="col in columns"
                            :key="col.key"
                            :class="col.key === 'name' ? 'pl-4' : ''"
                        >
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 font-medium text-muted-foreground transition-colors hover:text-foreground"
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
                        <TableHead class="text-right pr-4">
                            {{ t('Invoices') }}
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-if="isEmpty">
                        <TableCell :colspan="4" class="py-16">
                            <div
                                class="mx-auto flex max-w-sm flex-col items-center gap-3 text-center"
                            >
                                <div
                                    class="grid size-12 place-items-center rounded-full bg-primary/10 text-primary"
                                >
                                    <Users class="size-5" />
                                </div>
                                <div class="space-y-1">
                                    <p class="text-base font-medium">
                                        {{ t('No clients yet') }}
                                    </p>
                                    <p class="text-sm text-muted-foreground">
                                        {{
                                            t(
                                                'Add your first client to start sending invoices.',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Button as-child class="mt-2">
                                    <Link :href="clientsCreate().url">
                                        <Plus /> {{ t('New client') }}
                                    </Link>
                                </Button>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow
                        v-for="client in clients"
                        :key="client.id"
                        class="cursor-pointer"
                        @click="$inertia.visit(clientShow(client.id).url)"
                    >
                        <TableCell class="pl-4">
                            <div class="flex items-center gap-3">
                                <div
                                    class="grid size-9 shrink-0 place-items-center rounded-full bg-primary/10 text-xs font-medium text-primary"
                                >
                                    {{ initials(client.name) }}
                                </div>
                                <span class="font-medium">
                                    {{ client.name }}
                                </span>
                            </div>
                        </TableCell>
                        <TableCell class="text-muted-foreground">
                            {{ client.email || '—' }}
                        </TableCell>
                        <TableCell class="text-muted-foreground">
                            {{ formatDate(client.created_at) }}
                        </TableCell>
                        <TableCell
                            class="pr-4 text-right font-medium tabular-nums"
                        >
                            {{ client.invoices_count }}
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </section>
    </div>
</template>
