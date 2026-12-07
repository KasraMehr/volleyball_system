<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowRight, Banknote, CalendarCheck, Download, Printer, Ruler, UserRound, Volleyball } from '@lucide/vue';

type Section = { key:string; title:string; headers:string[]; rows:Array<Array<string|number>> };
type Summary = {
    attendance:null|{sessions:number;present:number;late:number;absent:number;excused:number;rate:number};
    finance:null|{charged:number;paid:number;outstanding:number};
    performance:null|{count:number;latest_date:string|null;vertical_jump:number|null;jump_change:number|null};
};
const props = defineProps<{
    title:string;
    athlete:{id:number;name:string;membership_number:string};
    profile:Record<string,string|number>;
    range:{from:string;to:string};
    summary:Summary;
    sections:Section[];
    club:string;
    generatedAt:string;
}>();
const money = (value:number) => new Intl.NumberFormat('fa-IR').format(value) + ' تومان';
const number = (value:number|null) => value === null ? '—' : new Intl.NumberFormat('fa-IR', {maximumFractionDigits:1}).format(value);
const exportUrl = `/reports/athlete/${props.athlete.id}/export?${new URLSearchParams(props.range).toString()}`;
</script>

<template>
    <Head :title="title" />
    <div class="min-h-screen bg-[#ececea] p-4 text-[#102236] md:p-8" dir="rtl">
        <div class="print-controls mx-auto mb-4 flex max-w-[1120px] flex-wrap items-center justify-between gap-2">
            <a href="/reports" class="secondary-button"><ArrowRight :size="15"/> بازگشت به گزارش‌ها</a>
            <div class="flex gap-2"><a :href="exportUrl" class="secondary-button"><Download :size="15"/> دریافت CSV</a><button class="primary-sport-button" @click="window.print()"><Printer :size="15"/> چاپ یا ذخیره PDF</button></div>
        </div>
        <main class="report-sheet mx-auto max-w-[1120px] bg-white p-7 md:p-10">
            <header class="flex items-start justify-between gap-5 border-b-2 border-[#102b42] pb-6">
                <div><p class="text-[10px] font-bold text-[#df6d2b]">گزارش اختصاصی بازیکن</p><h1 class="mt-2 text-xl font-black">{{ athlete.name }}</h1><p class="mt-2 text-[10px] text-[#75828b]">بازه گزارش: {{ range.from }} تا {{ range.to }}</p></div>
                <div class="flex items-center gap-3 text-left"><div><strong class="block text-xs">{{ club }}</strong><span class="mt-1 block text-[8px] text-[#849098]">سامانه والیبال من</span></div><div class="brand-mark"><Volleyball :size="22"/></div></div>
            </header>

            <section class="mt-6 grid gap-3 border border-[#dfe3e5] bg-[#f8f8f5] p-5 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="(value,label) in profile" :key="label" class="flex items-center gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white text-[#df6d2b]"><UserRound :size="15"/></span><div><small class="block text-[8px] text-[#859098]">{{ label }}</small><strong class="mt-1 block text-[10px]">{{ value }}</strong></div></div>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <article v-if="summary.attendance" class="report-stat"><CalendarCheck :size="20"/><span>نرخ حضور</span><strong>{{ number(summary.attendance.rate) }}٪</strong><small>{{ number(summary.attendance.sessions) }} جلسه · {{ number(summary.attendance.absent) }} غیبت</small></article>
                <article v-if="summary.finance" class="report-stat"><Banknote :size="20"/><span>مانده شهریه در بازه</span><strong class="!text-[16px]">{{ money(summary.finance.outstanding) }}</strong><small>پرداخت‌شده: {{ money(summary.finance.paid) }}</small></article>
                <article v-if="summary.performance" class="report-stat"><Ruler :size="20"/><span>آخرین پرش عمودی</span><strong>{{ number(summary.performance.vertical_jump) }} <small>cm</small></strong><small>{{ number(summary.performance.count) }} ارزیابی در بازه</small></article>
            </section>

            <section v-for="section in sections" :key="section.key" class="mt-7 break-inside-avoid">
                <div class="mb-3 flex items-center justify-between border-b border-[#dfe3e5] pb-3"><h2 class="text-sm font-black">{{ section.title }}</h2><span class="text-[8px] text-[#879198]">{{ section.rows.length }} ردیف</span></div>
                <div class="overflow-x-auto"><table class="print-report-table"><thead><tr><th v-for="header in section.headers" :key="header">{{ header }}</th></tr></thead><tbody><tr v-for="(row,index) in section.rows" :key="index"><td v-for="(cell,column) in row" :key="column">{{ section.key === 'finance' && column > 0 && column < 4 && typeof cell === 'number' ? money(cell) : cell }}</td></tr><tr v-if="!section.rows.length"><td :colspan="section.headers.length" class="!py-8 text-center">داده‌ای برای این بازیکن در بازه انتخاب‌شده ثبت نشده است.</td></tr></tbody></table></div>
            </section>

            <footer class="mt-8 flex justify-between border-t border-[#dfe3e5] pt-4 text-[8px] text-[#879198]"><span>کد عضویت: {{ athlete.membership_number }}</span><span>زمان تهیه: {{ generatedAt }}</span></footer>
        </main>
    </div>
</template>
