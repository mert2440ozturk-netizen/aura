@extends('layouts.admin')

@section('title', 'Doküman Detayı | Aura')
@section('page-title', 'Doküman Detayı')

@section('content')
    <style>
        .preview-chunk {
            scroll-margin-top: 7rem;
        }

        .preview-chunk.highlighted {
            border-color: #60a5fa;
            background-color: #eff6ff;
            box-shadow: 0 0 0 4px rgb(59 130 246 / 12%);
        }
    </style>

    <div
        id="global-message"
        class="mb-4 hidden rounded-xl border
               border-red-200 bg-red-50 px-4 py-3
               text-sm font-semibold text-red-700"
        role="alert"
    ></div>

    <section id="document-application" class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                <a
                    href="{{ route('admin.documents.index') }}"
                    class="rounded-xl border border-slate-200
                           bg-white px-4 py-2.5 text-sm
                           font-semibold text-slate-700
                           transition hover:bg-slate-50"
                >
                    ← Dokümanlara Dön
                </a>

                <a
                    href="{{ route('admin.chat.index') }}"
                    class="rounded-xl bg-[#14213d]
                           px-4 py-2.5 text-sm font-semibold
                           text-white transition hover:bg-slate-800"
                >
                    AI Sohbete Dön
                </a>
            </div>

            <span
                id="requested-location"
                class="hidden rounded-full bg-blue-100
                       px-3 py-1.5 text-xs font-semibold
                       text-blue-700"
            ></span>
        </div>

        <header
            class="rounded-2xl border border-slate-200
                   bg-white p-6 shadow-sm"
        >
            <div
                class="flex flex-wrap items-start
                       justify-between gap-4"
            >
                <div class="min-w-0">
                    <p
                        class="text-xs font-bold uppercase
                               tracking-wider text-blue-600"
                    >
                        DOKÜMAN DETAYI
                    </p>

                    <h2
                        id="document-title"
                        class="mt-2 break-words
                               text-2xl font-bold text-slate-900"
                    >
                        Doküman yükleniyor...
                    </h2>

                    <p
                        id="document-file-name"
                        class="mt-2 break-all text-sm text-slate-500"
                    ></p>
                </div>

                <span
                    id="document-status"
                    class="rounded-full bg-slate-100
                           px-3 py-1.5 text-xs
                           font-bold text-slate-600"
                >
                    —
                </span>
            </div>
        </header>

        <div
            id="processing-error"
            class="hidden rounded-2xl border
                   border-red-200 bg-red-50
                   p-5 text-sm text-red-700"
        ></div>

        <div
            class="grid gap-5
                   xl:grid-cols-[280px_minmax(0,1fr)]"
        >
            <aside
                class="h-fit rounded-2xl border
                       border-slate-200 bg-white
                       p-5 shadow-sm"
            >
                <h3 class="font-bold text-slate-900">
                    Dosya Bilgileri
                </h3>

                <dl class="mt-5 space-y-4 text-sm">
                    <div>
                        <dt
                            class="text-xs font-semibold
                                   text-slate-400"
                        >
                            Dosya türü
                        </dt>

                        <dd
                            id="document-file-type"
                            class="mt-1 break-words
                                   font-medium text-slate-700"
                        >
                            —
                        </dd>
                    </div>

                    <div>
                        <dt
                            class="text-xs font-semibold
                                   text-slate-400"
                        >
                            Dosya boyutu
                        </dt>

                        <dd
                            id="document-file-size"
                            class="mt-1 font-medium text-slate-700"
                        >
                            —
                        </dd>
                    </div>

                    <div>
                        <dt
                            class="text-xs font-semibold
                                   text-slate-400"
                        >
                            Sayfa sayısı
                        </dt>

                        <dd
                            id="document-page-count"
                            class="mt-1 font-medium text-slate-700"
                        >
                            —
                        </dd>
                    </div>

                    <div>
                        <dt
                            class="text-xs font-semibold
                                   text-slate-400"
                        >
                            İçerik parçası
                        </dt>

                        <dd
                            id="document-chunk-count"
                            class="mt-1 font-medium text-slate-700"
                        >
                            —
                        </dd>
                    </div>

                    <div>
                        <dt
                            class="text-xs font-semibold
                                   text-slate-400"
                        >
                            Yükleyen
                        </dt>

                        <dd
                            id="document-owner"
                            class="mt-1 break-words
                                   font-medium text-slate-700"
                        >
                            —
                        </dd>
                    </div>

                    <div>
                        <dt
                            class="text-xs font-semibold
                                   text-slate-400"
                        >
                            Yüklenme tarihi
                        </dt>

                        <dd
                            id="document-uploaded-at"
                            class="mt-1 font-medium text-slate-700"
                        >
                            —
                        </dd>
                    </div>
                </dl>
            </aside>

            <section
                class="min-w-0 rounded-2xl
                       border border-slate-200
                       bg-white shadow-sm"
            >
                <div class="border-b border-slate-200 p-5">
                    <h3 class="font-bold text-slate-900">
                        İşlenmiş İçerik Önizlemesi
                    </h3>

                    <p class="mt-1 text-xs text-slate-500">
                        AI cevaplarında kullanılan metin parçaları
                        burada gösterilir.
                    </p>
                </div>

                <div
                    id="chunks-list"
                    class="space-y-4 bg-slate-50/60 p-5"
                >
                    <p class="text-sm text-slate-500">
                        İçerik yükleniyor...
                    </p>
                </div>
            </section>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            'use strict';

            const TOKEN_KEY = 'aura_document_token';

            const pathParts = window.location.pathname
                .split('/')
                .filter(Boolean);

            const documentId = Number(pathParts.at(-1));

            const queryParameters =
                new URLSearchParams(window.location.search);

            const requestedPage = parseOptionalInteger(
                queryParameters.get('page')
            );

            const requestedChunk = parseOptionalInteger(
                queryParameters.get('chunk')
            );

            const globalMessage =
                document.getElementById('global-message');

            const documentTitle =
                document.getElementById('document-title');

            const documentFileName =
                document.getElementById('document-file-name');

            const documentStatus =
                document.getElementById('document-status');

            const documentFileType =
                document.getElementById('document-file-type');

            const documentFileSize =
                document.getElementById('document-file-size');

            const documentPageCount =
                document.getElementById('document-page-count');

            const documentChunkCount =
                document.getElementById('document-chunk-count');

            const documentOwner =
                document.getElementById('document-owner');

            const documentUploadedAt =
                document.getElementById('document-uploaded-at');

            const requestedLocation =
                document.getElementById('requested-location');

            const processingError =
                document.getElementById('processing-error');

            const chunksList =
                document.getElementById('chunks-list');

            function parseOptionalInteger(value) {
                if (value === null || value === '') {
                    return null;
                }

                const parsed = Number(value);

                if (
                    !Number.isInteger(parsed) ||
                    parsed < 0
                ) {
                    return null;
                }

                return parsed;
            }

            function getToken() {
                return sessionStorage.getItem(TOKEN_KEY);
            }

            function showError(message) {
                globalMessage.textContent = message;
                globalMessage.classList.remove('hidden');
            }

            async function parseResponse(response) {
                try {
                    return await response.json();
                } catch {
                    return {};
                }
            }

            function formatBytes(bytes) {
                const size = Number(bytes);

                if (!Number.isFinite(size) || size < 0) {
                    return '—';
                }

                if (size < 1024) {
                    return `${size} B`;
                }

                if (size < 1024 * 1024) {
                    return `${(size / 1024).toFixed(1)} KB`;
                }

                return (
                    `${(size / (1024 * 1024)).toFixed(1)} MB`
                );
            }

            function formatDate(value) {
                if (!value) {
                    return '—';
                }

                return new Intl.DateTimeFormat('tr-TR', {
                    dateStyle: 'medium',
                    timeStyle: 'short',
                }).format(new Date(value));
            }

            function renderStatus(status) {
                const statuses = {
                    uploaded: {
                        label: 'Yüklendi',
                        classes:
                            'bg-blue-100 text-blue-700',
                    },
                    processing: {
                        label: 'İşleniyor',
                        classes:
                            'bg-amber-100 text-amber-700',
                    },
                    processed: {
                        label: 'İşlendi',
                        classes:
                            'bg-emerald-100 text-emerald-700',
                    },
                    failed: {
                        label: 'Başarısız',
                        classes:
                            'bg-red-100 text-red-700',
                    },
                };

                const selected = statuses[status] || {
                    label: status || 'Bilinmiyor',
                    classes:
                        'bg-slate-100 text-slate-600',
                };

                documentStatus.textContent = selected.label;

                documentStatus.className =
                    'rounded-full px-3 py-1.5 ' +
                    'text-xs font-bold ' +
                    selected.classes;
            }

            function renderRequestedLocation() {
                const labels = [];

                if (requestedPage !== null) {
                    labels.push(`Sayfa ${requestedPage}`);
                }

                if (requestedChunk !== null) {
                    labels.push(
                        `Parça ${requestedChunk + 1}`
                    );
                }

                if (!labels.length) {
                    requestedLocation.classList.add('hidden');
                    return;
                }

                requestedLocation.textContent =
                    `Kaynak konumu: ${labels.join(' · ')}`;

                requestedLocation.classList.remove('hidden');
            }

            function isHighlighted(chunk) {
                if (requestedChunk !== null) {
                    return (
                        Number(chunk.chunk_index) ===
                        requestedChunk
                    );
                }

                if (requestedPage !== null) {
                    return (
                        Number(chunk.page_number) ===
                        requestedPage
                    );
                }

                return false;
            }

            function createEmptyState() {
                const wrapper =
                    document.createElement('div');

                wrapper.className =
                    'rounded-xl border border-dashed ' +
                    'border-slate-300 bg-white ' +
                    'p-8 text-center';

                const title =
                    document.createElement('strong');

                title.className =
                    'block text-sm text-slate-700';

                title.textContent =
                    'Önizlenecek içerik bulunamadı';

                const description =
                    document.createElement('p');

                description.className =
                    'mt-2 text-xs leading-5 text-slate-500';

                description.textContent =
                    'Doküman henüz işlenmemiş veya ' +
                    'içerik parçaları oluşturulmamış olabilir.';

                wrapper.append(title, description);

                return wrapper;
            }

            function renderChunks(chunks) {
                chunksList.replaceChildren();

                if (!Array.isArray(chunks) || !chunks.length) {
                    chunksList.append(createEmptyState());
                    return;
                }

                let highlightedElement = null;

                chunks.forEach(chunk => {
                    const article =
                        document.createElement('article');

                    article.id =
                        `chunk-${chunk.chunk_index}`;

                    article.className =
                        'preview-chunk rounded-xl border ' +
                        'border-slate-200 bg-white p-5';

                    if (isHighlighted(chunk)) {
                        article.classList.add('highlighted');
                        highlightedElement = article;
                    }

                    const header =
                        document.createElement('div');

                    header.className =
                        'mb-3 flex flex-wrap items-center ' +
                        'justify-between gap-2';

                    const chunkLabel =
                        document.createElement('strong');

                    chunkLabel.className =
                        'text-sm text-slate-800';

                    chunkLabel.textContent =
                        `Parça ${
                            Number(chunk.chunk_index) + 1
                        }`;

                    const pageLabel =
                        document.createElement('span');

                    pageLabel.className =
                        'rounded-full bg-slate-100 ' +
                        'px-2.5 py-1 text-xs ' +
                        'font-semibold text-slate-500';

                    pageLabel.textContent =
                        chunk.page_number !== null
                            ? `Sayfa ${chunk.page_number}`
                            : 'Sayfa bilgisi yok';

                    const content =
                        document.createElement('p');

                    content.className =
                        'whitespace-pre-wrap text-sm ' +
                        'leading-7 text-slate-700';

                    content.textContent = chunk.content;

                    header.append(
                        chunkLabel,
                        pageLabel
                    );

                    article.append(
                        header,
                        content
                    );

                    chunksList.append(article);
                });

                if (highlightedElement) {
                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            highlightedElement.scrollIntoView({
                                behavior: 'smooth',
                                block: 'center',
                            });
                        });
                    });
                }
            }

            function renderDocument(documentData) {
                documentTitle.textContent =
                    documentData.title || 'İsimsiz doküman';

                documentFileName.textContent =
                    documentData.file_name ||
                    'Dosya adı bulunamadı';

                documentFileType.textContent =
                    documentData.file_type || '—';

                documentFileSize.textContent =
                    formatBytes(documentData.file_size);

                documentPageCount.textContent =
                    documentData.page_count ?? '—';

                documentChunkCount.textContent =
                    documentData.chunk_count ?? 0;

                documentOwner.textContent =
                    documentData.owner?.name || '—';

                documentUploadedAt.textContent =
                    formatDate(documentData.uploaded_at);

                renderStatus(documentData.status);
                renderRequestedLocation();
                renderChunks(documentData.chunks || []);

                if (documentData.processing_error) {
                    processingError.textContent =
                        documentData.processing_error;

                    processingError.classList.remove('hidden');
                }
            }

            async function loadDocument() {
                if (
                    !Number.isInteger(documentId) ||
                    documentId <= 0
                ) {
                    throw new Error(
                        'Geçersiz doküman numarası.'
                    );
                }

                const response = await fetch(
                    `/api/documents/${documentId}`,
                    {
                        headers: {
                            Accept: 'application/json',
                            Authorization:
                                `Bearer ${getToken()}`,
                        },
                    }
                );

                const data = await parseResponse(response);

                if (response.status === 401) {
                    sessionStorage.removeItem(TOKEN_KEY);

                    window.location.href =
                        '{{ route('admin.documents.index') }}';

                    return;
                }

                if (response.status === 403) {
                    throw new Error(
                        'Bu dokümanı görüntüleme ' +
                        'yetkiniz bulunmuyor.'
                    );
                }

                if (response.status === 404) {
                    throw new Error(
                        'Doküman bulunamadı.'
                    );
                }

                if (!response.ok) {
                    throw new Error(
                        data.message ||
                        'Doküman yüklenemedi.'
                    );
                }

                renderDocument(data.document);
            }

            async function initialize() {
                if (!getToken()) {
                    window.location.href =
                        '{{ route('admin.documents.index') }}';

                    return;
                }

                try {
                    await loadDocument();
                } catch (error) {
                    showError(error.message);
                }
            }

            initialize();
        })();
    </script>
@endpush
