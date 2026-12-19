<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Download, Filter } from '@lucide/vue';
import AppLayout from '../../Layouts/AppLayout.vue';

type Row = { id: number; name: string; city: string | null; status: string; athletes: number; teams: number; registrations: number; sessions: number; collected: number };
const props = defineProps<{ filters: { from: string; to: string }; summary: { clubs: number; registrations: number; sessions: number; collected: number }; clubs: Row[] }>();
const from = ref(props.filters.from);
const to = ref(props.filters.to);
const query = computed(() => new URLSearchParams({ from: from.value, to: to.value }).toString());
const format = (value: number) => new Intl.NumberFormat('fa-IR').format(value);
const apply = () => { window.location.href = `/system/reports?${query.value}`; };
</script>

<template>
    <AppLayout title="گزارش‌های سامانه" eyebrow="پنل مدیر کل">
        <div class="mx-auto max-w-6xl space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-bold">بازه گزارش</h2><p class="mt-1 text-xs text-slate-500">ثبت‌نام‌ها، جلسات و دریافتی‌ها در بازه انتخابی محاسبه می‌شوند. تعداد ورزشکاران و تیم‌ها وضعیت فعلی را نشان می‌دهد.</p><form class="mt-4 flex flex-wrap items-end gap-3" @submit.prevent="apply"><label class="text-sm">از تاریخ<input v-model="from" type="date" class="mt-1 block rounded-xl border border-slate-300 p-2" required></label><label class="text-sm">تا تاریخ<input v-model="to" type="date" class="mt-1 block rounded-xl border border-slate-300 p-2" required></label><button class="flex items-center gap-2 rounded-xl bg-[#0b1e3d] px-4 py-2.5 text-sm text-white"><Filter :size="16" /> اعمال فیلتر</button><a :href="`/system/reports/export?${query}`" class="flex items-center gap-2 rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700"><Download :size="16" /> دریافت CSV</a></form></section>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"><article v-for="item in ([['باشگاه‌ها', summary.clubs], ['ثبت‌نام‌ها', summary.registrations], ['جلسات', summary.sessions], ['دریافتی (تومان)', summary.collected]] as const)" :key="item[0]" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">{{ item[0] }}</p><strong class="mt-3 block text-2xl font-black text-[#0b1e3d]">{{ format(item[1]) }}</strong></article></div>
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div class="flex justify-between gap-3 p-5"><h2 class="font-bold">عملکرد باشگاه‌ها</h2><Link href="/system/clubs" class="text-sm font-bold text-sky-700">مدیریت باشگاه‌ها</Link></div><div class="overflow-x-auto"><table class="w-full min-w-[850px] text-right text-sm"><thead class="bg-slate-50 text-xs text-slate-500"><tr><th class="p-4">باشگاه</th><th class="p-4">وضعیت</th><th class="p-4">ورزشکار فعال</th><th class="p-4">تیم فعال</th><th class="p-4">ثبت‌نام</th><th class="p-4">جلسات</th><th class="p-4">دریافتی (تومان)</th></tr></thead><tbody><tr v-for="club in clubs" :key="club.id" class="border-t border-slate-100"><td class="p-4 font-bold">{{ club.name }}<span v-if="club.city" class="mt-1 block text-xs font-normal text-slate-500">{{ club.city }}</span></td><td class="p-4">{{ club.status === 'active' ? 'فعال' : 'غیرفعال' }}</td><td class="p-4">{{ format(club.athletes) }}</td><td class="p-4">{{ format(club.teams) }}</td><td class="p-4">{{ format(club.registrations) }}</td><td class="p-4">{{ format(club.sessions) }}</td><td class="p-4">{{ format(club.collected) }}</td></tr><tr v-if="!clubs.length"><td colspan="7" class="p-10 text-center text-slate-500">هنوز باشگاهی ثبت نشده است.</td></tr></tbody></table></div></section>
        </div>
    </AppLayout>
</template>
