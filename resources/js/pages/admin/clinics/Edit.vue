<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index, update } from '@/routes/admin/clinics';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Poli', href: index() },
            { title: 'Ubah Poli', href: index() },
        ],
    },
});

const props = defineProps<{
    clinic: {
        id: number;
        code: string;
        name: string;
        is_active: boolean;
    };
}>();

const form = useForm({
    code: props.clinic.code,
    name: props.clinic.name,
    is_active: props.clinic.is_active,
});

function submit(): void {
    form.put(update.url(props.clinic.id));
}
</script>

<template>
    <Head title="Ubah Poli" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Ubah Poli</h1>
            <p class="text-sm text-muted-foreground">
                Perbarui data poli. Nonaktifkan poli yang tidak lagi melayani
                pasien.
            </p>
        </div>

        <Card>
            <CardContent>
                <form class="space-y-5" @submit.prevent="submit">
                    <div class="grid gap-2">
                        <Label for="code"
                            >Kode Poli <span aria-hidden="true">*</span></Label
                        >
                        <Input
                            id="code"
                            v-model="form.code"
                            name="code"
                            required
                            maxlength="20"
                            autocomplete="off"
                            :aria-invalid="Boolean(form.errors.code)"
                        />
                        <InputError :message="form.errors.code" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="name"
                            >Nama Poli <span aria-hidden="true">*</span></Label
                        >
                        <Input
                            id="name"
                            v-model="form.name"
                            name="name"
                            required
                            maxlength="100"
                            :aria-invalid="Boolean(form.errors.name)"
                        />
                        <InputError :message="form.errors.name" />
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
                            <Label for="is_active">Poli aktif</Label>
                            <p class="text-sm text-muted-foreground">
                                Poli nonaktif tidak dapat dipilih untuk dokter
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
