<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>@yield('title', 'Aura Admin')</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>

<body
    class="min-h-screen overflow-x-hidden
           bg-white text-slate-900"
>
<div
    id="sidebar-overlay"
    class="fixed inset-0 z-40 hidden
           bg-slate-950/50 lg:hidden"
></div>

<aside
    id="sidebar"
    class="fixed inset-y-3 left-3 z-50
           flex h-[calc(100vh-1.5rem)] w-72
           -translate-x-[calc(100%+1rem)]
           flex-col rounded-[28px]
           bg-[#14213d] px-5 py-6
           text-white shadow-2xl
           transition-transform duration-300
           lg:translate-x-0"
>
    <div class="mb-8 flex items-center gap-3 px-2">
        <div
            class="grid size-11 place-items-center
                   rounded-xl bg-white text-xl
                   font-black text-[#14213d]"
        >
            A
        </div>

        <div>
            <strong class="block text-lg">
                Aura
            </strong>

            <span class="text-xs text-slate-400">
                Admin Panel
            </span>
        </div>
    </div>

    <nav class="flex flex-1 flex-col gap-2">
        <span
            class="mb-1 px-3 text-[10px]
                   font-bold tracking-[0.18em]
                   text-slate-500"
        >
            YÖNETİM
        </span>

        <a
            href="{{ route('admin.dashboard') }}"
            class="flex min-h-12 items-center
                   gap-3 rounded-xl border-l-4
                   px-3 transition
                   {{ request()->routeIs('admin.dashboard')
                        ? 'border-blue-400 bg-white/10 text-white'
                        : 'border-transparent text-slate-300 hover:bg-white/5 hover:text-white' }}"
        >
            <span
                class="grid size-8 place-items-center
                       rounded-lg bg-white/10
                       text-[10px] font-bold"
            >
                DB
            </span>

            <span>Dashboard</span>
        </a>

        <a
            href="{{ route('admin.chat.index') }}"
            class="flex min-h-12 items-center
                   gap-3 rounded-xl border-l-4
                   px-3 transition
                   {{ request()->routeIs('admin.chat.*')
                        ? 'border-blue-400 bg-white/10 text-white'
                        : 'border-transparent text-slate-300 hover:bg-white/5 hover:text-white' }}"
        >
            <span
                class="grid size-8 place-items-center
                       rounded-lg bg-white/10
                       text-[10px] font-bold"
            >
                AI
            </span>

            <span>AI Assistant</span>
        </a>

        <a
            href="{{ route('admin.documents.index') }}"
            class="flex min-h-12 items-center
                   gap-3 rounded-xl border-l-4
                   px-3 transition
                   {{ request()->routeIs('admin.documents.*')
                        ? 'border-blue-400 bg-white/10 text-white'
                        : 'border-transparent text-slate-300 hover:bg-white/5 hover:text-white' }}"
        >
            <span
                class="grid size-8 place-items-center
                       rounded-lg bg-white/10
                       text-[10px] font-bold"
            >
                DC
            </span>

            <span>Documents</span>
        </a>

        <a
            href="{{ route('admin.websites.index') }}"
            class="flex min-h-12 items-center
           gap-3 rounded-xl border-l-4
           px-3 transition
           {{ request()->routeIs('admin.websites.*')
                ? 'border-blue-400 bg-white/10 text-white'
                : 'border-transparent text-slate-300 hover:bg-white/5 hover:text-white' }}"
        >
    <span
        class="grid size-8 place-items-center
               rounded-lg bg-white/10
               text-[10px] font-bold"
    >
        WB
    </span>

            <span>Websites</span>
        </a>

        <a
            href="#"
            class="flex min-h-12 items-center
                   gap-3 rounded-xl border-l-4
                   border-transparent px-3
                   text-slate-300 transition
                   hover:bg-white/5 hover:text-white"
        >
            <span
                class="grid size-8 place-items-center
                       rounded-lg bg-white/10
                       text-[10px] font-bold"
            >
                RP
            </span>

            <span>Reports</span>
        </a>

        <a
            href="#"
            class="flex min-h-12 items-center
                   gap-3 rounded-xl border-l-4
                   border-transparent px-3
                   text-slate-300 transition
                   hover:bg-white/5 hover:text-white"
        >
            <span
                class="grid size-8 place-items-center
                       rounded-lg bg-white/10
                       text-[10px] font-bold"
            >
                US
            </span>

            <span>Users</span>
        </a>

        <span
            class="mb-1 mt-5 px-3
                   text-[10px] font-bold
                   tracking-[0.18em]
                   text-slate-500"
        >
            SİSTEM
        </span>

        <a
            href="#"
            class="flex min-h-12 items-center
                   gap-3 rounded-xl border-l-4
                   border-transparent px-3
                   text-slate-300 transition
                   hover:bg-white/5 hover:text-white"
        >
            <span
                class="grid size-8 place-items-center
                       rounded-lg bg-white/10
                       text-[10px] font-bold"
            >
                ST
            </span>

            <span>Settings</span>
        </a>
    </nav>

    <div
        class="flex items-center gap-3
               rounded-xl border border-white/10
               bg-white/5 p-4"
    >
        <span
            class="size-2.5 shrink-0 rounded-full
                   bg-emerald-400
                   ring-4 ring-emerald-400/10"
        ></span>

        <div>
            <strong class="block text-xs">
                Sistem aktif
            </strong>

            <span class="text-[10px] text-slate-400">
                Tüm servisler çalışıyor
            </span>
        </div>
    </div>
</aside>

<div
    class="min-h-screen bg-slate-50
           lg:ml-[19.5rem]"
>
    <header
        class="sticky top-0 z-30
               flex min-h-20 items-center
               justify-between gap-4
               border-b border-slate-200
               bg-white/95 px-5
               backdrop-blur md:px-8"
    >
        <div class="flex items-center gap-4">
            <button
                id="menu-button"
                type="button"
                class="grid size-11 place-items-center
                       rounded-xl border
                       border-slate-200 bg-white
                       text-xl lg:hidden"
                aria-label="Menüyü aç"
            >
                ☰
            </button>

            <div>
                <span
                    class="text-[10px] font-bold
                           tracking-wider text-slate-500"
                >
                    ADMIN PANEL
                </span>

                <h1 class="text-xl font-bold">
                    @yield('page-title', 'Dashboard')
                </h1>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <div
                class="hidden items-center gap-2
                       rounded-xl border
                       border-slate-200 bg-slate-50
                       px-4 py-2.5 md:flex"
            >
                <span class="text-slate-400">
                    ⌕
                </span>

                <input
                    type="search"
                    placeholder="Sistemde ara..."
                    class="w-48 bg-transparent
                           text-sm outline-none"
                >
            </div>

            <button
                type="button"
                class="grid size-11 place-items-center
                       rounded-xl border
                       border-slate-200 bg-white"
                aria-label="Bildirimler"
            >
                🔔
            </button>

            <div class="flex items-center gap-3">
                <div
                    class="grid size-11 place-items-center
                           rounded-xl bg-[#14213d]
                           text-xs font-bold text-white"
                >
                    MÖ
                </div>

                <div class="hidden xl:block">
                    <strong class="block text-sm">
                        Mert Öztürk
                    </strong>

                    <span class="text-xs text-slate-500">
                        Sistem Yöneticisi
                    </span>
                </div>
            </div>
        </div>
    </header>

    <main class="p-5 md:p-8">
        @yield('content')
    </main>
</div>

<script>
    const menuButton =
        document.getElementById('menu-button');

    const sidebar =
        document.getElementById('sidebar');

    const overlay =
        document.getElementById('sidebar-overlay');

    const hiddenSidebarClass =
        '-translate-x-[calc(100%+1rem)]';

    function openSidebar() {
        sidebar?.classList.remove(hiddenSidebarClass);
        overlay?.classList.remove('hidden');
    }

    function closeSidebar() {
        sidebar?.classList.add(hiddenSidebarClass);
        overlay?.classList.add('hidden');
    }

    menuButton?.addEventListener(
        'click',
        openSidebar
    );

    overlay?.addEventListener(
        'click',
        closeSidebar
    );
</script>

@stack('scripts')
</body>
</html>
