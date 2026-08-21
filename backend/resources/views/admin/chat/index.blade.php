@extends('layouts.admin')

@section('title', 'AI Assistant | Aura')
@section('page-title', 'AI Assistant')

@section('content')
    <style>
        #chat-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
        }

        #chat-layout > aside,
        #chat-layout > section,
        #conversation-list,
        #messages-container,
        #sources-list {
            min-height: 0;
        }

        #conversation-list,
        #messages-container,
        #sources-list {
            overflow-y: auto;
        }

        #chat-layout > section > header,
        #typing-indicator,
        #message-form {
            flex-shrink: 0;
        }

        @media (min-width: 1280px) {
            #chat-layout {
                grid-template-columns: 260px minmax(0, 1fr) 300px;
                height: calc(100vh - 9rem);
            }
        }
    </style>

    <div
        id="global-message"
        class="mb-4 hidden rounded-xl border px-4 py-3 text-sm font-semibold"
        role="alert"
    ></div>

    {{-- Giriş paneli --}}
    <section
        id="login-panel"
        class="mx-auto hidden max-w-md rounded-2xl
               border border-slate-200 bg-white p-6 shadow-sm"
    >
        <h2 class="text-xl font-bold text-slate-900">
            AI Assistant’a Giriş
        </h2>

        <p class="mt-2 text-sm text-slate-500">
            Sohbetlerinize erişmek için hesabınızla giriş yapın.
        </p>

        <form id="login-form" class="mt-6 space-y-4">
            <div>
                <label
                    for="email"
                    class="mb-1 block text-sm font-semibold text-slate-700"
                >
                    E-posta
                </label>

                <input
                    id="email"
                    name="email"
                    type="email"
                    required
                    autocomplete="email"
                    class="w-full rounded-xl border border-slate-300
                           px-4 py-3 outline-none transition
                           focus:border-blue-500 focus:ring-4
                           focus:ring-blue-500/10"
                >
            </div>

            <div>
                <label
                    for="password"
                    class="mb-1 block text-sm font-semibold text-slate-700"
                >
                    Şifre
                </label>

                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    class="w-full rounded-xl border border-slate-300
                           px-4 py-3 outline-none transition
                           focus:border-blue-500 focus:ring-4
                           focus:ring-blue-500/10"
                >
            </div>

            <button
                id="login-button"
                type="submit"
                class="w-full rounded-xl bg-[#14213d]
                       px-4 py-3 font-semibold text-white
                       transition hover:bg-slate-800
                       disabled:cursor-not-allowed disabled:opacity-60"
            >
                Giriş Yap
            </button>
        </form>
    </section>

    {{-- Sohbet uygulaması --}}
    <section id="chat-application" class="hidden">
        <div
            id="chat-layout"
            class="min-h-[650px] gap-4"
        >
            {{-- Sol panel: konuşma geçmişi --}}
            <aside
                class="flex min-h-0 flex-col overflow-hidden
                       rounded-2xl border border-slate-200 bg-white"
            >
                <div class="border-b border-slate-200 p-4">
                    <button
                        id="new-conversation-button"
                        type="button"
                        class="flex w-full items-center justify-center
                               gap-2 rounded-xl bg-[#14213d]
                               px-4 py-3 text-sm font-semibold
                               text-white transition hover:bg-slate-800"
                    >
                        <span class="text-lg">＋</span>
                        Yeni Sohbet
                    </button>
                </div>

                <div class="px-4 pb-2 pt-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-800">
                            Konuşma Geçmişi
                        </h2>

                        <span
                            id="conversation-count"
                            class="rounded-full bg-slate-100
                                   px-2 py-1 text-xs text-slate-500"
                        >
                            0
                        </span>
                    </div>
                </div>

                <div
                    id="conversation-list"
                    class="min-h-0 flex-1 space-y-2 overflow-y-auto px-3 pb-4"
                ></div>
            </aside>

            {{-- Orta panel: mesajlaşma --}}
            <section
                class="flex min-h-[650px] min-w-0 flex-col
                       overflow-hidden rounded-2xl
                       border border-slate-200 bg-white
                       xl:min-h-0"
            >
                <header
                    class="flex min-h-20 items-center
                           justify-between gap-4
                           border-b border-slate-200 px-5"
                >
                    <div class="min-w-0">
                        <h2
                            id="active-conversation-title"
                            class="truncate font-bold text-slate-900"
                        >
                            Yeni Sohbet
                        </h2>

                        <p class="mt-1 text-xs text-slate-500">
                            Yalnızca yüklediğiniz dokümanlara göre cevap verir.
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <span
                            class="hidden rounded-full bg-emerald-100
                                   px-3 py-1 text-xs font-semibold
                                   text-emerald-700 sm:inline"
                        >
                            AI aktif
                        </span>

                        <button
                            id="logout-button"
                            type="button"
                            class="rounded-lg border border-slate-200
                                   px-3 py-2 text-xs font-semibold
                                   text-slate-600 hover:bg-slate-50"
                        >
                            Çıkış
                        </button>
                    </div>
                </header>

                <div
                    id="messages-container"
                    class="min-h-0 flex-1 space-y-5 overflow-y-auto
                           bg-slate-50/70 p-5"
                    aria-live="polite"
                ></div>

                <div
                    id="typing-indicator"
                    class="hidden border-t border-slate-100
                           bg-slate-50 px-5 py-3"
                >
                    <div class="flex items-center gap-3 text-sm text-slate-500">
                        <span class="flex gap-1">
                            <span
                                class="size-2 animate-bounce rounded-full
                                       bg-blue-500 [animation-delay:-0.3s]"
                            ></span>
                            <span
                                class="size-2 animate-bounce rounded-full
                                       bg-blue-500 [animation-delay:-0.15s]"
                            ></span>
                            <span
                                class="size-2 animate-bounce rounded-full
                                       bg-blue-500"
                            ></span>
                        </span>

                        Aura yanıt hazırlıyor...
                    </div>
                </div>

                <form
                    id="message-form"
                    class="border-t border-slate-200 bg-white p-4"
                >
                    <div class="flex items-end gap-3">
                        <div class="min-w-0 flex-1">
                            <textarea
                                id="message-input"
                                rows="2"
                                maxlength="4000"
                                placeholder="Dokümanlarınız hakkında bir soru sorun..."
                                class="max-h-40 min-h-14 w-full resize-none
                                       rounded-xl border border-slate-300
                                       px-4 py-3 text-sm outline-none
                                       transition focus:border-blue-500
                                       focus:ring-4 focus:ring-blue-500/10"
                            ></textarea>

                            <div class="mt-1 flex justify-between px-1">
                                <span class="text-xs text-slate-400">
                                    Enter: Gönder · Shift+Enter: Yeni satır
                                </span>

                                <span
                                    id="character-count"
                                    class="text-xs text-slate-400"
                                >
                                    0 / 4000
                                </span>
                            </div>
                        </div>

                        <button
                            id="send-button"
                            type="submit"
                            class="grid size-14 shrink-0 place-items-center
                                   rounded-xl bg-blue-600 text-xl text-white
                                   transition hover:bg-blue-700
                                   disabled:cursor-not-allowed
                                   disabled:opacity-50"
                            aria-label="Mesajı gönder"
                        >
                            ➤
                        </button>
                    </div>
                </form>
            </section>

            {{-- Sağ panel: kaynaklar --}}
            <aside
                class="flex min-h-0 flex-col overflow-hidden
                       rounded-2xl border border-slate-200 bg-white"
            >
                <div class="border-b border-slate-200 p-5">
                    <h2 class="font-bold text-slate-900">
                        Kaynaklar
                    </h2>

                    <p class="mt-1 text-xs text-slate-500">
                        Son AI cevabında kullanılan dokümanlar
                    </p>
                </div>

                <div
                    id="sources-list"
                    class="min-h-0 flex-1 space-y-3 overflow-y-auto p-4"
                ></div>
            </aside>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            'use strict';

            const TOKEN_KEY = 'aura_document_token';
            const ACTIVE_CONVERSATION_KEY =
                'aura_active_conversation_id';

            const globalMessage =
                document.getElementById('global-message');

            const loginPanel =
                document.getElementById('login-panel');

            const loginForm =
                document.getElementById('login-form');

            const loginButton =
                document.getElementById('login-button');

            const chatApplication =
                document.getElementById('chat-application');

            const logoutButton =
                document.getElementById('logout-button');

            const newConversationButton =
                document.getElementById('new-conversation-button');

            const conversationList =
                document.getElementById('conversation-list');

            const conversationCount =
                document.getElementById('conversation-count');

            const activeConversationTitle =
                document.getElementById('active-conversation-title');

            const messagesContainer =
                document.getElementById('messages-container');

            const typingIndicator =
                document.getElementById('typing-indicator');

            const messageForm =
                document.getElementById('message-form');

            const messageInput =
                document.getElementById('message-input');

            const sendButton =
                document.getElementById('send-button');

            const characterCount =
                document.getElementById('character-count');

            const sourcesList =
                document.getElementById('sources-list');

            let conversations = [];
            let activeConversationId =
                Number(
                    sessionStorage.getItem(
                        ACTIVE_CONVERSATION_KEY
                    )
                ) || null;
            let isSending = false;

            function getToken() {
                return sessionStorage.getItem(TOKEN_KEY);
            }

            function rememberActiveConversation(conversationId) {
                activeConversationId = conversationId;

                if (conversationId === null) {
                    sessionStorage.removeItem(
                        ACTIVE_CONVERSATION_KEY
                    );
                    return;
                }

                sessionStorage.setItem(
                    ACTIVE_CONVERSATION_KEY,
                    String(conversationId)
                );
            }

            function scrollMessagesToBottom() {
                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        messagesContainer.scrollTop =
                            messagesContainer.scrollHeight;
                    });
                });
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
                    'mb-4 rounded-xl border px-4 py-3 ' +
                    'text-sm font-semibold ' + styles[type];

                globalMessage.textContent = message;
                globalMessage.classList.remove('hidden');
            }

            function hideMessage() {
                globalMessage.classList.add('hidden');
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

            function showLoginPanel(message = null) {
                sessionStorage.removeItem(TOKEN_KEY);
                loginPanel.classList.remove('hidden');
                chatApplication.classList.add('hidden');

                if (message) {
                    showMessage(message, 'error');
                }
            }

            function showChatApplication() {
                loginPanel.classList.add('hidden');
                chatApplication.classList.remove('hidden');
            }

            async function apiRequest(url, options = {}) {
                const token = getToken();

                const response = await fetch(url, {
                    ...options,
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${token}`,
                        ...(options.body
                            ? {'Content-Type': 'application/json'}
                            : {}),
                        ...(options.headers || {}),
                    },
                });

                const data = await parseResponse(response);

                if (response.status === 401) {
                    showLoginPanel(
                        'Oturum süreniz sona erdi. Tekrar giriş yapın.'
                    );

                    throw new Error('Oturum sona erdi.');
                }

                if (!response.ok) {
                    throw new Error(
                        firstError(data, 'İşlem gerçekleştirilemedi.')
                    );
                }

                return data;
            }

            function formatDate(value) {
                if (!value) {
                    return '';
                }

                return new Intl.DateTimeFormat('tr-TR', {
                    day: '2-digit',
                    month: 'short',
                    hour: '2-digit',
                    minute: '2-digit',
                }).format(new Date(value));
            }

            function similarityPercentage(value) {
                const score = Number(value);

                if (!Number.isFinite(score)) {
                    return '—';
                }

                return `${Math.round(score * 100)}%`;
            }

            function documentUrl(source) {
                const documentId =
                    encodeURIComponent(source.document_id);

                const parameters = new URLSearchParams();

                if (
                    source.page_number !== null &&
                    source.page_number !== undefined
                ) {
                    parameters.set(
                        'page',
                        String(source.page_number)
                    );
                }

                if (
                    source.chunk_index !== null &&
                    source.chunk_index !== undefined
                ) {
                    parameters.set(
                        'chunk',
                        String(source.chunk_index)
                    );
                }

                const query = parameters.toString();

                return `/admin/documents/${documentId}` +
                    (query ? `?${query}` : '');
            }

            function getActiveConversation() {
                return conversations.find(
                    conversation =>
                        Number(conversation.id) ===
                        Number(activeConversationId)
                ) || null;
            }

            function createEmptyState(title, description) {
                const wrapper = document.createElement('div');

                wrapper.className =
                    'flex h-full min-h-40 flex-col items-center ' +
                    'justify-center px-6 text-center';

                const icon = document.createElement('div');
                icon.className =
                    'mb-3 grid size-12 place-items-center ' +
                    'rounded-2xl bg-slate-100 text-xl';
                icon.textContent = '✦';

                const heading = document.createElement('strong');
                heading.className = 'text-sm text-slate-700';
                heading.textContent = title;

                const paragraph = document.createElement('p');
                paragraph.className =
                    'mt-1 max-w-sm text-xs leading-5 text-slate-500';
                paragraph.textContent = description;

                wrapper.append(icon, heading, paragraph);

                return wrapper;
            }

            function renderConversationList() {
                conversationList.replaceChildren();
                conversationCount.textContent = conversations.length;

                if (!conversations.length) {
                    conversationList.append(
                        createEmptyState(
                            'Henüz sohbet yok',
                            'İlk sorunuzu göndererek yeni bir sohbet başlatın.'
                        )
                    );

                    return;
                }

                conversations.forEach(conversation => {
                    const button = document.createElement('button');

                    const isActive =
                        Number(conversation.id) ===
                        Number(activeConversationId);

                    button.type = 'button';
                    button.className =
                        'w-full rounded-xl border p-3 text-left transition ' +
                        (isActive
                            ? 'border-blue-200 bg-blue-50'
                            : 'border-transparent hover:bg-slate-50');

                    const title = document.createElement('strong');
                    title.className =
                        'block truncate text-sm ' +
                        (isActive
                            ? 'text-blue-800'
                            : 'text-slate-700');

                    title.textContent =
                        conversation.title || 'Yeni Sohbet';

                    const meta = document.createElement('span');
                    meta.className =
                        'mt-1 block text-xs text-slate-400';

                    meta.textContent =
                        `${conversation.messages?.length || 0} mesaj` +
                        (conversation.updated_at
                            ? ` · ${formatDate(conversation.updated_at)}`
                            : '');

                    button.append(title, meta);

                    button.addEventListener('click', () => {
                        rememberActiveConversation(
                            conversation.id
                        );
                        renderApplication();
                    });

                    conversationList.append(button);
                });
            }

            function createSourceLink(source, compact = false) {
                const link = document.createElement('a');

                link.href = documentUrl(source);
                link.className =
                    'block rounded-xl border border-slate-200 bg-white ' +
                    'transition hover:border-blue-300 hover:bg-blue-50 ' +
                    (compact ? 'px-3 py-2' : 'p-4');

                const title = document.createElement('strong');
                title.className =
                    'block truncate text-xs text-slate-800';
                title.textContent =
                    source.document_title || 'İsimsiz doküman';

                const details = document.createElement('span');
                details.className =
                    'mt-1 block text-xs text-slate-500';

                const page = source.page_number
                    ? `Sayfa ${source.page_number}`
                    : 'Sayfa bilgisi yok';

                details.textContent =
                    `${page} · Benzerlik: ` +
                    similarityPercentage(source.similarity_score);

                link.append(title, details);

                return link;
            }

            function renderSources(sources = []) {
                sourcesList.replaceChildren();

                if (!sources.length) {
                    sourcesList.append(
                        createEmptyState(
                            'Kaynak bulunamadı',
                            'Bu cevap için kullanılabilecek bir doküman kaynağı bulunamadı.'
                        )
                    );

                    return;
                }

                sources.forEach(source => {
                    sourcesList.append(createSourceLink(source));
                });
            }

            function createMessageElement(message) {
                const isUser = message.role === 'user';

                const wrapper = document.createElement('article');
                wrapper.className =
                    'flex ' + (isUser ? 'justify-end' : 'justify-start');

                const column = document.createElement('div');
                column.className =
                    'max-w-[88%] space-y-2 lg:max-w-[78%]';

                const label = document.createElement('div');
                label.className =
                    'px-1 text-xs font-semibold text-slate-500';
                label.textContent = isUser ? 'Siz' : 'Aura AI';

                const bubble = document.createElement('div');
                bubble.className =
                    'whitespace-pre-wrap rounded-2xl px-4 py-3 ' +
                    'text-sm leading-6 shadow-sm ' +
                    (isUser
                        ? 'rounded-br-md bg-[#14213d] text-white'
                        : 'rounded-bl-md border border-slate-200 bg-white text-slate-700');

                bubble.textContent = message.content;

                const meta = document.createElement('div');
                meta.className =
                    'px-1 text-[11px] text-slate-400 ' +
                    (isUser ? 'text-right' : '');

                meta.textContent = formatDate(message.created_at);

                column.append(label, bubble, meta);

                if (!isUser) {
                    const sourceArea = document.createElement('div');
                    sourceArea.className = 'space-y-2';

                    const sources = Array.isArray(message.sources)
                        ? message.sources
                        : [];

                    if (sources.length) {
                        const sourceTitle =
                            document.createElement('p');

                        sourceTitle.className =
                            'px-1 text-[11px] font-bold uppercase ' +
                            'tracking-wider text-slate-400';

                        sourceTitle.textContent = 'Kaynaklar';
                        sourceArea.append(sourceTitle);

                        sources.forEach(source => {
                            sourceArea.append(
                                createSourceLink(source, true)
                            );
                        });
                    } else {
                        const noSource = document.createElement('p');

                        noSource.className =
                            'rounded-lg bg-amber-50 px-3 py-2 ' +
                            'text-xs text-amber-700';

                        noSource.textContent = 'Kaynak bulunamadı.';
                        sourceArea.append(noSource);
                    }

                    column.append(sourceArea);

                    wrapper.addEventListener('click', event => {
                        if (!event.target.closest('a')) {
                            renderSources(sources);
                        }
                    });
                }

                wrapper.append(column);

                return wrapper;
            }

            function renderMessages() {
                messagesContainer.replaceChildren();

                const conversation = getActiveConversation();

                activeConversationTitle.textContent =
                    conversation?.title || 'Yeni Sohbet';

                if (!conversation || !conversation.messages?.length) {
                    messagesContainer.append(
                        createEmptyState(
                            'Aura’ya bir soru sorun',
                            'AI yalnızca işlenmiş dokümanlarınızı kaynak olarak kullanacaktır.'
                        )
                    );

                    renderSources([]);
                    return;
                }

                conversation.messages.forEach(message => {
                    messagesContainer.append(
                        createMessageElement(message)
                    );
                });

                const lastAssistantMessage = [...conversation.messages]
                    .reverse()
                    .find(message => message.role === 'assistant');

                renderSources(lastAssistantMessage?.sources || []);

                scrollMessagesToBottom();
            }

            function renderApplication() {
                renderConversationList();
                renderMessages();
            }

            async function loadConversations() {
                const data = await apiRequest('/api/conversations');

                conversations = Array.isArray(data.conversations)
                    ? data.conversations
                    : [];

                const activeStillExists = conversations.some(
                    conversation =>
                        Number(conversation.id) ===
                        Number(activeConversationId)
                );

                if (!activeStillExists) {
                    rememberActiveConversation(
                        conversations[0]?.id || null
                    );
                }

                renderApplication();
            }

            async function createConversation() {
                const data = await apiRequest('/api/conversations', {
                    method: 'POST',
                    body: JSON.stringify({}),
                });

                const conversation = data.conversation;
                conversations.unshift(conversation);
                rememberActiveConversation(
                    conversation.id
                );

                renderApplication();

                return conversation;
            }

            function setSendingState(sending) {
                isSending = sending;
                sendButton.disabled = sending;
                messageInput.disabled = sending;
                newConversationButton.disabled = sending;

                typingIndicator.classList.toggle('hidden', !sending);

                if (sending) {
                    scrollMessagesToBottom();
                }
            }

            loginForm.addEventListener('submit', async event => {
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

                    showChatApplication();
                    await loadConversations();

                    showMessage(
                        'Giriş başarıyla tamamlandı.',
                        'success'
                    );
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
                    conversations = [];
                    rememberActiveConversation(null);
                    showLoginPanel();
                    showMessage('Oturum kapatıldı.', 'info');
                }
            });

            newConversationButton.addEventListener('click', () => {
                if (isSending) {
                    return;
                }

                rememberActiveConversation(null);
                hideMessage();
                renderApplication();
                messageInput.focus();
            });

            messageInput.addEventListener('input', () => {
                characterCount.textContent =
                    `${messageInput.value.length} / 4000`;

                messageInput.style.height = 'auto';
                messageInput.style.height =
                    `${Math.min(messageInput.scrollHeight, 160)}px`;
            });

            messageInput.addEventListener('keydown', event => {
                if (
                    event.key === 'Enter' &&
                    !event.shiftKey
                ) {
                    event.preventDefault();
                    messageForm.requestSubmit();
                }
            });

            messageForm.addEventListener('submit', async event => {
                event.preventDefault();
                hideMessage();

                const question = messageInput.value.trim();

                if (question.length < 2) {
                    showMessage(
                        'Mesaj en az 2 karakter olmalıdır.',
                        'error'
                    );
                    return;
                }

                if (isSending) {
                    return;
                }

                let conversation = getActiveConversation();
                let temporaryMessage = null;

                try {
                    setSendingState(true);

                    if (!conversation) {
                        conversation = await createConversation();
                    }

                    temporaryMessage = {
                        id: `temporary-${Date.now()}`,
                        role: 'user',
                        content: question,
                        created_at: new Date().toISOString(),
                        sources: [],
                    };

                    conversation.messages =
                        conversation.messages || [];

                    conversation.messages.push(temporaryMessage);

                    messageInput.value = '';
                    characterCount.textContent = '0 / 4000';
                    messageInput.style.height = 'auto';

                    renderMessages();

                    const data = await apiRequest(
                        `/api/conversations/${conversation.id}/messages`,
                        {
                            method: 'POST',
                            body: JSON.stringify({
                                message: question,
                            }),
                        }
                    );

                    conversation.messages =
                        conversation.messages.filter(
                            message =>
                                message.id !== temporaryMessage.id
                        );

                    conversation.messages.push(
                        data.user_message,
                        data.assistant_message
                    );

                    conversation.title =
                        data.conversation?.title ||
                        conversation.title;

                    conversation.updated_at =
                        data.assistant_message?.created_at ||
                        new Date().toISOString();

                    conversations = [
                        conversation,
                        ...conversations.filter(
                            item =>
                                Number(item.id) !==
                                Number(conversation.id)
                        ),
                    ];

                    renderApplication();
                } catch (error) {
                    if (conversation && temporaryMessage) {
                        conversation.messages =
                            conversation.messages.filter(
                                message =>
                                    message.id !==
                                    temporaryMessage.id
                            );
                    }

                    messageInput.value = question;
                    characterCount.textContent =
                        `${question.length} / 4000`;

                    renderApplication();
                    showMessage(error.message, 'error');
                } finally {
                    setSendingState(false);
                    messageInput.focus();
                }
            });

            async function initialize() {
                if (!getToken()) {
                    showLoginPanel();
                    return;
                }

                showChatApplication();

                try {
                    await loadConversations();
                } catch (error) {
                    if (getToken()) {
                        showMessage(error.message, 'error');
                    }
                }
            }

            initialize();
        })();
    </script>
@endpush
