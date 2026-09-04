@extends('layouts.admin')

@section('title', 'Dokümanlar | Aura Admin')
@section('page-title', 'Dokümanlar')

@section('content')
    <section class="space-y-6">
        <div
            class="flex flex-col justify-between gap-4
                   rounded-2xl bg-white p-6 shadow-sm
                   lg:flex-row lg:items-center"
        >
            <div>
                <p class="text-sm font-semibold text-blue-600">
                    Doküman Modülü
                </p>

                <h2 class="mt-1 text-2xl font-bold text-slate-900">
                    Doküman Yükleme ve Listeleme
                </h2>

                <p class="mt-2 max-w-2xl text-sm text-slate-500">
                    PDF, DOC, DOCX ve TXT dosyalarınızı yükleyebilir,
                    işlenme durumlarını bu ekrandan takip edebilirsiniz.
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

        <div
            id="global-message"
            class="hidden"
            role="alert"
        ></div>

        <div
            id="login-panel"
            class="rounded-2xl border border-slate-200
                   bg-white p-6 shadow-sm"
        >
            <div class="max-w-xl">
                <h3 class="text-lg font-bold text-slate-900">
                    API Oturumu Aç
                </h3>

                <p class="mt-1 text-sm text-slate-500">
                    Dokümanlarınıza erişebilmek için mevcut kullanıcı
                    hesabınızla giriş yapın.
                </p>

                <form
                    id="login-form"
                    class="mt-5 grid gap-4 sm:grid-cols-2"
                >
                    <div>
                        <label
                            for="email"
                            class="mb-1.5 block text-sm font-semibold
                                   text-slate-700"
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
                            class="mb-1.5 block text-sm font-semibold
                                   text-slate-700"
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
                            placeholder="Şifreniz"
                        >
                    </div>

                    <div class="sm:col-span-2">
                        <button
                            id="login-button"
                            type="submit"
                            class="rounded-xl bg-[#14213d] px-5 py-3
                                   text-sm font-bold text-white transition
                                   hover:bg-[#1d315c] disabled:cursor-not-allowed
                                   disabled:opacity-60"
                        >
                            Giriş Yap
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div
            id="document-application"
            class="hidden space-y-6"
        >
            <div class="grid gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
                <div
                    class="rounded-2xl border border-slate-200
                           bg-white p-6 shadow-sm"
                >
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">
                            Yeni Doküman Yükle
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            En fazla 10 MB boyutunda bir dosya seçin.
                        </p>
                    </div>

                    <form
                        id="upload-form"
                        class="mt-5 space-y-4"
                    >
                        <div>
                            <label
                                for="document-title"
                                class="mb-1.5 block text-sm font-semibold
                                       text-slate-700"
                            >
                                Doküman başlığı
                                <span class="font-normal text-slate-400">
                                    (isteğe bağlı)
                                </span>
                            </label>

                            <input
                                id="document-title"
                                name="title"
                                type="text"
                                maxlength="255"
                                class="w-full rounded-xl border border-slate-300
                                       px-4 py-3 text-sm outline-none transition
                                       focus:border-blue-500 focus:ring-4
                                       focus:ring-blue-100"
                                placeholder="Örneğin: Ağustos ayı staj raporu"
                            >
                        </div>

                        <div>
                            <label
                                for="document-category"
                                class="mb-1.5 block text-sm font-semibold
                                text-slate-700"
                            >
                                Doküman kategorisi
                            </label>

                            <select
                                id="document-category"
                                name="category"
                                class="w-full rounded-xl border border-slate-300
                                bg-white px-4 py-3 text-sm outline-none
                                transition focus:border-blue-500
                                focus:ring-4 focus:ring-blue-100"
                            >
                                <option value="general">
                                    Genel
                                </option>

                                <option value="web_standards">
                                    Web Standartları
                                </option>
                            </select>

                            <p class="mt-1.5 text-xs text-slate-500">
                                Çapraz analizde kullanılacak dokümanlar için
                                Web Standartları kategorisini seçin.
                            </p>
                        </div>

                        <div
                            id="drop-zone"
                            role="button"
                            tabindex="0"
                            class="cursor-pointer rounded-2xl border-2
                                   border-dashed border-slate-300
                                   bg-slate-50 px-6 py-10 text-center
                                   transition hover:border-blue-400
                                   hover:bg-blue-50"
                        >
                            <input
                                id="file-input"
                                name="file"
                                type="file"
                                accept=".pdf,.doc,.docx,.txt"
                                class="hidden"
                            >

                            <div
                                class="mx-auto grid size-14 place-items-center
                                       rounded-2xl bg-blue-100 text-sm
                                       font-black text-blue-700"
                            >
                                DOSYA
                            </div>

                            <p class="mt-4 font-bold text-slate-800">
                                Dosyayı buraya sürükleyip bırakın
                            </p>

                            <p class="mt-1 text-sm text-slate-500">
                                veya bilgisayarınızdan seçmek için tıklayın
                            </p>

                            <p class="mt-3 text-xs text-slate-400">
                                Desteklenen türler: PDF, DOC, DOCX, TXT
                            </p>
                        </div>

                        <div
                            id="selected-file-panel"
                            class="hidden items-center justify-between gap-4
                                   rounded-xl border border-blue-200
                                   bg-blue-50 p-4"
                        >
                            <div class="min-w-0">
                                <p
                                    id="selected-file-name"
                                    class="truncate text-sm font-bold
                                           text-slate-800"
                                ></p>

                                <p
                                    id="selected-file-meta"
                                    class="mt-1 text-xs text-slate-500"
                                ></p>
                            </div>

                            <button
                                id="clear-file-button"
                                type="button"
                                class="shrink-0 rounded-lg px-3 py-2
                                       text-xs font-bold text-red-600
                                       hover:bg-red-50"
                            >
                                Kaldır
                            </button>
                        </div>

                        <div
                            id="upload-progress-panel"
                            class="hidden rounded-xl border border-slate-200
                                   bg-slate-50 p-4"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-700">
                                    Dosya yükleniyor
                                </span>

                                <span
                                    id="upload-progress-text"
                                    class="text-sm font-bold text-blue-600"
                                >
                                    %0
                                </span>
                            </div>

                            <div
                                class="mt-3 h-2 overflow-hidden
                                       rounded-full bg-slate-200"
                            >
                                <div
                                    id="upload-progress-bar"
                                    class="h-full rounded-full bg-blue-600
                                           transition-all duration-200"
                                    style="width: 0%"
                                ></div>
                            </div>
                        </div>

                        <button
                            id="upload-button"
                            type="submit"
                            disabled
                            class="w-full rounded-xl bg-blue-600 px-5 py-3
                                   text-sm font-bold text-white transition
                                   hover:bg-blue-700 disabled:cursor-not-allowed
                                   disabled:bg-slate-300"
                        >
                            Dokümanı Yükle
                        </button>
                    </form>
                </div>

                <aside
                    class="rounded-2xl border border-slate-200
                           bg-white p-6 shadow-sm"
                >
                    <h3 class="text-lg font-bold text-slate-900">
                        Yükleme Kuralları
                    </h3>

                    <ul class="mt-4 space-y-4 text-sm text-slate-600">
                        <li class="rounded-xl bg-slate-50 p-4">
                            <strong class="block text-slate-800">
                                Dosya türü
                            </strong>
                            PDF, DOC, DOCX veya TXT olmalıdır.
                        </li>

                        <li class="rounded-xl bg-slate-50 p-4">
                            <strong class="block text-slate-800">
                                Maksimum boyut
                            </strong>
                            Dosya boyutu 10 MB’yi geçmemelidir.
                        </li>

                        <li class="rounded-xl bg-slate-50 p-4">
                            <strong class="block text-slate-800">
                                Güvenli saklama
                            </strong>
                            Dosya rastgele bir adla private storage
                            alanında saklanır.
                        </li>
                    </ul>
                </aside>
            </div>

            <div
                class="rounded-2xl border border-slate-200
                       bg-white shadow-sm"
            >
                <div
                    class="flex flex-col justify-between gap-3
                           border-b border-slate-200 p-6
                           sm:flex-row sm:items-center"
                >
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">
                            Dokümanlarım
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Liste 5 saniyede bir otomatik yenilenir.
                        </p>
                    </div>

                    <div class="text-right">
                        <p
                            id="polling-state"
                            class="text-xs font-semibold text-emerald-600"
                        >
                            Otomatik yenileme aktif
                        </p>

                        <p
                            id="last-updated"
                            class="mt-1 text-xs text-slate-400"
                        >
                            Henüz yenilenmedi
                        </p>
                    </div>
                </div>

                <div
                    id="documents-loading"
                    class="p-10 text-center text-sm text-slate-500"
                >
                    Dokümanlar yükleniyor...
                </div>

                <div
                    id="documents-empty"
                    class="hidden p-10 text-center"
                >
                    <p class="font-bold text-slate-700">
                        Henüz doküman bulunmuyor
                    </p>

                    <p class="mt-1 text-sm text-slate-500">
                        İlk dokümanınızı yukarıdaki alandan yükleyebilirsiniz.
                    </p>
                </div>

                <div
                    id="documents-table-wrapper"
                    class="hidden overflow-x-auto"
                >
                    <table class="min-w-full text-left">
                        <thead class="bg-slate-50">
                        <tr class="text-xs uppercase tracking-wide text-slate-500">
                            <th class="px-6 py-4 font-bold">
                                Doküman
                            </th>
                            <th class="px-6 py-4 font-bold">
                                Kategori
                            </th>
                            <th class="px-6 py-4 font-bold">
                                Tür
                            </th>
                            <th class="px-6 py-4 font-bold">
                                Durum
                            </th>
                            <th class="px-6 py-4 font-bold">
                                Yükleme tarihi
                            </th>
                        </tr>
                        </thead>

                        <tbody
                            id="documents-table-body"
                            class="divide-y divide-slate-100"
                        ></tbody>
                    </table>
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
            const MAX_FILE_SIZE = 10 * 1024 * 1024;
            const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'txt'];
            const POLLING_INTERVAL = 5000;

            let selectedFile = null;
            let pollingTimer = null;
            let documentsRequestRunning = false;

            const loginPanel =
                document.getElementById('login-panel');

            const loginForm =
                document.getElementById('login-form');

            const loginButton =
                document.getElementById('login-button');

            const sessionBadge =
                document.getElementById('session-badge');

            const logoutButton =
                document.getElementById('logout-button');

            const documentApplication =
                document.getElementById('document-application');

            const globalMessage =
                document.getElementById('global-message');

            const uploadForm =
                document.getElementById('upload-form');

            const documentTitle =
                document.getElementById('document-title');

            const documentCategory =
                document.getElementById('document-category');

            const dropZone =
                document.getElementById('drop-zone');

            const fileInput =
                document.getElementById('file-input');

            const selectedFilePanel =
                document.getElementById('selected-file-panel');

            const selectedFileName =
                document.getElementById('selected-file-name');

            const selectedFileMeta =
                document.getElementById('selected-file-meta');

            const clearFileButton =
                document.getElementById('clear-file-button');

            const uploadButton =
                document.getElementById('upload-button');

            const uploadProgressPanel =
                document.getElementById('upload-progress-panel');

            const uploadProgressBar =
                document.getElementById('upload-progress-bar');

            const uploadProgressText =
                document.getElementById('upload-progress-text');

            const documentsLoading =
                document.getElementById('documents-loading');

            const documentsEmpty =
                document.getElementById('documents-empty');

            const documentsTableWrapper =
                document.getElementById('documents-table-wrapper');

            const documentsTableBody =
                document.getElementById('documents-table-body');

            const lastUpdated =
                document.getElementById('last-updated');

            function getToken() {
                return sessionStorage.getItem(TOKEN_KEY);
            }

            function showMessage(message, type = 'success') {
                const styles = {
                    success:
                        'border-emerald-200 bg-emerald-50 text-emerald-700',
                    error:
                        'border-red-200 bg-red-50 text-red-700',
                    info:
                        'border-blue-200 bg-blue-50 text-blue-700',
                };

                globalMessage.className =
                    'rounded-xl border px-4 py-3 text-sm font-semibold ' +
                    styles[type];

                globalMessage.textContent = message;
                globalMessage.classList.remove('hidden');
            }

            function hideMessage() {
                globalMessage.classList.add('hidden');
            }

            function showAuthenticatedApplication() {
                loginPanel.classList.add('hidden');
                documentApplication.classList.remove('hidden');

                sessionBadge.textContent = 'API bağlantısı aktif';
                sessionBadge.className =
                    'rounded-full bg-emerald-100 px-3 py-1 ' +
                    'text-xs font-semibold text-emerald-700';

                logoutButton.classList.remove('hidden');
            }

            function showLoginPanel(message = null) {
                sessionStorage.removeItem(TOKEN_KEY);

                loginPanel.classList.remove('hidden');
                documentApplication.classList.add('hidden');

                sessionBadge.textContent = 'Oturum kapalı';
                sessionBadge.className =
                    'rounded-full bg-red-100 px-3 py-1 ' +
                    'text-xs font-semibold text-red-700';

                logoutButton.classList.add('hidden');
                stopPolling();

                if (message) {
                    showMessage(message, 'error');
                }
            }

            async function parseResponse(response) {
                try {
                    return await response.json();
                } catch {
                    return {};
                }
            }

            function firstError(data, fallback) {
                if (data.errors) {
                    const errorGroups = Object.values(data.errors);

                    if (errorGroups.length && errorGroups[0].length) {
                        return errorGroups[0][0];
                    }
                }

                return data.message || fallback;
            }

            loginForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                hideMessage();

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
                        throw new Error(
                            firstError(data, 'Giriş işlemi başarısız.')
                        );
                    }

                    if (!data.token) {
                        throw new Error(
                            'API tarafından giriş tokenı döndürülmedi.'
                        );
                    }

                    sessionStorage.setItem(TOKEN_KEY, data.token);
                    loginForm.reset();

                    showAuthenticatedApplication();
                    showMessage('Giriş başarıyla tamamlandı.', 'success');

                    await loadDocuments();
                    startPolling();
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

            function validateFile(file) {
                const extension =
                    file.name.split('.').pop().toLowerCase();

                if (!ALLOWED_EXTENSIONS.includes(extension)) {
                    return 'Yalnızca PDF, DOC, DOCX ve TXT dosyaları yüklenebilir.';
                }

                if (file.size > MAX_FILE_SIZE) {
                    return 'Dosya boyutu en fazla 10 MB olabilir.';
                }

                return null;
            }

            function selectFile(file) {
                hideMessage();

                const validationError = validateFile(file);

                if (validationError) {
                    clearSelectedFile();
                    showMessage(validationError, 'error');
                    return;
                }

                selectedFile = file;

                selectedFileName.textContent = file.name;
                selectedFileMeta.textContent =
                    `${formatFileSize(file.size)} • ${file.type || 'Tür bilinmiyor'}`;

                selectedFilePanel.classList.remove('hidden');
                selectedFilePanel.classList.add('flex');
                uploadButton.disabled = false;
            }

            function clearSelectedFile() {
                selectedFile = null;
                fileInput.value = '';

                selectedFilePanel.classList.add('hidden');
                selectedFilePanel.classList.remove('flex');
                uploadButton.disabled = true;
            }

            dropZone.addEventListener('click', () => {
                fileInput.click();
            });

            dropZone.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    fileInput.click();
                }
            });

            fileInput.addEventListener('change', () => {
                const file = fileInput.files[0];

                if (file) {
                    selectFile(file);
                }
            });

            ['dragenter', 'dragover'].forEach((eventName) => {
                dropZone.addEventListener(eventName, (event) => {
                    event.preventDefault();

                    dropZone.classList.add(
                        'border-blue-500',
                        'bg-blue-50'
                    );
                });
            });

            ['dragleave', 'drop'].forEach((eventName) => {
                dropZone.addEventListener(eventName, (event) => {
                    event.preventDefault();

                    dropZone.classList.remove(
                        'border-blue-500',
                        'bg-blue-50'
                    );
                });
            });

            dropZone.addEventListener('drop', (event) => {
                const file = event.dataTransfer.files[0];

                if (file) {
                    selectFile(file);
                }
            });

            clearFileButton.addEventListener('click', () => {
                clearSelectedFile();
            });

            uploadForm.addEventListener('submit', (event) => {
                event.preventDefault();
                hideMessage();

                if (!selectedFile) {
                    showMessage(
                        'Yüklemek için bir dosya seçmelisiniz.',
                        'error'
                    );
                    return;
                }

                const token = getToken();

                if (!token) {
                    showLoginPanel(
                        'Oturum süreniz sona erdi. Tekrar giriş yapın.'
                    );
                    return;
                }

                const formData = new FormData();
                const title = documentTitle.value.trim();

                if (title) {
                    formData.append('title', title);
                }

                formData.append(
                    'category',
                    documentCategory.value
                );

                formData.append('file', selectedFile);

                const request = new XMLHttpRequest();

                request.open('POST', '/api/documents');
                request.setRequestHeader(
                    'Authorization',
                    `Bearer ${token}`
                );
                request.setRequestHeader(
                    'Accept',
                    'application/json'
                );

                uploadButton.disabled = true;
                uploadButton.textContent = 'Yükleniyor...';

                uploadProgressPanel.classList.remove('hidden');
                uploadProgressBar.style.width = '0%';
                uploadProgressText.textContent = '%0';

                request.upload.addEventListener('progress', (progress) => {
                    if (!progress.lengthComputable) {
                        return;
                    }

                    const percentage = Math.round(
                        (progress.loaded / progress.total) * 100
                    );

                    uploadProgressBar.style.width = `${percentage}%`;
                    uploadProgressText.textContent = `%${percentage}`;
                });

                request.addEventListener('load', async () => {
                    let data = {};

                    try {
                        data = JSON.parse(request.responseText);
                    } catch {
                        data = {};
                    }

                    if (request.status === 201) {
                        uploadProgressBar.style.width = '100%';
                        uploadProgressText.textContent = '%100';

                        showMessage(
                            data.message || 'Doküman başarıyla yüklendi.',
                            'success'
                        );

                        clearSelectedFile();
                        documentTitle.value = '';
                        documentCategory.value = 'general';

                        await loadDocuments(true);
                    } else if (request.status === 401) {
                        showLoginPanel(
                            'Oturum süreniz sona erdi. Tekrar giriş yapın.'
                        );
                    } else {
                        showMessage(
                            firstError(
                                data,
                                'Doküman yükleme işlemi başarısız.'
                            ),
                            'error'
                        );
                    }

                    finishUpload();
                });

                request.addEventListener('error', () => {
                    showMessage(
                        'Sunucuya bağlanırken bir hata oluştu.',
                        'error'
                    );

                    finishUpload();
                });

                request.send(formData);
            });

            function finishUpload() {
                uploadButton.textContent = 'Dokümanı Yükle';
                uploadButton.disabled = selectedFile === null;

                setTimeout(() => {
                    uploadProgressPanel.classList.add('hidden');
                }, 800);
            }

            async function loadDocuments(silent = false) {
                if (documentsRequestRunning) {
                    return;
                }

                const token = getToken();

                if (!token) {
                    return;
                }

                documentsRequestRunning = true;

                if (!silent) {
                    documentsLoading.classList.remove('hidden');
                    documentsEmpty.classList.add('hidden');
                    documentsTableWrapper.classList.add('hidden');
                }

                try {
                    const response = await fetch('/api/documents', {
                        headers: {
                            Accept: 'application/json',
                            Authorization: `Bearer ${token}`,
                        },
                    });

                    const data = await parseResponse(response);

                    if (response.status === 401) {
                        showLoginPanel(
                            'Oturum süreniz sona erdi. Tekrar giriş yapın.'
                        );
                        return;
                    }

                    if (!response.ok) {
                        throw new Error(
                            firstError(
                                data,
                                'Dokümanlar alınamadı.'
                            )
                        );
                    }

                    renderDocuments(data.documents || []);

                    lastUpdated.textContent =
                        `Son yenileme: ${new Date().toLocaleTimeString('tr-TR')}`;
                } catch (error) {
                    showMessage(error.message, 'error');
                } finally {
                    documentsLoading.classList.add('hidden');
                    documentsRequestRunning = false;
                }
            }

            function renderDocuments(documentList) {
                documentsTableBody.innerHTML = '';

                if (!documentList.length) {
                    documentsEmpty.classList.remove('hidden');
                    documentsTableWrapper.classList.add('hidden');
                    return;
                }

                documentsEmpty.classList.add('hidden');
                documentsTableWrapper.classList.remove('hidden');

                documentList.forEach((documentItem) => {
                    const status = statusDetails(documentItem.status);

                    const isWebStandards =
                        documentItem.category === 'web_standards';

                    const categoryLabel = isWebStandards
                        ? 'Web Standartları'
                        : 'Genel';

                    const categoryClasses = isWebStandards
                        ? 'bg-purple-100 text-purple-700'
                        : 'bg-slate-100 text-slate-600';

                    const row = window.document.createElement('tr');

                    row.className =
                        'text-sm transition hover:bg-slate-50';

                    row.innerHTML = `
            <td class="px-6 py-4">
                <p class="font-bold text-slate-800">
                    ${escapeHtml(documentItem.file_name)}
                </p>

                <p class="mt-1 text-xs text-slate-500">
                    ${escapeHtml(documentItem.title)}
                </p>
            </td>

            <td class="px-6 py-4">
                <span
                    class="inline-flex rounded-full px-3 py-1
                    text-xs font-bold ${categoryClasses}"
            >
                    ${categoryLabel}
                </span>
            </td>

            <td class="px-6 py-4 text-slate-600">
                <p>
                    ${escapeHtml(documentItem.file_type)}
                </p>

                <p class="mt-1 text-xs text-slate-400">
                    ${formatFileSize(documentItem.file_size)}
                </p>
            </td>

            <td class="px-6 py-4">
                <span class="${status.classes}">
                    ${status.label}
                </span>
            </td>

            <td class="px-6 py-4 text-slate-600">
                ${formatDate(documentItem.uploaded_at)}
            </td>
        `;

                    documentsTableBody.appendChild(row);
                });
            }

            function statusDetails(status) {
                const statuses = {
                    uploaded: {
                        label: 'Yüklendi',
                        classes:
                            'inline-flex rounded-full bg-blue-100 px-3 py-1 ' +
                            'text-xs font-bold text-blue-700',
                    },
                    processing: {
                        label: 'İşleniyor',
                        classes:
                            'inline-flex animate-pulse rounded-full bg-amber-100 ' +
                            'px-3 py-1 text-xs font-bold text-amber-700',
                    },
                    processed: {
                        label: 'Tamamlandı',
                        classes:
                            'inline-flex rounded-full bg-emerald-100 px-3 py-1 ' +
                            'text-xs font-bold text-emerald-700',
                    },
                    failed: {
                        label: 'Başarısız',
                        classes:
                            'inline-flex rounded-full bg-red-100 px-3 py-1 ' +
                            'text-xs font-bold text-red-700',
                    },
                };

                return statuses[status] || {
                    label: status || 'Bilinmiyor',
                    classes:
                        'inline-flex rounded-full bg-slate-100 px-3 py-1 ' +
                        'text-xs font-bold text-slate-700',
                };
            }

            function formatFileSize(bytes) {
                const size = Number(bytes);

                if (!size) {
                    return '0 B';
                }

                if (size < 1024) {
                    return `${size} B`;
                }

                if (size < 1024 * 1024) {
                    return `${(size / 1024).toFixed(1)} KB`;
                }

                return `${(size / (1024 * 1024)).toFixed(1)} MB`;
            }

            function formatDate(date) {
                if (!date) {
                    return '-';
                }

                return new Date(date).toLocaleString('tr-TR');
            }

            function escapeHtml(value) {
                const characters = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;',
                };

                return String(value ?? '').replace(
                    /[&<>"']/g,
                    (character) => characters[character]
                );
            }

            function startPolling() {
                stopPolling();

                pollingTimer = setInterval(() => {
                    if (!document.hidden) {
                        loadDocuments(true);
                    }
                }, POLLING_INTERVAL);
            }

            function stopPolling() {
                if (pollingTimer) {
                    clearInterval(pollingTimer);
                    pollingTimer = null;
                }
            }

            if (getToken()) {
                showAuthenticatedApplication();
                loadDocuments();
                startPolling();
            } else {
                showLoginPanel();
            }
        })();
    </script>
@endpush
