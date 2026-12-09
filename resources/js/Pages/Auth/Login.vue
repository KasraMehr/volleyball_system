<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Eye, EyeOff, LockKeyhole, Phone, ShieldCheck, Volleyball } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps<{ selectedRole?: 'athlete' | 'coach' | 'club_admin' | 'guardian' | null; demoAccount?: { phone: string; password: string } | null }>();
const roleDetails = {
    athlete: { label: 'ورزشکار' },
    coach: { label: 'مربی' },
    club_admin: { label: 'مدیر باشگاه' },
    guardian: { label: 'اولیا' },
};
const role = computed(() => props.selectedRole ? roleDetails[props.selectedRole] : null);
const showPassword = ref(false);
const page = usePage();
const successMessage = computed(() => page.props.flash?.success as string | null);
const form = useForm({ phone: props.demoAccount?.phone ?? '', password: props.demoAccount?.password ?? '', remember: true });
const submit = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="ورود به سامانه" />
    <main class="grid min-h-screen bg-[#f4f3ef] lg:grid-cols-[1fr_480px]" dir="rtl">
        <section class="relative hidden overflow-hidden bg-[#092740] p-16 lg:flex lg:flex-col lg:justify-between">
            <div class="login-court" />
            <div class="relative z-10 flex items-center gap-3"><div class="brand-mark brand-mark-lg"><Volleyball :size="29" /></div><div><p class="text-xl font-black text-white">والیبال من</p><p class="text-[10px] text-[#a9bac6]">هیئت والیبال استان</p></div></div>
            <div class="relative z-10 max-w-2xl">
                <p class="section-kicker">سامانه عملیاتی باشگاه</p>
                <h1 class="mt-5 text-4xl font-black leading-[1.55] text-white">از ثبت حضور کنار زمین<br>تا تحلیل رشد ورزشکار.</h1>
                <p class="mt-5 max-w-lg text-sm leading-8 text-[#b7c5d0]">یک فضای یکپارچه برای مربی، مدیر، مسئول مالی و خانواده ورزشکار.</p>
                <div class="mt-10 grid max-w-xl grid-cols-3 border border-white/15"><div class="login-stat"><strong>اعضا</strong><span>پرونده ورزشکار و والد</span></div><div class="login-stat border-x border-white/15"><strong>تمرین</strong><span>برنامه و حضور و غیاب</span></div><div class="login-stat"><strong>شهریه</strong><span>صورتحساب و پرداخت</span></div></div>
            </div>
            <div class="relative z-10 flex items-center gap-2 text-[10px] text-[#91a5b4]"><ShieldCheck :size="14" class="text-[#e98343]" /> نسخه نمایشی باشگاه</div>
        </section>

        <section class="flex items-center justify-center p-5 sm:p-10">
            <div class="w-full max-w-[370px]">
                <div class="mb-10 flex items-center gap-3 lg:hidden"><div class="brand-mark"><Volleyball :size="23" /></div><div><p class="text-lg font-black">والیبال من</p><p class="text-[10px] text-[#74818a]">هیئت والیبال استان</p></div></div>
                <a href="/" class="mb-8 inline-flex items-center gap-2 text-[11px] font-bold text-[#657784] hover:text-[#d8652b]"><ArrowRight :size="15" /> بازگشت به خانه</a>
                <p class="section-kicker">{{ role ? `ورود ${role.label}` : 'ورود اعضای باشگاه' }}</p>
                <h2 class="mt-3 text-2xl font-black text-[#102236]">خوش آمدید</h2>
                <p class="mt-2 text-xs leading-6 text-[#74818a]">برای ورود یا ادامه ثبت‌نام نیمه‌کاره، شماره همراه و رمز عبور خود را وارد کنید.</p>
                <p v-if="successMessage" class="mt-4 border-r-4 border-[#247c62] bg-[#edf7f1] p-3 text-xs leading-6 text-[#236b54]">{{ successMessage }}</p>
                <form class="mt-8 space-y-5" @submit.prevent="submit">
                    <div><label class="mb-2 block text-[10px] font-black text-[#41525e]">شماره همراه</label><div class="relative"><Phone class="absolute right-4 top-1/2 -translate-y-1/2 text-[#8b969e]" :size="17" /><input v-model="form.phone" type="tel" inputmode="tel" dir="ltr" class="field pr-11 text-right" autocomplete="tel" placeholder="09120000000"></div><p v-if="form.errors.phone" class="mt-2 text-[10px] font-bold text-[#b84934]">{{ form.errors.phone }}</p></div>
                    <div><div class="mb-2 flex items-center justify-between"><label class="text-[10px] font-black text-[#41525e]">رمز عبور</label><span class="text-[9px] text-[#8a949a]">بازیابی رمز از طریق مدیر باشگاه</span></div><div class="relative"><LockKeyhole class="absolute right-4 top-1/2 -translate-y-1/2 text-[#8b969e]" :size="17" /><input v-model="form.password" :type="showPassword ? 'text' : 'password'" class="field pl-12" autocomplete="current-password"><button type="button" class="absolute left-4 top-1/2 -translate-y-1/2 text-[#8b969e]" @click="showPassword=!showPassword"><EyeOff v-if="showPassword" :size="17"/><Eye v-else :size="17"/></button></div><p v-if="form.errors.password" class="mt-2 text-[10px] font-bold text-[#b84934]">{{ form.errors.password }}</p></div>
                    <label class="flex items-center gap-2 text-[10px] font-bold text-[#66747e]"><input v-model="form.remember" type="checkbox" class="size-4 accent-[#e87532]"> مرا به خاطر بسپار</label>
                    <button class="primary-sport-button w-full py-3" :disabled="form.processing"><span>{{ form.processing ? 'در حال ورود...' : 'ورود به باشگاه' }}</span><ArrowLeft :size="17" /></button>
                </form>
                <a href="/register/athlete" class="mt-6 inline-flex items-center gap-2 text-xs font-bold text-[#d8652b]">ورزشکار هستی؟ ثبت‌نام کن <ArrowLeft :size="15" /></a>
                <div v-if="demoAccount" class="mt-7 border-r-2 border-[#e87532] bg-white px-4 py-3 text-[10px] leading-6 text-[#64727c] shadow-[0_5px_20px_rgba(20,38,52,.05)]"><strong class="text-[#102236]">حساب نمایشی{{ role ? ` ${role.label}` : '' }}</strong><br><span dir="ltr">{{ demoAccount.phone }} · {{ demoAccount.password }}</span></div>
            </div>
        </section>
    </main>
</template>
