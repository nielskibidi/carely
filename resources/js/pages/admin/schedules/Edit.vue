<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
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
import { dayOptions, timeInputValue } from '@/lib/masterData';
import type { DoctorOption } from '@/types';
import { index, update } from '@/routes/admin/schedules';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Jadwal & Kuota', href: index() },
            { title: 'Ubah Jadwal', href: index() },
        ],
    },
});

const props = defineProps<{
    schedule: {
        id: number;
        doctor_id: number;
        day_of_week: number;
        start_time: string;
        end_time: string;
        quota: number;
        slot_minutes: number;
    };
    doctors: DoctorOption[];
}>();

const form = useForm({
    doctor_id: props.schedule.doctor_id,
    day_of_week: props.schedule.day_of_week,
    start_time: timeInputValue(props.schedule.start_time),
    end_time: timeInputValue(props.schedule.end_time),
    quota: props.schedule.quota,
    slot_minutes: props.schedule.slot_minutes,
});

function submit(): void {
    form.put(update.url(props.schedule.id));
}
</script>

<template>
    <Head title="Ubah Jadwal" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Ubah Jadwal</h1>
            <p class="text-sm text-muted-foreground">
                Perbarui jadwal atau kuota. Perubahan kuota perlu ditinjau
                kembali saat modul pendaftaran tersedia.
            </p>
        </div>

        <Card>
            <CardContent>
                <form class="space-y-5" @submit.prevent="submit">
                    <div class="grid gap-2">
                        <Label for="doctor_id"
                            >Dokter <span aria-hidden="true">*</span></Label
                        >
                        <Select
                            :model-value="String(form.doctor_id)"
                            @update:model-value="
                                (value) => (form.doctor_id = Number(value))
                            "
                        >
                            <SelectTrigger
                                id="doctor_id"
                                class="h-11 w-full"
                                :aria-invalid="Boolean(form.errors.doctor_id)"
                            >
                                <SelectValue placeholder="Pilih dokter" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="doctor in props.doctors"
                                    :key="doctor.id"
                                    :value="String(doctor.id)"
                                >
                                    {{ doctor.name }}
                                    <span v-if="doctor.clinic"
                                        >— {{ doctor.clinic }}</span
                                    >
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.doctor_id" />
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="day_of_week"
                                >Hari Praktik
                                <span aria-hidden="true">*</span></Label
                            >
                            <Select
                                :model-value="String(form.day_of_week)"
                                @update:model-value="
                                    (value) =>
                                        (form.day_of_week = Number(value))
                                "
                            >
                                <SelectTrigger
                                    id="day_of_week"
                                    class="h-11 w-full"
                                    :aria-invalid="
                                        Boolean(form.errors.day_of_week)
                                    "
                                >
                                    <SelectValue placeholder="Pilih hari" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="day in dayOptions"
                                        :key="day.value"
                                        :value="String(day.value)"
                                    >
                                        {{ day.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.day_of_week" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="quota"
                                >Kuota <span aria-hidden="true">*</span></Label
                            >
                            <Input
                                id="quota"
                                :model-value="form.quota"
                                type="number"
                                min="1"
                                step="1"
                                inputmode="numeric"
                                required
                                :aria-invalid="Boolean(form.errors.quota)"
                                @update:model-value="
                                    (value) => (form.quota = Number(value))
                                "
                            />
                            <InputError :message="form.errors.quota" />
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-3">
                        <div class="grid gap-2">
                            <Label for="start_time"
                                >Jam Mulai
                                <span aria-hidden="true">*</span></Label
                            >
                            <Input
                                id="start_time"
                                v-model="form.start_time"
                                type="time"
                                required
                                :aria-invalid="Boolean(form.errors.start_time)"
                            />
                            <InputError :message="form.errors.start_time" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="end_time"
                                >Jam Selesai
                                <span aria-hidden="true">*</span></Label
                            >
                            <Input
                                id="end_time"
                                v-model="form.end_time"
                                type="time"
                                required
                                :aria-invalid="Boolean(form.errors.end_time)"
                            />
                            <InputError :message="form.errors.end_time" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="slot_minutes"
                                >Durasi Slot (menit)
                                <span aria-hidden="true">*</span></Label
                            >
                            <Input
                                id="slot_minutes"
                                :model-value="form.slot_minutes"
                                type="number"
                                min="1"
                                max="1440"
                                step="1"
                                inputmode="numeric"
                                required
                                :aria-invalid="
                                    Boolean(form.errors.slot_minutes)
                                "
                                @update:model-value="
                                    (value) =>
                                        (form.slot_minutes = Number(value))
                                "
                            />
                            <InputError :message="form.errors.slot_minutes" />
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
                            :disabled="form.processing"
                        >
                            <Spinner v-if="form.processing" class="size-4" />
                            <Save v-else class="size-4" aria-hidden="true" />
                            {{
                                form.processing
                                    ? 'Menyimpan…'
                                    : 'Simpan Perubahan'
                            }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
