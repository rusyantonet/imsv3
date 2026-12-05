<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { ref } from 'vue';

interface UserData {
    id: string;
    name: string;
    username: string;
    role: string;
    active: boolean;
    project_ids: string[];
}

const props = defineProps<{
    user: UserData | null;
    roles: { value: string; label: string }[];
    projects: { id: string; name: string; active: boolean }[];
    isSelf: boolean;
}>();

const isEdit = props.user !== null;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pengguna', href: '/users' },
    { title: isEdit ? 'Ubah pengguna' : 'Tambah pengguna', href: isEdit ? `/users/${props.user!.id}/edit` : '/users/create' },
];

const defaultRole = props.roles.find((r) => r.value === 'engineer')?.value ?? props.roles[0]?.value ?? '';

const form = useForm({
    name: props.user?.name ?? '',
    username: props.user?.username ?? '',
    password: '',
    role: props.user?.role ?? defaultRole,
    active: props.user?.active ?? true,
    project_ids: props.user?.project_ids ?? (props.projects.length === 1 ? [props.projects[0].id] : ([] as string[])),
});

const showPassword = ref(false);

const generatePassword = () => {
    const charset = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    const bytes = new Uint32Array(12);
    crypto.getRandomValues(bytes);
    form.password = Array.from(bytes, (n) => charset[n % charset.length]).join('');
    showPassword.value = true;
};

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-60';

const projectError = () => {
    const errors = form.errors as Record<string, string | undefined>;
    return errors.project_ids ?? Object.entries(errors).find(([k]) => k.startsWith('project_ids.'))?.[1];
};

const submit = () => {
    if (isEdit) {
        form.put(route('users.update', props.user!.id));
    } else {
        form.post(route('users.store'));
    }
};
</script>

<template>
    <Head :title="isEdit ? 'Ubah pengguna' : 'Tambah pengguna'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <h1 class="text-xl font-semibold">{{ isEdit ? 'Ubah pengguna' : 'Tambah pengguna' }}</h1>

            <form @submit.prevent="submit" class="grid w-full max-w-xl gap-5">
                <div class="grid gap-2">
                    <Label for="name">Nama</Label>
                    <Input id="name" v-model="form.name" required autofocus placeholder="Nama lengkap" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="username">Username</Label>
                    <Input id="username" v-model="form.username" required autocomplete="off" autocapitalize="none" placeholder="mis. budi.santoso" />
                    <InputError :message="form.errors.username" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">
                        {{ isEdit ? 'Password baru' : 'Password' }}
                        <span v-if="isEdit" class="font-normal text-muted-foreground">(kosongkan jika tidak diubah)</span>
                    </Label>
                    <Input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        :required="!isEdit"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                    />
                    <div class="flex flex-wrap gap-2">
                        <Button type="button" size="sm" variant="outline" @click="generatePassword">Buat acak</Button>
                        <Button type="button" size="sm" variant="outline" @click="showPassword = !showPassword">
                            {{ showPassword ? 'Sembunyikan' : 'Tampilkan' }}
                        </Button>
                    </div>
                    <InputError :message="form.errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="role">Peran</Label>
                    <select id="role" v-model="form.role" :class="selectClass" required :disabled="isSelf">
                        <option v-for="r in isSelf ? [{ value: form.role, label: form.role.charAt(0).toUpperCase() + form.role.slice(1) }] : roles" :key="r.value" :value="r.value">
                            {{ r.label }}
                        </option>
                    </select>
                    <p v-if="isSelf" class="text-xs text-muted-foreground">Peran akun Anda sendiri tidak bisa diubah.</p>
                    <InputError :message="form.errors.role" />
                </div>

                <div class="grid gap-2">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" v-model="form.active" :disabled="isSelf" class="size-4 rounded border-input" />
                        Aktif
                    </label>
                    <p v-if="isSelf" class="text-xs text-muted-foreground">Akun Anda sendiri tidak bisa dinonaktifkan.</p>
                    <InputError :message="form.errors.active" />
                </div>

                <div class="grid gap-2">
                    <Label>Akses project</Label>

                    <p v-if="form.role === 'admin'" class="rounded-md border px-3 py-3 text-sm text-muted-foreground">
                        Admin otomatis dapat mengakses semua project.
                    </p>

                    <template v-else>
                        <p v-if="projects.length === 0" class="rounded-md border px-3 py-3 text-sm text-muted-foreground">
                            Belum ada project yang bisa ditugaskan.
                        </p>
                        <div v-else class="grid gap-2 rounded-md border p-3">
                            <label v-for="p in projects" :key="p.id" class="flex items-start gap-2 text-sm">
                                <input type="checkbox" :value="p.id" v-model="form.project_ids" class="mt-0.5 size-4 shrink-0 rounded border-input" />
                                <span class="min-w-0 break-words">
                                    {{ p.name }}<span v-if="!p.active" class="ml-1 text-xs text-muted-foreground">(nonaktif)</span>
                                </span>
                            </label>
                        </div>
                    </template>
                    <InputError :message="projectError()" />
                </div>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <Button type="submit" class="w-full sm:w-auto" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Simpan
                    </Button>
                    <Button as-child variant="outline" class="w-full sm:w-auto">
                        <Link :href="route('users.index')">Batal</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
