<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import type { ClinicOption } from '@/types';
import { create, index, store } from '@/routes/admin/doctors';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dokter', href: index() },
            { title: 'Tambah Dokter', href: create() },
        ],
    },
});

const props = defineProps<{
    clinics: ClinicOption[];
}>();

const form = useForm({
    code: '',
    name: '',
    specialty: '',
    clinic_id: 0,
    is_active: true,
});

function submit(): void {
    form.post(store.url());
}
</script>

<template>
    <Head title="Tambah Dokter" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Tambah Dokter</h1>
            <p class="text-sm text-muted-foreground">
                Isi data dokter dan pilih poli yang aktif.
            </p>
        </div>

        <Card>
            <CardContent>
                <form class="space-y-5" @submit.prevent="submit">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="code"
                                >Kode Dokter
                                <span aria-hidden="true">*</span></Label
                            >
                            <Input
                                id="code"
                                v-model="form.code"
                                name="code"
                                required
                                maxlength="20"
                                autocomplete="off"
                                placeholder="Contoh: DR-001"
                                :aria-invalid="Boolean(form.errors.code)"
                            />
                            <InputError :message="form.errors.code" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="name"
                                >Nama Dokter
                                <span aria-hidden="true">*</span></Label
                            >
                            <Input
                                id="name"
                                v-model="form.name"
                                name="name"
                                required
                                maxlength="100"
                                placeholder="Contoh: dr. Aditya Permana"
                                :aria-invalid="Boolean(form.errors.name)"
                            />
                            <InputError :message="form.errors.name" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="specialty"
                            >Spesialisasi
                            <span aria-hidden="true">*</span></Label
                        >
                        <Input
                            id="specialty"
                            v-model="form.specialty"
                            name="specialty"
                            required
                            maxlength="100"
                            placeholder="Contoh: Dokter Umum"
                            :aria-invalid="Boolean(form.errors.specialty)"
                        />
                        <InputError :message="form.errors.specialty" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="clinic_id"
                            >Poli <span aria-hidden="true">*</span></Label
                        >
                        <Select
                            :model-value="
                                form.clinic_id > 0
                                    ? String(form.clinic_id)
                                    : undefined
                            "
                            @update:model-value="
                                (value) => (form.clinic_id = Number(value))
                            "
                        >
                            <SelectTrigger
                                id="clinic_id"
                                class="h-11 w-full"
                                :aria-invalid="Boolean(form.errors.clinic_id)"
                            >
                                <SelectValue placeholder="Pilih poli" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="clinic in props.clinics"
                                    :key="clinic.id"
                                    :value="String(clinic.id)"
                                >
                                    {{ clinic.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.clinic_id" />
                        <p
                            v-if="props.clinics.length === 0"
                            class="text-sm text-muted-foreground"
                        >
                            Belum ada poli aktif. Tambahkan poli terlebih
                            dahulu.
                        </p>
                    </div>

                    <div class="flex items-start gap-3 rounded-lg border p-4">
                        <Checkbox
                            id="is_active"
                            :model-value="form.is_active"
                            @update:model-value="
                                (value) => (form.is_active = value === true)
                            "
                        />
                        <div class="space-y-1">
                            <Label for="is_active">Dokter aktif</Label>
                            <p class="text-sm text-muted-foreground">
                                Dokter nonaktif tidak dapat dipilih untuk jadwal
                                baru.
                            </p>
                            <InputError :message="form.errors.is_active" />
                        </div>
                    </div>

                    <div
                        class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"
                    >
                        <Button as-child variant="outline" class="min-h-11">
                            <Link :href="index()">
                                <ArrowLeft class="size-4" aria-hidden="true" />
                                Kembali
                            </Link>
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11"
                            :disabled="
                                form.processing || props.clinics.length === 0
                            "
                        >
                            <Spinner v-if="form.processing" class="size-4" />
                            <Save v-else class="size-4" aria-hidden="true" />
                            {{ form.processing ? 'Menyimpan…' : 'Simpan' }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
