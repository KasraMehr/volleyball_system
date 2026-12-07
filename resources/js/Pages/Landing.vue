<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowUpLeft, CalendarDays, ChartNoAxesCombined, Check, ChevronDown, ClipboardCheck, CreditCard, Menu, MessageCircle, ShieldCheck, UsersRound, Volleyball, X } from '@lucide/vue';
import { computed, ref } from 'vue';

const page = usePage();
const signedIn = computed(() => Boolean((page.props.auth as { user?: unknown } | undefined)?.user));
const menuOpen = ref(false);

const roles = [
    { number: '۰۱', title: 'ورزشکار', english: 'ATHLETE', description: 'تمرین‌ها، عملکرد و مسیر رشدت را یک‌جا دنبال کن.', icon: Volleyball, role: 'athlete', color: 'orange' },
    { number: '۰۲', title: 'مربی', english: 'COACH', description: 'از کنار زمین، حضور و غیاب و برنامه تیم را سریع مدیریت کن.', icon: ClipboardCheck, role: 'coach', color: 'blue' },
    { number: '۰۳', title: 'مدیر باشگاه', english: 'CLUB ADMIN', description: 'تصویر روشن‌تری از اعضا، تیم‌ها و کارهای باشگاه داشته باش.', icon: ChartNoAxesCombined, role: 'club_admin', color: 'green' },
    { number: '۰۴', title: 'اولیا', english: 'PARENTS', description: 'از وضعیت فرزندت باخبر باش و با باشگاه در ارتباط بمان.', icon: UsersRound, role: 'guardian', color: 'purple' },
];

const features = [
    { title: 'هر جلسه، همه‌چیز سر جای خودش', description: 'جلسه‌های شماره‌دار، سالن و سانس مشخص؛ حضور و غیابی که روی گوشی مربی هم روان است.', icon: CalendarDays },
    { title: 'رشد بازیکن، قابل پیگیری', description: 'پرونده و گزارش اختصاصی هر ورزشکار، کنار ارزیابی‌ها و برنامه‌های تمرینی او.', icon: ChartNoAxesCombined },
    { title: 'شهریه و ارتباط، شفاف', description: 'پرداخت ماهانه یا ترمی، صورت‌حساب‌ها و گفت‌وگوهای متناسب با نقش هر عضو.', icon: CreditCard },
];
</script>

<template>
    <Head title="خانه">
        <meta name="description" content="والیبال من؛ فضای یکپارچه برای ورزشکار، مربی، مدیر باشگاه و اولیا. تمرین، حضور و غیاب، گزارش و شهریه در یک زمین." />
    </Head>

    <div class="landing" dir="rtl">
        <header class="landing-header">
            <div class="landing-container header-inner">
                <a href="/" class="brand" aria-label="والیبال من، صفحه اصلی">
                    <span class="brand-symbol"><Volleyball :size="27" :stroke-width="1.7" /></span>
                    <span class="brand-copy"><strong>والیبال من</strong><small>یک زمین، یک تیم، یک مسیر</small></span>
                </a>

                <nav class="desktop-nav" aria-label="بخش‌های صفحه">
                    <a href="#roles">پنل‌ها</a>
                    <a href="#features">امکانات</a>
                    <a href="#how-it-works">چطور کار می‌کند؟</a>
                </nav>

                <a class="header-cta" :href="signedIn ? '/dashboard' : '/login'">
                    {{ signedIn ? 'رفتن به پنل' : 'ورود به سامانه' }}
                    <ArrowUpLeft :size="16" />
                </a>
                <button class="mobile-menu-button" type="button" :aria-label="menuOpen ? 'بستن منو' : 'باز کردن منو'" :aria-expanded="menuOpen" @click="menuOpen = !menuOpen">
                    <X v-if="menuOpen" :size="23" /><Menu v-else :size="23" />
                </button>
            </div>
            <nav v-if="menuOpen" class="mobile-nav" aria-label="منوی موبایل">
                <a href="#roles" @click="menuOpen = false">پنل‌ها</a>
                <a href="#features" @click="menuOpen = false">امکانات</a>
                <a href="#how-it-works" @click="menuOpen = false">چطور کار می‌کند؟</a>
                <a :href="signedIn ? '/dashboard' : '/login'">{{ signedIn ? 'رفتن به پنل' : 'ورود به سامانه' }}</a>
            </nav>
        </header>

        <main>
            <section class="hero" aria-labelledby="hero-title">
                <div class="hero-image" />
                <div class="hero-shade" />
                <div class="hero-court" aria-hidden="true" />
                <div class="landing-container hero-content">
                    <div class="hero-copy">
                        <div class="eyebrow"><span class="eyebrow-line" /> زمین برای همه اعضای تیم</div>
                        <h1 id="hero-title">جایی که<br /><em>بازی بزرگ‌تر</em><br />شروع می‌شود.</h1>
                        <p>از اولین سرویس تا آخرین امتیاز، همه‌چیز برای پیشرفت ورزشکار و مدیریت بهتر باشگاه در کنار هم قرار گرفته است.</p>
                        <div class="hero-actions">
                            <a class="button-orange" href="#roles">پنل خودت را پیدا کن <ArrowLeft :size="19" /></a>
                            <a class="button-ghost" href="#features">آشنایی با امکانات <ChevronDown :size="18" /></a>
                        </div>
                    </div>
                    <div class="hero-side-note" aria-hidden="true"><span>VOLLEYBALL IS MORE THAN A GAME</span><i /></div>
                </div>
                <div class="hero-bottom landing-container">
                    <span>والـیـبـال مـن <b> / </b> فضای یکپارچه باشگاه</span>
                    <a href="#roles">زمین بعدی <ChevronDown :size="16" /></a>
                </div>
            </section>

            <div class="stripe" aria-hidden="true"><span>برای هر نقش، یک مسیر روشن</span><i /><span>PLAY · GROW · CONNECT</span><i /><span>برای هر نقش، یک مسیر روشن</span></div>

            <section id="roles" class="roles-section landing-container" aria-labelledby="roles-title">
                <div class="section-heading">
                    <div><span class="section-tag">۰۱ / انتخاب مسیر</span><h2 id="roles-title">تو کجای <span>زمین</span> هستی؟</h2></div>
                    <p>هر عضو باشگاه پنل خودش را دارد؛ ابزارهایی که درست برای همان نقش طراحی شده‌اند.</p>
                </div>
                <div class="role-grid">
                    <a v-for="role in roles" :key="role.role" class="role-card" :class="`role-${role.color}`" :href="signedIn ? '/dashboard' : `/login?role=${role.role}`">
                        <div class="role-top"><span>{{ role.number }} / {{ role.english }}</span><ArrowUpLeft :size="20" /></div>
                        <div class="role-icon"><component :is="role.icon" :size="35" :stroke-width="1.6" /></div>
                        <div><h3>{{ role.title }}</h3><p>{{ role.description }}</p></div>
                        <div class="role-link">{{ signedIn ? 'رفتن به پنل' : `ورود به عنوان ${role.title}` }} <ArrowLeft :size="17" /></div>
                    </a>
                </div>
                <a v-if="!signedIn" href="/register/athlete" class="mt-6 inline-flex items-center gap-2 font-bold text-[#d3692c]">ورزشکار جدید هستی؟ ثبت‌نام کن <ArrowLeft :size="17" /></a>
                <div class="roles-foot"><ShieldCheck :size="18" /><span>دسترسی هر نقش به اطلاعات و گفت‌وگوهای مرتبط با همان نقش محدود شده است.</span></div>
            </section>

            <section id="features" class="features-section" aria-labelledby="features-title">
                <div class="landing-container features-layout">
                    <div class="features-intro">
                        <span class="section-tag">۰۲ / فراتر از یک پنل</span>
                        <h2 id="features-title">همه‌ی بازی،<br /><span>یک‌جا.</span></h2>
                        <p>کارهای روزمره باشگاه، از کنار زمین تا خانه ورزشکار، در یک تجربه منظم به هم وصل می‌شوند.</p>
                        <a href="#how-it-works" class="text-link">ببین چطور کار می‌کند <ArrowLeft :size="18" /></a>
                        <div class="feature-ball" aria-hidden="true"><Volleyball :size="176" :stroke-width="0.7" /></div>
                    </div>
                    <div class="feature-list">
                        <article v-for="(feature, index) in features" :key="feature.title" class="feature-item">
                            <span class="feature-index">0{{ index + 1 }}</span>
                            <div class="feature-icon"><component :is="feature.icon" :size="26" :stroke-width="1.7" /></div>
                            <div><h3>{{ feature.title }}</h3><p>{{ feature.description }}</p></div>
                            <ArrowUpLeft class="feature-arrow" :size="20" />
                        </article>
                    </div>
                </div>
            </section>

            <section id="how-it-works" class="flow-section landing-container" aria-labelledby="flow-title">
                <div class="section-heading flow-heading"><div><span class="section-tag">۰۳ / ساده و پیوسته</span><h2 id="flow-title">از ورود تا <span>پیشرفت</span></h2></div><p>هر نفر وارد فضای خودش می‌شود و کارهای مهمش را همان‌جا پیش می‌برد.</p></div>
                <div class="flow-grid">
                    <div class="flow-step"><span>۱</span><div class="flow-line" /><h3>نقشت را انتخاب کن</h3><p>ورزشکار، مربی، مدیر یا ولی؛ مسیر مناسب خودت را باز کن.</p></div>
                    <div class="flow-step"><span>۲</span><div class="flow-line" /><h3>با حسابت وارد شو</h3><p>با اطلاعات حسابی که باشگاه در اختیارت گذاشته وارد شو.</p></div>
                    <div class="flow-step"><span>۳</span><div class="flow-line" /><h3>با تیم همراه بمان</h3><p>جلسه‌ها، گزارش‌ها، پرداخت‌ها و پیام‌های مرتبط را ببین.</p></div>
                </div>
            </section>

            <section class="closing-section">
                <div class="landing-container closing-inner">
                    <div class="closing-decoration" aria-hidden="true"><Volleyball :size="300" :stroke-width="0.6" /></div>
                    <div><span class="section-tag">وقت ورود به زمین است</span><h2>تیم آماده‌ست.<br /><em>تو چطوری؟</em></h2><p>پنل خودت را انتخاب کن و بازی را از همین‌جا ادامه بده.</p></div>
                    <a class="button-orange" :href="signedIn ? '/dashboard' : '/login'">{{ signedIn ? 'رفتن به پنل من' : 'ورود به والیبال من' }} <ArrowLeft :size="19" /></a>
                </div>
            </section>
        </main>

        <footer class="landing-footer"><div class="landing-container footer-inner"><a href="/" class="footer-brand"><Volleyball :size="22" /> والیبال من</a><span>یک زمین، یک تیم، یک مسیر.</span><a :href="signedIn ? '/dashboard' : '/login'">ورود به سامانه <ArrowUpLeft :size="15" /></a></div></footer>
    </div>
</template>

<style scoped>
.landing{background:#f5f4ef;color:#10283c;overflow:hidden;scroll-behavior:smooth}.landing-container{width:min(100% - 80px,1280px);margin-inline:auto}.landing-header{position:absolute;inset:0 0 auto;z-index:20;height:90px;border-bottom:1px solid rgba(255,255,255,.18);color:#fff}.header-inner{height:100%;display:flex;align-items:center;gap:48px}.brand,.footer-brand{display:inline-flex;align-items:center;gap:12px;text-decoration:none;color:inherit}.brand-symbol{display:grid;place-items:center;width:48px;height:48px;background:#f28a3c;color:#09263d;clip-path:polygon(50% 0,93% 25%,93% 75%,50% 100%,7% 75%,7% 25%)}.brand-copy strong,.brand-copy small{display:block}.brand-copy strong{font-size:19px;font-weight:900;line-height:1.4}.brand-copy small{font-size:9px;color:#b6cbd6;font-weight:700}.desktop-nav{display:flex;align-items:center;gap:38px;margin-inline:auto}.desktop-nav a{color:#dce6ec;font-size:13px;font-weight:800;text-decoration:none;transition:color .2s}.desktop-nav a:hover{color:#f9a35e}.header-cta{display:inline-flex;align-items:center;justify-content:center;gap:11px;border:1px solid rgba(255,255,255,.5);min-height:42px;padding:0 17px;color:#fff;font-size:12px;font-weight:800;text-decoration:none;transition:background .2s}.header-cta:hover{background:rgba(255,255,255,.13)}.mobile-menu-button,.mobile-nav{display:none}
.hero{min-height:760px;position:relative;background:#071b2b;color:#fff;display:flex;align-items:center}.hero-image,.hero-shade,.hero-court{position:absolute;inset:0}.hero-image{background:url('/volleyball-hero.png') center center/cover no-repeat}.hero-shade{background:linear-gradient(90deg,rgba(4,20,32,.08) 0%,rgba(5,23,37,.19) 36%,rgba(5,22,36,.8) 58%,#081d2e 100%),linear-gradient(0deg,rgba(4,17,28,.65),transparent 23%)}.hero-court{opacity:.08;background-image:linear-gradient(90deg,transparent 98%,#fff 98%),linear-gradient(transparent 98%,#fff 98%);background-size:118px 118px;mask-image:linear-gradient(90deg,transparent 35%,#000 100%)}.hero-content{position:relative;z-index:1;padding-top:96px;display:flex;align-items:center;justify-content:space-between}.hero-copy{width:min(610px,52%)}.eyebrow{display:flex;align-items:center;gap:11px;color:#f6a55e;font-size:13px;font-weight:900;letter-spacing:.01em}.eyebrow-line{width:32px;height:2px;background:#ef8b3d}.hero h1{margin:25px 0 18px;font-size:clamp(58px,6.5vw,100px);line-height:1.22;letter-spacing:-.055em;font-weight:900}.hero h1 em{font-style:normal;color:#f28b41}.hero-copy>p{max-width:480px;color:#bed0d9;font-size:16px;line-height:2.15;font-weight:500}.hero-actions{display:flex;flex-wrap:wrap;align-items:center;gap:14px;margin-top:36px}.button-orange,.button-ghost{display:inline-flex;align-items:center;justify-content:center;gap:26px;min-height:54px;padding:0 24px;text-decoration:none;font-size:13px;font-weight:900;transition:transform .22s,background .22s}.button-orange{background:#ee8438;color:#092438}.button-orange:hover{background:#ffaa65;transform:translateY(-3px)}.button-ghost{border:1px solid rgba(255,255,255,.35);color:#fff}.button-ghost:hover{background:rgba(255,255,255,.1)}.hero-side-note{display:flex;align-items:center;gap:20px;writing-mode:vertical-rl;color:#b6c7d1;font-size:10px;font-weight:800;letter-spacing:.2em}.hero-side-note i{display:block;width:1px;height:80px;background:#f28b41}.hero-bottom{position:absolute;z-index:2;inset:auto 0 25px;display:flex;align-items:center;justify-content:space-between;color:#b4c7d0;font-size:11px;font-weight:800}.hero-bottom b{color:#f28b41;padding:0 9px}.hero-bottom a{display:flex;align-items:center;gap:8px;color:inherit;text-decoration:none}.stripe{min-height:64px;background:#f0873e;display:flex;align-items:center;justify-content:center;gap:38px;white-space:nowrap;color:#10293d;font-size:13px;font-weight:900;overflow:hidden}.stripe i{width:6px;height:6px;border-radius:50%;background:#10293d}
.roles-section{padding-block:110px 105px}.section-heading{display:flex;align-items:end;justify-content:space-between;gap:30px;margin-bottom:42px}.section-tag{color:#d3692c;font-size:11px;font-weight:900;letter-spacing:.03em}.section-heading h2,.features-intro h2{margin:11px 0 0;font-size:clamp(36px,4vw,55px);line-height:1.4;font-weight:900;letter-spacing:-.05em}.section-heading h2 span,.features-intro h2 span{color:#e57730}.section-heading>p{max-width:360px;margin:0 0 6px;color:#657482;font-size:14px;line-height:2}.role-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.role-card{min-height:323px;display:flex;flex-direction:column;justify-content:space-between;padding:24px;text-decoration:none;color:#10283c;border:1px solid #e0e4e3;background:#fff;position:relative;overflow:hidden;transition:transform .22s,box-shadow .22s,border-color .22s}.role-card:before{content:'';position:absolute;inset:auto 0 0;height:4px;background:var(--role)}.role-card:hover{transform:translateY(-7px);box-shadow:0 18px 40px rgba(12,35,54,.12);border-color:var(--role)}.role-orange{--role:#e87a2e;--role-bg:#fff1e5}.role-blue{--role:#2e7596;--role-bg:#e8f2f7}.role-green{--role:#2d8769;--role-bg:#e4f2eb}.role-purple{--role:#826b9c;--role-bg:#f0ebf6}.role-top{display:flex;align-items:center;justify-content:space-between;color:#778692;font-size:10px;font-weight:900;letter-spacing:.05em}.role-top svg{color:var(--role)}.role-icon{width:72px;height:72px;display:grid;place-items:center;background:var(--role-bg);color:var(--role);border-radius:19px}.role-card h3{margin:0;font-size:24px;font-weight:900}.role-card p{min-height:52px;margin:9px 0 0;color:#697a86;font-size:11px;line-height:1.9}.role-link{display:flex;align-items:center;justify-content:space-between;border-top:1px solid #e8edec;padding-top:15px;color:var(--role);font-size:11px;font-weight:900}.roles-foot{display:flex;align-items:center;justify-content:center;gap:8px;margin-top:25px;color:#697a86;font-size:11px;font-weight:700}.roles-foot svg{color:#2d8769;flex:none}
.features-section{background:#0b2a3d;color:white}.features-layout{display:grid;grid-template-columns:42% 58%;min-height:525px}.features-intro{position:relative;overflow:hidden;padding:83px 45px 65px 0;border-left:1px solid rgba(255,255,255,.13)}.features-intro .section-tag{color:#f28b41}.features-intro h2{font-size:clamp(46px,5vw,70px);line-height:1.25}.features-intro>p{max-width:370px;margin:22px 0;color:#bdd1db;font-size:13px;line-height:2.15}.text-link{display:inline-flex;align-items:center;gap:14px;color:#f6a05d;text-decoration:none;font-size:12px;font-weight:900}.feature-ball{position:absolute;left:-42px;bottom:-44px;color:rgba(255,255,255,.06);transform:rotate(-25deg)}.feature-list{padding:67px 55px 67px 0}.feature-item{display:grid;grid-template-columns:34px 58px 1fr 20px;align-items:center;gap:21px;min-height:128px;border-bottom:1px solid rgba(255,255,255,.14)}.feature-item:last-child{border-bottom:0}.feature-index{align-self:start;padding-top:32px;color:#f28b41;font-size:11px;font-weight:900}.feature-icon{width:54px;height:54px;display:grid;place-items:center;border:1px solid rgba(255,255,255,.2);color:#f49c57}.feature-item h3{margin:0 0 8px;font-size:17px;font-weight:900}.feature-item p{max-width:440px;margin:0;color:#b8cad3;font-size:11px;line-height:1.9}.feature-arrow{color:#698897}
.flow-section{padding-block:110px 115px}.flow-heading{margin-bottom:55px}.flow-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:30px}.flow-step{position:relative}.flow-step>span{width:52px;height:52px;display:grid;place-items:center;background:#e77d34;color:#10283c;font-size:21px;font-weight:900}.flow-line{position:absolute;right:66px;left:-17px;top:25px;border-top:1px dashed #a6b4b9}.flow-step:last-child .flow-line{display:none}.flow-step h3{margin:23px 0 8px;font-size:19px;font-weight:900}.flow-step p{max-width:290px;margin:0;color:#687987;font-size:12px;line-height:2}.closing-section{background:#e97e33;color:#0b2c40}.closing-inner{position:relative;min-height:335px;display:flex;align-items:center;justify-content:space-between;gap:30px;overflow:hidden}.closing-decoration{position:absolute;top:-50px;left:28%;color:rgba(255,255,255,.21);transform:rotate(-20deg);pointer-events:none}.closing-inner>div:not(.closing-decoration),.closing-inner>a{position:relative;z-index:1}.closing-inner .section-tag{color:#7e3618}.closing-inner h2{margin:9px 0;font-size:clamp(48px,5vw,71px);line-height:1.15;font-weight:900;letter-spacing:-.05em}.closing-inner h2 em{font-style:normal;color:white}.closing-inner p{font-size:13px;font-weight:700}.closing-inner .button-orange{background:#0b2a3d;color:#fff;min-width:220px}.closing-inner .button-orange:hover{background:#123f58}.landing-footer{background:#071c2a;color:#b8cbd4}.footer-inner{min-height:95px;display:flex;align-items:center;justify-content:space-between;gap:20px;font-size:11px}.footer-brand{color:#fff;font-size:15px;font-weight:900}.footer-brand svg{color:#f28b41}.footer-inner>a:last-child{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none;font-weight:800}
@media(max-width:1050px){.role-grid{grid-template-columns:repeat(2,1fr)}.role-card{min-height:275px}.features-layout{grid-template-columns:40% 60%}.feature-list{padding-right:30px}.features-intro{padding-right:0}.hero-copy{width:60%}}
@media(max-width:700px){.landing-container{width:min(100% - 36px,1280px)}.landing-header{height:68px}.header-inner{gap:12px}.brand-symbol{width:38px;height:38px}.brand-symbol svg{width:23px}.brand-copy strong{font-size:15px}.brand-copy small{font-size:7px}.desktop-nav,.header-cta{display:none}.mobile-menu-button{display:grid;place-items:center;margin-right:auto;width:40px;height:40px;border:1px solid rgba(255,255,255,.35);background:transparent;color:#fff}.mobile-nav{display:grid;gap:0;background:#0a2537;padding:10px 18px 18px;box-shadow:0 12px 25px rgba(0,0,0,.2)}.mobile-nav a{padding:12px 8px;border-bottom:1px solid rgba(255,255,255,.1);color:#fff;text-decoration:none;font-size:12px;font-weight:800}.hero{min-height:760px;align-items:flex-end}.hero-image{background-position:37% center}.hero-shade{background:linear-gradient(0deg,#081d2e 0%,rgba(6,25,40,.95) 15%,rgba(5,23,37,.52) 53%,rgba(5,23,37,.07) 100%),linear-gradient(90deg,rgba(5,23,37,.35),transparent)}.hero-content{padding-top:0;padding-bottom:104px}.hero-copy{width:100%}.hero h1{font-size:clamp(48px,12vw,70px);margin:15px 0 13px}.hero-copy>p{max-width:420px;font-size:12px;line-height:2}.eyebrow{font-size:10px}.hero-actions{gap:9px;margin-top:24px}.button-orange,.button-ghost{min-height:48px;gap:9px;padding:0 15px;font-size:10px}.hero-side-note{display:none}.hero-bottom{bottom:20px;font-size:8px}.stripe{min-height:48px;gap:20px;font-size:10px}.roles-section,.flow-section{padding-block:70px}.section-heading{display:block;margin-bottom:27px}.section-heading h2,.features-intro h2{font-size:36px}.section-heading>p{margin-top:9px;font-size:11px}.role-grid{gap:9px}.role-card{min-height:260px;padding:15px}.role-icon{width:53px;height:53px;border-radius:14px}.role-icon svg{width:27px}.role-top{font-size:8px}.role-card h3{font-size:18px}.role-card p{font-size:9px;min-height:57px}.role-link{font-size:9px;gap:5px}.role-link svg{width:14px;flex:none}.roles-foot{align-items:flex-start;font-size:9px;line-height:1.8}.features-layout{grid-template-columns:1fr}.features-intro{padding:60px 0 18px;border-left:0}.features-intro h2{font-size:44px}.features-intro>p{font-size:11px}.feature-ball{left:-20px;bottom:-60px}.feature-list{padding:0 0 52px}.feature-item{grid-template-columns:22px 43px 1fr;gap:10px;min-height:118px}.feature-index{padding-top:27px}.feature-icon{width:42px;height:42px}.feature-icon svg{width:21px}.feature-item h3{font-size:13px}.feature-item p{font-size:9px}.feature-arrow{display:none}.flow-heading{margin-bottom:32px}.flow-grid{grid-template-columns:1fr;gap:22px}.flow-step{padding-right:70px;min-height:72px}.flow-step>span{position:absolute;right:0;top:0;width:43px;height:43px;font-size:17px}.flow-line{right:21px;top:54px;bottom:-16px;left:auto;border-top:0;border-right:1px dashed #a6b4b9}.flow-step h3{margin:0 0 5px;font-size:15px}.flow-step p{font-size:10px}.closing-inner{min-height:365px;display:block;padding-block:54px}.closing-inner h2{font-size:50px}.closing-inner p{font-size:11px}.closing-inner .button-orange{margin-top:22px;min-width:190px}.closing-decoration{left:-80px;top:35px}.footer-inner{min-height:80px;flex-wrap:wrap;gap:7px;padding-block:17px}.footer-inner>span{display:none}}
@media(max-width:390px){.role-grid{grid-template-columns:1fr}.role-card{min-height:215px}.role-card p{min-height:0}.hero h1{font-size:45px}.hero-actions{align-items:stretch}.hero-actions a{flex:1}.hero-bottom>a{display:none}}
@media(prefers-reduced-motion:reduce){.role-card,.button-orange,.button-ghost,.header-cta{transition:none}}
.hero h1{font-size:clamp(42px,4.8vw,72px);line-height:1.42;letter-spacing:0;font-weight:800}
@media(max-width:700px){.hero h1{font-size:clamp(38px,8vw,54px);line-height:1.45}}
@media(max-width:390px){.hero h1{font-size:36px}}
</style>
