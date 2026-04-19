<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import InputError from '@/components/InputError.vue';
import { useTrans } from '@/composables/useTrans';
import { index as clientsIndex, store as clientsStore } from '@/routes/clients';

const { t } = useTrans();

const form = useForm({
    name: '',
    email: '',
    phone: '',
    address: '',
    city: '',
    postal_code: '',
    country: 'SK',
    business_id: '',
    tax_id: '',
    vat_id: '',
    iban: '',
    swift: '',
    notes: '',
});

function submit() {
    form.post(clientsStore().url, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="t('New client')" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-6 p-4 md:p-6"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Button as-child variant="ghost" size="sm">
                <Link :href="clientsIndex().url">
                    <ArrowLeft /> {{ t('Back to clients') }}
                </Link>
            </Button>
        </div>

        <header class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight md:text-3xl">
                {{ t('New client') }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ t('Fill in the details of the client you invoice.') }}
            </p>
        </header>

        <form class="flex flex-col gap-6" @submit.prevent="submit">
            <div class="grid items-start gap-6 md:grid-cols-2">
                <section
                    class="space-y-4 rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm md:p-6 dark:border-sidebar-border"
                >
                    <h2 class="text-base font-semibold">
                        {{ t('Basic info') }}
                    </h2>

                    <div class="space-y-1.5">
                        <Label for="name">
                            {{ t('Name / Label') }}
                            <span class="text-destructive">*</span>
                        </Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            required
                            :placeholder="
                                t('Enter a name or label')
                            "
                            autofocus
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="email">{{ t('Email') }}</Label>
                        <Input
                            id="email"
                            v-model="form.email"
                            type="email"
                            placeholder="email@priklad.sk"
                        />
                        <InputError :message="form.errors.email" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="phone">{{ t('Phone') }}</Label>
                        <Input
                            id="phone"
                            v-model="form.phone"
                            type="tel"
                            placeholder="+421"
                        />
                        <InputError :message="form.errors.phone" />
                    </div>
                </section>

                <section
                    class="space-y-4 rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm md:p-6 dark:border-sidebar-border"
                >
                    <h2 class="text-base font-semibold">
                        {{ t('Address') }}
                    </h2>

                    <div class="space-y-1.5">
                        <Label for="address">
                            {{ t('Street and number') }}
                        </Label>
                        <Input
                            id="address"
                            v-model="form.address"
                            :placeholder="t('Enter street and number')"
                        />
                        <InputError :message="form.errors.address" />
                    </div>

                    <div class="grid gap-4 md:grid-cols-[1fr_2fr]">
                        <div class="space-y-1.5">
                            <Label for="postal_code">
                                {{ t('Postal code') }}
                            </Label>
                            <Input
                                id="postal_code"
                                v-model="form.postal_code"
                                placeholder="000 00"
                            />
                            <InputError :message="form.errors.postal_code" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="city">{{ t('City') }}</Label>
                            <Input
                                id="city"
                                v-model="form.city"
                                :placeholder="t('Enter city')"
                            />
                            <InputError :message="form.errors.city" />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="country">{{ t('Country') }}</Label>
                        <Input id="country" v-model="form.country" />
                        <InputError :message="form.errors.country" />
                    </div>
                </section>

                <section
                    class="space-y-4 rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm md:p-6 dark:border-sidebar-border"
                >
                    <h2 class="text-base font-semibold">
                        {{ t('Billing details') }}
                    </h2>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="business_id">
                                {{ t('Business ID') }}
                            </Label>
                            <Input
                                id="business_id"
                                v-model="form.business_id"
                                placeholder="12345678"
                            />
                            <InputError :message="form.errors.business_id" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="tax_id">{{ t('Tax ID') }}</Label>
                            <Input
                                id="tax_id"
                                v-model="form.tax_id"
                                placeholder="2012345678"
                            />
                            <InputError :message="form.errors.tax_id" />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="vat_id">{{ t('VAT ID') }}</Label>
                        <Input
                            id="vat_id"
                            v-model="form.vat_id"
                            placeholder="SK2012345678"
                        />
                        <InputError :message="form.errors.vat_id" />
                    </div>

                    <div class="grid gap-4 md:grid-cols-[2fr_1fr]">
                        <div class="space-y-1.5">
                            <Label for="iban">IBAN</Label>
                            <Input
                                id="iban"
                                v-model="form.iban"
                                placeholder="SK00 0000 0000 0000 0000 0000"
                            />
                            <InputError :message="form.errors.iban" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="swift">SWIFT / BIC</Label>
                            <Input
                                id="swift"
                                v-model="form.swift"
                                placeholder="TATRSKBX"
                            />
                            <InputError :message="form.errors.swift" />
                        </div>
                    </div>
                </section>

                <section
                    class="space-y-4 rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm md:p-6 dark:border-sidebar-border"
                >
                    <h2 class="text-base font-semibold">
                        {{ t('Note') }}
                    </h2>

                    <div class="space-y-1.5">
                        <Label for="notes">{{ t('Internal note') }}</Label>
                        <Textarea
                            id="notes"
                            v-model="form.notes"
                            rows="4"
                            :placeholder="
                                t(
                                    'You can write an internal note about this client here…',
                                )
                            "
                        />
                        <InputError :message="form.errors.notes" />
                    </div>
                </section>
            </div>

            <div class="flex items-center justify-end gap-2">
                <Button as-child variant="outline" type="button">
                    <Link :href="clientsIndex().url">
                        {{ t('Cancel') }}
                    </Link>
                </Button>
                <Button type="submit" :disabled="form.processing">
                    <Save /> {{ t('Save client') }}
                </Button>
            </div>
        </form>
    </div>
</template>
