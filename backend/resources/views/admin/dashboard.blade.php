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
                Sistemdeki içerik ve işlem sayılarını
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
                'title' => 'Documents',
                'value' => $summary['documents'],
                'description' => 'Toplam doküman',
                'icon' => 'DC',
                'color' => 'text-blue-600',
                'background' => 'bg-blue-50',
            ],
            [
                'title' => 'AI Questions',
                'value' => $summary['ai_questions'],
                'description' => 'Sorulan AI sorusu',
                'icon' => 'AI',
                'color' => 'text-purple-600',
                'background' => 'bg-purple-50',
            ],
            [
                'title' => 'Websites',
                'value' => $summary['websites'],
                'description' => 'Kayıtlı web sitesi',
                'icon' => 'WB',
                'color' => 'text-emerald-600',
                'background' => 'bg-emerald-50',
            ],
            [
                'title' => 'Audits',
                'value' => $summary['audits'],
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
                        class="rounded-full bg-slate-100 px-2.5 py-1
                               text-[9px] font-bold text-slate-500"
                    >
                        Mock data
                    </span>
                </div>

                <div class="mt-6">
                    <span class="text-xs font-semibold text-slate-500">
                        {{ $card['title'] }}
                    </span>

                    <strong class="my-2 block text-4xl">
                        {{ number_format($card['value']) }}
                    </strong>

                    <span class="text-xs text-slate-500">
                        {{ $card['description'] }}
                    </span>
                </div>
            </article>
        @endforeach
    </section>

    <section
        class="mt-6 rounded-2xl border border-slate-200
               bg-white p-6 shadow-sm"
    >
        <div
            class="flex flex-col justify-between gap-4
                   sm:flex-row sm:items-center"
        >
            <div>
                <span
                    class="text-[10px] font-bold tracking-[0.18em]
                           text-blue-600"
                >
                    SİSTEM DURUMU
                </span>

                <h3 class="mt-1 text-lg font-bold">
                    Son aktiviteler
                </h3>
            </div>

            <button
                type="button"
                class="w-fit rounded-lg border border-slate-200
                       px-4 py-2 text-xs font-semibold
                       hover:bg-slate-50"
            >
                Tümünü görüntüle
            </button>
        </div>

        <div
            class="mt-6 flex items-center gap-4 rounded-xl
                   bg-slate-50 p-5"
        >
            <div
                class="grid size-10 shrink-0 place-items-center
                       rounded-full bg-emerald-500 font-bold
                       text-white"
            >
                ✓
            </div>

            <div>
                <strong class="text-sm">
                    Sistem çalışmaya hazır
                </strong>

                <p class="mt-1 text-xs text-slate-500">
                    Aktivite kayıtları ilerleyen aşamalarda
                    bu alanda gösterilecek.
                </p>
            </div>
        </div>
    </section>
@endsection
