<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import { ArrowRight, Check, CheckCircle2, Clock3, MapPin, Save, Search, ShieldCheck } from '@lucide/vue';
type RecordRow = { id: number; athlete_id: number; name: string; number: number | null; position: string | null; status: string; arrival_time: string | null; note: string | null };
type FormRecordRow = { athlete_id:number; status:string; arrival_time:string; note:string };
type Session = { id: number; title: string; session_date: string; starts_at: string; ends_at: string | null; location: string | null; status: string; notes: string | null; team: { id: number; name: string; color: string }; records_count: number; present_count: number; absent_count: number; unmarked_count: number; records: RecordRow[] };
const props = defineProps<{ session: Session }>();
const page = usePage();
const successMessage = computed(() => page.props.flash?.success as string | null);
const form = useForm({ records: props.session.records.map(record => ({ athlete_id: record.athlete_id, status: record.status, arrival_time: record.arrival_time?.slice(0, 5) || '', note: record.note || '' })) });
const statuses = [{ value: 'present', label: 'حاضر' }, { value: 'late', label: 'تأخیر' }, { value: 'absent', label: 'غایب' }, { value: 'excused', label: 'موجه' }, { value: 'unmarked', label: 'نامشخص' }];
const search = ref('');
const statusFilter = ref('all');
const savingAthleteId = ref<number|null>(null);
const savingAllPresent = ref(false);
const stats = computed(() => ({ present: form.records.filter(r => ['present', 'late'].includes(r.status)).length, absent: form.records.filter(r => r.status === 'absent').length, excused: form.records.filter(r => r.status === 'excused').length, unmarked: form.records.filter(r => r.status === 'unmarked').length }));
const recordDetails = (athleteId:number) => props.session.records.find(record => record.athlete_id === athleteId)!;
const filteredRecords = computed(() => form.records.filter(record => {
    const details = recordDetails(record.athlete_id);
    const matchesSearch = !search.value || details.name.includes(search.value) || String(details.number || '').includes(search.value);
    const matchesStatus = statusFilter.value === 'all' || record.status === statusFilter.value;
    return matchesSearch && matchesStatus;
}));
const markAllPresent = () => form.records.forEach(record => { record.status = 'present'; record.arrival_time = ''; });
const markAllPresentAndSave = () => {
    markAllPresent();
    savingAllPresent.value = true;
    router.put(`/attendance/${props.session.id}/records`, { records: form.records }, { preserveScroll: true, preserveState: true, onFinish: () => { savingAllPresent.value = false; } });
};
const save = () => form.put(`/attendance/${props.session.id}/records`, { preserveScroll: true });
const saveRow = (record:FormRecordRow) => {
    savingAthleteId.value = record.athlete_id;
    router.put(`/attendance/${props.session.id}/records`, { records: [record] }, { preserveScroll: true, preserveState: true, onFinish: () => { savingAthleteId.value = null; } });
};
const quickSetStatus = (record:FormRecordRow, status:string) => {
    record.status = status;
    record.arrival_time = status === 'late'
        ? (record.arrival_time || new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Tehran', hour: '2-digit', minute: '2-digit', hour12: false }).format(new Date()))
        : '';
    saveRow(record);
};
const complete = () => router.patch(`/attendance/${props.session.id}/complete`, {}, { preserveScroll: true });
const statusClass = (value: string) => ({ present: 'attendance-present', late: 'attendance-late', absent: 'attendance-absent', excused: 'attendance-excused', unmarked: 'attendance-unmarked' }[value]);
const dateLabel = new Intl.DateTimeFormat('fa-IR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(`${props.session.session_date}T12:00:00`));
</script>

<template>
    <AppLayout :title="session.title" eyebrow="ثبت حضور و غیاب" active="manager">
        <Link href="/attendance" class="mb-4 inline-flex items-center gap-2 text-[10px] font-black text-[#657580]"><ArrowRight :size="15" /> بازگشت به جلسه‌ها</Link>
        <div v-if="successMessage" class="mb-4 flex items-center gap-2 border border-[#bcd9ca] bg-[#edf7f1] px-4 py-3 text-[11px] font-bold text-[#236b54]"><CheckCircle2 :size="16" />{{ successMessage }}</div>
        <section class="coach-hero mb-5 text-white"><div class="relative z-10 flex flex-col gap-5 md:flex-row md:items-center"><div class="flex-1"><p class="text-[9px] font-black text-[#f29a66]">{{ session.team.name }}</p><h2 class="mt-2 text-xl font-black">{{ dateLabel }}</h2><div class="mt-3 flex flex-wrap gap-4 text-[10px] text-[#aec0cc]"><span class="flex items-center gap-1"><Clock3 :size="13" />{{ session.starts_at }} تا {{ session.ends_at || '—' }}</span><span class="flex items-center gap-1"><MapPin :size="13" />{{ session.location || 'بدون سالن' }}</span></div></div><div class="grid grid-cols-4 gap-2 text-center"><div class="attendance-stat"><strong>{{ stats.present }}</strong><span>حاضر</span></div><div class="attendance-stat"><strong>{{ stats.absent }}</strong><span>غایب</span></div><div class="attendance-stat"><strong>{{ stats.excused }}</strong><span>موجه</span></div><div class="attendance-stat"><strong>{{ stats.unmarked }}</strong><span>نامشخص</span></div></div></div></section>

        <section class="panel-flat"><header class="users-toolbar"><div><p class="section-kicker">بازیکنان همین جلسه</p><h3 class="mt-1 text-sm font-black">{{ session.records.length }} ورزشکار</h3></div><div class="flex flex-wrap gap-2"><button type="button" class="secondary-button hidden md:inline-flex" :disabled="form.processing" @click="save"><Save :size="15" /> ذخیره تغییرات</button><button v-if="session.status !== 'completed'" type="button" class="secondary-button" :disabled="stats.unmarked > 0" :title="stats.unmarked ? 'ابتدا وضعیت همه را ثبت کنید' : ''" @click="complete"><ShieldCheck :size="15" /> بستن جلسه</button></div></header>
            <div class="border-b border-[#d8e7df] bg-[#f0f8f3] p-4"><button type="button" class="flex min-h-14 w-full items-center justify-center gap-2 bg-[#24745d] px-5 text-sm font-black text-white shadow-sm transition active:scale-[.99] disabled:opacity-60" :disabled="savingAllPresent" @click="markAllPresentAndSave"><CheckCircle2 :size="21"/>{{ savingAllPresent ? 'در حال ثبت حضور همه...' : `همه ${session.records.length} بازیکن حاضرند؛ ثبت کن` }}</button><p class="mt-2 text-center text-[8px] text-[#648173]">بعد از ثبت، فقط وضعیت بازیکنان غایب یا با تأخیر را تغییر دهید.</p></div>
            <div class="flex flex-col gap-3 border-b border-[#e2e5e6] bg-[#fafaf8] p-4 lg:flex-row lg:items-center lg:justify-between"><div class="relative w-full lg:max-w-xs"><Search class="absolute right-3 top-1/2 -translate-y-1/2 text-[#8a959b]" :size="15"/><input v-model="search" class="table-filter pr-9" placeholder="جست‌وجوی نام یا شماره پیراهن"></div><select v-model="statusFilter" class="table-filter md:hidden"><option value="all">همه وضعیت‌ها ({{ form.records.length }})</option><option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }} ({{ form.records.filter(record => record.status === status.value).length }})</option></select><div class="hidden flex-wrap gap-1 md:flex"><button type="button" class="attendance-choice" :class="statusFilter === 'all' ? 'attendance-present' : ''" @click="statusFilter='all'">همه ({{ form.records.length }})</button><button v-for="status in statuses" :key="status.value" type="button" class="attendance-choice" :class="statusFilter === status.value ? statusClass(status.value) : ''" @click="statusFilter=status.value">{{ status.label }} ({{ form.records.filter(record => record.status === status.value).length }})</button></div></div>
            <div class="divide-y divide-[#e4e7e7] md:hidden"><article v-for="record in filteredRecords" :key="record.athlete_id" class="bg-white p-4"><div class="flex items-center gap-3"><div class="jersey-no">{{ recordDetails(record.athlete_id).number || '—' }}</div><div class="min-w-0 flex-1"><strong class="block text-[11px]">{{ recordDetails(record.athlete_id).name }}</strong><span class="mt-1 block text-[8px] text-[#8a959b]">{{ recordDetails(record.athlete_id).position || 'بدون پست' }}</span></div><span class="attendance-choice" :class="statusClass(record.status)">{{ statuses.find(status => status.value === record.status)?.label }}</span></div><div class="mt-4 grid grid-cols-2 gap-2"><button v-for="status in statuses.filter(status => status.value !== 'unmarked')" :key="status.value" type="button" class="min-h-11 border text-[10px] font-black" :class="record.status === status.value ? statusClass(status.value) : 'border-[#dde2e3] bg-[#fafaf8] text-[#65747d]'" :disabled="savingAthleteId === record.athlete_id" @click="quickSetStatus(record,status.value)">{{ status.label }}</button></div><div v-if="record.status === 'late'" class="mt-3"><label class="form-label">ساعت ورود<input v-model="record.arrival_time" type="time" class="form-input" dir="ltr" @change="saveRow(record)"></label></div><details class="mt-3"><summary class="cursor-pointer text-[9px] font-bold text-[#6d7a82]">افزودن یادداشت</summary><div class="mt-2 flex gap-2"><input v-model="record.note" class="compact-input flex-1" placeholder="یادداشت اختیاری"><button type="button" class="small-action" @click="saveRow(record)"><Save :size="13"/>ثبت</button></div></details></article><p v-if="!filteredRecords.length" class="p-10 text-center text-[10px] text-[#879198]">بازیکنی با این جست‌وجو یا وضعیت پیدا نشد.</p></div>
            <div class="hidden overflow-x-auto md:block"><table class="sport-table attendance-table"><thead><tr><th>ورزشکار</th><th>وضعیت</th><th>زمان ورود</th><th>یادداشت مربی</th><th>ذخیره</th></tr></thead><tbody><tr v-for="record in filteredRecords" :key="record.athlete_id"><td><div class="flex items-center gap-3"><div class="jersey-no">{{ recordDetails(record.athlete_id).number || '—' }}</div><div><strong class="block">{{ recordDetails(record.athlete_id).name }}</strong><span class="mt-1 block text-[9px] text-[#8a959b]">{{ recordDetails(record.athlete_id).position || 'بدون پست' }}</span></div></div></td><td><div class="flex gap-1"><button v-for="status in statuses" :key="status.value" type="button" class="attendance-choice" :class="record.status === status.value ? statusClass(status.value) : ''" @click="record.status = status.value">{{ status.label }}</button></div></td><td><input v-if="record.status === 'late'" v-model="record.arrival_time" type="time" class="compact-input" dir="ltr"><span v-else class="text-[#a0a8ad]">—</span></td><td><input v-model="record.note" class="compact-input min-w-44" placeholder="اختیاری"></td><td><button type="button" class="small-action whitespace-nowrap" :disabled="savingAthleteId === record.athlete_id" @click="saveRow(record)"><Save :size="13"/>{{ savingAthleteId === record.athlete_id ? 'در حال ثبت' : 'ثبت این بازیکن' }}</button></td></tr><tr v-if="!filteredRecords.length"><td colspan="5" class="!py-10 text-center text-[#879198]">بازیکنی با این جست‌وجو یا وضعیت پیدا نشد.</td></tr></tbody></table></div>
            <footer class="flex flex-col gap-3 border-t border-[#e2e5e6] bg-[#fafaf8] px-5 py-4 text-[9px] text-[#6f7c84] sm:flex-row sm:items-center sm:justify-between"><span>در موبایل، انتخاب هر وضعیت همان لحظه ثبت می‌شود.</span><span v-if="session.status === 'completed'" class="flex items-center gap-1 font-black text-[#24745d]"><CheckCircle2 :size="14" /> این جلسه نهایی شده و همچنان قابل اصلاح است.</span></footer>
        </section>
    </AppLayout>
</template>
