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
                class="text-xs text-slate-500"
            >
                Veriler yükleniyor...
            </span>
        </div>

        <div class="mx-auto mt-6 h-80 max-w-3xl">
            <canvas id="issues-chart"></canvas>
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

                const chartData = documents.length
                    ? documents
                    : [
                        {
                            title: 'Henüz kullanım yok',
                            usage_count: 0,
                        },
                    ];

                replaceChart('documents-chart', {
                    type: 'bar',
                    data: {
                        labels: chartData.map(
                            (item) => item.title
                        ),
                        datasets: [
                            {
                                label: 'Kullanım sayısı',
                                data: chartData.map(
                                    (item) => (
                                        item.usage_count
                                    )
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
                const status = document.getElementById(
                    'dashboard-data-status'
                );

                const token = sessionStorage.getItem(
                    TOKEN_KEY
                );

                if (!token) {
                    status.textContent = (
                        'Sunucu verileri gösteriliyor.'
                    );

                    return;
                }

                try {
                    const response = await fetch(
                        '/api/dashboard/summary',
                        {
                            headers: {
                                Accept: 'application/json',
                                Authorization: (
                                    `Bearer ${token}`
                                ),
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

                    status.textContent = (
                        'API verileriyle güncellendi.'
                    );
                } catch (error) {
                    status.textContent = (
                        'Son sunucu verileri gösteriliyor.'
                    );
                }
            }

            if (typeof Chart === 'undefined') {
                document.getElementById(
                    'dashboard-data-status'
                ).textContent = (
                    'Grafik kütüphanesi yüklenemedi.'
                );

                return;
            }

            renderSummary(initialSummary);
            refreshSummary();
        })();
    </script>
@endpush
