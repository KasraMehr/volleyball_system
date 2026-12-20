<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Building2, Check } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import JalaliBirthDate from '../../Components/JalaliBirthDate.vue';
import RegistrationLayout from '../../Layouts/RegistrationLayout.vue';

type Team = { id: number; name: string; gender: string };
type Coach = { id: number; name: string; club_id: number; teams: Team[] };
type Club = { id: number; name: string; province: string | null; city: string | null; registration_ready: boolean };
const props = defineProps<{ clubs: Club[]; coaches: Coach[] }>();
const form = useForm({ first_name: '', last_name: '', phone: '', birth_date: '', gender: '', club_id: '' as number | '', coach_id: '' as number | '', team_id: '' as number | '', password: '', password_confirmation: '' });
const showDetails = ref(false);
const selectedClub = computed(() => props.clubs.find(item => item.id === Number(form.club_id)));
const clubCoaches = computed(() => props.coaches.filter(item => item.club_id === Number(form.club_id)));
const coach = computed(() => clubCoaches.value.find(item => item.id === Number(form.coach_id)));
const teams = computed(() => coach.value?.teams.filter(item => item.gender === form.gender || item.gender === 'mixed') ?? []);
watch(() => form.club_id, () => { form.coach_id = ''; form.team_id = ''; form.clearErrors('club_id', 'coach_id', 'team_id'); });
watch(() => [form.coach_id, form.gender], () => { form.team_id = ''; });
const submit = () => form.post('/register/athlete', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <RegistrationLayout :step="1" title="ثبت‌نام ورزشکار" subtitle="ابتدا باشگاهت را انتخاب کن؛ گزینه‌های مربی و تیم بر اساس همان باشگاه نمایش داده می‌شوند.">
        <div v-if="!showDetails" class="space-y-5">
            <div class="rounded-xl bg-[#eef5f2] p-4 text-sm leading-7 text-[#355d4d]"><strong>۱. انتخاب باشگاه</strong><br>باشگاهی را که می‌خواهی در آن عضو شوی انتخاب کن.</div>
            <div v-if="!clubs.length" class="border-r-4 border-[#e87532] bg-[#fff4e8] p-4 text-sm leading-7">در حال حاضر باشگاه فعالی برای ثبت‌نام وجود ندارد. بعداً دوباره بررسی کن.</div>
            <div v-else class="space-y-3" role="radiogroup" aria-label="انتخاب باشگاه">
                <button v-for="club in clubs" :key="club.id" type="button" role="radio" :aria-checked="form.club_id === club.id" class="flex w-full items-center gap-3 rounded-xl border p-4 text-right transition hover:border-[#e87532]" :class="form.club_id === club.id ? 'border-[#e87532] bg-[#fff7f0]' : 'border-[#dfe4e5] bg-white'" @click="form.club_id = club.id">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-[#eef2f5] text-[#0b2a44]"><Building2 :size="20" /></span>
                    <span class="min-w-0 flex-1"><strong class="block text-sm">{{ club.name }}</strong><small class="mt-1 block text-[#74818a]">{{ [club.province, club.city].filter(Boolean).join('، ') || 'موقعیت ثبت نشده' }}</small><small v-if="!club.registration_ready" class="mt-1 block text-[#a75a24]">این باشگاه هنوز مربی و تیم فعال برای ثبت‌نام ندارد.</small></span>
                    <span v-if="form.club_id === club.id" class="flex size-6 shrink-0 items-center justify-center rounded-full bg-[#e87532] text-white"><Check :size="15" /></span>
                </button>
            </div>
            <small v-if="form.errors.club_id" class="block text-red-600">{{ form.errors.club_id }}</small>
            <button type="button" class="primary-sport-button w-full py-3" :disabled="!selectedClub?.registration_ready" @click="showDetails = true"><span>ادامه با {{ selectedClub?.name || 'باشگاه انتخابی' }}</span><ArrowLeft :size="17" /></button>
        </div>

        <form v-else class="space-y-6" @submit.prevent="submit">
            <div class="flex items-center justify-between gap-3 rounded-xl bg-[#eef5f2] p-4"><div><small class="block text-[#466558]">باشگاه انتخاب‌شده</small><strong class="mt-1 block text-sm">{{ selectedClub?.name }}</strong></div><button type="button" class="flex items-center gap-1 text-xs font-bold text-[#236b54]" @click="showDetails = false"><ArrowRight :size="15" /> تغییر باشگاه</button></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="form-label">نام<input v-model="form.first_name" class="form-input" autocomplete="given-name" required><small v-if="form.errors.first_name">{{ form.errors.first_name }}</small></label>
                <label class="form-label">نام خانوادگی<input v-model="form.last_name" class="form-input" autocomplete="family-name" required><small v-if="form.errors.last_name">{{ form.errors.last_name }}</small></label>
                <label class="form-label">شماره همراه<input v-model="form.phone" class="form-input" type="tel" inputmode="tel" dir="ltr" autocomplete="tel" placeholder="09120000000" required><small v-if="form.errors.phone">{{ form.errors.phone }}</small></label>
                <div class="form-label"><span>تاریخ تولد (شمسی)</span><JalaliBirthDate v-model="form.birth_date" required /><small v-if="form.errors.birth_date">{{ form.errors.birth_date }}</small></div>
                <label class="form-label">جنسیت<select v-model="form.gender" class="form-input" required><option value="">انتخاب کن</option><option value="male">پسر</option><option value="female">دختر</option></select><small v-if="form.errors.gender">{{ form.errors.gender }}</small></label>
                <label class="form-label">مربی<select v-model="form.coach_id" class="form-input" required><option value="">انتخاب مربی</option><option v-for="item in clubCoaches" :key="item.id" :value="item.id">{{ item.name }}</option></select><small v-if="form.errors.coach_id">{{ form.errors.coach_id }}</small></label>
                <label class="form-label sm:col-span-2">تیم مربی<select v-model="form.team_id" class="form-input" :disabled="!coach || !form.gender" required><option value="">انتخاب تیم</option><option v-for="item in teams" :key="item.id" :value="item.id">{{ item.name }}</option></select><small v-if="form.errors.team_id">{{ form.errors.team_id }}</small><small v-else-if="coach && form.gender && !teams.length">این مربی برای گروه انتخاب‌شده تیم فعالی ندارد.</small></label>
                <label class="form-label">رمز عبور<input v-model="form.password" class="form-input" type="password" autocomplete="new-password" minlength="8" required><small v-if="form.errors.password">{{ form.errors.password }}</small></label>
                <label class="form-label">تکرار رمز عبور<input v-model="form.password_confirmation" class="form-input" type="password" autocomplete="new-password" minlength="8" required></label>
            </div>
            <p class="bg-[#eef5f2] p-4 text-xs leading-7 text-[#466558]">برای مرحله بعد، عکس پرسنلی، بیمه ورزشی و تصویر شناسنامه یا کارت ملی را آماده کن. اگر ثبت‌نام نیمه‌کاره ماند، با شماره همراه و همین رمز می‌توانی ادامه بدهی.</p>
            <button class="primary-sport-button w-full py-3" type="submit" :disabled="form.processing"><span>{{ form.processing ? 'در حال ذخیره مشخصات...' : 'ذخیره مشخصات و ادامه' }}</span><ArrowLeft :size="17" /></button>
        </form>
    </RegistrationLayout>
</template>
