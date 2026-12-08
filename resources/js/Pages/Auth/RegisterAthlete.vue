<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Volleyball } from '@lucide/vue';
import { computed, watch } from 'vue';
import JalaliBirthDate from '../../Components/JalaliBirthDate.vue';

type Team = { id: number; name: string; gender: string };
type Coach = { id: number; name: string; club: string; teams: Team[] };
const props = defineProps<{ coaches: Coach[] }>();
const form = useForm({
    first_name: '', last_name: '', phone: '', birth_date: '', gender: '',
    coach_id: '' as number | '', team_id: '' as number | '', password: '', password_confirmation: '',
});
const coach = computed(() => props.coaches.find(item => item.id === Number(form.coach_id)));
const teams = computed(() => coach.value?.teams.filter(item => item.gender === form.gender || item.gender === 'mixed') ?? []);
watch(() => [form.coach_id, form.gender], () => { form.team_id = ''; });
const submit = () => form.post('/register/athlete', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="ثبت‌نام ورزشکار" />
    <main class="min-h-screen bg-[#f4f3ef] px-4 py-8 text-[#102236] sm:py-12" dir="rtl">
        <div class="mx-auto max-w-[650px]">
            <a href="/" class="mb-7 inline-flex items-center gap-2 text-sm font-bold text-[#657784]"><ArrowRight :size="17" /> بازگشت به خانه</a>
            <section class="bg-white p-6 shadow-[0_16px_50px_rgba(16,34,54,.08)] sm:p-10">
                <div class="mb-8 flex items-center gap-3"><span class="brand-mark"><Volleyball :size="24" /></span><div><h1 class="text-xl font-black">ثبت‌نام ورزشکار</h1><p class="mt-1 text-xs text-[#74818a]">اطلاعات ضروری را وارد کن و مربی‌ات را انتخاب کن.</p></div></div>
                <div v-if="!coaches.length" class="border-r-4 border-[#e87532] bg-[#fff4e8] p-4 text-sm leading-7">هنوز مربی دارای تیم فعال برای ثبت‌نام وجود ندارد. با مدیر باشگاه تماس بگیر.</div>
                <form v-else class="space-y-6" @submit.prevent="submit">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="form-label">نام<input v-model="form.first_name" class="form-input" autocomplete="given-name" required><small v-if="form.errors.first_name">{{ form.errors.first_name }}</small></label>
                        <label class="form-label">نام خانوادگی<input v-model="form.last_name" class="form-input" autocomplete="family-name" required><small v-if="form.errors.last_name">{{ form.errors.last_name }}</small></label>
                        <label class="form-label">شماره همراه<input v-model="form.phone" class="form-input" type="tel" inputmode="tel" dir="ltr" autocomplete="tel" placeholder="09120000000" required><small v-if="form.errors.phone">{{ form.errors.phone }}</small></label>
                        <div class="form-label"><span>تاریخ تولد (شمسی)</span><JalaliBirthDate v-model="form.birth_date" required /><small v-if="form.errors.birth_date">{{ form.errors.birth_date }}</small></div>
                        <label class="form-label">جنسیت<select v-model="form.gender" class="form-input" required><option value="">انتخاب کن</option><option value="male">پسر</option><option value="female">دختر</option></select><small v-if="form.errors.gender">{{ form.errors.gender }}</small></label>
                        <label class="form-label">مربی<select v-model="form.coach_id" class="form-input" required><option value="">انتخاب مربی</option><option v-for="item in coaches" :key="item.id" :value="item.id">{{ item.name }} · {{ item.club }}</option></select><small v-if="form.errors.coach_id">{{ form.errors.coach_id }}</small></label>
                        <label class="form-label sm:col-span-2">تیم مربی<select v-model="form.team_id" class="form-input" :disabled="!coach || !form.gender" required><option value="">انتخاب تیم</option><option v-for="item in teams" :key="item.id" :value="item.id">{{ item.name }}</option></select><small v-if="form.errors.team_id">{{ form.errors.team_id }}</small><small v-else-if="coach && form.gender && !teams.length">این مربی برای گروه انتخاب‌شده تیم فعالی ندارد.</small></label>
                        <label class="form-label">رمز عبور<input v-model="form.password" class="form-input" type="password" autocomplete="new-password" minlength="8" required><small v-if="form.errors.password">{{ form.errors.password }}</small></label>
                        <label class="form-label">تکرار رمز عبور<input v-model="form.password_confirmation" class="form-input" type="password" autocomplete="new-password" minlength="8" required></label>
                    </div>
                    <p class="bg-[#eef5f2] p-4 text-xs leading-7 text-[#466558]">بعد از ثبت فرم، مدیر باشگاه درخواستت را بررسی و حساب را فعال می‌کند. سپس با شماره همراه و رمز عبورت وارد شو.</p>
                    <button class="primary-sport-button w-full py-3" type="submit" :disabled="form.processing"><span>{{ form.processing ? 'در حال ثبت‌نام...' : 'ثبت درخواست عضویت' }}</span><ArrowLeft :size="17" /></button>
                </form>
                <a href="/login?role=athlete" class="mt-6 inline-block text-xs font-bold text-[#d8652b]">قبلاً ثبت‌نام کرده‌ای؟ وارد شو</a>
            </section>
        </div>
    </main>
</template>
