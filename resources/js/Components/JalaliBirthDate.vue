<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { isValidJalaaliDate, jalaaliMonthLength, toGregorian, toJalaali } from 'jalaali-js';

const props = withDefaults(defineProps<{ modelValue: string | null; required?: boolean }>(), {
    required: false,
});
const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

const months = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
const today = toJalaali(new Date());
const years = Array.from({ length: today.jy - 1299 }, (_, index) => today.jy - index);
const year = ref<number | ''>('');
const month = ref<number | ''>('');
const day = ref<number | ''>('');
const availableMonths = computed(() => year.value === today.jy ? months.slice(0, today.jm) : months);
const days = computed(() => {
    if (!year.value || !month.value || month.value > availableMonths.value.length) return [];
    const monthLength = jalaaliMonthLength(year.value, month.value);
    const limit = year.value === today.jy && month.value === today.jm ? today.jd - 1 : monthLength;
    return Array.from({ length: Math.max(0, limit) }, (_, index) => index + 1);
});
const persianNumber = (value: number) => value.toLocaleString('fa-IR', { useGrouping: false });
let lastEmitted: string | null = null;

watch(() => props.modelValue, value => {
    if (value === lastEmitted) {
        lastEmitted = null;
        return;
    }
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
    if (!match) {
        year.value = '';
        month.value = '';
        day.value = '';
        return;
    }
    const date = toJalaali(Number(match[1]), Number(match[2]), Number(match[3]));
    year.value = date.jy;
    month.value = date.jm;
    day.value = date.jd;
}, { immediate: true });

const update = () => {
    if (month.value && month.value > availableMonths.value.length) month.value = '';
    if (day.value && (!days.value.includes(day.value) || !year.value || !month.value || !isValidJalaaliDate(year.value, month.value, day.value))) {
        day.value = '';
    }
    if (!year.value || !month.value || !day.value) {
        lastEmitted = '';
        emit('update:modelValue', '');
        return;
    }
    const date = toGregorian(year.value, month.value, day.value);
    lastEmitted = `${date.gy}-${String(date.gm).padStart(2, '0')}-${String(date.gd).padStart(2, '0')}`;
    emit('update:modelValue', lastEmitted);
};
</script>

<template>
    <div class="grid grid-cols-3 gap-2" dir="rtl" role="group" aria-label="تاریخ تولد شمسی">
        <select v-model="year" class="form-input min-w-0 px-2" aria-label="سال تولد" :required="required" @change="update">
            <option value="">سال</option>
            <option v-for="item in years" :key="item" :value="item">{{ persianNumber(item) }}</option>
        </select>
        <select v-model="month" class="form-input min-w-0 px-2" aria-label="ماه تولد" :required="required" @change="update">
            <option value="">ماه</option>
            <option v-for="(item, index) in availableMonths" :key="item" :value="index + 1">{{ item }}</option>
        </select>
        <select v-model="day" class="form-input min-w-0 px-2" aria-label="روز تولد" :required="required" :disabled="!year || !month" @change="update">
            <option value="">روز</option>
            <option v-for="item in days" :key="item" :value="item">{{ persianNumber(item) }}</option>
        </select>
    </div>
</template>
