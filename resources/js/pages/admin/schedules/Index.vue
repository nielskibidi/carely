<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.vue';
import DataPagination from '@/components/admin/DataPagination.vue';
import EmptyState from '@/components/admin/EmptyState.vue';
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
import { dayLabel, dayOptions, formatTimeRange } from '@/lib/masterData';
import type {
    ClinicFilterOption,
    DoctorFilterOption,
    DoctorSchedule,
    DoctorScheduleFilters,
    Paginated,
} from '@/types';
import { create, destroy, edit, index } from '@/routes/admin/schedules';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Jadwal & Kuota', href: index() }],
    },
});

const props = defineProps<{
    schedules: Paginated<DoctorSchedule>;
    doctors: DoctorFilterOption[];
    clinics: ClinicFilterOption[];
    filters: DoctorScheduleFilters;
}>();

const { filters, processing, search, applyFilters } =
    useListFilters<DoctorScheduleFilters>(index.url(), props.filters);

const deleteTarget = ref<DoctorSchedule | null>(null);
const deleting = ref(false);

const deleteDialogOpen = computed({
    get: () => deleteTarget.value !== null,
    set: (value: boolean) => {
        if (!value) {
            deleteTarget.value = null;
        }
    },
});

function changeDoctor(value: unknown): void {
    const selected = String(value);
    filters.doctor = selected === 'all' ? null : Number(selected);
    applyFilters();
}

function changeClinic(value: unknown): void {
    const selected = String(value);
    filters.clinic = selected === 'all' ? null : Number(selected);
    applyFilters();
}

function changeDay(value: unknown): void {
    const selected = String(value);
    filters.day = selected === 'all' ? null : Number(selected);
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

function deleteDescription(schedule: DoctorSchedule): string {
    return `Jadwal ${schedule.doctor?.name ?? 'dokter'} hari ${dayLabel(
        schedule.day_of_week,
    )} pukul ${formatTimeRange(
        schedule.start_time,
        schedule.end_time,
    )} akan dihapus permanen.`;
}
</script>

<template>
    <Head title="Jadwal & Kuota" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Jadwal & Kuota
                </h1>
                <p class="text-sm text-muted-foreground">
                    Atur hari, jam praktik, kuota, dan durasi slot pasien.
                </p>
            </div>
            <Button as-child class="min-h-11 sm:w-auto">
                <Link :href="create()">
                    <Plus class="size-4" aria-hidden="true" />
                    Tambah Jadwal
                </Link>
            </Button>
        </div>

        <Card>
            <CardContent class="space-y-4">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <div class="relative sm:col-span-2">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <Input
                            :model-value="filters.search"
                            type="search"
                            class="h-11 pl-9"
                            placeholder="Cari kode atau nama dokter"
                            aria-label="Cari jadwal dokter"
                            @update:model-value="
                                (value) => search(String(value))
                            "
                        />
                    </div>

                    <Select
                        :model-value="
                            filters.doctor === null
                                ? 'all'
                                : String(filters.doctor)
                        "
                        @update:model-value="changeDoctor"
                    >
                        <SelectTrigger
                            class="h-11 w-full"
                            aria-label="Filter dokter"
                        >
                            <SelectValue placeholder="Semua dokter" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua dokter</SelectItem>
                            <SelectItem
                                v-for="doctor in doctors"
                                :key="doctor.id"
                                :value="String(doctor.id)"
                            >
                                {{ doctor.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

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
                        :model-value="
                            filters.day === null ? 'all' : String(filters.day)
                        "
                        @update:model-value="changeDay"
                    >
                        <SelectTrigger
                            class="h-11 w-full"
                            aria-label="Filter hari"
                        >
                            <SelectValue placeholder="Semua hari" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua hari</SelectItem>
                            <SelectItem
                                v-for="day in dayOptions"
                                :key="day.value"
                                :value="String(day.value)"
                            >
                                {{ day.label }}
                            </SelectItem>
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
                        v-if="schedules.data.length === 0"
                        class="rounded-xl border"
                    >
                        <EmptyState
                            title="Belum ada jadwal"
                            description="Tambahkan jadwal praktik agar pasien dapat memilih waktu kunjungan."
                        >
                            <Button as-child variant="outline">
                                <Link :href="create()">Tambah Jadwal</Link>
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
                                        Dokter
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
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 hover:text-foreground"
                                            @click="sortBy('day_of_week')"
                                        >
                                            Hari
                                            <ArrowUpDown
                                                class="size-3"
                                                :class="
                                                    filters.sort ===
                                                    'day_of_week'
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
                                            @click="sortBy('start_time')"
                                        >
                                            Jam
                                            <ArrowUpDown
                                                class="size-3"
                                                :class="
                                                    filters.sort ===
                                                    'start_time'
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
                                            @click="sortBy('quota')"
                                        >
                                            Kuota
                                            <ArrowUpDown
                                                class="size-3"
                                                :class="
                                                    filters.sort === 'quota'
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
                                        Slot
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
                                    v-for="schedule in schedules.data"
                                    :key="schedule.id"
                                    class="border-t"
                                >
                                    <td class="px-4 py-3">
                                        <p class="font-medium">
                                            {{
                                                schedule.doctor?.name ??
                                                'Dokter tidak tersedia'
                                            }}
                                        </p>
                                        <p
                                            class="font-mono text-xs text-muted-foreground tabular-nums"
                                        >
                                            {{ schedule.doctor?.code ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3">
                                        {{
                                            schedule.clinic?.name ??
                                            'Poli tidak tersedia'
                                        }}
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ dayLabel(schedule.day_of_week) }}
                                    </td>
                                    <td class="px-4 py-3 tabular-nums">
                                        {{
                                            formatTimeRange(
                                                schedule.start_time,
                                                schedule.end_time,
                                            )
                                        }}
                                    </td>
                                    <td class="px-4 py-3 tabular-nums">
                                        {{ schedule.quota }} pasien
                                    </td>
                                    <td class="px-4 py-3 tabular-nums">
                                        {{ schedule.slot_minutes }} menit
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-1">
                                            <Button
                                                as-child
                                                variant="ghost"
                                                size="sm"
                                            >
                                                <Link :href="edit(schedule.id)">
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
                                                @click="deleteTarget = schedule"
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
                        v-if="schedules.data.length > 0"
                        class="space-y-3 md:hidden"
                    >
                        <article
                            v-for="schedule in schedules.data"
                            :key="schedule.id"
                            class="rounded-xl border bg-card p-4"
                        >
                            <div class="min-w-0">
                                <p class="font-medium">
                                    {{
                                        schedule.doctor?.name ??
                                        'Dokter tidak tersedia'
                                    }}
                                </p>
                                <p
                                    class="font-mono text-xs text-muted-foreground tabular-nums"
                                >
                                    {{ schedule.doctor?.code ?? '-' }}
                                </p>
                                <p class="mt-1 text-sm text-muted-foreground">
                                    {{
                                        schedule.clinic?.name ??
                                        'Poli tidak tersedia'
                                    }}
                                </p>
                            </div>

                            <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
                                <div>
                                    <dt class="text-muted-foreground">Hari</dt>
                                    <dd>
                                        {{ dayLabel(schedule.day_of_week) }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">Jam</dt>
                                    <dd class="tabular-nums">
                                        {{
                                            formatTimeRange(
                                                schedule.start_time,
                                                schedule.end_time,
                                            )
                                        }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">Kuota</dt>
                                    <dd class="tabular-nums">
                                        {{ schedule.quota }} pasien
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">Slot</dt>
                                    <dd class="tabular-nums">
                                        {{ schedule.slot_minutes }} menit
                                    </dd>
                                </div>
                            </dl>

                            <div class="mt-4 flex flex-wrap gap-2">
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="edit(schedule.id)">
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
                                    @click="deleteTarget = schedule"
                                >
                                    <Trash2 class="size-4" aria-hidden="true" />
                                    Hapus
                                </Button>
                            </div>
                        </article>
                    </div>
                </div>

                <DataPagination
                    :paginator="schedules"
                    :per-page="filters.per_page"
                    @update:per-page="changePerPage"
                />
            </CardContent>
        </Card>
    </div>

    <ConfirmDeleteDialog
        v-model:open="deleteDialogOpen"
        title="Hapus jadwal?"
        :description="deleteTarget ? deleteDescription(deleteTarget) : ''"
        :processing="deleting"
        @confirm="confirmDelete"
    />
</template>
