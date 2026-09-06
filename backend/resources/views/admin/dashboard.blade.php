@extends('layouts.admin')

@section('title', 'Dashboard | Aura Admin')
@section('page-title', 'Dashboard')

@section('content')
    <section
        class="mb-8 flex flex-col justify-between gap-5
               md:flex-row md:items-end"
    >
        <div>
            <span
                class="text-[10px] font-bold tracking-[0.18em]
                       text-blue-600"
            >
                GENEL BAKIŞ
            </span>

            <h2 class="mt-2 text-2xl font-bold md:text-3xl">
                Tekrar hoş geldiniz, Mert.
            </h2>

            <p class="mt-2 text-sm text-slate-500">
                Sistem verilerini ve denetim sonuçlarını
                bu panelden takip edebilirsiniz.
            </p>
        </div>

        <div
            class="w-fit rounded-xl border border-slate-200
                   bg-white px-4 py-2 text-xs text-slate-500"
        >
            {{ now()->translatedFormat('d F Y') }}
        </div>
    </section>

    @php
        $cards = [
            [
                'key' => 'documents',
                'title' => 'Documents',
                'description' => 'Toplam doküman',
                'icon' => 'DC',
                'color' => 'text-blue-600',
                'background' => 'bg-blue-50',
            ],
            [
                'key' => 'ai_questions',
                'title' => 'AI Questions',
                'description' => 'Sorulan AI sorusu',
                'icon' => 'AI',
                'color' => 'text-purple-600',
                'background' => 'bg-purple-50',
            ],
            [
                'key' => 'websites',
                'title' => 'Websites',
                'description' => 'Kayıtlı web sitesi',
                'icon' => 'WB',
                'color' => 'text-emerald-600',
                'background' => 'bg-emerald-50',
            ],
            [
                'key' => 'audits',
                'title' => 'Audits',
                'description' => 'Denetim kaydı',
                'icon' => 'AU',
                'color' => 'text-orange-600',
                'background' => 'bg-orange-50',
            ],
        ];
    @endphp

    <section
        class="grid grid-cols-1 gap-5
               sm:grid-cols-2 xl:grid-cols-4"
    >
        @foreach ($cards as $card)
            <article
                class="rounded-2xl border border-slate-200
                       bg-white p-6 shadow-sm transition
                       hover:-translate-y-1 hover:shadow-lg"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid size-12 place-items-center
                               rounded-xl text-xs font-black
                               {{ $card['background'] }}
                               {{ $card['color'] }}"
                    >
                        {{ $card['icon'] }}
                    </div>

                    <span
                        class="rounded-full bg-emerald-50 px-2.5 py-1
                               text-[9px] font-bold text-emerald-600"
                    >
                        Canlı veri
                    </span>
                </div>

                <div class="mt-6">
                    <span class="text-xs font-semibold text-slate-500">
                        {{ $card['title'] }}
                    </span>

                    <strong
                        id="summary-value-{{ $card['key'] }}"
                        class="my-2 block text-4xl"
                    >
                        {{ number_format(
                            $summary[$card['key']]
                        ) }}
                    </strong>

                    <span class="text-xs text-slate-500">
                        {{ $card['description'] }}
                    </span>
                </div>
            </article>
        @endforeach
    </section>

    <section class="mt-6 grid gap-6 xl:grid-cols-2">
        <article
            class="rounded-2xl border border-slate-200
                   bg-white p-6 shadow-sm"
        >
            <div>
                <span
                    class="text-[10px] font-bold tracking-[0.18em]
                           text-blue-600"
                >
                    AI KULLANIMI
                </span>

                <h3 class="mt-1 text-lg font-bold">
                    Son yedi günlük soru sayısı
                </h3>
            </div>

            <div class="mt-6 h-72">
                <canvas id="daily-ai-chart"></canvas>

                <div
                    id="daily-ai-empty"
                    class="hidden h-full place-items-center rounded-xl
               border border-dashed border-slate-300 bg-slate-50
               px-6 text-center"
                >
                    <div>
            <span
                class="mx-auto grid size-12 place-items-center
                       rounded-full bg-blue-100 text-sm font-black
                       text-blue-600"
            >
                AI
            </span>

                        <h4 class="mt-4 font-bold text-slate-800">
                            Henüz AI sorusu bulunmuyor
                        </h4>

                        <p class="mt-2 text-sm text-slate-500">
                            Dokümanlarınız hakkında soru sorarak
                            kullanım grafiğini oluşturmaya başlayın.
                        </p>

                        <a
                            href="{{ route('admin.chat.index') }}"
                            class="mt-4 inline-flex rounded-lg bg-blue-600
                       px-4 py-2 text-xs font-bold text-white
                       transition hover:bg-blue-700"
                        >
                            Sohbete git
                        </a>
                    </div>
                </div>
            </div>
        </article>

        <article
            class="rounded-2xl border border-slate-200
                   bg-white p-6 shadow-sm"
        >
            <div>
                <span
                    class="text-[10px] font-bold tracking-[0.18em]
                           text-purple-600"
                >
                    DOKÜMAN KULLANIMI
                </span>

                <h3 class="mt-1 text-lg font-bold">
                    En çok kullanılan dokümanlar
                </h3>
            </div>

            <div class="mt-6 h-72">
                <canvas id="documents-chart"></canvas>

                <div
                    id="documents-chart-empty"
                    class="hidden h-full place-items-center rounded-xl
               border border-dashed border-slate-300 bg-slate-50
               px-6 text-center"
                >
                    <div>
            <span
                class="mx-auto grid size-12 place-items-center
                       rounded-full bg-purple-100 text-sm font-black
                       text-purple-600"
            >
                DC
            </span>

                        <h4 class="mt-4 font-bold text-slate-800">
                            Henüz kullanılan doküman yok
                        </h4>

                        <p class="mt-2 text-sm text-slate-500">
                            İlk dokümanınızı yükleyip sohbette kullanarak
                            doküman kullanım verilerini oluşturun.
                        </p>

                        <a
                            href="{{ route('admin.documents.index') }}"
                            class="mt-4 inline-flex rounded-lg bg-purple-600
                       px-4 py-2 text-xs font-bold text-white
                       transition hover:bg-purple-700"
                        >
                            Dokümanlara git
                        </a>
                    </div>
                </div>
            </div>
        </article>
    </section>

    <section
        class="mt-6 rounded-2xl border border-slate-200
               bg-white p-6 shadow-sm"
    >
        <div
            class="flex flex-col justify-between gap-3
                   sm:flex-row sm:items-center"
        >
            <div>
                <span
                    class="text-[10px] font-bold tracking-[0.18em]
                           text-orange-600"
                >
                    DENETİM SORUNLARI
                </span>

                <h3 class="mt-1 text-lg font-bold">
                    Kategori bazlı sorun dağılımı
                </h3>
            </div>

            <span
                id="dashboard-data-status"
                role="status"
                aria-live="polite"
                class="rounded-full bg-slate-100 px-3 py-1
           text-xs font-semibold text-slate-600"
            >
    Veriler yükleniyor...
</span>
        </div>

        <div class="mx-auto mt-6 h-80 max-w-3xl">
            <canvas id="issues-chart"></canvas>

            <div
                id="issues-chart-empty"
                class="hidden h-full place-items-center rounded-xl
               border border-dashed border-slate-300 bg-slate-50
               px-6 text-center"
            >
                <div>
            <span
                class="mx-auto grid size-12 place-items-center
                       rounded-full bg-orange-100 text-sm font-black
                       text-orange-600"
            >
                AU
            </span>

                    <h4 class="mt-4 font-bold text-slate-800">
                        Henüz denetim sonucu bulunmuyor
                    </h4>

                    <p class="mt-2 text-sm text-slate-500">
                        Bir web sitesi ekleyip ilk denetimi başlatarak
                        sorun dağılımını görüntüleyin.
                    </p>

                    <a
                        href="{{ route('admin.websites.index') }}"
                        class="mt-4 inline-flex rounded-lg bg-orange-600
                       px-4 py-2 text-xs font-bold text-white
                       transition hover:bg-orange-700"
                    >
                        Web sitelerine git
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script
        src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"
    ></script>

    <script>
        (() => {
            'use strict';

            const TOKEN_KEY = 'aura_document_token';
            const initialSummary = @json($summary);

            const categoryLabels = {
                seo: 'SEO',
                security: 'Güvenlik',
                performance: 'Performans',
                accessibility: 'Erişilebilirlik',
            };

            function setDashboardStatus(message, type = 'neutral') {
                const status = document.getElementById(
                    'dashboard-data-status'
                );

                const styles = {
                    neutral: 'bg-slate-100 text-slate-600',
                    success: 'bg-emerald-50 text-emerald-700',
                    warning: 'bg-amber-50 text-amber-700',
                    error: 'bg-red-50 text-red-700',
                };

                status.className = [
                    'rounded-full px-3 py-1 text-xs font-semibold',
                    styles[type] ?? styles.neutral,
                ].join(' ');

                status.textContent = message;
            }

            function formatDate(value) {
                return new Intl.DateTimeFormat(
                    'tr-TR',
                    {
                        day: '2-digit',
                        month: 'short',
                    }
                ).format(
                    new Date(`${value}T00:00:00`)
                );
            }

            function replaceChart(canvasId, configuration) {
                const canvas = document.getElementById(canvasId);
                const currentChart = Chart.getChart(canvas);

                if (currentChart) {
                    currentChart.destroy();
                }

                return new Chart(canvas, configuration);
            }

            function setChartEmptyState(
                canvasId,
                emptyStateId,
                isEmpty
            ) {
                const canvas = document.getElementById(canvasId);
                const emptyState = document.getElementById(
                    emptyStateId
                );
                const currentChart = Chart.getChart(canvas);

                if (isEmpty && currentChart) {
                    currentChart.destroy();
                }

                canvas.classList.toggle('hidden', isEmpty);
                emptyState.classList.toggle('hidden', !isEmpty);
                emptyState.classList.toggle('grid', isEmpty);
            }

            function renderCards(summary) {
                [
                    'documents',
                    'ai_questions',
                    'websites',
                    'audits',
                ].forEach((key) => {
                    const element = document.getElementById(
                        `summary-value-${key}`
                    );

                    element.textContent = Number(
                        summary[key] ?? 0
                    ).toLocaleString('tr-TR');
                });
            }

            function renderDailyAiChart(summary) {
                const usage = Array.isArray(
                    summary.daily_ai_usage
                )
                    ? summary.daily_ai_usage
                    : [];

                const hasUsage = usage.some(
                    (item) => Number(item.count) > 0
                );

                setChartEmptyState(
                    'daily-ai-chart',
                    'daily-ai-empty',
                    !hasUsage
                );

                if (!hasUsage) {
                    return;
                }

                replaceChart('daily-ai-chart', {
                    type: 'line',
                    data: {
                        labels: usage.map(
                            (item) => formatDate(item.date)
                        ),
                        datasets: [
                            {
                                label: 'AI soruları',
                                data: usage.map(
                                    (item) => item.count
                                ),
                                borderColor: '#2563eb',
                                backgroundColor: (
                                    'rgba(37, 99, 235, 0.12)'
                                ),
                                fill: true,
                                tension: 0.35,
                                pointRadius: 4,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0,
                                },
                            },
                        },
                    },
                });
            }

            function renderDocumentsChart(summary) {
                const documents = Array.isArray(
                    summary.most_used_documents
                )
                    ? summary.most_used_documents
                    : [];

                const hasDocuments = documents.some(
                    (item) => Number(item.usage_count) > 0
                );

                setChartEmptyState(
                    'documents-chart',
                    'documents-chart-empty',
                    !hasDocuments
                );

                if (!hasDocuments) {
                    return;
                }

                const isMobile = window.matchMedia(
                    '(max-width: 639px)'
                ).matches;

                const documentLabels = documents.map(
                    (item) => {
                        const title = String(
                            item.title ?? ''
                        );

                        if (
                            !isMobile
                            || title.length <= 20
                        ) {
                            return title;
                        }

                        return `${title.slice(0, 19)}…`;
                    }
                );

                replaceChart('documents-chart', {
                    type: 'bar',
                    data: {
                        labels: documentLabels,
                        datasets: [
                            {
                                label: 'Kullanım sayısı',
                                data: documents.map(
                                    (item) => item.usage_count
                                ),
                                backgroundColor: '#7c3aed',
                                borderRadius: 8,
                            },
                        ],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            tooltip: {
                                callbacks: {
                                    title(items) {
                                        const index = (
                                            items[0]?.dataIndex
                                        );

                                        return (
                                            documents[index]?.title
                                            ?? ''
                                        );
                                    },
                                },
                            },
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0,
                                },
                            },
                        },
                    },
                });
            }

            function renderIssuesChart(summary) {
                const issues = Array.isArray(
                    summary.issues_by_category
                )
                    ? summary.issues_by_category
                    : [];

                const hasIssues = issues.some(
                    (item) => Number(item.count) > 0
                );

                setChartEmptyState(
                    'issues-chart',
                    'issues-chart-empty',
                    !hasIssues
                );

                if (!hasIssues) {
                    return;
                }

                replaceChart('issues-chart', {
                    type: 'bar',
                    data: {
                        labels: issues.map(
                            (item) => (
                                categoryLabels[item.category]
                                ?? item.category
                            )
                        ),
                        datasets: [
                            {
                                label: 'Sorun sayısı',
                                data: issues.map(
                                    (item) => item.count
                                ),
                                backgroundColor: [
                                    '#2563eb',
                                    '#dc2626',
                                    '#f59e0b',
                                    '#7c3aed',
                                ],
                                borderRadius: 8,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0,
                                },
                            },
                        },
                    },
                });
            }

            function renderSummary(summary) {
                renderCards(summary);
                renderDailyAiChart(summary);
                renderDocumentsChart(summary);
                renderIssuesChart(summary);
            }

            async function refreshSummary() {
                const token = sessionStorage.getItem(TOKEN_KEY);

                if (!token) {
                    setDashboardStatus(
                        'Sunucuda kayıtlı son veriler gösteriliyor.'
                    );

                    return;
                }

                try {
                    const response = await fetch(
                        '/api/dashboard/summary',
                        {
                            headers: {
                                Accept: 'application/json',
                                Authorization: `Bearer ${token}`,
                            },
                        }
                    );

                    if (!response.ok) {
                        throw new Error(
                            'Dashboard verileri alınamadı.'
                        );
                    }

                    const summary = await response.json();

                    renderSummary(summary);

                    setDashboardStatus(
                        'API verileriyle güncellendi.',
                        'success'
                    );
                } catch (error) {
                    setDashboardStatus(
                        'API bağlantısı kurulamadı; son sunucu '
                        + 'verileri gösteriliyor.',
                        'warning'
                    );
                }
            }

            if (typeof Chart === 'undefined') {
                setDashboardStatus(
                    'Grafik kütüphanesi yüklenemedi. '
                    + 'Lütfen sayfayı yenileyin.',
                    'error'
                );

                return;
            }

            renderSummary(initialSummary);
            refreshSummary();
        })();
    </script>
@endpush
