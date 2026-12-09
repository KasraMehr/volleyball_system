<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { CheckCircle2, ArrowLeft } from '@lucide/vue';
import RegistrationLayout from '../../Layouts/RegistrationLayout.vue';
defineProps<{ athleteName: string; clubName: string; amount: number }>();
const form = useForm({});
const submit = () => form.post('/register/athlete/complete');
</script>

<template>
    <RegistrationLayout :step="3" title="هزینه ثبت‌نام" subtitle="مدارکت ذخیره شد. حالا ثبت‌نامت را تأیید و تکمیل کن.">
        <div class="overflow-hidden rounded-xl border border-[#dfe3e6]">
            <div class="bg-[#092740] p-5 text-white"><p class="text-xs text-[#b7c5d0]">عضویت در سامانه</p><h2 class="mt-2 text-lg font-bold">{{ athleteName }}</h2><p class="mt-1 text-xs text-[#b7c5d0]">{{ clubName }}</p></div>
            <div class="space-y-5 p-5">
                <div class="flex items-center justify-between text-sm"><span>هزینه ثبت‌نام در سامانه</span><strong>{{ amount.toLocaleString('fa-IR') }} تومان</strong></div>
                <div class="flex items-center justify-between border-t border-dashed border-[#dfe3e6] pt-5"><span class="text-sm font-bold">مبلغ قابل پرداخت</span><strong class="text-2xl font-black text-[#236b54]">{{ amount.toLocaleString('fa-IR') }} <span class="text-xs">تومان</span></strong></div>
            </div>
        </div>
        <p class="my-5 flex items-start gap-2 rounded-lg bg-[#eef5f2] p-4 text-xs leading-7 text-[#466558]"><CheckCircle2 :size="18" class="mt-1 shrink-0" />ثبت‌نام در سامانه فعلاً رایگان است و نیازی به پرداخت نیست. این مبلغ مربوط به شهریه تمرین‌ها نیست.</p>
        <p class="mb-5 text-xs leading-7 text-[#74818a]">با تکمیل این مرحله، پرونده برای بررسی مدیر باشگاه ارسال می‌شود. پس از تأیید مدیر می‌توانی وارد سامانه شوی.</p>
        <form @submit.prevent="submit"><button type="submit" class="primary-sport-button w-full py-3 disabled:opacity-50" :disabled="form.processing"><span>{{ form.processing ? 'در حال تکمیل ثبت‌نام...' : 'تأیید و تکمیل ثبت‌نام رایگان' }}</span><ArrowLeft :size="17" /></button></form>
        <Link href="/register/athlete/documents" class="mt-4 inline-block text-xs font-bold text-[#657784]">بازگشت و بررسی مدارک</Link>
    </RegistrationLayout>
</template>
