<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import { ArrowRight, Building2, Send, ShieldCheck, UserRound } from '@lucide/vue';
type Message={id:number;body:string;sender_id:number;sender:string;sent_at:string;mine:boolean};
type Thread={id:number;channel:string;channel_label:string;athlete:{id:number;name:string;membership_number:string}|null;guardian:string|null;coach:string|null;recipient:string|null;messages:Message[]};
const props=defineProps<{thread:Thread;role:string}>();
const form=useForm({body:''});
const send=()=>form.post(`/messages/${props.thread.id}`,{preserveScroll:true,onSuccess:()=>form.reset()});
</script>

<template><AppLayout :title="thread.channel_label" :eyebrow="thread.athlete?`درباره ${thread.athlete.name}`:`گفت‌وگو با ${thread.recipient}`">
    <Link href="/messages" class="mb-4 inline-flex items-center gap-2 text-[10px] font-black text-[#657580]"><ArrowRight :size="15"/>بازگشت به گفت‌وگوها</Link>
    <section class="mx-auto max-w-3xl overflow-hidden border border-[#d9dfe1] bg-white"><header class="flex items-center gap-3 border-b border-[#dfe3e5] bg-[#102b42] p-5 text-white"><span class="grid size-11 place-items-center rounded-full bg-white/10"><component :is="thread.channel==='coach'?UserRound:Building2" :size="21"/></span><div class="min-w-0 flex-1"><h2 class="text-sm font-black">{{thread.channel_label}}</h2><p class="mt-1 text-[9px] text-[#b9cad5]">{{thread.athlete?`درباره ${thread.athlete.name} · ${thread.athlete.membership_number}`:`مخاطب: ${thread.recipient}`}}</p></div><ShieldCheck :size="18" class="text-[#6ed0aa]"/></header>
        <div class="min-h-[360px] space-y-3 bg-[#f6f7f5] p-4 sm:p-6"><div v-for="message in thread.messages" :key="message.id" class="flex" :class="message.mine?'justify-start':'justify-end'"><article class="max-w-[85%] px-4 py-3" :class="message.mine?'bg-[#24745d] text-white':'border border-[#dfe3e5] bg-white text-[#203647]'"><strong class="block text-[8px]" :class="message.mine?'text-white/70':'text-[#d0602a]'">{{message.sender}}</strong><p class="mt-2 whitespace-pre-wrap text-[10px] leading-6">{{message.body}}</p><time class="mt-2 block text-[7px] opacity-60" dir="ltr">{{message.sent_at}}</time></article></div><p v-if="!thread.messages.length" class="py-16 text-center text-[10px] text-[#879198]">هنوز پیامی در این گفت‌وگو ثبت نشده است.</p></div>
        <form class="flex gap-2 border-t border-[#dfe3e5] p-3 sm:p-4" @submit.prevent="send"><textarea v-model="form.body" class="form-textarea min-h-12 flex-1 resize-none" rows="2" placeholder="پیام خود را بنویسید..."></textarea><button class="primary-sport-button self-end" :disabled="form.processing||!form.body.trim()"><Send :size="16"/>ارسال</button></form>
    </section>
</AppLayout></template>
