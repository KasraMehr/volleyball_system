<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { Building2, Plus, Save, X } from '@lucide/vue';
import AppLayout from '../../Layouts/AppLayout.vue';

type Club = { id: number; name: string; province: string | null; city: string | null; phone: string | null; email: string | null; address: string | null; status: 'active' | 'inactive'; athletes_count: number; teams_count: number; users_count: number; users: { id: number; name: string; phone: string }[] };
const props = defineProps<{ clubs: Club[] }>();
const page = usePage();
const success = computed(() => page.props.flash?.success as string | null);
const selectedId = ref<number | null>(null);
const selected = computed(() => props.clubs.find(club => club.id === selectedId.value));
const showCreateModal = ref(false);
const createNameInput = ref<HTMLInputElement | null>(null);
const fields = [['name','نام باشگاه'], ['province','استان'], ['city','شهر'], ['phone','شماره تماس'], ['email','ایمیل'], ['address','نشانی']] as const;
const form = useForm({ name: '', province: '', city: '', phone: '', email: '', address: '' });
const createForm = useForm({ name: '', province: '', city: '', phone: '', email: '', address: '' });
const adminForm = useForm({ name: '', phone: '', password: '', password_confirmation: '' });
const choose = (club?: Club) => {
    selectedId.value = club?.id ?? null;
    form.clearErrors();
    form.name = club?.name ?? '';
    form.province = club?.province ?? '';
    form.city = club?.city ?? '';
    form.phone = club?.phone ?? '';
    form.email = club?.email ?? '';
    form.address = club?.address ?? '';
};
watch(() => props.clubs, clubs => { if (selectedId.value && !clubs.some(club => club.id === selectedId.value)) choose(); });
const openCreate = async () => { createForm.reset(); createForm.clearErrors(); showCreateModal.value = true; await nextTick(); createNameInput.value?.focus(); };
const closeCreate = () => { if (!createForm.processing) showCreateModal.value = false; };
const submitCreate = () => createForm.post('/system/clubs', { preserveScroll: true, onSuccess: () => { showCreateModal.value = false; createForm.reset(); } });
const submit = () => { if (selectedId.value) form.put(`/system/clubs/${selectedId.value}`, { preserveScroll: true }); };
const toggle = (club: Club) => useForm({ status: club.status === 'active' ? 'inactive' : 'active' }).patch(`/system/clubs/${club.id}/status`, { preserveScroll: true });
const addAdmin = () => { if (selectedId.value) adminForm.post(`/system/clubs/${selectedId.value}/admins`, { preserveScroll: true, onSuccess: () => adminForm.reset() }); };
</script>

<template>
    <AppLayout title="مدیریت باشگاه‌ها" eyebrow="مدیریت کل سامانه">
        <div class="mx-auto max-w-6xl space-y-6">
            <p v-if="success" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ success }}</p>
            <div class="grid gap-6 lg:grid-cols-[1fr_390px]">
                <section class="rounded-2xl bg-white p-5 shadow-sm">
                    <div class="mb-5 flex items-center justify-between gap-3"><div><h2 class="text-lg font-bold">باشگاه‌ها</h2><p class="mt-1 text-sm text-slate-500">باشگاه غیرفعال برای ثبت‌نام تازه نمایش داده نمی‌شود.</p></div><button type="button" class="inline-flex items-center gap-2 rounded-xl bg-[#0b1e3d] px-4 py-2 text-sm text-white" @click="openCreate"><Plus :size="17" /> ثبت باشگاه جدید</button></div>
                    <div v-if="!clubs.length" class="rounded-xl border border-dashed p-8 text-center text-sm text-slate-500">هنوز باشگاهی ثبت نشده است.</div>
                    <div v-else class="space-y-3">
                        <article v-for="club in clubs" :key="club.id" class="rounded-xl border p-4" :class="selectedId === club.id ? 'border-sky-400 bg-sky-50/50' : 'border-slate-200'">
                            <div class="flex flex-wrap items-start justify-between gap-3"><div class="flex items-center gap-3"><Building2 class="text-sky-700" :size="23" /><div><h3 class="font-bold">{{ club.name }}</h3><p class="text-xs text-slate-500">{{ [club.province, club.city].filter(Boolean).join('، ') || 'موقعیت ثبت نشده' }}</p></div></div><span class="rounded-full px-2 py-1 text-xs" :class="club.status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'">{{ club.status === 'active' ? 'فعال' : 'غیرفعال' }}</span></div>
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500"><span>{{ club.athletes_count }} ورزشکار · {{ club.teams_count }} تیم · {{ club.users_count }} کاربر</span><div class="flex gap-2"><button class="rounded-lg border border-slate-300 px-3 py-1.5 text-slate-700" @click="choose(club)">ویرایش</button><button class="rounded-lg border border-slate-300 px-3 py-1.5 text-slate-700" @click="toggle(club)">{{ club.status === 'active' ? 'توقف ثبت‌نام' : 'فعال‌سازی' }}</button></div></div>
                        </article>
                    </div>
                    <section v-if="selected" class="mt-6 border-t pt-5"><h3 class="font-bold">مدیران {{ selected.name }}</h3><p v-if="!selected.users.length" class="mt-2 text-sm text-amber-700">هنوز مدیری برای این باشگاه ثبت نشده است.</p><div v-for="admin in selected.users" :key="admin.id" class="mt-2 rounded-lg bg-slate-50 p-3 text-sm">{{ admin.name }} · <span dir="ltr">{{ admin.phone }}</span></div><form class="mt-5 space-y-3" @submit.prevent="addAdmin"><h4 class="text-sm font-bold">افزودن مدیر باشگاه</h4><label class="block text-xs">نام<input v-model="adminForm.name" class="mt-1 w-full rounded-lg border p-2" required><small class="text-red-600">{{ adminForm.errors.name }}</small></label><label class="block text-xs">شماره همراه<input v-model="adminForm.phone" class="mt-1 w-full rounded-lg border p-2" type="tel" dir="ltr" required><small class="text-red-600">{{ adminForm.errors.phone }}</small></label><label class="block text-xs">رمز عبور (حداقل ۱۲ نویسه)<input v-model="adminForm.password" class="mt-1 w-full rounded-lg border p-2" type="password" minlength="12" required><small class="text-red-600">{{ adminForm.errors.password }}</small></label><label class="block text-xs">تکرار رمز<input v-model="adminForm.password_confirmation" class="mt-1 w-full rounded-lg border p-2" type="password" minlength="12" required></label><button class="w-full rounded-lg bg-sky-700 p-2 text-sm text-white" :disabled="adminForm.processing">ایجاد حساب مدیر</button></form></section>
                </section>
                <section class="h-fit rounded-2xl bg-white p-5 shadow-sm"><template v-if="selected"><h2 class="text-lg font-bold">ویرایش {{ selected.name }}</h2><p class="mt-1 text-xs leading-6 text-slate-500">مشخصات باشگاه انتخاب‌شده را تغییر دهید.</p>
                    <form class="mt-5 space-y-4" @submit.prevent="submit"><label v-for="field in fields" :key="field[0]" class="block text-sm font-medium">{{ field[1] }}<input v-model="form[field[0]]" class="mt-1 w-full rounded-xl border border-slate-300 p-3 outline-none focus:border-sky-600" :type="field[0] === 'email' ? 'email' : 'text'" :required="field[0] === 'name'"><small v-if="form.errors[field[0]]" class="text-red-600">{{ form.errors[field[0]] }}</small></label><button class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#0b1e3d] p-3 text-white disabled:opacity-50" :disabled="form.processing"><Save :size="17" />ذخیره تغییرات</button></form></template>
                    <div v-else class="py-10 text-center"><Building2 :size="32" class="mx-auto text-slate-400" /><h2 class="mt-3 font-bold">باشگاهی انتخاب نشده است</h2><p class="mt-2 text-sm text-slate-500">برای ویرایش، روی یک باشگاه بزنید؛ برای افزودن، دکمه ثبت باشگاه جدید را انتخاب کنید.</p></div>
                </section>
            </div>
        </div>
    </AppLayout>
    <Teleport to="body">
        <div v-if="showCreateModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/70 p-4" @click.self="closeCreate" @keydown.esc="closeCreate">
            <section role="dialog" aria-modal="true" aria-labelledby="create-club-title" class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-5 shadow-2xl md:p-7" dir="rtl">
                <div class="flex items-start justify-between gap-3"><div><h2 id="create-club-title" class="text-xl font-black text-[#0b1e3d]">ثبت باشگاه جدید</h2><p class="mt-1 text-sm text-slate-500">مشخصات باشگاه را وارد کنید. سپس می‌توانید مدیر باشگاه را ایجاد کنید.</p></div><button type="button" aria-label="بستن" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" @click="closeCreate"><X :size="20" /></button></div>
                <form class="mt-5 grid gap-4 sm:grid-cols-2" @submit.prevent="submitCreate"><label v-for="field in fields" :key="field[0]" class="block text-sm font-medium" :class="field[0] === 'address' ? 'sm:col-span-2' : ''">{{ field[1] }}<input :ref="field[0] === 'name' ? (element) => { createNameInput = element as HTMLInputElement | null; } : undefined" v-model="createForm[field[0]]" class="mt-1 w-full rounded-xl border border-slate-300 p-3 outline-none focus:border-sky-600" :type="field[0] === 'email' ? 'email' : 'text'" :required="field[0] === 'name'"><small v-if="createForm.errors[field[0]]" class="text-red-600">{{ createForm.errors[field[0]] }}</small></label><div class="flex justify-end gap-3 sm:col-span-2"><button type="button" class="rounded-xl border border-slate-300 px-5 py-3 text-sm" @click="closeCreate">انصراف</button><button type="submit" class="flex items-center gap-2 rounded-xl bg-[#0b1e3d] px-5 py-3 text-sm text-white disabled:opacity-50" :disabled="createForm.processing"><Plus :size="17" />{{ createForm.processing ? 'در حال ثبت...' : 'ثبت باشگاه' }}</button></div></form>
            </section>
        </div>
    </Teleport>
</template>
