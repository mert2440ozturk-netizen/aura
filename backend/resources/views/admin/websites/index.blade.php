@extends('layouts.admin')

@section('title', 'Website Audit | Aura Admin')
@section('page-title', 'Website Audit')

@section('content')
    <section class="space-y-6">
        <div
            class="flex flex-col justify-between gap-4 rounded-2xl
                   bg-white p-6 shadow-sm lg:flex-row lg:items-center"
        >
            <div>
                <p class="text-sm font-semibold text-blue-600">
                    Website Audit Modülü
                </p>

                <h2 class="mt-1 text-2xl font-bold text-slate-900">
                    Website Ekleme ve Canlı Tarama
                </h2>

                <p class="mt-2 max-w-2xl text-sm text-slate-500">
                    Bir website ekleyin, güvenli taramayı başlatın ve
                    ilerleme durumunu bu ekrandan canlı olarak takip edin.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <span
                    id="session-badge"
                    class="rounded-full bg-red-100 px-3 py-1
                           text-xs font-semibold text-red-700"
                >
                    Oturum kapalı
                </span>

                <button
                    id="logout-button"
                    type="button"
                    class="hidden rounded-xl border border-slate-200
                           bg-white px-4 py-2 text-sm font-semibold
                           text-slate-700 transition hover:bg-slate-50"
                >
                    Çıkış Yap
                </button>
            </div>
        </div>

        <div id="global-message" class="hidden" role="alert"></div>

        <div
            id="login-panel"
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
        >
            <div class="max-w-xl">
                <h3 class="text-lg font-bold text-slate-900">
                    API Oturumu Aç
                </h3>

                <p class="mt-1 text-sm text-slate-500">
                    Website taramalarına erişmek için mevcut kullanıcı
                    hesabınızla giriş yapın.
                </p>

                <form id="login-form" class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            for="email"
                            class="mb-1.5 block text-sm font-semibold text-slate-700"
                        >
                            E-posta
                        </label>

                        <input
                            id="email"
                            name="email"
                            type="email"
                            autocomplete="email"
                            required
                            class="w-full rounded-xl border border-slate-300
                                   px-4 py-3 text-sm outline-none transition
                                   focus:border-blue-500 focus:ring-4
                                   focus:ring-blue-100"
                            placeholder="ornek@example.com"
                        >
                    </div>

                    <div>
                        <label
                            for="password"
                            class="mb-1.5 block text-sm font-semibold text-slate-700"
                        >
                            Şifre
                        </label>

                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            class="w-full rounded-xl border border-slate-300
                                   px-4 py-3 text-sm outline-none transition
                                   focus:border-blue-500 focus:ring-4
                                   focus:ring-blue-100"
                            placeholder="••••••••"
                        >
                    </div>

                    <button
                        id="login-button"
                        type="submit"
                        class="rounded-xl bg-[#14213d] px-5 py-3
                               text-sm font-bold text-white transition
                               hover:bg-[#1d315c] sm:col-span-2"
                    >
                        Giriş Yap
                    </button>
                </form>
            </div>
        </div>

        <div id="website-application" class="hidden space-y-6">
            <div class="grid gap-6 xl:grid-cols-[minmax(0,420px)_minmax(0,1fr)]">
                <div
                    class="rounded-2xl border border-slate-200
                           bg-white p-6 shadow-sm"
                >
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-blue-600">
                            Yeni Website
                        </p>

                        <h3 class="mt-1 text-lg font-bold text-slate-900">
                            Website Bilgileri
                        </h3>
                    </div>

                    <form id="website-form" class="mt-5 space-y-4" novalidate>
                        <div>
                            <label
                                for="website-name"
                                class="mb-1.5 block text-sm font-semibold text-slate-700"
                            >
                                Website adı
                            </label>

                            <input
                                id="website-name"
                                name="name"
                                type="text"
                                maxlength="150"
                                required
                                class="w-full rounded-xl border border-slate-300
                                       px-4 py-3 text-sm outline-none transition
                                       focus:border-blue-500 focus:ring-4
                                       focus:ring-blue-100"
                                placeholder="Örn. Python Resmi Sitesi"
                            >
                        </div>

                        <div>
                            <label
                                for="base-url"
                                class="mb-1.5 block text-sm font-semibold text-slate-700"
                            >
                                Başlangıç URL'si
                            </label>

                            <input
                                id="base-url"
                                name="base_url"
                                type="url"
                                maxlength="2048"
                                required
                                class="w-full rounded-xl border border-slate-300
                                       px-4 py-3 text-sm outline-none transition
                                       focus:border-blue-500 focus:ring-4
                                       focus:ring-blue-100"
                                placeholder="https://www.example.com"
                            >

                            <p
                                id="url-error"
                                class="mt-1.5 hidden text-xs font-semibold text-red-600"
                            ></p>

                            <p class="mt-1.5 text-xs text-slate-500">
                                Yalnızca herkese açık HTTP/HTTPS adresleri kabul edilir.
                            </p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-3 xl:grid-cols-1 2xl:grid-cols-3">
                            <div>
                                <label
                                    for="max-pages"
                                    class="mb-1.5 block text-xs font-semibold text-slate-700"
                                >
                                    Sayfa limiti
                                </label>

                                <input
                                    id="max-pages"
                                    name="max_pages"
                                    type="number"
                                    min="1"
                                    max="100"
                                    value="10"
                                    required
                                    class="w-full rounded-xl border border-slate-300
                                           px-3 py-2.5 text-sm outline-none
                                           focus:border-blue-500 focus:ring-4
                                           focus:ring-blue-100"
                                >
                            </div>

                            <div>
                                <label
                                    for="request-delay"
                                    class="mb-1.5 block text-xs font-semibold text-slate-700"
                                >
                                    Gecikme (ms)
                                </label>

                                <input
                                    id="request-delay"
                                    name="request_delay_ms"
                                    type="number"
                                    min="100"
                                    max="10000"
                                    value="300"
                                    required
                                    class="w-full rounded-xl border border-slate-300
                                           px-3 py-2.5 text-sm outline-none
                                           focus:border-blue-500 focus:ring-4
                                           focus:ring-blue-100"
                                >
                            </div>

                            <div>
                                <label
                                    for="timeout-seconds"
                                    class="mb-1.5 block text-xs font-semibold text-slate-700"
                                >
                                    Zaman aşımı
                                </label>

                                <input
                                    id="timeout-seconds"
                                    name="timeout_seconds"
                                    type="number"
                                    min="1"
                                    max="30"
                                    value="10"
                                    required
                                    class="w-full rounded-xl border border-slate-300
                                           px-3 py-2.5 text-sm outline-none
                                           focus:border-blue-500 focus:ring-4
                                           focus:ring-blue-100"
                                >
                            </div>
                        </div>

                        <button
                            id="website-submit-button"
                            type="submit"
                            class="w-full rounded-xl bg-blue-600 px-5 py-3
                                   text-sm font-bold text-white transition
                                   hover:bg-blue-700 disabled:cursor-not-allowed
                                   disabled:opacity-60"
                        >
                            Website Ekle
                        </button>
                    </form>
                </div>

                <div
                    class="rounded-2xl border border-slate-200
                           bg-white p-6 shadow-sm"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-blue-600">
                                Kayıtlı Siteler
                            </p>

                            <h3 class="mt-1 text-lg font-bold text-slate-900">
                                Website Listesi
                            </h3>
                        </div>

                        <span
                            id="website-count"
                            class="rounded-full bg-slate-100 px-3 py-1
                                   text-xs font-bold text-slate-600"
                        >
                            0 site
                        </span>
                    </div>

                    <div
                        id="websites-loading"
                        class="mt-5 rounded-xl bg-slate-50 p-5
                               text-center text-sm text-slate-500"
                    >
                        Websiteler yükleniyor...
                    </div>

                    <div
                        id="websites-empty"
                        class="mt-5 hidden rounded-xl border border-dashed
                               border-slate-300 p-8 text-center"
                    >
                        <p class="font-semibold text-slate-700">
                            Henüz website eklenmedi.
                        </p>

                        <p class="mt-1 text-sm text-slate-500">
                            İlk website kaydınızı soldaki formdan oluşturun.
                        </p>
                    </div>

                    <div
                        id="website-list"
                        class="mt-5 grid max-h-[430px] gap-3 overflow-y-auto pr-1"
                    ></div>
                </div>
            </div>

            <div
                id="audit-panel"
                class="hidden rounded-2xl border border-slate-200
                       bg-white p-6 shadow-sm"
            >
                <div
                    class="flex flex-col justify-between gap-4
                           border-b border-slate-100 pb-5
                           lg:flex-row lg:items-center"
                >
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3
                                id="active-website-name"
                                class="text-xl font-bold text-slate-900"
                            ></h3>

                            <span
                                id="scan-status-badge"
                                class="rounded-full bg-slate-100 px-3 py-1
                                       text-xs font-bold text-slate-600"
                            >
                                Tarama yok
                            </span>
                        </div>

                        <a
                            id="active-website-url"
                            href="#"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-1 block break-all text-sm text-blue-600
                                   hover:underline"
                        ></a>
                    </div>

                    <button
                        id="start-scan-button"
                        type="button"
                        class="rounded-xl bg-[#14213d] px-5 py-3
                               text-sm font-bold text-white transition
                               hover:bg-[#1d315c] disabled:cursor-not-allowed
                               disabled:opacity-60"
                    >
                        Taramayı Başlat
                    </button>
                </div>

                <div class="mt-6">
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div
                            id="scan-progress-bar"
                            class="h-full w-0 rounded-full bg-blue-600
                                   transition-all duration-500"
                        ></div>
                    </div>

                    <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                        <div
                            data-scan-step="0"
                            class="scan-step rounded-xl border border-slate-200 p-4"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="scan-step-icon grid size-9 shrink-0
                                           place-items-center rounded-full
                                           bg-slate-100 text-sm font-bold text-slate-500"
                                >1</span>

                                <div>
                                    <strong class="block text-sm text-slate-800">
                                        Kuyruk oluşturuldu
                                    </strong>
                                    <span class="scan-step-detail text-xs text-slate-500">
                                        Tarama bekleniyor
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div
                            data-scan-step="1"
                            class="scan-step rounded-xl border border-slate-200 p-4"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="scan-step-icon grid size-9 shrink-0
                                           place-items-center rounded-full
                                           bg-slate-100 text-sm font-bold text-slate-500"
                                >2</span>

                                <div>
                                    <strong class="block text-sm text-slate-800">
                                        Website erişimi
                                    </strong>
                                    <span class="scan-step-detail text-xs text-slate-500">
                                        Bağlantı kontrolü
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div
                            data-scan-step="2"
                            class="scan-step rounded-xl border border-slate-200 p-4"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="scan-step-icon grid size-9 shrink-0
                                           place-items-center rounded-full
                                           bg-slate-100 text-sm font-bold text-slate-500"
                                >3</span>

                                <div>
                                    <strong class="block text-sm text-slate-800">
                                        Sayfalar keşfedildi
                                    </strong>
                                    <span
                                        id="pages-discovered-detail"
                                        class="scan-step-detail text-xs text-slate-500"
                                    >
                                        Sonuç bekleniyor
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div
                            data-scan-step="3"
                            class="scan-step rounded-xl border border-slate-200 p-4"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="scan-step-icon grid size-9 shrink-0
                                           place-items-center rounded-full
                                           bg-slate-100 text-sm font-bold text-slate-500"
                                >4</span>

                                <div>
                                    <strong class="block text-sm text-slate-800">
                                        Analizler
                                    </strong>
                                    <span class="scan-step-detail text-xs text-slate-500">
                                        Performans analiz ediliyor
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p
                        id="scan-status-message"
                        class="mt-4 text-sm font-medium text-slate-600"
                    >
                        Bu website için henüz tarama başlatılmadı.
                    </p>

                    <div
                        id="scan-error"
                        class="mt-4 hidden rounded-xl border border-red-200
                               bg-red-50 p-4 text-sm font-semibold text-red-700"
                    ></div>
                </div>

                <div
                    id="score-panel"
                    class="mt-8 hidden border-t border-slate-100 pt-6"
                >
                    <div class="flex flex-col justify-between gap-3 md:flex-row md:items-end">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">
                                Audit Sonucu
                            </p>

                            <h4 class="mt-1 text-lg font-bold text-slate-900">
                                Genel ve Kategori Skorları
                            </h4>
                        </div>

                        <p id="scan-completed-at" class="text-xs text-slate-500"></p>
                    </div>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                        <div
                            class="rounded-2xl bg-[#14213d] p-5 text-white
                                   sm:col-span-2 xl:col-span-1"
                        >
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-300">
                                Genel Skor
                            </span>

                            <div class="mt-3 flex items-end gap-1">
                                <strong id="overall-score" class="text-5xl font-black">--</strong>
                                <span class="pb-1 text-sm text-slate-300">/100</span>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 p-5">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">
                                SEO
                            </span>
                            <strong id="seo-score" class="mt-3 block text-3xl font-black text-slate-900">--</strong>
                        </div>

                        <div class="rounded-2xl border border-slate-200 p-5">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">
                                Security
                            </span>
                            <strong id="security-score" class="mt-3 block text-3xl font-black text-slate-900">--</strong>
                        </div>

                        <div class="rounded-2xl border border-slate-200 p-5">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">
                                Performance
                            </span>
                            <strong id="performance-score" class="mt-3 block text-3xl font-black text-slate-900">--</strong>
                        </div>

                        <div class="rounded-2xl border border-slate-200 p-5">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">
                                Accessibility
                            </span>
                            <strong id="accessibility-score" class="mt-3 block text-3xl font-black text-slate-900">--</strong>
                        </div>
                    </div>

                    <p
                        id="score-note"
                        class="mt-4 rounded-xl bg-amber-50 px-4 py-3
                               text-sm font-medium text-amber-800"
                    ></p>
                </div>

                <div
                    id="audit-insights-panel"
                    class="mt-8 hidden border-t border-slate-100 pt-6"
                >
                    <div
                        class="flex flex-col justify-between gap-3
               md:flex-row md:items-end"
                    >
                        <div>
                            <p
                                class="text-xs font-bold uppercase
                       tracking-wider text-blue-600"
                            >
                                Audit History
                            </p>

                            <h4 class="mt-1 text-lg font-bold text-slate-900">
                                Skor Geçmişi ve Teknik Bulgular
                            </h4>
                        </div>

                        <p
                            id="audit-history-status"
                            class="text-xs text-slate-500"
                        >
                            Audit kayıtları yükleniyor...
                        </p>
                    </div>

                    <div class="mt-5 grid gap-5 xl:grid-cols-2">
                        <div
                            class="rounded-2xl border border-slate-200
                   bg-slate-50 p-5"
                        >
                            <h5 class="text-sm font-bold text-slate-800">
                                Zaman İçindeki Skor Değişimi
                            </h5>

                            <div class="mt-4 h-72">
                                <canvas id="audit-history-chart"></canvas>
                            </div>
                        </div>

                        <div
                            class="rounded-2xl border border-slate-200
                   bg-slate-50 p-5"
                        >
                            <h5 class="text-sm font-bold text-slate-800">
                                AI Genel Değerlendirmesi
                            </h5>

                            <p
                                id="audit-ai-assessment"
                                class="mt-4 text-sm leading-6 text-slate-600"
                            >
                                Henüz bir AI değerlendirmesi bulunmuyor.
                            </p>

                            <div class="mt-5">
                                <h6
                                    class="text-xs font-bold uppercase
                           tracking-wider text-slate-500"
                                >
                                    Öncelikli Öneriler
                                </h6>

                                <ul
                                    id="audit-recommendations"
                                    class="mt-3 grid gap-2"
                                ></ul>
                            </div>
                            <div
                                class="mt-5 border-t border-slate-200 pt-5"
                            >
                                <h6
                                    class="text-xs font-bold uppercase
               tracking-wider text-slate-500"
                                >
                                    Teknik Ölçümler
                                </h6>

                                <div
                                    id="audit-metrics"
                                    class="mt-3 grid gap-2 sm:grid-cols-2"
                                ></div>

                                <p
                                    id="audit-metrics-empty"
                                    class="mt-3 hidden text-sm text-slate-500"
                                >
                                    Bu audit için ölçüm bulunamadı.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div
                        class="mt-5 rounded-2xl border border-slate-200
               bg-white p-5"
                    >
                        <div
                            class="flex flex-col justify-between gap-4
                   lg:flex-row lg:items-end"
                        >
                            <div>
                                <h5 class="text-sm font-bold text-slate-800">
                                    Tespit Edilen Sorunlar
                                </h5>

                                <p class="mt-1 text-xs text-slate-500">
                                    Sorunları önem derecesine ve kategoriye
                                    göre filtreleyebilirsiniz.
                                </p>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <label class="text-xs font-semibold text-slate-600">
                                    Önem Derecesi

                                    <select
                                        id="audit-severity-filter"
                                        class="mt-1 block w-full rounded-lg
                               border border-slate-200 bg-white
                               px-3 py-2 text-sm"
                                    >
                                        <option value="">Tümü</option>
                                        <option value="critical">Critical</option>
                                        <option value="high">High</option>
                                        <option value="medium">Medium</option>
                                        <option value="low">Low</option>
                                    </select>
                                </label>

                                <label class="text-xs font-semibold text-slate-600">
                                    Kategori

                                    <select
                                        id="audit-category-filter"
                                        class="mt-1 block w-full rounded-lg
                               border border-slate-200 bg-white
                               px-3 py-2 text-sm"
                                    >
                                        <option value="">Tümü</option>
                                        <option value="seo">SEO</option>
                                        <option value="security">Security</option>
                                        <option value="performance">Performance</option>
                                        <option value="accessibility">Accessibility</option>
                                    </select>
                                </label>
                            </div>
                        </div>

                        <div
                            id="audit-issues-list"
                            class="mt-5 grid gap-3"
                        ></div>

                        <p
                            id="audit-issues-empty"
                            class="mt-5 hidden rounded-xl bg-slate-50
                   p-5 text-center text-sm text-slate-500"
                        >
                            Seçilen filtrelere uygun sorun bulunamadı.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            'use strict';

            const TOKEN_KEY = 'aura_document_token';
            const ACTIVE_WEBSITE_KEY = 'aura_active_website_id';
            const POLLING_INTERVAL = 3000;
            const ACTIVE_STATUSES = ['pending', 'crawling', 'analyzing'];

            let websites = [];
            let activeWebsiteId = null;
            let latestScan = null;
            let pollingTimer = null;
            let scanRequestRunning = false;

            const loginPanel = document.getElementById('login-panel');
            const loginForm = document.getElementById('login-form');
            const loginButton = document.getElementById('login-button');
            const websiteApplication = document.getElementById('website-application');
            const sessionBadge = document.getElementById('session-badge');
            const logoutButton = document.getElementById('logout-button');
            const globalMessage = document.getElementById('global-message');
            const websiteForm = document.getElementById('website-form');
            const websiteSubmitButton = document.getElementById('website-submit-button');
            const baseUrlInput = document.getElementById('base-url');
            const urlError = document.getElementById('url-error');
            const websitesLoading = document.getElementById('websites-loading');
            const websitesEmpty = document.getElementById('websites-empty');
            const websiteList = document.getElementById('website-list');
            const websiteCount = document.getElementById('website-count');
            const auditPanel = document.getElementById('audit-panel');
            const activeWebsiteName = document.getElementById('active-website-name');
            const activeWebsiteUrl = document.getElementById('active-website-url');
            const startScanButton = document.getElementById('start-scan-button');
            const scanStatusBadge = document.getElementById('scan-status-badge');
            const scanProgressBar = document.getElementById('scan-progress-bar');
            const scanStatusMessage = document.getElementById('scan-status-message');
            const scanError = document.getElementById('scan-error');
            const pagesDiscoveredDetail = document.getElementById('pages-discovered-detail');
            const scorePanel = document.getElementById('score-panel');
            const scoreNote = document.getElementById('score-note');

            function getToken() {
                return sessionStorage.getItem(TOKEN_KEY);
            }

            function escapeHtml(value) {
                const element = document.createElement('div');
                element.textContent = String(value ?? '');
                return element.innerHTML;
            }

            function showMessage(message, type = 'success') {
                const styles = {
                    success: 'border-emerald-200 bg-emerald-50 text-emerald-700',
                    error: 'border-red-200 bg-red-50 text-red-700',
                    info: 'border-blue-200 bg-blue-50 text-blue-700',
                };

                globalMessage.textContent = message;
                globalMessage.className =
                    'rounded-xl border px-4 py-3 text-sm font-semibold ' +
                    (styles[type] ?? styles.info);
            }

            function firstError(data, fallback) {
                if (data?.errors && typeof data.errors === 'object') {
                    const first = Object.values(data.errors).flat()[0];

                    if (first) {
                        return first;
                    }
                }

                return data?.message || fallback;
            }

            async function parseResponse(response) {
                const text = await response.text();

                if (!text) {
                    return {};
                }

                try {
                    return JSON.parse(text);
                } catch {
                    return {message: text};
                }
            }

            async function apiRequest(path, options = {}) {
                const token = getToken();
                const headers = new Headers(options.headers || {});

                headers.set('Accept', 'application/json');

                if (token) {
                    headers.set('Authorization', `Bearer ${token}`);
                }

                if (options.body && !(options.body instanceof FormData)) {
                    headers.set('Content-Type', 'application/json');
                }

                const response = await fetch(path, {
                    ...options,
                    headers,
                });

                const data = await parseResponse(response);

                if (response.status === 401) {
                    showLoginPanel('Oturum süreniz sona erdi. Tekrar giriş yapın.');
                    throw new Error('Oturum doğrulanamadı.');
                }

                if (!response.ok) {
                    throw new Error(firstError(data, 'İşlem tamamlanamadı.'));
                }

                return data;
            }

            function showAuthenticatedApplication() {
                loginPanel.classList.add('hidden');
                websiteApplication.classList.remove('hidden');
                sessionBadge.textContent = 'Oturum açık';
                sessionBadge.className =
                    'rounded-full bg-emerald-100 px-3 py-1 ' +
                    'text-xs font-semibold text-emerald-700';
                logoutButton.classList.remove('hidden');
            }

            function showLoginPanel(message = null) {
                stopPolling();
                sessionStorage.removeItem(TOKEN_KEY);
                loginPanel.classList.remove('hidden');
                websiteApplication.classList.add('hidden');
                sessionBadge.textContent = 'Oturum kapalı';
                sessionBadge.className =
                    'rounded-full bg-red-100 px-3 py-1 ' +
                    'text-xs font-semibold text-red-700';
                logoutButton.classList.add('hidden');

                if (message) {
                    showMessage(message, 'error');
                }
            }

            function isPrivateIpv4(hostname) {
                const parts = hostname.split('.');

                if (parts.length !== 4) {
                    return false;
                }

                const numbers = parts.map(Number);

                if (numbers.some((part) => !Number.isInteger(part) || part < 0 || part > 255)) {
                    return false;
                }

                const [first, second] = numbers;

                return first === 0
                    || first === 10
                    || first === 127
                    || (first === 100 && second >= 64 && second <= 127)
                    || (first === 169 && second === 254)
                    || (first === 172 && second >= 16 && second <= 31)
                    || (first === 192 && second === 168)
                    || (first === 198 && (second === 18 || second === 19))
                    || first >= 224;
            }

            function validateUrlValue(value) {
                if (!value.trim()) {
                    return 'Website URL alanı zorunludur.';
                }

                let parsed;

                try {
                    parsed = new URL(value.trim());
                } catch {
                    return 'Geçerli bir URL girin. Örnek: https://example.com';
                }

                if (!['http:', 'https:'].includes(parsed.protocol)) {
                    return 'Yalnızca HTTP veya HTTPS adresleri kullanılabilir.';
                }

                if (parsed.username || parsed.password) {
                    return 'Kullanıcı bilgisi içeren URL adreslerine izin verilmez.';
                }

                const hostname = parsed.hostname
                    .toLowerCase()
                    .replace(/^\[/, '')
                    .replace(/\]$/, '');

                const blockedName = hostname === 'localhost'
                    || hostname.endsWith('.localhost')
                    || hostname.endsWith('.local')
                    || hostname.endsWith('.internal');

                const blockedIpv6 = hostname === '::1'
                    || hostname === '::'
                    || hostname.startsWith('fc')
                    || hostname.startsWith('fd')
                    || hostname.startsWith('fe8')
                    || hostname.startsWith('fe9')
                    || hostname.startsWith('fea')
                    || hostname.startsWith('feb');

                if (blockedName || blockedIpv6 || isPrivateIpv4(hostname)) {
                    return 'Yerel, özel veya ayrılmış ağ adresleri güvenlik nedeniyle taranamaz.';
                }

                return null;
            }

            function renderUrlValidation() {
                const error = validateUrlValue(baseUrlInput.value);

                if (error) {
                    urlError.textContent = error;
                    urlError.classList.remove('hidden');
                    baseUrlInput.classList.add('border-red-400');
                    return false;
                }

                urlError.textContent = '';
                urlError.classList.add('hidden');
                baseUrlInput.classList.remove('border-red-400');
                return true;
            }

            function activeWebsite() {
                return websites.find((website) => website.id === activeWebsiteId) ?? null;
            }

            function renderWebsiteList() {
                websitesLoading.classList.add('hidden');
                websiteCount.textContent = `${websites.length} site`;

                if (websites.length === 0) {
                    websitesEmpty.classList.remove('hidden');
                    websiteList.innerHTML = '';
                    auditPanel.classList.add('hidden');
                    return;
                }

                websitesEmpty.classList.add('hidden');

                websiteList.innerHTML = websites.map((website) => {
                    const selected = website.id === activeWebsiteId;
                    const stateClass = selected
                        ? 'border-blue-500 bg-blue-50'
                        : 'border-slate-200 bg-white hover:border-blue-300 hover:bg-slate-50';
                    const activityClass = website.is_active
                        ? 'bg-emerald-100 text-emerald-700'
                        : 'bg-slate-100 text-slate-600';
                    const activityText = website.is_active ? 'Aktif' : 'Pasif';

                    return `
                        <button
                            type="button"
                            data-website-id="${website.id}"
                            class="w-full rounded-xl border p-4 text-left transition ${stateClass}"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <strong class="block truncate text-sm text-slate-900">
                                        ${escapeHtml(website.name)}
                                    </strong>
                                    <span class="mt-1 block truncate text-xs text-slate-500">
                                        ${escapeHtml(website.base_url)}
                                    </span>
                                </div>
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold ${activityClass}">
                                    ${activityText}
                                </span>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2 text-[11px] text-slate-500">
                                <span>${website.max_pages} sayfa</span>
                                <span>•</span>
                                <span>${website.timeout_seconds} sn zaman aşımı</span>
                            </div>
                        </button>
                    `;
                }).join('');

                websiteList.querySelectorAll('[data-website-id]').forEach((button) => {
                    button.addEventListener('click', () => {
                        selectWebsite(Number(button.dataset.websiteId));
                    });
                });
            }

            function renderActiveWebsite() {
                const website = activeWebsite();

                if (!website) {
                    auditPanel.classList.add('hidden');
                    return;
                }

                auditPanel.classList.remove('hidden');
                activeWebsiteName.textContent = website.name;
                activeWebsiteUrl.textContent = website.base_url;
                activeWebsiteUrl.href = website.base_url;
                startScanButton.disabled = !website.is_active
                    || ACTIVE_STATUSES.includes(latestScan?.status);
            }

            function statusPresentation(status) {
                const presentations = {
                    pending: {
                        label: 'Kuyrukta',
                        className: 'bg-amber-100 text-amber-700',
                        progress: 15,
                        activeStep: 0,
                        message: 'Tarama görevi kuyruğa alındı.',
                    },
                    crawling: {
                        label: 'Taranıyor',
                        className: 'bg-blue-100 text-blue-700',
                        progress: 50,
                        activeStep: 1,
                        message: 'Website erişimi kontrol ediliyor ve sayfalar keşfediliyor.',
                    },
                    analyzing: {
                        label: 'Analiz ediliyor',
                        className: 'bg-violet-100 text-violet-700',
                        progress: 82,
                        activeStep: 3,
                        message: 'SEO, güvenlik, performans ve erişilebilirlik analiz ediliyor.',
                    },
                    completed: {
                        label: 'Tamamlandı',
                        className: 'bg-emerald-100 text-emerald-700',
                        progress: 100,
                        activeStep: 4,
                        message: 'Website taraması başarıyla tamamlandı.',
                    },
                    failed: {
                        label: 'Başarısız',
                        className: 'bg-red-100 text-red-700',
                        progress: 100,
                        activeStep: latestScan?.crawl_result ? 3 : 1,
                        message: 'Website taraması tamamlanamadı.',
                    },
                };

                return presentations[status] ?? {
                    label: 'Tarama yok',
                    className: 'bg-slate-100 text-slate-600',
                    progress: 0,
                    activeStep: -1,
                    message: 'Bu website için henüz tarama başlatılmadı.',
                };
            }

            function renderSteps(activeStep, status) {
                document.querySelectorAll('.scan-step').forEach((step, index) => {
                    const icon = step.querySelector('.scan-step-icon');
                    const completed = status === 'completed' || index < activeStep;
                    const active = index === activeStep && status !== 'completed';

                    step.className = 'scan-step rounded-xl border p-4 ' + (
                        completed
                            ? 'border-emerald-200 bg-emerald-50'
                            : active
                                ? 'border-blue-300 bg-blue-50'
                                : 'border-slate-200 bg-white'
                    );

                    icon.className = 'scan-step-icon grid size-9 shrink-0 place-items-center ' +
                        'rounded-full text-sm font-bold ' + (
                            completed
                                ? 'bg-emerald-500 text-white'
                                : active
                                    ? 'bg-blue-600 text-white'
                                    : 'bg-slate-100 text-slate-500'
                        );

                    icon.textContent = completed ? '✓' : active ? '…' : String(index + 1);
                });
            }

            function scoreValue(value) {
                const numeric = Number(value);
                return Number.isFinite(numeric)
                    ? String(Math.max(0, Math.min(100, Math.round(numeric))))
                    : '--';
            }

            function renderScores(scan) {
                if (scan?.status !== 'completed') {
                    scorePanel.classList.add('hidden');
                    return;
                }

                scorePanel.classList.remove('hidden');

                const result = scan.analysis_result || {};
                const scores = result.scores || result.category_scores || result;
                const overall = result.overall_score ?? result.general_score;
                const seo = scores.seo ?? result.seo?.score;
                const security = scores.security ?? result.security?.score;
                const performance = scores.performance ?? result.performance?.score;
                const accessibility = scores.accessibility ?? result.accessibility?.score;

                document.getElementById('overall-score').textContent = scoreValue(overall);
                document.getElementById('seo-score').textContent = scoreValue(seo);
                document.getElementById('security-score').textContent = scoreValue(security);
                document.getElementById('performance-score').textContent = scoreValue(performance);
                document.getElementById('accessibility-score').textContent = scoreValue(accessibility);
                document.getElementById('scan-completed-at').textContent = scan.completed_at
                    ? `Tamamlanma: ${new Date(scan.completed_at).toLocaleString('tr-TR')}`
                    : '';

                const hasScores = [overall, seo, security, performance, accessibility]
                    .some((value) => Number.isFinite(Number(value)));

                scoreNote.textContent = hasScores
                    ? 'Skorlar son tamamlanan taramaya aittir.'
                    : 'Tarama tamamlandı. Kategori skorları analiz modülleri çalıştığında burada görüntülenecek.';
                scoreNote.className = hasScores
                    ? 'mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800'
                    : 'mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800';
            }

            function renderScan() {
                const presentation = statusPresentation(latestScan?.status);

                scanStatusBadge.textContent = presentation.label;
                scanStatusBadge.className =
                    'rounded-full px-3 py-1 text-xs font-bold ' + presentation.className;
                scanProgressBar.style.width = `${presentation.progress}%`;
                scanProgressBar.className =
                    'h-full rounded-full transition-all duration-500 ' +
                    (latestScan?.status === 'failed' ? 'bg-red-500' : 'bg-blue-600');
                scanStatusMessage.textContent = presentation.message;
                renderSteps(presentation.activeStep, latestScan?.status);

                const pageCount = latestScan?.pages_discovered
                    ?? latestScan?.crawl_result?.page_count;
                pagesDiscoveredDetail.textContent = Number.isFinite(Number(pageCount))
                    ? `${pageCount} sayfa bulundu`
                    : 'Sonuç bekleniyor';

                if (latestScan?.status === 'failed') {
                    scanError.textContent = latestScan.error_message
                        || 'Tarama sırasında bilinmeyen bir hata oluştu.';
                    scanError.classList.remove('hidden');
                } else {
                    scanError.textContent = '';
                    scanError.classList.add('hidden');
                }

                renderScores(latestScan);
                renderActiveWebsite();
                syncPolling();
            }

            async function selectWebsite(websiteId) {
                if (!websites.some((website) => website.id === websiteId)) {
                    return;
                }

                activeWebsiteId = websiteId;
                localStorage.setItem(ACTIVE_WEBSITE_KEY, String(websiteId));
                latestScan = null;
                renderWebsiteList();
                renderActiveWebsite();
                renderScan();
                await loadScans(false);
            }

            async function loadWebsites() {
                websitesLoading.classList.remove('hidden');

                try {
                    const data = await apiRequest('/api/websites');
                    websites = Array.isArray(data.websites) ? data.websites : [];

                    const storedId = Number(localStorage.getItem(ACTIVE_WEBSITE_KEY));
                    const targetId = websites.some((website) => website.id === storedId)
                        ? storedId
                        : websites[0]?.id ?? null;

                    activeWebsiteId = targetId;

                    if (targetId !== null) {
                        localStorage.setItem(ACTIVE_WEBSITE_KEY, String(targetId));
                    }

                    renderWebsiteList();
                    renderActiveWebsite();

                    if (targetId !== null) {
                        await loadScans(false);
                    }
                } catch (error) {
                    websitesLoading.classList.add('hidden');

                    if (getToken()) {
                        showMessage(error.message, 'error');
                    }
                }
            }

            async function loadScans(silent = true) {
                if (!activeWebsiteId || scanRequestRunning) {
                    return;
                }

                scanRequestRunning = true;

                try {
                    const data = await apiRequest(
                        `/api/websites/${activeWebsiteId}/scans`
                    );
                    latestScan = Array.isArray(data.scans) ? data.scans[0] ?? null : null;
                    renderScan();
                } catch (error) {
                    if (!silent && getToken()) {
                        showMessage(error.message, 'error');
                    }
                } finally {
                    scanRequestRunning = false;
                }
            }

            function startPolling() {
                if (pollingTimer !== null) {
                    return;
                }

                pollingTimer = window.setInterval(() => {
                    loadScans(true);
                }, POLLING_INTERVAL);
            }

            function stopPolling() {
                if (pollingTimer !== null) {
                    window.clearInterval(pollingTimer);
                    pollingTimer = null;
                }
            }

            function syncPolling() {
                if (ACTIVE_STATUSES.includes(latestScan?.status)) {
                    startPolling();
                } else {
                    stopPolling();
                }
            }

            baseUrlInput.addEventListener('input', () => {
                if (baseUrlInput.value.trim()) {
                    renderUrlValidation();
                } else {
                    urlError.classList.add('hidden');
                    baseUrlInput.classList.remove('border-red-400');
                }
            });

            websiteForm.addEventListener('submit', async (event) => {
                event.preventDefault();

                if (!websiteForm.reportValidity() || !renderUrlValidation()) {
                    return;
                }

                const formData = new FormData(websiteForm);
                const payload = {
                    name: formData.get('name').trim(),
                    base_url: formData.get('base_url').trim().replace(/\/$/, ''),
                    max_pages: Number(formData.get('max_pages')),
                    request_delay_ms: Number(formData.get('request_delay_ms')),
                    timeout_seconds: Number(formData.get('timeout_seconds')),
                };

                websiteSubmitButton.disabled = true;
                websiteSubmitButton.textContent = 'Ekleniyor...';

                try {
                    const data = await apiRequest('/api/websites', {
                        method: 'POST',
                        body: JSON.stringify(payload),
                    });

                    websiteForm.reset();
                    document.getElementById('max-pages').value = '10';
                    document.getElementById('request-delay').value = '300';
                    document.getElementById('timeout-seconds').value = '10';
                    showMessage(data.message || 'Website başarıyla eklendi.', 'success');
                    await loadWebsites();

                    if (data.website?.id) {
                        await selectWebsite(data.website.id);
                    }
                } catch (error) {
                    showMessage(error.message, 'error');
                } finally {
                    websiteSubmitButton.disabled = false;
                    websiteSubmitButton.textContent = 'Website Ekle';
                }
            });

            startScanButton.addEventListener('click', async () => {
                const website = activeWebsite();

                if (!website || ACTIVE_STATUSES.includes(latestScan?.status)) {
                    return;
                }

                startScanButton.disabled = true;
                startScanButton.textContent = 'Başlatılıyor...';

                try {
                    const data = await apiRequest(
                        `/api/websites/${website.id}/scan`,
                        {
                            method: 'POST',
                            body: JSON.stringify({}),
                        }
                    );

                    latestScan = data.scan;
                    renderScan();
                    showMessage(data.message || 'Tarama kuyruğa alındı.', 'success');
                } catch (error) {
                    showMessage(error.message, 'error');
                } finally {
                    startScanButton.textContent = 'Taramayı Başlat';
                    renderActiveWebsite();
                }
            });

            loginForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                loginButton.disabled = true;
                loginButton.textContent = 'Giriş yapılıyor...';

                const formData = new FormData(loginForm);

                try {
                    const response = await fetch('/api/login', {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            email: formData.get('email'),
                            password: formData.get('password'),
                        }),
                    });
                    const data = await parseResponse(response);

                    if (!response.ok) {
                        throw new Error(firstError(data, 'Giriş işlemi başarısız.'));
                    }

                    if (!data.token) {
                        throw new Error('API tarafından giriş tokenı döndürülmedi.');
                    }

                    sessionStorage.setItem(TOKEN_KEY, data.token);
                    loginForm.reset();
                    showAuthenticatedApplication();
                    showMessage('Giriş başarıyla tamamlandı.', 'success');
                    await loadWebsites();
                } catch (error) {
                    showMessage(error.message, 'error');
                } finally {
                    loginButton.disabled = false;
                    loginButton.textContent = 'Giriş Yap';
                }
            });

            logoutButton.addEventListener('click', async () => {
                const token = getToken();

                try {
                    if (token) {
                        await fetch('/api/logout', {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                Authorization: `Bearer ${token}`,
                            },
                        });
                    }
                } finally {
                    showLoginPanel();
                    showMessage('Oturum kapatıldı.', 'info');
                }
            });

            window.addEventListener('beforeunload', stopPolling);

            if (getToken()) {
                showAuthenticatedApplication();
                loadWebsites();
            } else {
                showLoginPanel();
            }
        })();
    </script>

    <script
        src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"
    ></script>

    <script>
        (() => {
            'use strict';

            const TOKEN_KEY = 'aura_document_token';
            const ACTIVE_WEBSITE_KEY = 'aura_active_website_id';
            const REFRESH_INTERVAL = 5000;

            let activeAuditWebsiteId = null;
            let activeAuditScanId = null;
            let auditHistorySignature = null;
            let auditRefreshRunning = false;

            const insightsPanel = document.getElementById(
                'audit-insights-panel'
            );

            const historyStatus = document.getElementById(
                'audit-history-status'
            );

            const assessment = document.getElementById(
                'audit-ai-assessment'
            );

            const recommendations = document.getElementById(
                'audit-recommendations'
            );

            const issuesList = document.getElementById(
                'audit-issues-list'
            );

            const issuesEmpty = document.getElementById(
                'audit-issues-empty'
            );

            const metricsList = document.getElementById(
                'audit-metrics'
            );

            const metricsEmpty = document.getElementById(
                'audit-metrics-empty'
            );

            const severityFilter = document.getElementById(
                'audit-severity-filter'
            );

            const categoryFilter = document.getElementById(
                'audit-category-filter'
            );

            function getAuditToken() {
                return sessionStorage.getItem(TOKEN_KEY);
            }

            async function auditApiRequest(path) {
                const token = getAuditToken();

                if (!token) {
                    throw new Error(
                        'Audit verileri için oturum gerekli.'
                    );
                }

                const response = await fetch(path, {
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${token}`,
                    },
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(
                        data.message
                        ?? 'Audit verileri alınamadı.'
                    );
                }

                return data;
            }

            function scoreText(value) {
                const numericValue = Number(value);

                return Number.isFinite(numericValue)
                    ? String(Math.round(numericValue))
                    : '--';
            }

            function formatAuditDate(value) {
                if (!value) {
                    return 'Tarih bilinmiyor';
                }

                return new Date(value).toLocaleDateString(
                    'tr-TR',
                    {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                    }
                );
            }

            function renderAuditScores(data) {
                if (!data.scores) {
                    return;
                }

                const scorePanel = document.getElementById(
                    'score-panel'
                );

                scorePanel.classList.remove('hidden');

                document.getElementById(
                    'overall-score'
                ).textContent = scoreText(
                    data.scores.overall
                );

                document.getElementById(
                    'seo-score'
                ).textContent = scoreText(
                    data.scores.seo
                );

                document.getElementById(
                    'security-score'
                ).textContent = scoreText(
                    data.scores.security
                );

                document.getElementById(
                    'performance-score'
                ).textContent = scoreText(
                    data.scores.performance
                );

                document.getElementById(
                    'accessibility-score'
                ).textContent = scoreText(
                    data.scores.accessibility
                );

                document.getElementById(
                    'scan-completed-at'
                ).textContent = data.scan.completed_at
                    ? (
                        'Tamamlanma: ' +
                        new Date(
                            data.scan.completed_at
                        ).toLocaleString('tr-TR')
                    )
                    : '';

                const scoreNote = document.getElementById(
                    'score-note'
                );

                scoreNote.textContent = (
                    'Skorlar kaydedilmiş son audit ' +
                    'raporuna aittir.'
                );

                scoreNote.className = (
                    'mt-4 rounded-xl bg-emerald-50 ' +
                    'px-4 py-3 text-sm font-medium ' +
                    'text-emerald-800'
                );
            }

            function renderRecommendations(data) {
                recommendations.replaceChildren();

                const items = (
                    data.ai_report
                        ?.priority_recommendations
                    ?? []
                );

                assessment.textContent = (
                    data.ai_report?.general_assessment
                    ?? 'Henüz bir AI değerlendirmesi bulunmuyor.'
                );

                if (!items.length) {
                    const item = document.createElement('li');

                    item.className = (
                        'rounded-lg bg-white px-3 py-2 ' +
                        'text-sm text-slate-500'
                    );

                    item.textContent = (
                        'Öncelikli öneri bulunmuyor.'
                    );

                    recommendations.append(item);
                    return;
                }

                items.forEach((recommendation) => {
                    const item = document.createElement('li');

                    item.className = (
                        'rounded-lg border border-slate-200 ' +
                        'bg-white px-3 py-2 text-sm ' +
                        'text-slate-600'
                    );

                    const code = document.createElement('strong');

                    code.className = (
                        'mb-1 block text-xs text-slate-800'
                    );

                    code.textContent = (
                        recommendation.issue_code
                    );

                    const text = document.createElement('span');

                    text.textContent = (
                        recommendation.recommendation
                    );

                    item.append(code, text);
                    recommendations.append(item);
                });
            }

            function metricValue(metric) {
                const value = (
                    metric.value?.value
                    ?? metric.value
                );

                if (
                    value !== null
                    && typeof value === 'object'
                ) {
                    return JSON.stringify(value);
                }

                return String(value ?? '--');
            }

            function renderMetrics(data) {
                metricsList.replaceChildren();

                const metrics = Array.isArray(data.metrics)
                    ? data.metrics
                    : [];

                metricsEmpty.classList.toggle(
                    'hidden',
                    metrics.length > 0
                );

                metrics.forEach((metric) => {
                    const item = document.createElement('div');

                    item.className = (
                        'rounded-lg border border-slate-200 ' +
                        'bg-white px-3 py-2'
                    );

                    const name = document.createElement('span');

                    name.className = (
                        'block text-xs font-semibold ' +
                        'text-slate-500'
                    );

                    name.textContent = (
                        `${metric.category}: ${metric.key}`
                    );

                    const value = document.createElement('strong');

                    value.className = (
                        'mt-1 block text-sm text-slate-800'
                    );

                    value.textContent = [
                        metricValue(metric),
                        metric.unit,
                    ].filter(Boolean).join(' ');

                    item.append(name, value);
                    metricsList.append(item);
                });
            }

            function severityClass(severity) {
                const classes = {
                    critical: (
                        'bg-red-700 text-white'
                    ),
                    high: (
                        'bg-red-100 text-red-700'
                    ),
                    medium: (
                        'bg-amber-100 text-amber-700'
                    ),
                    low: (
                        'bg-blue-100 text-blue-700'
                    ),
                };

                return (
                    classes[severity]
                    ?? 'bg-slate-100 text-slate-600'
                );
            }

            function renderIssues(data) {
                issuesList.replaceChildren();

                const issues = Array.isArray(data.issues)
                    ? data.issues
                    : [];

                issuesEmpty.classList.toggle(
                    'hidden',
                    issues.length > 0
                );

                issues.forEach((issue) => {
                    const item = document.createElement('article');

                    item.className = (
                        'rounded-xl border border-slate-200 ' +
                        'bg-slate-50 p-4'
                    );

                    const header = document.createElement('div');

                    header.className = (
                        'flex flex-wrap items-center gap-2'
                    );

                    const severity = document.createElement(
                        'span'
                    );

                    severity.className = (
                        'rounded-full px-2.5 py-1 ' +
                        'text-[10px] font-bold uppercase ' +
                        severityClass(issue.severity)
                    );

                    severity.textContent = issue.severity;

                    const category = document.createElement(
                        'span'
                    );

                    category.className = (
                        'rounded-full bg-white px-2.5 py-1 ' +
                        'text-[10px] font-bold uppercase ' +
                        'text-slate-600'
                    );

                    category.textContent = issue.category;

                    const code = document.createElement('strong');

                    code.className = (
                        'text-sm text-slate-800'
                    );

                    code.textContent = issue.code;

                    header.append(
                        severity,
                        category,
                        code
                    );

                    const message = document.createElement('p');

                    message.className = (
                        'mt-3 text-sm text-slate-600'
                    );

                    message.textContent = issue.message;

                    item.append(header, message);

                    if (issue.recommendation) {
                        const recommendation = (
                            document.createElement('p')
                        );

                        recommendation.className = (
                            'mt-2 text-sm font-medium ' +
                            'text-emerald-700'
                        );

                        recommendation.textContent = (
                            'Öneri: ' +
                            issue.recommendation
                        );

                        item.append(recommendation);
                    }

                    if (issue.page_url) {
                        const link = document.createElement('a');

                        link.href = issue.page_url;
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';

                        link.className = (
                            'mt-2 block break-all text-xs ' +
                            'text-blue-600 hover:underline'
                        );

                        link.textContent = issue.page_url;

                        item.append(link);
                    }

                    issuesList.append(item);
                });
            }

            function renderHistoryChart(history) {
                if (typeof Chart === 'undefined') {
                    historyStatus.textContent = (
                        'Grafik kütüphanesi yüklenemedi.'
                    );

                    return;
                }

                const canvas = document.getElementById(
                    'audit-history-chart'
                );

                const existingChart = Chart.getChart(canvas);

                if (existingChart) {
                    existingChart.destroy();
                }

                new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: history.map(
                            (item) => formatAuditDate(
                                item.scanned_at
                            )
                        ),
                        datasets: [
                            {
                                label: 'Genel',
                                data: history.map(
                                    (item) => (
                                        item.overall_score
                                    )
                                ),
                                borderColor: '#0f172a',
                                backgroundColor: '#0f172a',
                                borderWidth: 3,
                            },
                            {
                                label: 'SEO',
                                data: history.map(
                                    (item) => item.seo_score
                                ),
                                borderColor: '#2563eb',
                                backgroundColor: '#2563eb',
                            },
                            {
                                label: 'Security',
                                data: history.map(
                                    (item) => (
                                        item.security_score
                                    )
                                ),
                                borderColor: '#dc2626',
                                backgroundColor: '#dc2626',
                            },
                            {
                                label: 'Performance',
                                data: history.map(
                                    (item) => (
                                        item.performance_score
                                    )
                                ),
                                borderColor: '#f59e0b',
                                backgroundColor: '#f59e0b',
                            },
                            {
                                label: 'Accessibility',
                                data: history.map(
                                    (item) => (
                                        item.accessibility_score
                                    )
                                ),
                                borderColor: '#7c3aed',
                                backgroundColor: '#7c3aed',
                            },
                        ].map((dataset) => ({
                            ...dataset,
                            tension: 0.3,
                            pointRadius: 4,
                            fill: false,
                        })),
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            intersect: false,
                            mode: 'index',
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                            },
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                            },
                        },
                    },
                });
            }

            async function loadAuditDetails() {
                if (!activeAuditScanId) {
                    return;
                }

                const parameters = new URLSearchParams();

                if (severityFilter.value) {
                    parameters.set(
                        'severity',
                        severityFilter.value
                    );
                }

                if (categoryFilter.value) {
                    parameters.set(
                        'category',
                        categoryFilter.value
                    );
                }

                const query = parameters.toString();

                const data = await auditApiRequest(
                    `/api/scans/${activeAuditScanId}` +
                    (query ? `?${query}` : '')
                );

                renderAuditScores(data);
                renderRecommendations(data);
                renderMetrics(data);
                renderIssues(data);
            }

            async function loadAuditHistory(websiteId) {
                const data = await auditApiRequest(
                    `/api/websites/${websiteId}/audit-history`
                );

                const history = Array.isArray(data.history)
                    ? data.history
                    : [];

                if (!history.length) {
                    activeAuditScanId = null;
                    insightsPanel.classList.add('hidden');
                    return;
                }

                insightsPanel.classList.remove('hidden');

                historyStatus.textContent = (
                    `${history.length} audit kaydı`
                );

                const signature = JSON.stringify(history);

                if (signature !== auditHistorySignature) {
                    auditHistorySignature = signature;
                    renderHistoryChart(history);
                }

                activeAuditScanId = (
                    history[history.length - 1].scan_id
                );

                await loadAuditDetails();
            }

            async function refreshAuditInsights() {
                if (auditRefreshRunning) {
                    return;
                }

                const websiteId = Number(
                    localStorage.getItem(
                        ACTIVE_WEBSITE_KEY
                    )
                );

                if (
                    !getAuditToken()
                    || !Number.isInteger(websiteId)
                    || websiteId <= 0
                ) {
                    insightsPanel.classList.add('hidden');
                    return;
                }

                if (websiteId !== activeAuditWebsiteId) {
                    activeAuditWebsiteId = websiteId;
                    activeAuditScanId = null;
                    auditHistorySignature = null;
                    severityFilter.value = '';
                    categoryFilter.value = '';
                }

                auditRefreshRunning = true;

                try {
                    await loadAuditHistory(websiteId);
                } catch (error) {
                    historyStatus.textContent = error.message;
                } finally {
                    auditRefreshRunning = false;
                }
            }

            severityFilter.addEventListener(
                'change',
                () => {
                    loadAuditDetails().catch((error) => {
                        historyStatus.textContent = (
                            error.message
                        );
                    });
                }
            );

            categoryFilter.addEventListener(
                'change',
                () => {
                    loadAuditDetails().catch((error) => {
                        historyStatus.textContent = (
                            error.message
                        );
                    });
                }
            );

            document.getElementById(
                'website-list'
            )?.addEventListener(
                'click',
                () => {
                    window.setTimeout(
                        refreshAuditInsights,
                        150
                    );
                }
            );

            const refreshTimer = window.setInterval(
                refreshAuditInsights,
                REFRESH_INTERVAL
            );

            window.addEventListener(
                'beforeunload',
                () => window.clearInterval(refreshTimer)
            );

            refreshAuditInsights();
        })();
    </script>

@endpush
