<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CalendarCheck, ClipboardList, Clock3, QrCode } from '@lucide/vue';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { home, login, register } from '@/routes';
import { edit as profileEdit } from '@/routes/profile';

const page = usePage();
const name = page.props.name;
const isAuthenticated = computed(() => Boolean(page.props.auth.user));
const hasAppAccess = computed(() => page.props.navigation.length > 0);
const authenticatedHref = computed(() =>
    hasAppAccess.value ? page.props.auth.home : profileEdit(),
);

const features = [
    {
        icon: CalendarCheck,
        title: 'Pilih poli dan dokter',
        description:
            'Lihat jadwal praktik dan sisa kuota sebelum menentukan kunjungan.',
    },
    {
        icon: Clock3,
        title: 'Nomor antrean jelas',
        description:
            'Setiap pendaftaran mendapat nomor antrean dan perkiraan waktu dilayani.',
    },
    {
        icon: QrCode,
        title: 'Check-in lebih cepat',
        description:
            'Tunjukkan kode QR saat datang, tanpa perlu mengisi formulir ulang.',
    },
];
</script>

<template>
    <Head title="Beranda" />

    <div class="flex min-h-svh flex-col bg-background text-foreground">
        <header class="border-b border-border">
            <div
                class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6"
            >
                <Link :href="home()" class="flex items-center gap-2">
                    <span
                        class="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                    >
                        <AppLogoIcon class="size-5 fill-current" />
                    </span>
                    <span class="text-lg font-semibold">{{ name }}</span>
                </Link>

                <nav
                    class="flex items-center gap-2"
                    aria-label="Navigasi utama"
                >
                    <template v-if="isAuthenticated">
                        <Button as-child>
                            <Link :href="authenticatedHref">
                                <ClipboardList aria-hidden="true" />
                                {{
                                    hasAppAccess
                                        ? 'Buka dashboard'
                                        : 'Pengaturan akun'
                                }}
                            </Link>
                        </Button>
                    </template>
                    <template v-else>
                        <Button variant="ghost" as-child>
                            <Link :href="login()">Masuk</Link>
                        </Button>
                        <Button as-child>
                            <Link :href="register()">Buat akun</Link>
                        </Button>
                    </template>
                </nav>
            </div>
        </header>

        <main class="flex-1">
            <section
                class="mx-auto flex w-full max-w-3xl flex-col items-center px-4 py-16 text-center sm:px-6 sm:py-24"
            >
                <span
                    class="mb-4 inline-flex items-center gap-2 rounded-full bg-accent px-4 py-1.5 text-sm font-medium text-accent-foreground"
                >
                    <AppLogoIcon
                        class="size-4 fill-current"
                        aria-hidden="true"
                    />
                    Pendaftaran pasien rumah sakit
                </span>

                <h1
                    class="text-3xl leading-tight font-semibold sm:text-4xl md:text-5xl"
                >
                    Daftar berobat jadi lebih mudah.
                </h1>

                <p
                    class="mt-4 max-w-xl text-base leading-relaxed text-muted-foreground sm:text-lg"
                >
                    {{ name }} membantu Anda memilih poli, dokter, dan jadwal
                    kunjungan, lalu menyimpan nomor rekam medis serta nomor
                    antrean dalam satu tempat.
                </p>

                <div
                    class="mt-8 flex w-full flex-col gap-3 sm:w-auto sm:flex-row"
                >
                    <Button size="lg" class="w-full sm:w-auto" as-child>
                        <Link
                            :href="
                                isAuthenticated ? authenticatedHref : login()
                            "
                        >
                            {{
                                isAuthenticated
                                    ? hasAppAccess
                                        ? 'Buka dashboard'
                                        : 'Pengaturan akun'
                                    : 'Masuk ke akun'
                            }}
                        </Link>
                    </Button>
                    <Button
                        v-if="!isAuthenticated"
                        size="lg"
                        variant="outline"
                        class="w-full sm:w-auto"
                        as-child
                    >
                        <Link :href="register()">Buat akun pasien</Link>
                    </Button>
                </div>
            </section>

            <section
                class="mx-auto w-full max-w-6xl px-4 pb-16 sm:px-6 sm:pb-24"
                aria-label="Manfaat Carely"
            >
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <li
                        v-for="feature in features"
                        :key="feature.title"
                        class="rounded-xl border border-border bg-card p-6 text-card-foreground"
                    >
                        <span
                            class="mb-4 flex size-11 items-center justify-center rounded-lg bg-accent text-accent-foreground"
                        >
                            <component
                                :is="feature.icon"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </span>
                        <h2 class="text-lg font-semibold">
                            {{ feature.title }}
                        </h2>
                        <p class="mt-1 text-base text-muted-foreground">
                            {{ feature.description }}
                        </p>
                    </li>
                </ul>
            </section>
        </main>

        <footer class="border-t border-border">
            <div
                class="mx-auto flex w-full max-w-6xl flex-col gap-1 px-4 py-6 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <span>&copy; {{ new Date().getFullYear() }} {{ name }}</span>
                <span>Daftar berobat jadi lebih mudah.</span>
            </div>
        </footer>
    </div>
</template>
