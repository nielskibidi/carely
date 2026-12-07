<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { AlertTriangle, ArrowUpDown, Pencil, Plus, Search } from '@lucide/vue';
import DataPagination from '@/components/admin/DataPagination.vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import { Badge } from '@/components/ui/badge';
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
import { useListFilters } from '@/composables/useListFilters';
import { formatDate } from '@/lib/patient';
import { create, edit, index } from '@/routes/staff/patients';
import type { Paginated, Patient, PatientFilters } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pasien', href: index() }],
    },
});

const props = defineProps<{
    patients: Paginated<Patient>;
    filters: PatientFilters;
}>();

const { filters, processing, search, applyFilters } =
    useListFilters<PatientFilters>(index.url(), props.filters);

function changeBirthDate(value: string | number): void {
    filters.birth_date = String(value) === '' ? null : String(value);
    applyFilters();
}

function changePerPage(value: number): void {
    filters.per_page = value;
    applyFilters();
}

function sortBy(column: string): void {
    const direction =
        filters.sort === column && filters.direction === 'asc' ? 'desc' : 'asc';

    filters.sort = column;
    filters.direction = direction;
    applyFilters();
}
</script>

<template>
    <Head title="Pasien" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Pasien</h1>
                <p class="text-sm text-muted-foreground">
                    Cari data pasien, lengkapi data IGD, atau daftarkan pasien
                    baru.
                </p>
            </div>
            <Button as-child class="min-h-11 sm:w-auto">
                <Link :href="create()">
                    <Plus class="size-4" aria-hidden="true" />
                    Tambah Pasien
                </Link>
            </Button>
        </div>

        <Card>
            <CardContent class="space-y-4">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="search">Cari pasien</Label>
                        <div class="relative">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <Input
                                id="search"
                                :model-value="filters.search"
                                type="search"
                                class="h-11 pl-9"
                                placeholder="Nama, NIK, atau nomor rekam medis"
                                @update:model-value="
                                    (value) => search(String(value))
                                "
                            />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="birth_date">Tanggal lahir</Label>
                        <div class="flex items-center gap-2">
                            <Input
                                id="birth_date"
                                :model-value="filters.birth_date ?? ''"
                                type="date"
                                class="h-11"
                                @update:model-value="changeBirthDate"
                            />
                            <Button
                                v-if="filters.birth_date"
                                type="button"
                                variant="ghost"
                                class="min-h-11"
                                @click="changeBirthDate('')"
                            >
                                Hapus
                            </Button>
                        </div>
                    </div>

                    <div
                        class="flex items-end gap-2 text-sm text-muted-foreground"
                    >
                        <Spinner v-if="processing" class="size-4" />
                        <span v-if="processing">Memuat…</span>
                    </div>
                </div>

                <div :class="processing ? 'opacity-60' : ''">
                    <div
                        v-if="patients.data.length === 0"
                        class="rounded-xl border"
                    >
                        <EmptyState
                            title="Belum ada data pasien"
                            description="Tambahkan pasien baru atau ubah kata pencarian dan filter tanggal lahir."
                        >
                            <Button as-child variant="outline">
                                <Link :href="create()">Tambah Pasien</Link>
                            </Button>
                        </EmptyState>
                    </div>

                    <div
                        v-else
                        class="hidden overflow-hidden rounded-xl border md:block"
                    >
                        <table class="w-full text-sm">
                            <thead
                                class="bg-muted/50 text-left text-muted-foreground"
                            >
                                <tr>
                                    <th
                                        scope="col"
                                        class="px-4 py-3 font-medium"
                                    >
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 hover:text-foreground"
                                            @click="sortBy('medical_record_no')"
                                        >
                                            No. RM
                                            <ArrowUpDown
                                                class="size-3"
                                                :class="
                                                    filters.sort ===
                                                    'medical_record_no'
                                                        ? 'text-primary'
                                                        : ''
                                                "
                                                aria-hidden="true"
                                            />
                                        </button>
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-4 py-3 font-medium"
                                    >
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 hover:text-foreground"
                                            @click="sortBy('full_name')"
                                        >
                                            Nama Pasien
                                            <ArrowUpDown
                                                class="size-3"
                                                :class="
                                                    filters.sort === 'full_name'
                                                        ? 'text-primary'
                                                        : ''
                                                "
                                                aria-hidden="true"
                                            />
                                        </button>
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-4 py-3 font-medium"
                                    >
                                        NIK
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-4 py-3 font-medium"
                                    >
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 hover:text-foreground"
                                            @click="sortBy('birth_date')"
                                        >
                                            Tanggal Lahir
                                            <ArrowUpDown
                                                class="size-3"
                                                :class="
                                                    filters.sort ===
                                                    'birth_date'
                                                        ? 'text-primary'
                                                        : ''
                                                "
                                                aria-hidden="true"
                                            />
                                        </button>
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-4 py-3 font-medium"
                                    >
                                        Telepon
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-4 py-3 text-right font-medium"
                                    >
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="patient in patients.data"
                                    :key="patient.id"
                                    class="border-t"
                                >
                                    <td
                                        class="px-4 py-3 font-mono text-xs tabular-nums"
                                    >
                                        {{ patient.medical_record_no }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium">
                                            {{ patient.full_name }}
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ patient.gender_label }}
                                        </p>
                                        <Badge
                                            v-if="patient.is_incomplete"
                                            variant="outline"
                                            class="mt-1 border-warning/40 bg-warning/10 text-warning"
                                        >
                                            <AlertTriangle aria-hidden="true" />
                                            Data belum lengkap
                                        </Badge>
                                    </td>
                                    <td
                                        class="px-4 py-3 font-mono text-xs tabular-nums"
                                    >
                                        {{ patient.nik ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 tabular-nums">
                                        {{ formatDate(patient.birth_date) }}
                                    </td>
                                    <td
                                        class="px-4 py-3 font-mono text-xs tabular-nums"
                                    >
                                        {{ patient.phone ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end">
                                            <Button
                                                as-child
                                                variant="ghost"
                                                size="sm"
                                            >
                                                <Link :href="edit(patient.id)">
                                                    <Pencil
                                                        class="size-4"
                                                        aria-hidden="true"
                                                    />
                                                    Ubah
                                                </Link>
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-if="patients.data.length > 0"
                        class="space-y-3 md:hidden"
                    >
                        <article
                            v-for="patient in patients.data"
                            :key="patient.id"
                            class="rounded-xl border bg-card p-4"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p
                                        class="font-mono text-xs text-muted-foreground tabular-nums"
                                    >
                                        {{ patient.medical_record_no }}
                                    </p>
                                    <p class="truncate font-medium">
                                        {{ patient.full_name }}
                                    </p>
                                    <p class="text-sm text-muted-foreground">
                                        {{ patient.gender_label }} ·
                                        {{ formatDate(patient.birth_date) }}
                                    </p>
                                </div>
                                <Badge
                                    v-if="patient.is_incomplete"
                                    variant="outline"
                                    class="shrink-0 border-warning/40 bg-warning/10 text-warning"
                                >
                                    <AlertTriangle aria-hidden="true" />
                                    Belum lengkap
                                </Badge>
                            </div>

                            <dl
                                class="mt-3 grid gap-1 text-sm text-muted-foreground"
                            >
                                <div class="flex justify-between gap-3">
                                    <dt>NIK</dt>
                                    <dd class="font-mono tabular-nums">
                                        {{ patient.nik ?? '-' }}
                                    </dd>
                                </div>
                                <div class="flex justify-between gap-3">
                                    <dt>Telepon</dt>
                                    <dd class="font-mono tabular-nums">
                                        {{ patient.phone ?? '-' }}
                                    </dd>
                                </div>
                            </dl>

                            <div class="mt-4">
                                <Button
                                    as-child
                                    variant="outline"
                                    size="sm"
                                    class="min-h-11"
                                >
                                    <Link :href="edit(patient.id)">
                                        <Pencil
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                        Ubah Data
                                    </Link>
                                </Button>
                            </div>
                        </article>
                    </div>
                </div>

                <DataPagination
                    :paginator="patients"
                    :per-page="filters.per_page"
                    @update:per-page="changePerPage"
                />
            </CardContent>
        </Card>
    </div>
</template>
