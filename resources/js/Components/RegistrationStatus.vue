<script setup lang="ts">
defineProps<{ status?: string | null; active: boolean }>();
const labels: Record<string, string> = { documents: 'در انتظار ارسال مدارک', payment: 'در انتظار تکمیل ثبت‌نام', submitted: 'ثبت‌نام تکمیل شده', completed: 'ثبت‌نام تکمیل شده' };
</script>
<template><span v-if="status && !active" class="mt-1 block text-[10px] font-bold text-[#a75b22]">{{ labels[status] }}</span></template>
