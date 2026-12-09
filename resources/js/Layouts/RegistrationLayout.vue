<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowRight, Check, Volleyball } from '@lucide/vue';
defineProps<{ step: number; title: string; subtitle: string }>();
const steps = ['مشخصات', 'مدارک', 'هزینه ثبت‌نام'];
</script>

<template>
    <Head :title="title" />
    <main class="min-h-screen bg-[#f4f3ef] px-4 py-8 text-[#102236] sm:py-12" dir="rtl">
        <div class="mx-auto max-w-[650px]">
            <a href="/" class="mb-7 inline-flex items-center gap-2 text-sm font-bold text-[#657784]"><ArrowRight :size="17" /> بازگشت به خانه</a>
            <section class="bg-white p-5 shadow-[0_16px_50px_rgba(16,34,54,.08)] sm:p-10">
                <ol class="mb-8 grid grid-cols-3 gap-2" aria-label="مراحل ثبت‌نام">
                    <li v-for="(label, index) in steps" :key="label" :aria-current="step === index + 1 ? 'step' : undefined" class="border-b-2 pb-3 text-center text-[11px] font-bold" :class="index + 1 <= step ? 'border-[#e87532] text-[#102236]' : 'border-[#e2e5e6] text-[#849098]'">
                        <span class="mx-auto mb-2 flex size-8 items-center justify-center rounded-full" :class="index + 1 <= step ? 'bg-[#fff0e4] text-[#b34e17]' : 'bg-[#f4f3ef]'">
                            <Check v-if="index + 1 < step" :size="16" /><span v-else>{{ (index + 1).toLocaleString('fa-IR') }}</span>
                        </span>{{ label }}
                    </li>
                </ol>
                <div class="mb-7 flex items-start gap-3"><span class="brand-mark shrink-0"><Volleyball :size="24" /></span><div><h1 class="text-xl font-black">{{ title }}</h1><p class="mt-2 text-xs leading-6 text-[#74818a]">{{ subtitle }}</p></div></div>
                <slot />
                <a href="/login?role=athlete" class="mt-6 inline-block text-xs font-bold leading-6 text-[#d8652b]">ورود یا ادامه ثبت‌نام با شماره همراه و رمز عبور</a>
            </section>
        </div>
    </main>
</template>
