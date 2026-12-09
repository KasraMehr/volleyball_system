<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import { ArrowLeft, CheckCircle2, Upload } from '@lucide/vue';
import RegistrationLayout from '../../Layouts/RegistrationLayout.vue';

type Kind = 'portrait' | 'sports_insurance' | 'identity';
type Document = { id: number; kind: Kind; name: string; url: string; size: number };
const props = defineProps<{ athleteName: string; documents: Document[] }>();
const fields: { key: Kind; label: string; hint: string; accept: string }[] = [
    { key: 'portrait', label: 'عکس پرسنلی', hint: 'عکس واضح و روبه‌رو از چهره؛ JPG، PNG یا WebP', accept: 'image/jpeg,image/png,image/webp' },
    { key: 'sports_insurance', label: 'بیمه ورزشی', hint: 'تصویر یا فایل PDF بیمه ورزشی', accept: 'image/jpeg,image/png,image/webp,application/pdf' },
    { key: 'identity', label: 'شناسنامه یا کارت ملی', hint: 'یکی کافی است؛ تصویر یا PDF با نوشته‌های خوانا', accept: 'image/jpeg,image/png,image/webp,application/pdf' },
];
const form = useForm({ portrait: null as File | null, sports_insurance: null as File | null, identity: null as File | null });
const previews = ref<Partial<Record<Kind, string>>>({});
const existing = (kind: Kind) => props.documents.find(item => item.kind === kind);
const readyCount = computed(() => fields.filter(item => form[item.key] || existing(item.key)).length);
const selectFile = (kind: Kind, event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    form.clearErrors(kind);
    if (file.size > 5 * 1024 * 1024 || !fields.find(item => item.key === kind)!.accept.split(',').includes(file.type)) {
        form.setError(kind, 'فایل با فرمت مجاز و حجم حداکثر ۵ مگابایت انتخاب کنید.');
        input.value = '';
        return;
    }
    if (previews.value[kind]) URL.revokeObjectURL(previews.value[kind]!);
    previews.value[kind] = file.type.startsWith('image/') ? URL.createObjectURL(file) : undefined;
    form[kind] = file;
};
onBeforeUnmount(() => Object.values(previews.value).forEach(url => { if (url) URL.revokeObjectURL(url); }));
const submit = () => form.post('/register/athlete/documents', { forceFormData: true });
</script>

<template>
    <RegistrationLayout :step="2" title="ارسال مدارک" :subtitle="`${athleteName}، برای تکمیل پرونده هر سه مدرک زیر را ارسال کن.`">
        <p class="mb-5 rounded-lg bg-[#eef5f2] p-3 text-xs leading-6 text-[#466558]">مدارک برای بررسی در اختیار مدیر باشگاه قرار می‌گیرند. حداکثر حجم هر فایل ۵ مگابایت است.</p>
        <form class="space-y-4" @submit.prevent="submit">
            <fieldset v-for="field in fields" :key="field.key" class="min-w-0 rounded-xl border p-4" :class="form.errors[field.key] ? 'border-[#bd4c39]' : 'border-[#dfe3e6]'" :disabled="form.processing">
                <legend class="px-2 text-sm font-bold">{{ field.label }} <span class="text-[10px] text-[#74818a]">(الزامی)</span></legend>
                <p class="mb-3 text-xs leading-6 text-[#74818a]">{{ field.hint }}</p>
                <img v-if="previews[field.key]" :src="previews[field.key]" :alt="`پیش‌نمایش ${field.label}`" class="mb-3 max-h-36 max-w-full rounded-lg object-contain" />
                <p v-if="form[field.key]" class="mb-3 break-all text-xs font-bold text-[#236b54]" aria-live="polite">آماده ارسال: {{ form[field.key]?.name }}</p>
                <a v-else-if="existing(field.key)" :href="existing(field.key)!.url" class="mb-3 flex items-center gap-2 break-all text-xs font-bold text-[#236b54]"><CheckCircle2 :size="16" class="shrink-0" /> ذخیره شده · دریافت فایل</a>
                <label class="relative flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed border-[#bdc8ce] bg-[#faf9f6] px-3 text-xs font-bold focus-within:ring-2 focus-within:ring-[#e87532]">
                    <Upload :size="17" /> {{ form[field.key] || existing(field.key) ? 'انتخاب فایل جایگزین' : 'انتخاب از گالری یا فایل‌ها' }}
                    <input type="file" :accept="field.accept" :aria-label="field.label" class="sr-only" @change="selectFile(field.key, $event)">
                </label>
                <p v-if="form.errors[field.key]" class="mt-2 text-xs leading-6 text-[#bd4c39]" role="alert">{{ form.errors[field.key] }}</p>
            </fieldset>
            <div v-if="form.progress" aria-live="polite"><progress class="w-full accent-[#e87532]" :value="form.progress.percentage" max="100" /><p class="text-xs text-[#74818a]">در حال ارسال · {{ form.progress.percentage }}٪</p></div>
            <p class="text-xs text-[#74818a]">{{ readyCount.toLocaleString('fa-IR') }} از ۳ مدرک آماده است.</p>
            <button type="submit" class="primary-sport-button w-full py-3 disabled:opacity-50" :disabled="form.processing || readyCount !== 3"><span>{{ form.processing ? 'در حال ذخیره مدارک...' : 'ذخیره مدارک و ادامه' }}</span><ArrowLeft :size="17" /></button>
        </form>
    </RegistrationLayout>
</template>
