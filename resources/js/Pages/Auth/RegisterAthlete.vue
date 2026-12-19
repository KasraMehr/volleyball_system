<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed, watch } from 'vue';
import JalaliBirthDate from '../../Components/JalaliBirthDate.vue';
import RegistrationLayout from '../../Layouts/RegistrationLayout.vue';

type Team = { id: number; name: string; gender: string };
type Coach = { id: number; name: string; club_id: number; teams: Team[] };
type Club = { id: number; name: string; city: string | null };
const props = defineProps<{ clubs: Club[]; coaches: Coach[] }>();
const form = useForm({
    first_name: '', last_name: '', phone: '', birth_date: '', gender: '',
    club_id: '' as number | '', coach_id: '' as number | '', team_id: '' as number | '', password: '', password_confirmation: '',
});
const clubCoaches = computed(() => props.coaches.filter(item => item.club_id === Number(form.club_id)));
const coach = computed(() => clubCoaches.value.find(item => item.id === Number(form.coach_id)));
const teams = computed(() => coach.value?.teams.filter(item => item.gender === form.gender || item.gender === 'mixed') ?? []);
watch(() => form.club_id, () => { form.coach_id = ''; form.team_id = ''; });
watch(() => [form.coach_id, form.gender], () => { form.team_id = ''; });
const submit = () => form.post('/register/athlete', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <RegistrationLayout :step="1" title="ثبت‌نام ورزشکار" subtitle="باشگاه، مربی و مشخصاتت را ثبت کن؛ در مرحله بعد مدارک را می‌فرستی.">
                <div v-if="!clubs.length" class="border-r-4 border-[#e87532] bg-[#fff4e8] p-4 text-sm leading-7">هنوز باشگاهی با مربی و تیم فعال برای ثبت‌نام وجود ندارد. با مدیر باشگاه تماس بگیر.</div>
                <form v-else class="space-y-6" @submit.prevent="submit">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="form-label">نام<input v-model="form.first_name" class="form-input" autocomplete="given-name" required><small v-if="form.errors.first_name">{{ form.errors.first_name }}</small></label>
                        <label class="form-label">نام خانوادگی<input v-model="form.last_name" class="form-input" autocomplete="family-name" required><small v-if="form.errors.last_name">{{ form.errors.last_name }}</small></label>
                        <label class="form-label">شماره همراه<input v-model="form.phone" class="form-input" type="tel" inputmode="tel" dir="ltr" autocomplete="tel" placeholder="09120000000" required><small v-if="form.errors.phone">{{ form.errors.phone }}</small></label>
                        <div class="form-label"><span>تاریخ تولد (شمسی)</span><JalaliBirthDate v-model="form.birth_date" required /><small v-if="form.errors.birth_date">{{ form.errors.birth_date }}</small></div>
                        <label class="form-label">جنسیت<select v-model="form.gender" class="form-input" required><option value="">انتخاب کن</option><option value="male">پسر</option><option value="female">دختر</option></select><small v-if="form.errors.gender">{{ form.errors.gender }}</small></label>
                        <label class="form-label">باشگاه<select v-model="form.club_id" class="form-input" required><option value="">انتخاب باشگاه</option><option v-for="item in clubs" :key="item.id" :value="item.id">{{ item.name }}{{ item.city ? ` · ${item.city}` : '' }}</option></select><small v-if="form.errors.club_id">{{ form.errors.club_id }}</small></label>
                        <label class="form-label">مربی<select v-model="form.coach_id" class="form-input" :disabled="!form.club_id" required><option value="">انتخاب مربی</option><option v-for="item in clubCoaches" :key="item.id" :value="item.id">{{ item.name }}</option></select><small v-if="form.errors.coach_id">{{ form.errors.coach_id }}</small></label>
                        <label class="form-label sm:col-span-2">تیم مربی<select v-model="form.team_id" class="form-input" :disabled="!coach || !form.gender" required><option value="">انتخاب تیم</option><option v-for="item in teams" :key="item.id" :value="item.id">{{ item.name }}</option></select><small v-if="form.errors.team_id">{{ form.errors.team_id }}</small><small v-else-if="coach && form.gender && !teams.length">این مربی برای گروه انتخاب‌شده تیم فعالی ندارد.</small></label>
                        <label class="form-label">رمز عبور<input v-model="form.password" class="form-input" type="password" autocomplete="new-password" minlength="8" required><small v-if="form.errors.password">{{ form.errors.password }}</small></label>
                        <label class="form-label">تکرار رمز عبور<input v-model="form.password_confirmation" class="form-input" type="password" autocomplete="new-password" minlength="8" required></label>
                    </div>
                    <p class="bg-[#eef5f2] p-4 text-xs leading-7 text-[#466558]">برای مرحله بعد، عکس پرسنلی، بیمه ورزشی و تصویر شناسنامه یا کارت ملی را آماده کن. اگر ثبت‌نام نیمه‌کاره ماند، با شماره همراه و همین رمز می‌توانی ادامه بدهی.</p>
                    <button class="primary-sport-button w-full py-3" type="submit" :disabled="form.processing"><span>{{ form.processing ? 'در حال ذخیره مشخصات...' : 'ذخیره مشخصات و ادامه' }}</span><ArrowLeft :size="17" /></button>
                </form>
    </RegistrationLayout>
</template>
