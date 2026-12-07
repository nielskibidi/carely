<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PatientForm from '@/components/staff/PatientForm.vue';
import { create, index } from '@/routes/staff/patients';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Pasien', href: index() },
            { title: 'Tambah Pasien', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="Tambah Pasien" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Tambah Pasien</h1>
            <p class="text-sm text-muted-foreground">
                Nomor rekam medis dibuat otomatis setelah data disimpan. Untuk
                pasien darurat, centang "Data belum lengkap (IGD)".
            </p>
        </div>

        <PatientForm />
    </div>
</template>
