<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Building2, ChartNoAxesCombined, ClipboardCheck, UsersRound, Volleyball } from '@lucide/vue';
import AppLayout from '../../Layouts/AppLayout.vue';

type Stats = { clubs: number; active_clubs: number; athletes: number; teams: number; sessions_this_month: number };
type Club = { id: number; name: string; city: string | null; status: string; athletes_count: number; teams_count: number };
const props = defineProps<{ stats: Stats; recentClubs: Club[] }>();
const cards = [
    { label: 'باشگاه‌های فعال', key: 'active_clubs', icon: Building2, color: 'bg-sky-50 text-sky-700' },
    { label: 'ورزشکاران فعال', key: 'athletes', icon: UsersRound, color: 'bg-emerald-50 text-emerald-700' },
    { label: 'تیم‌های فعال', key: 'teams', icon: Volleyball, color: 'bg-orange-50 text-orange-700' },
    { label: 'جلسات این ماه', key: 'sessions_this_month', icon: ClipboardCheck, color: 'bg-violet-50 text-violet-700' },
] as const;
const number = (value: number) => new Intl.NumberFormat('fa-IR').format(value);
</script>

<template>
    <AppLayout title="نمای کلی سامانه" eyebrow="پنل مدیر کل">
        <div class="mx-auto max-w-6xl space-y-6">
            <section class="rounded-3xl bg-[#0b1e3d] p-6 text-white md:p-8">
                <p class="text-xs font-bold text-amber-300">مدیریت سراسری</p>
                <h2 class="mt-3 text-2xl font-black">وضعیت باشگاه‌ها در یک نگاه</h2>
                <p class="mt-2 text-sm text-sky-100/70">{{ number(stats.clubs) }} باشگاه ثبت شده‌اند. از این تعداد {{ number(stats.active_clubs) }} باشگاه فعال است.</p>
                <div class="mt-6 flex flex-wrap gap-3"><Link href="/system/clubs" class="rounded-xl bg-amber-400 px-5 py-3 text-sm font-bold text-[#0b1e3d]">مدیریت باشگاه‌ها</Link><Link href="/system/reports" class="rounded-xl border border-white/30 px-5 py-3 text-sm font-bold text-white">مشاهده گزارش‌ها</Link></div>
            </section>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"><article v-for="card in cards" :key="card.key" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex items-center justify-between"><span class="text-sm text-slate-500">{{ card.label }}</span><span class="rounded-xl p-2" :class="card.color"><component :is="card.icon" :size="20" /></span></div><strong class="mt-5 block text-3xl font-black text-[#0b1e3d]">{{ number(props.stats[card.key]) }}</strong></article></div>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex items-center justify-between"><h3 class="font-bold">باشگاه‌های تازه ثبت‌شده</h3><Link href="/system/clubs" class="text-sm font-bold text-sky-700">همه باشگاه‌ها</Link></div><p v-if="!recentClubs.length" class="py-10 text-center text-sm text-slate-500">هنوز باشگاهی ثبت نشده است.</p><div v-for="club in recentClubs" :key="club.id" class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4"><div><p class="font-bold">{{ club.name }}</p><p class="mt-1 text-xs text-slate-500">{{ club.city || 'شهر ثبت نشده' }} · {{ number(club.athletes_count) }} ورزشکار · {{ number(club.teams_count) }} تیم</p></div><span class="rounded-full px-3 py-1 text-xs" :class="club.status === 'active' ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600'">{{ club.status === 'active' ? 'فعال' : 'غیرفعال' }}</span></div></section>
            <Link href="/system/reports" class="flex items-center gap-2 text-sm font-bold text-sky-700"><ChartNoAxesCombined :size="18" /> گزارش عملکرد باشگاه‌ها</Link>
        </div>
    </AppLayout>
</template>
