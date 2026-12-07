<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $brandNameEn }} — {{ __('catalog.public_menu_design') }}</title>
    @vite(['resources/css/app.css'])
    <style>
        :root {
            --menu-green: #225B3A;
            --menu-green-dark: #19452B;
            --menu-cream: #F4F1E8;
            --menu-card-photo: #FAF7EE;
            --menu-orange: #E68A2E;
            --menu-orange-bar: #F39221;
            --menu-ink: #1F3B2C;
        }

        body {
            background: #173F28;
            color: var(--menu-ink);
            font-family: 'Inter', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
            margin: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .font-ar {
            font-family: 'Tajawal', 'Inter', ui-sans-serif, system-ui, sans-serif;
        }

        .menu-board {
            background-color: var(--menu-green);
            position: relative;
            overflow: hidden;
        }

        .menu-sheet {
            background-color: var(--menu-cream);
            border-radius: 1.75rem;
            overflow: hidden;
        }

        .menu-item-row {
            border-bottom: 1px solid rgba(34, 91, 58, 0.28);
        }

        .menu-item-row:last-child {
            border-bottom: none;
        }

        #qr-print-sheet {
            display: none;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm;
            }

            body {
                background: var(--menu-green) !important;
            }

            .no-print {
                display: none !important;
            }

            body.print-qr-only {
                background: #ffffff !important;
            }

            body.print-qr-only #menu-board-wrapper {
                display: none !important;
            }

            body.print-qr-only #qr-print-sheet {
                display: flex !important;
            }
        }
    </style>
</head>
<body class="min-h-screen antialiased">
    {{-- Top Action Header (only for logged-in staff; hidden when printing) --}}
    @if(auth('tenant')->check())
        <header class="no-print sticky top-0 z-40 border-b border-white/15 bg-[#19452B]/95 backdrop-blur-md">
            <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3">
                <div class="flex items-center gap-2.5 text-white min-w-0">
                    @if($logoUrl)
                        <img src="{{ asset($logoUrl) }}" alt="{{ $brandNameEn }}" class="h-8 w-8 shrink-0 rounded-lg bg-white/10 object-contain p-0.5">
                    @endif
                    <span class="truncate text-sm font-bold tracking-wide uppercase">{{ $brandNameEn }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        onclick="printMenuBoard()"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#F39221] px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-[#dc7f14] cursor-pointer"
                        data-testid="print-menu-btn"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 6 2 18 2 18 9"/>
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                            <rect x="6" y="14" width="12" height="8"/>
                        </svg>
                        <span>{{ __('catalog.print_menu') }}</span>
                    </button>
                    <button
                        type="button"
                        onclick="printMenuQr()"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/30 bg-white/10 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-white/20 cursor-pointer"
                        data-testid="print-qr-btn"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"/>
                            <rect x="14" y="3" width="7" height="7"/>
                            <rect x="3" y="14" width="7" height="7"/>
                            <path d="M14 14h3v3h-3zM20 14h1v1h-1zM14 20h1v1h-1zM18 18h3v3h-3z"/>
                        </svg>
                        <span>{{ __('catalog.print_qr') }}</span>
                    </button>
                </div>
            </div>
        </header>
    @endif

    {{-- Printable Menu Board --}}
    <div id="menu-board-wrapper" class="mx-auto max-w-5xl px-3 py-6 sm:px-6 sm:py-8 print:max-w-none print:p-0">
        <div class="menu-board rounded-3xl p-5 shadow-2xl sm:p-8 print:rounded-none print:shadow-none">
            {{-- Subtle botanical accent on left edge --}}
            <svg class="pointer-events-none absolute -start-8 top-44 h-80 w-36 text-white/15" viewBox="0 0 140 320" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true">
                <path d="M20 310 C40 240, 80 180, 95 90 C100 60, 85 30, 65 10"/>
                <path d="M55 210 C85 190, 110 170, 125 140 C95 145, 75 165, 55 210 Z"/>
                <path d="M68 155 C45 130, 35 100, 35 70 C60 85, 72 115, 68 155 Z"/>
                <path d="M82 110 C105 95, 120 75, 130 50 C105 58, 90 78, 82 110 Z"/>
            </svg>

            {{-- Brand Header --}}
            <div class="relative z-10 mb-6 flex flex-col items-center text-center text-white">
                @if($logoUrl)
                    <img src="{{ asset($logoUrl) }}" alt="{{ $brandNameEn }}" class="mb-2 h-16 w-auto max-w-[180px] object-contain">
                @endif
                <h1 class="text-2xl font-extrabold tracking-widest uppercase sm:text-3xl">{{ $brandNameEn }}</h1>
                @if($brandNameAr)
                    <p class="font-ar mt-1 text-base font-semibold text-white/90" dir="rtl">{{ $brandNameAr }}</p>
                @endif
                @if($taglineAr)
                    <p class="font-ar mt-0.5 text-sm text-white/80" dir="rtl">"{{ $taglineAr }}"</p>
                @endif
            </div>

            {{-- Main Cream Menu Sheet --}}
            <div class="menu-sheet relative z-10 shadow-xl">
                <div class="grid grid-cols-1 gap-8 p-6 sm:p-10 md:grid-cols-2 md:gap-10">
                    @forelse($sections as $section)
                        <section class="break-inside-avoid-column space-y-4">
                            @if($section['hero_image'])
                                <div class="mb-4 flex items-center justify-center rounded-2xl bg-[#FAF7EE] p-4 shadow-inner">
                                    <img
                                        src="{{ asset($section['hero_image']) }}"
                                        alt="{{ $section['name_en'] }}"
                                        class="h-44 w-full rounded-xl object-contain"
                                        loading="lazy"
                                    >
                                </div>
                            @endif

                            <div class="flex items-baseline justify-between gap-2 border-b-2 border-[#E68A2E]/30 pb-1.5">
                                <h2 class="text-xl font-extrabold tracking-wide uppercase text-[#E68A2E] sm:text-2xl">
                                    {{ $section['name_en'] }}
                                </h2>
                                @if($section['name_ar'])
                                    <span class="font-ar text-base font-bold text-[#E68A2E]" dir="rtl">
                                        {{ $section['name_ar'] }}
                                    </span>
                                @endif
                            </div>

                            <ul class="divide-y divide-[#225B3A]/25">
                                @foreach($section['items'] as $item)
                                    <li class="menu-item-row py-2.5">
                                        <div class="flex items-start justify-between gap-4">
                                            <div class="min-w-0 flex-1">
                                                <p class="text-sm font-bold leading-snug text-[#1F3B2C] sm:text-[15px]">
                                                    <span>{{ $item['name_en'] }}</span>
                                                    @if(($item['calories'] ?? 0) > 0)
                                                        <span class="ms-1 text-xs font-semibold text-[#225B3A]/80">({{ $item['calories'] }} Cal)</span>
                                                    @endif
                                                </p>
                                                @if($item['name_ar'] && mb_strtolower(trim($item['name_ar'])) !== mb_strtolower(trim($item['name_en'])))
                                                    <p class="font-ar mt-0.5 text-sm font-semibold leading-snug text-[#1F3B2C]/85" dir="rtl">
                                                        <span>{{ $item['name_ar'] }}</span>
                                                        @if(($item['calories'] ?? 0) > 0)
                                                            <span class="me-1 text-xs font-medium text-[#225B3A]/75">({{ $item['calories'] }} سعرة)</span>
                                                        @endif
                                                    </p>
                                                @endif
                                            </div>
                                            @if(empty($item['modifiers']))
                                                <div class="shrink-0 text-end tabular-nums">
                                                    <p class="text-sm font-extrabold text-[#1F3B2C] sm:text-[15px]">{{ $item['price_en'] }}</p>
                                                    <p class="font-ar text-xs font-bold text-[#225B3A]/80" dir="rtl">{{ $item['price_ar'] }}</p>
                                                </div>
                                            @endif
                                        </div>
                                        @if(! empty($item['modifiers']))
                                            <ul class="mt-1.5 space-y-1 border-s-2 border-[#E68A2E]/50 ps-3">
                                                @foreach($item['modifiers'] as $mod)
                                                    @php
                                                        $showModAr = ! empty($mod['name_ar']) && mb_strtolower(trim($mod['name_ar'])) !== mb_strtolower(trim($mod['name_en']));
                                                    @endphp
                                                    <li class="flex items-baseline justify-between gap-3 text-xs">
                                                        <span class="font-semibold text-[#1F3B2C]/90">
                                                            {{ $mod['name_en'] }}
                                                            @if($showModAr)
                                                                <span class="font-ar ms-1 font-medium text-[#225B3A]/80" dir="rtl">{{ $mod['name_ar'] }}</span>
                                                            @endif
                                                        </span>
                                                        <span class="shrink-0 tabular-nums font-bold text-[#1F3B2C]">
                                                            {{ $mod['price_en'] }}
                                                            <span class="font-ar ms-1 font-semibold text-[#225B3A]/80" dir="rtl">{{ $mod['price_ar'] }}</span>
                                                        </span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @empty
                        <div class="col-span-full py-12 text-center text-sm text-[#1F3B2C]/70">
                            {{ __('catalog.empty_products') }}
                        </div>
                    @endforelse
                </div>

                {{-- Orange Footer Banner --}}
                <div class="bg-[#F39221] px-6 py-4 text-center text-white">
                    <p class="text-sm font-bold tracking-widest uppercase">FRESHLY MADE WITH LOVE</p>
                    <div class="mx-auto my-1 h-px w-48 bg-white/50"></div>
                    <p class="text-sm font-bold tracking-widest uppercase">ENJOY EVERY SIP &amp; BITE</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Dedicated QR Code Print Sheet (visible only when Print QR is triggered) --}}
    <div id="qr-print-sheet" class="min-h-screen flex-col items-center justify-center bg-white p-8 text-center text-[#1F3B2C]">
        <div class="mx-auto max-w-md rounded-3xl border-4 border-[#225B3A] bg-[#F4F1E8] p-8 shadow-lg">
            @if($logoUrl)
                <img src="{{ asset($logoUrl) }}" alt="{{ $brandNameEn }}" class="mx-auto mb-3 h-14 w-auto object-contain">
            @endif
            <h2 class="text-2xl font-extrabold tracking-wide uppercase text-[#225B3A]">{{ $brandNameEn }}</h2>
            @if($brandNameAr)
                <p class="font-ar mt-1 text-lg font-bold text-[#225B3A]/90" dir="rtl">{{ $brandNameAr }}</p>
            @endif
            <p class="mt-3 text-sm font-semibold text-[#E68A2E] uppercase tracking-wider">Scan for Menu</p>
            <p class="font-ar text-sm font-semibold text-[#E68A2E]" dir="rtl">امسح الرمز لعرض القائمة</p>

            @if($qrDataUri)
                <div class="mx-auto my-5 inline-block rounded-2xl bg-white p-4 shadow-sm">
                    <img src="{{ $qrDataUri }}" alt="Menu QR Code" class="h-64 w-64 object-contain">
                </div>
            @endif

            <p class="break-all text-xs font-medium text-[#1F3B2C]/70">{{ $menuUrl }}</p>
        </div>
    </div>

    <script>
        function printMenuBoard() {
            document.body.classList.remove('print-qr-only');
            window.print();
        }

        function printMenuQr() {
            document.body.classList.add('print-qr-only');
            window.print();
            setTimeout(() => document.body.classList.remove('print-qr-only'), 500);
        }

        window.addEventListener('afterprint', () => {
            document.body.classList.remove('print-qr-only');
        });
    </script>
</body>
</html>
