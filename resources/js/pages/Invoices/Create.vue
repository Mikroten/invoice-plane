<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Check,
    ChevronsUpDown,
    Plus,
    Save,
    Search,
    Trash2,
    UserPlus,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import InputError from '@/components/InputError.vue';
import { useTrans } from '@/composables/useTrans';
import { onClickOutside } from '@vueuse/core';
import {
    index as invoicesIndex,
    store as invoicesStore,
} from '@/routes/invoices';
import { store as clientsStore } from '@/routes/clients';

type ClientOption = {
    id: number;
    name: string;
    email: string | null;
};

const props = defineProps<{
    clients: ClientOption[];
    next_number: string;
}>();

const { t, locale } = useTrans();

const today = new Date().toISOString().slice(0, 10);
const due = new Date();
due.setDate(due.getDate() + 14);
const defaultDue = due.toISOString().slice(0, 10);

type ItemRow = {
    name: string;
    description: string;
    quantity: number;
    unit: string;
    unit_price: number;
};

const blankItem = (): ItemRow => ({
    name: '',
    description: '',
    quantity: 1,
    unit: 'ks',
    unit_price: 0,
});

const form = useForm({
    number: props.next_number,
    client_id: null as number | null,
    status: 'draft' as 'draft' | 'sent' | 'paid' | 'overdue',
    currency: 'EUR',
    issue_date: today,
    due_date: defaultDue,
    tax_rate: 20,
    notes: '',
    internal_note: '',
    items: [blankItem()] as ItemRow[],
});

// Client picker state
const clientsLocal = ref<ClientOption[]>([...props.clients]);
const pickerOpen = ref(false);
const pickerQuery = ref('');
const pickerRoot = ref<HTMLElement | null>(null);
const searchInput = ref<HTMLInputElement | null>(null);

onClickOutside(pickerRoot, () => (pickerOpen.value = false));

const selectedClient = computed(
    () => clientsLocal.value.find((c) => c.id === form.client_id) ?? null,
);

const filteredClients = computed(() => {
    const q = pickerQuery.value.trim().toLowerCase();
    if (!q) return clientsLocal.value;
    return clientsLocal.value.filter((c) => {
        return (
            c.name.toLowerCase().includes(q) ||
            (c.email?.toLowerCase().includes(q) ?? false)
        );
    });
});

function togglePicker() {
    pickerOpen.value = !pickerOpen.value;
    if (pickerOpen.value) {
        nextTick(() => searchInput.value?.focus());
    }
}

function pickClient(client: ClientOption) {
    form.client_id = client.id;
    pickerOpen.value = false;
    pickerQuery.value = '';
}

// New client modal
const newClientOpen = ref(false);
const newClient = useForm({
    name: '',
    email: '',
    phone: '',
    business_id: '',
    tax_id: '',
    vat_id: '',
    iban: '',
});

function submitNewClient() {
    newClient
        .transform((data) => ({ ...data, country: 'SK' }))
        .post(clientsStore().url, {
            preserveScroll: true,
            preserveState: true,
            headers: { 'X-Inertia-From-Modal': '1' },
            onSuccess: (page) => {
                const createdId = (
                    page.props as unknown as {
                        flash?: { created_client_id?: number };
                    }
                ).flash?.created_client_id;

                const inserted: ClientOption = {
                    id: createdId ?? Date.now(),
                    name: newClient.name,
                    email: newClient.email || null,
                };
                clientsLocal.value = [inserted, ...clientsLocal.value];
                if (createdId) {
                    form.client_id = createdId;
                }
                newClient.reset();
                newClientOpen.value = false;
            },
        });
}

// Item totals
const itemTotal = (item: ItemRow) =>
    Math.round(Number(item.quantity) * Number(item.unit_price) * 100) / 100;

const subtotal = computed(() =>
    form.items.reduce((acc, i) => acc + itemTotal(i), 0),
);

const taxAmount = computed(
    () =>
        Math.round(subtotal.value * (Number(form.tax_rate) / 100) * 100) / 100,
);

const total = computed(() => subtotal.value + taxAmount.value);

function addItem() {
    form.items.push(blankItem());
}
function removeItem(index: number) {
    if (form.items.length === 1) {
        form.items[0] = blankItem();
        return;
    }
    form.items.splice(index, 1);
}

function formatMoney(value: number) {
    return new Intl.NumberFormat(locale(), {
        style: 'currency',
        currency: form.currency || 'EUR',
        minimumFractionDigits: 2,
    }).format(value);
}

function submit() {
    form.post(invoicesStore().url);
}

watch(
    () => props.next_number,
    (n) => {
        if (form.number === '' || form.number === props.next_number) {
            form.number = n;
        }
    },
);
</script>

<template>
    <Head :title="t('New invoice')" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-8 p-4 md:p-6"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Button as-child variant="ghost" size="sm">
                <Link :href="invoicesIndex().url">
                    <ArrowLeft /> {{ t('Back to invoices') }}
                </Link>
            </Button>
            <Button type="button" :disabled="form.processing" @click="submit">
                <Save /> {{ t('Save invoice') }}
            </Button>
        </div>

        <header class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight md:text-3xl">
                {{ t('New invoice') }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ t('Pick a client, add what you delivered, send.') }}
            </p>
        </header>

        <form class="flex flex-col gap-10" @submit.prevent="submit">
            <section class="space-y-5">
                <h2
                    class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                >
                    {{ t('Basic info') }}
                </h2>

                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <Label for="number" class="mb-1.5 block">
                            {{ t('Invoice number') }}
                        </Label>
                        <Input id="number" v-model="form.number" />
                        <InputError
                            :message="form.errors.number"
                            class="mt-1"
                        />
                    </div>
                    <div>
                        <Label for="status" class="mb-1.5 block">
                            {{ t('Status') }}
                        </Label>
                        <Select v-model="form.status">
                            <SelectTrigger id="status" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="draft">
                                    {{ t('draft') }}
                                </SelectItem>
                                <SelectItem value="sent">
                                    {{ t('sent') }}
                                </SelectItem>
                                <SelectItem value="paid">
                                    {{ t('paid') }}
                                </SelectItem>
                                <SelectItem value="overdue">
                                    {{ t('overdue') }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div>
                        <Label for="currency" class="mb-1.5 block">
                            {{ t('Currency') }}
                        </Label>
                        <Input
                            id="currency"
                            v-model="form.currency"
                            maxlength="3"
                            class="uppercase"
                        />
                        <InputError
                            :message="form.errors.currency"
                            class="mt-1"
                        />
                    </div>
                    <div>
                        <Label for="issue_date" class="mb-1.5 block">
                            {{ t('Issue date') }}
                        </Label>
                        <Input
                            id="issue_date"
                            v-model="form.issue_date"
                            type="date"
                        />
                        <InputError
                            :message="form.errors.issue_date"
                            class="mt-1"
                        />
                    </div>
                    <div>
                        <Label for="due_date" class="mb-1.5 block">
                            {{ t('Due date') }}
                        </Label>
                        <Input
                            id="due_date"
                            v-model="form.due_date"
                            type="date"
                        />
                        <InputError
                            :message="form.errors.due_date"
                            class="mt-1"
                        />
                    </div>
                    <div>
                        <Label for="tax_rate" class="mb-1.5 block">
                            {{ t('VAT rate') }} (%)
                        </Label>
                        <Input
                            id="tax_rate"
                            v-model.number="form.tax_rate"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                        />
                        <InputError
                            :message="form.errors.tax_rate"
                            class="mt-1"
                        />
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2
                        class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        {{ t('Client') }}
                    </h2>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="newClientOpen = true"
                    >
                        <UserPlus /> {{ t('New client') }}
                    </Button>
                </div>

                <div ref="pickerRoot" class="relative max-w-xl">
                    <button
                        type="button"
                        class="flex w-full items-center justify-between rounded-md border border-input bg-transparent px-3 py-2 text-left text-sm shadow-xs transition-colors hover:bg-accent/40 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none dark:bg-input/30"
                        :class="{ 'text-muted-foreground': !selectedClient }"
                        @click="togglePicker"
                    >
                        <span class="truncate">
                            {{
                                selectedClient
                                    ? selectedClient.name
                                    : t('Select a client…')
                            }}
                        </span>
                        <ChevronsUpDown class="size-4 opacity-60" />
                    </button>
                    <InputError :message="form.errors.client_id" class="mt-1" />

                    <div
                        v-if="pickerOpen"
                        class="absolute top-full z-20 mt-1 w-full overflow-hidden rounded-md border border-sidebar-border/70 bg-popover text-popover-foreground shadow-md dark:border-sidebar-border"
                    >
                        <div
                            class="flex items-center gap-2 border-b border-sidebar-border/70 px-3 py-2 dark:border-sidebar-border"
                        >
                            <Search
                                class="size-4 shrink-0 text-muted-foreground"
                            />
                            <input
                                ref="searchInput"
                                v-model="pickerQuery"
                                type="text"
                                :placeholder="t('Search clients…')"
                                class="w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                            />
                        </div>
                        <div class="max-h-64 overflow-y-auto p-1">
                            <button
                                v-for="client in filteredClients"
                                :key="client.id"
                                type="button"
                                class="flex w-full items-center justify-between gap-2 rounded-sm px-2 py-1.5 text-left text-sm transition-colors hover:bg-accent"
                                @click="pickClient(client)"
                            >
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-medium">
                                        {{ client.name }}
                                    </span>
                                    <span
                                        v-if="client.email"
                                        class="block truncate text-xs text-muted-foreground"
                                    >
                                        {{ client.email }}
                                    </span>
                                </span>
                                <Check
                                    v-if="form.client_id === client.id"
                                    class="size-4 shrink-0"
                                />
                            </button>
                            <p
                                v-if="filteredClients.length === 0"
                                class="px-2 py-4 text-center text-sm text-muted-foreground"
                            >
                                {{ t('No clients found.') }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2
                    class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                >
                    {{ t('Items') }}
                </h2>

                <div class="space-y-3">
                    <div
                        v-for="(item, index) in form.items"
                        :key="index"
                        class="grid gap-3 md:grid-cols-[minmax(0,1fr)_90px_90px_130px_130px_auto] md:items-start md:gap-2"
                    >
                        <div class="space-y-1.5">
                            <Label
                                :for="`item-name-${index}`"
                                class="text-xs text-muted-foreground md:sr-only"
                            >
                                {{ t('Name and description') }}
                            </Label>
                            <Input
                                :id="`item-name-${index}`"
                                v-model="item.name"
                                :placeholder="t('Item name')"
                            />
                            <Input
                                v-model="item.description"
                                :placeholder="t('Detailed description…')"
                                class="text-xs"
                            />
                            <InputError
                                :message="form.errors[`items.${index}.name`]"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label
                                :for="`item-qty-${index}`"
                                class="text-xs text-muted-foreground md:sr-only"
                            >
                                {{ t('Qty') }}
                            </Label>
                            <Input
                                :id="`item-qty-${index}`"
                                v-model.number="item.quantity"
                                type="number"
                                step="0.01"
                                min="0"
                                class="text-right tabular-nums"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label
                                :for="`item-unit-${index}`"
                                class="text-xs text-muted-foreground md:sr-only"
                            >
                                {{ t('Unit') }}
                            </Label>
                            <Input
                                :id="`item-unit-${index}`"
                                v-model="item.unit"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label
                                :for="`item-price-${index}`"
                                class="text-xs text-muted-foreground md:sr-only"
                            >
                                {{ t('Unit price') }}
                            </Label>
                            <Input
                                :id="`item-price-${index}`"
                                v-model.number="item.unit_price"
                                type="number"
                                step="0.01"
                                min="0"
                                class="text-right tabular-nums"
                            />
                        </div>
                        <div class="space-y-1.5 md:text-right">
                            <Label
                                class="text-xs text-muted-foreground md:sr-only"
                            >
                                {{ t('Amount') }}
                            </Label>
                            <p
                                class="text-sm font-medium tabular-nums md:mt-2.5"
                            >
                                {{ formatMoney(itemTotal(item)) }}
                            </p>
                        </div>
                        <div class="flex items-start md:pt-1">
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon-sm"
                                :aria-label="t('Remove item')"
                                @click="removeItem(index)"
                            >
                                <Trash2 class="text-muted-foreground" />
                            </Button>
                        </div>
                    </div>
                </div>

                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="addItem"
                >
                    <Plus /> {{ t('Add item') }}
                </Button>

                <InputError :message="form.errors.items" />
            </section>

            <section class="grid gap-10 md:grid-cols-2">
                <div class="space-y-5">
                    <div class="space-y-1.5">
                        <Label for="notes" class="block">
                            {{ t('Note') }}
                            <span class="text-xs text-muted-foreground">
                                ({{ t('shown on the invoice') }})
                            </span>
                        </Label>
                        <Textarea id="notes" v-model="form.notes" rows="3" />
                        <InputError :message="form.errors.notes" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="internal_note" class="block">
                            {{ t('Internal note') }}
                            <span class="text-xs text-muted-foreground">
                                ({{ t("Won't be shown on the document") }})
                            </span>
                        </Label>
                        <Textarea
                            id="internal_note"
                            v-model="form.internal_note"
                            rows="3"
                        />
                        <InputError :message="form.errors.internal_note" />
                    </div>
                </div>

                <dl
                    class="ml-auto w-full max-w-xs space-y-2 self-start text-sm"
                >
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">
                            {{ t('Tax base') }}
                        </dt>
                        <dd class="font-medium tabular-nums">
                            {{ formatMoney(subtotal) }}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">
                            {{ t('VAT') }} ({{ form.tax_rate }} %)
                        </dt>
                        <dd class="font-medium tabular-nums">
                            {{ formatMoney(taxAmount) }}
                        </dd>
                    </div>
                    <div
                        class="flex justify-between border-t border-sidebar-border/70 pt-2 text-base dark:border-sidebar-border"
                    >
                        <dt class="font-semibold">{{ t('Total due') }}</dt>
                        <dd class="font-semibold tabular-nums">
                            {{ formatMoney(total) }}
                        </dd>
                    </div>
                </dl>
            </section>

            <div class="flex items-center justify-end gap-2">
                <Button as-child variant="outline" type="button">
                    <Link :href="invoicesIndex().url">
                        {{ t('Cancel') }}
                    </Link>
                </Button>
                <Button type="submit" :disabled="form.processing">
                    <Save /> {{ t('Save invoice') }}
                </Button>
            </div>
        </form>
    </div>

    <Dialog v-model:open="newClientOpen">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ t('New client') }}</DialogTitle>
                <DialogDescription>
                    {{
                        t(
                            'Add a client quickly. You can fill in more details later.',
                        )
                    }}
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submitNewClient">
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <Label for="mc-name" class="mb-1.5 block">
                            {{ t('Name / Label') }}
                            <span class="text-destructive">*</span>
                        </Label>
                        <Input
                            id="mc-name"
                            v-model="newClient.name"
                            required
                            autofocus
                        />
                        <InputError
                            :message="newClient.errors.name"
                            class="mt-1"
                        />
                    </div>
                    <div>
                        <Label for="mc-email" class="mb-1.5 block">
                            {{ t('Email') }}
                        </Label>
                        <Input
                            id="mc-email"
                            v-model="newClient.email"
                            type="email"
                        />
                        <InputError
                            :message="newClient.errors.email"
                            class="mt-1"
                        />
                    </div>
                    <div>
                        <Label for="mc-phone" class="mb-1.5 block">
                            {{ t('Phone') }}
                        </Label>
                        <Input
                            id="mc-phone"
                            v-model="newClient.phone"
                            type="tel"
                        />
                    </div>
                    <div>
                        <Label for="mc-bid" class="mb-1.5 block">
                            {{ t('Business ID') }}
                        </Label>
                        <Input id="mc-bid" v-model="newClient.business_id" />
                    </div>
                    <div>
                        <Label for="mc-did" class="mb-1.5 block">
                            {{ t('Tax ID') }}
                        </Label>
                        <Input id="mc-did" v-model="newClient.tax_id" />
                    </div>
                    <div>
                        <Label for="mc-vid" class="mb-1.5 block">
                            {{ t('VAT ID') }}
                        </Label>
                        <Input id="mc-vid" v-model="newClient.vat_id" />
                    </div>
                    <div class="md:col-span-2">
                        <Label for="mc-iban" class="mb-1.5 block">IBAN</Label>
                        <Input id="mc-iban" v-model="newClient.iban" />
                    </div>
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="newClientOpen = false"
                    >
                        {{ t('Cancel') }}
                    </Button>
                    <Button type="submit" :disabled="newClient.processing">
                        {{ t('Add client') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
