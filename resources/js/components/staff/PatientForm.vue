<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Info, Save } from '@lucide/vue';
import { computed } from 'vue';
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
import {
    bloodTypeOptions,
    genderOptions,
    insuranceOptions,
} from '@/lib/patient';
import { index, store, update } from '@/routes/staff/patients';
import type {
    PatientDetail,
    PatientGender,
    PatientInsuranceType,
} from '@/types';

type PatientFormData = {
    nik: string;
    full_name: string;
    birth_place: string;
    birth_date: string;
    estimated_age: string;
    gender: PatientGender | '';
    address: string;
    phone: string;
    email: string;
    blood_type: string;
    religion: string;
    marital_status: string;
    occupation: string;
    emergency_contact_name: string;
    emergency_contact_phone: string;
    insurance_type: PatientInsuranceType;
    insurance_no: string;
    is_incomplete: boolean;
};

const props = defineProps<{
    patient?: PatientDetail | null;
    canEditIdentity?: boolean;
}>();

const isEditing = computed(() => Boolean(props.patient));
const identityLocked = computed(
    () => isEditing.value && props.canEditIdentity !== true,
);
const today = new Date().toLocaleDateString('en-CA');

const form = useForm<PatientFormData>({
    nik: props.patient?.nik ?? '',
    full_name: props.patient?.full_name ?? '',
    birth_place: props.patient?.birth_place ?? '',
    birth_date: props.patient?.birth_date ?? '',
    estimated_age:
        props.patient?.estimated_age === null ||
        props.patient?.estimated_age === undefined
            ? ''
            : String(props.patient.estimated_age),
    gender: props.patient?.gender ?? '',
    address: props.patient?.address ?? '',
    phone: props.patient?.phone ?? '',
    email: props.patient?.email ?? '',
    blood_type: props.patient?.blood_type ?? '',
    religion: props.patient?.religion ?? '',
    marital_status: props.patient?.marital_status ?? '',
    occupation: props.patient?.occupation ?? '',
    emergency_contact_name: props.patient?.emergency_contact_name ?? '',
    emergency_contact_phone: props.patient?.emergency_contact_phone ?? '',
    insurance_type: props.patient?.insurance_type ?? 'none',
    insurance_no: props.patient?.insurance_no ?? '',
    is_incomplete: props.patient?.is_incomplete ?? false,
});

const hasErrors = computed(() => Object.keys(form.errors).length > 0);

function changeInsurance(value: unknown): void {
    const type = String(value) as PatientInsuranceType;

    form.insurance_type = type;

    if (type === 'none') {
        form.insurance_no = '';
    }
}

function submit(): void {
    if (props.patient) {
        form.put(update.url(props.patient.id));
        return;
    }

    form.post(store.url());
}
</script>

<template>
    <Card>
        <CardContent>
            <div
                v-if="hasErrors"
                role="alert"
                class="mb-5 rounded-lg border border-destructive/40 bg-destructive/10 p-4 text-sm text-destructive"
            >
                <p class="font-medium">Periksa kembali data yang Anda isi.</p>
                <p>Perbaiki kolom yang ditandai, lalu simpan kembali.</p>
            </div>

            <form class="space-y-8" novalidate @submit.prevent="submit">
                <section class="space-y-4">
                    <div>
                        <h2 class="text-lg font-semibold">Data Diri</h2>
                        <p class="text-sm text-muted-foreground">
                            Isi sesuai kartu identitas. Kolom bertanda
                            <span aria-hidden="true">*</span> wajib untuk data
                            pasien lengkap.
                        </p>
                    </div>

                    <div
                        v-if="isEditing"
                        class="grid gap-2 rounded-lg border bg-muted/40 p-4 sm:grid-cols-2"
                    >
                        <div>
                            <p class="text-sm text-muted-foreground">
                                Nomor Rekam Medis
                            </p>
                            <p
                                class="font-mono text-lg font-semibold tabular-nums"
                            >
                                {{ patient?.medical_record_no }}
                            </p>
                        </div>
                        <div class="sm:text-right">
                            <p class="text-sm text-muted-foreground">
                                Status Data
                            </p>
                            <p class="font-medium">
                                {{
                                    form.is_incomplete
                                        ? 'Belum lengkap (IGD)'
                                        : 'Lengkap'
                                }}
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="full_name"
                                >Nama Lengkap
                                <span aria-hidden="true">*</span></Label
                            >
                            <Input
                                id="full_name"
                                v-model="form.full_name"
                                name="full_name"
                                maxlength="120"
                                autocomplete="name"
                                :disabled="identityLocked"
                                :aria-invalid="Boolean(form.errors.full_name)"
                            />
                            <InputError :message="form.errors.full_name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="nik"
                                >NIK <span aria-hidden="true">*</span></Label
                            >
                            <Input
                                id="nik"
                                v-model="form.nik"
                                name="nik"
                                inputmode="numeric"
                                maxlength="16"
                                autocomplete="off"
                                placeholder="16 angka"
                                :disabled="identityLocked"
                                :aria-invalid="Boolean(form.errors.nik)"
                            />
                            <InputError :message="form.errors.nik" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="birth_place">Tempat Lahir</Label>
                            <Input
                                id="birth_place"
                                v-model="form.birth_place"
                                name="birth_place"
                                maxlength="100"
                                :disabled="identityLocked"
                                :aria-invalid="Boolean(form.errors.birth_place)"
                            />
                            <InputError :message="form.errors.birth_place" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="birth_date">Tanggal Lahir</Label>
                            <Input
                                id="birth_date"
                                v-model="form.birth_date"
                                name="birth_date"
                                type="date"
                                :max="today"
                                :disabled="identityLocked"
                                :aria-invalid="Boolean(form.errors.birth_date)"
                            />
                            <InputError :message="form.errors.birth_date" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="gender"
                                >Jenis Kelamin
                                <span aria-hidden="true">*</span></Label
                            >
                            <Select
                                :model-value="form.gender"
                                @update:model-value="
                                    (value) =>
                                        (form.gender = String(
                                            value,
                                        ) as PatientGender)
                                "
                            >
                                <SelectTrigger
                                    id="gender"
                                    class="h-11 w-full"
                                    :aria-invalid="Boolean(form.errors.gender)"
                                >
                                    <SelectValue
                                        placeholder="Pilih jenis kelamin"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in genderOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.gender" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="blood_type">Golongan Darah</Label>
                            <Select
                                :model-value="form.blood_type || 'none'"
                                @update:model-value="
                                    (value) =>
                                        (form.blood_type =
                                            String(value) === 'none'
                                                ? ''
                                                : String(value))
                                "
                            >
                                <SelectTrigger
                                    id="blood_type"
                                    class="h-11 w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">
                                        Tidak diketahui
                                    </SelectItem>
                                    <SelectItem
                                        v-for="type in bloodTypeOptions"
                                        :key="type"
                                        :value="type"
                                    >
                                        {{ type }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.blood_type" />
                        </div>
                    </div>

                    <div
                        v-if="identityLocked"
                        class="flex items-start gap-3 rounded-lg border border-info/40 bg-info/10 p-4 text-sm"
                        role="note"
                    >
                        <Info
                            class="mt-0.5 size-5 shrink-0 text-info"
                            aria-hidden="true"
                        />
                        <p>
                            NIK, nama lengkap, dan tanggal lahir hanya dapat
                            diubah oleh admin.
                        </p>
                    </div>

                    <div
                        v-if="!isEditing || patient?.is_incomplete"
                        class="flex items-start gap-3 rounded-lg border p-4"
                    >
                        <Checkbox
                            id="is_incomplete"
                            :model-value="form.is_incomplete"
                            @update:model-value="
                                (value) => (form.is_incomplete = value === true)
                            "
                        />
                        <div class="space-y-1">
                            <Label for="is_incomplete"
                                >Data belum lengkap (IGD)</Label
                            >
                            <p class="text-sm text-muted-foreground">
                                Pilih bila pasien darurat didaftarkan dengan
                                data minimal. Lengkapi data ini nanti setelah
                                pasien ditangani.
                            </p>
                            <InputError :message="form.errors.is_incomplete" />
                        </div>
                    </div>

                    <div
                        v-if="form.is_incomplete"
                        class="grid gap-4 sm:grid-cols-2"
                    >
                        <div class="grid gap-2">
                            <Label for="estimated_age"
                                >Perkiraan Usia (tahun)</Label
                            >
                            <Input
                                id="estimated_age"
                                v-model="form.estimated_age"
                                name="estimated_age"
                                inputmode="numeric"
                                maxlength="3"
                                :aria-invalid="
                                    Boolean(form.errors.estimated_age)
                                "
                            />
                            <p class="text-sm text-muted-foreground">
                                Wajib diisi bila tanggal lahir belum diketahui.
                            </p>
                            <InputError :message="form.errors.estimated_age" />
                        </div>
                    </div>
                </section>

                <section class="space-y-4 border-t pt-6">
                    <div>
                        <h2 class="text-lg font-semibold">Kontak</h2>
                        <p class="text-sm text-muted-foreground">
                            Alamat dan nomor yang dapat dihubungi.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="address">Alamat</Label>
                            <textarea
                                id="address"
                                v-model="form.address"
                                name="address"
                                rows="3"
                                maxlength="500"
                                autocomplete="street-address"
                                class="min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm"
                                :aria-invalid="Boolean(form.errors.address)"
                            ></textarea>
                            <InputError :message="form.errors.address" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="phone">Nomor Telepon</Label>
                            <Input
                                id="phone"
                                v-model="form.phone"
                                name="phone"
                                type="tel"
                                maxlength="20"
                                autocomplete="tel"
                                :aria-invalid="Boolean(form.errors.phone)"
                            />
                            <InputError :message="form.errors.phone" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="email">Email (opsional)</Label>
                            <Input
                                id="email"
                                v-model="form.email"
                                name="email"
                                type="email"
                                maxlength="150"
                                autocomplete="email"
                                :aria-invalid="Boolean(form.errors.email)"
                            />
                            <InputError :message="form.errors.email" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="religion">Agama (opsional)</Label>
                            <Input
                                id="religion"
                                v-model="form.religion"
                                name="religion"
                                maxlength="50"
                                :aria-invalid="Boolean(form.errors.religion)"
                            />
                            <InputError :message="form.errors.religion" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="marital_status"
                                >Status Pernikahan (opsional)</Label
                            >
                            <Input
                                id="marital_status"
                                v-model="form.marital_status"
                                name="marital_status"
                                maxlength="30"
                                :aria-invalid="
                                    Boolean(form.errors.marital_status)
                                "
                            />
                            <InputError :message="form.errors.marital_status" />
                        </div>

                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="occupation">Pekerjaan (opsional)</Label>
                            <Input
                                id="occupation"
                                v-model="form.occupation"
                                name="occupation"
                                maxlength="100"
                                :aria-invalid="Boolean(form.errors.occupation)"
                            />
                            <InputError :message="form.errors.occupation" />
                        </div>
                    </div>
                </section>

                <section class="space-y-4 border-t pt-6">
                    <div>
                        <h2 class="text-lg font-semibold">Kontak Darurat</h2>
                        <p class="text-sm text-muted-foreground">
                            Orang yang dapat dihubungi bila diperlukan.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="emergency_contact_name"
                                >Nama Kontak Darurat (opsional)</Label
                            >
                            <Input
                                id="emergency_contact_name"
                                v-model="form.emergency_contact_name"
                                name="emergency_contact_name"
                                maxlength="100"
                                :aria-invalid="
                                    Boolean(form.errors.emergency_contact_name)
                                "
                            />
                            <InputError
                                :message="form.errors.emergency_contact_name"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label for="emergency_contact_phone"
                                >Nomor Kontak Darurat (opsional)</Label
                            >
                            <Input
                                id="emergency_contact_phone"
                                v-model="form.emergency_contact_phone"
                                name="emergency_contact_phone"
                                type="tel"
                                maxlength="20"
                                :aria-invalid="
                                    Boolean(form.errors.emergency_contact_phone)
                                "
                            />
                            <InputError
                                :message="form.errors.emergency_contact_phone"
                            />
                        </div>
                    </div>
                </section>

                <section class="space-y-4 border-t pt-6">
                    <div>
                        <h2 class="text-lg font-semibold">Pembayaran</h2>
                        <p class="text-sm text-muted-foreground">
                            Pilih jenis pembayaran yang digunakan pasien.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="insurance_type"
                                >Jenis Pembayaran
                                <span aria-hidden="true">*</span></Label
                            >
                            <Select
                                :model-value="form.insurance_type"
                                @update:model-value="changeInsurance"
                            >
                                <SelectTrigger
                                    id="insurance_type"
                                    class="h-11 w-full"
                                    :aria-invalid="
                                        Boolean(form.errors.insurance_type)
                                    "
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in insuranceOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.insurance_type" />
                        </div>

                        <div
                            v-if="form.insurance_type !== 'none'"
                            class="grid gap-2"
                        >
                            <Label for="insurance_no"
                                >Nomor Kartu
                                <span aria-hidden="true">*</span></Label
                            >
                            <Input
                                id="insurance_no"
                                v-model="form.insurance_no"
                                name="insurance_no"
                                inputmode="numeric"
                                maxlength="30"
                                :aria-invalid="
                                    Boolean(form.errors.insurance_no)
                                "
                            />
                            <InputError :message="form.errors.insurance_no" />
                        </div>
                    </div>
                </section>

                <div
                    class="flex flex-col-reverse gap-2 border-t pt-6 sm:flex-row sm:justify-end"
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
                        :disabled="form.processing"
                    >
                        <Spinner v-if="form.processing" class="size-4" />
                        <Save v-else class="size-4" aria-hidden="true" />
                        {{ form.processing ? 'Menyimpan…' : 'Simpan' }}
                    </Button>
                </div>
            </form>
        </CardContent>
    </Card>
</template>
