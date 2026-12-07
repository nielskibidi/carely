<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PatientForm from '@/components/staff/PatientForm.vue';
import { index } from '@/routes/staff/patients';
import type { PatientDetail } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pasien', href: index() }],
    },
});

defineProps<{
    patient: PatientDetail;
    canEditIdentity: boolean;
}>();
</script>

<template>
    <Head :title="`Ubah Data ${patient.full_name}`" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                Ubah Data Pasien
            </h1>
            <p class="text-sm text-muted-foreground">
                Nomor rekam medis {{ patient.medical_record_no }}. Periksa data
                sebelum menyimpan perubahan.
            </p>
        </div>

        <PatientForm :patient="patient" :can-edit-identity="canEditIdentity" />
    </div>
</template>
