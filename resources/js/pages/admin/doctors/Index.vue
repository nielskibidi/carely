<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.vue';
import DataPagination from '@/components/admin/DataPagination.vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { useListFilters } from '@/composables/useListFilters';
import type { ClinicOption, Doctor, DoctorFilters, Paginated } from '@/types';
import { create, destroy, edit, index } from '@/routes/admin/doctors';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dokter', href: index() }],
    },
});

const props = defineProps<{
    doctors: Paginated<Doctor>;
    clinics: ClinicOption[];
    filters: DoctorFilters;
}>();

const { filters, processing, search, applyFilters } =
    useListFilters<DoctorFilters>(index.url(), props.filters);

const deleteTarget = ref<Doctor | null>(null);
const deleting = ref(false);

const deleteDialogOpen = computed({
    get: () => deleteTarget.value !== null,
    set: (value: boolean) => {
        if (!value) {
            deleteTarget.value = null;
        }
    },
});

function changeStatus(value: unknown): void {
    filters.status = String(value) as DoctorFilters['status'];
    applyFilters();
}

function changeClinic(value: unknown): void {
    const selected = String(value);
    filters.clinic = selected === 'all' ? null : Number(selected);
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

function confirmDelete(): void {
    const target = deleteTarget.value;

    if (target === null) {
        return;
    }

    router.delete(destroy.url(target.id), {
        preserveScroll: true,
        onStart: () => {
            deleting.value = true;
        },
        onFinish: () => {
            deleting.value = false;
        },
        onSuccess: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <Head title="Dokter" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Dokter</h1>
                <p class="text-sm text-muted-foreground">
                    Kelola data dokter dan poli tempat dokter berpraktik.
                </p>
            </div>
            <Button as-child class="min-h-11 sm:w-auto">
                <Link :href="create()">
                    <Plus class="size-4" aria-hidden="true" />
                    Tambah Dokter
                </Link>
            </Button>
        </div>

        <Card>
            <CardContent class="space-y-4">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="relative sm:col-span-2">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <Input
                            :model-value="filters.search"
                            type="search"
                            class="h-11 pl-9"
                            placeholder="Cari kode, nama, atau spesialisasi"
                            aria-label="Cari dokter"
                            @update:model-value="
                                (value) => search(String(value))
                            "
                        />
                    </div>

                    <Select
                        :model-value="
                            filters.clinic === null
                                ? 'all'
                                : String(filters.clinic)
                        "
                        @update:model-value="changeClinic"
                    >
                        <SelectTrigger
                            class="h-11 w-full"
                            aria-label="Filter poli"
                        >
                            <SelectValue placeholder="Semua poli" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua poli</SelectItem>
                            <SelectItem
                                v-for="clinic in clinics"
                                :key="clinic.id"
                                :value="String(clinic.id)"
                            >
                                {{ clinic.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <Select
                        :model-value="filters.status"
                        @update:model-value="changeStatus"
                    >
                        <SelectTrigger
                            class="h-11 w-full"
                            aria-label="Filter status dokter"
                        >
                            <SelectValue placeholder="Semua status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua status</SelectItem>
                            <SelectItem value="active">Aktif</SelectItem>
                            <SelectItem value="inactive">Nonaktif</SelectItem>
                        </SelectContent>
                    </Select>

                    <div
                        class="flex items-center gap-2 text-sm text-muted-foreground"
                    >
                        <Spinner v-if="processing" class="size-4" />
                        <span v-if="processing">Memuat…</span>
                    </div>
                </div>

                <div :class="processing ? 'opacity-60' : ''">
                    <div
                        v-if="doctors.data.length === 0"
                        class="rounded-xl border"
                    >
                        <EmptyState
                            title="Belum ada dokter"
                            description="Tambahkan dokter dan hubungkan dengan poli yang aktif."
                        >
                            <Button as-child variant="outline">
                                <Link :href="create()">Tambah Dokter</Link>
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
                                            @click="sortBy('code')"
                                        >
                                            Kode
                                            <ArrowUpDown
                                                class="size-3"
                                                :class="
                                                    filters.sort === 'code'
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
                                            @click="sortBy('name')"
                                        >
                                            Nama Dokter
                                            <ArrowUpDown
                                                class="size-3"
                                                :class="
                                                    filters.sort === 'name'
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
                                            @click="sortBy('specialty')"
                                        >
                                            Spesialisasi
                                            <ArrowUpDown
                                                class="size-3"
                                                :class="
                                                    filters.sort === 'specialty'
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
                                        Poli
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-4 py-3 font-medium"
                                    >
                                        Status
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
                                    v-for="doctor in doctors.data"
                                    :key="doctor.id"
                                    class="border-t"
                                >
                                    <td
                                        class="px-4 py-3 font-mono text-xs tabular-nums"
                                    >
                                        {{ doctor.code }}
                                    </td>
                                    <td class="px-4 py-3 font-medium">
                                        {{ doctor.name }}
                                    </td>
                                    <td class="px-4 py-3 text-muted-foreground">
                                        {{ doctor.specialty }}
                                    </td>
                                    <td class="px-4 py-3">
                                        {{
                                            doctor.clinic?.name ??
                                            'Poli tidak tersedia'
                                        }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <StatusBadge
                                            :active="doctor.is_active"
                                        />
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-1">
                                            <Button
                                                as-child
                                                variant="ghost"
                                                size="sm"
                                            >
                                                <Link :href="edit(doctor.id)">
                                                    <Pencil
                                                        class="size-4"
                                                        aria-hidden="true"
                                                    />
                                                    Ubah
                                                </Link>
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                class="text-destructive hover:text-destructive"
                                                @click="deleteTarget = doctor"
                                            >
                                                <Trash2
                                                    class="size-4"
                                                    aria-hidden="true"
                                                />
                                                Hapus
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-if="doctors.data.length > 0"
                        class="space-y-3 md:hidden"
                    >
                        <article
                            v-for="doctor in doctors.data"
                            :key="doctor.id"
                            class="rounded-xl border bg-card p-4"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p
                                        class="font-mono text-xs text-muted-foreground tabular-nums"
                                    >
                                        {{ doctor.code }}
                                    </p>
                                    <p class="truncate font-medium">
                                        {{ doctor.name }}
                                    </p>
                                    <p class="text-sm text-muted-foreground">
                                        {{ doctor.specialty }}
                                    </p>
                                </div>
                                <StatusBadge :active="doctor.is_active" />
                            </div>
                            <p class="mt-3 text-sm">
                                <span class="text-muted-foreground"
                                    >Poli:
                                </span>
                                {{
                                    doctor.clinic?.name ?? 'Poli tidak tersedia'
                                }}
                            </p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="edit(doctor.id)">
                                        <Pencil
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                        Ubah
                                    </Link>
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="text-destructive hover:text-destructive"
                                    @click="deleteTarget = doctor"
                                >
                                    <Trash2 class="size-4" aria-hidden="true" />
                                    Hapus
                                </Button>
                            </div>
                        </article>
                    </div>
                </div>

                <DataPagination
                    :paginator="doctors"
                    :per-page="filters.per_page"
                    @update:per-page="changePerPage"
                />
            </CardContent>
        </Card>
    </div>

    <ConfirmDeleteDialog
        v-model:open="deleteDialogOpen"
        title="Hapus dokter?"
        :description="
            deleteTarget
                ? `Dokter ${deleteTarget.name} akan dihapus. Jadwal praktik yang sudah ada tetap tersimpan.`
                : ''
        "
        :processing="deleting"
        @confirm="confirmDelete"
    />
</template>
