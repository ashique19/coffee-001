<div class="catalog-admin max-w-full overflow-x-clip pb-24 lg:pb-8">
    <header class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1 class="app-page-title">{{ __('catalog.title') }}</h1>
            <p class="app-page-lead">{{ __('catalog.subtitle') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($canWrite)
                @if($googleMapsConnected ?? false)
                    <button
                        type="button"
                        wire:click="syncAllToGoogleMaps"
                        wire:loading.attr="disabled"
                        wire:target="syncAllToGoogleMaps"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl bg-emerald-600 px-3 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700 cursor-pointer"
                        data-testid="google-maps-sync-all-btn"
                    >
                        <span>Sync All to Google Maps</span>
                    </button>
                    <button
                        type="button"
                        wire:click="openGoogleMapsModal"
                        class="tap-action-muted inline-flex items-center gap-1.5 text-xs font-semibold"
                        data-testid="google-maps-settings-btn"
                    >
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <span>{{ $googleMapsLocationTitle ?: 'Google Maps' }}</span>
                    </button>
                @else
                    <button
                        type="button"
                        wire:click="openGoogleMapsModal"
                        class="tap-action-muted inline-flex items-center gap-1.5 text-xs font-semibold"
                        data-testid="google-maps-connect-btn"
                    >
                        <span>Connect Google Maps</span>
                    </button>
                @endif
            @endif
            <a
                href="{{ route('cafe.menu.design') }}"
                target="_blank"
                rel="noopener"
                class="tap-action-muted inline-flex items-center gap-2 text-xs font-semibold"
                data-testid="public-menu-design-btn"
            >
                <x-app.icon name="external" class="h-4 w-4 shrink-0" />
                <span>{{ __('catalog.public_menu_design') }}</span>
            </a>
        </div>
    </header>

    @if(session('status'))
        <div class="mb-3 rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-3 rounded-xl border border-rose-300 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
            {{ session('error') }}
        </div>
    @endif

    <div class="app-section-tabs flex-wrap">
        @foreach (['products' => __('catalog.tab_products'), 'categories' => __('catalog.tab_categories'), 'modifiers' => __('catalog.tab_modifiers')] as $key => $label)
            <button
                type="button"
                wire:click="setTab('{{ $key }}')"
                @class(['app-chip', 'app-chip--active' => $tab === $key])
            >{{ $label }}</button>
        @endforeach
        <label class="ms-auto flex w-full flex-wrap items-center gap-2 text-xs font-medium text-[var(--app-muted)] sm:w-auto">
            <span>{{ __('catalog.price_mode') }}</span>
            <select wire:model.live="priceMode" class="app-toolbar-select min-h-11 flex-1 sm:flex-none">
                <option value="ex">{{ __('catalog.price_ex_vat') }}</option>
                <option value="inc">{{ __('catalog.price_inc_vat') }}</option>
            </select>
        </label>
    </div>

    @if ($tab === 'categories')
        <section class="mt-4">
            @if($canWrite)
                <x-app.add-button type="button" wire:click="startCategory()">{{ __('catalog.add_category') }}</x-app.add-button>
            @endif
            <ul class="space-y-3">
                @forelse($categories as $cat)
                    <li class="app-card flex flex-wrap items-center justify-between gap-2 p-3">
                        <div class="flex items-center gap-2">
                            <x-app.icon :name="$cat->icon_key ?: 'cup'" class="h-5 w-5 text-[var(--app-accent)]" />
                            <div>
                                <p class="font-medium">{{ $cat->name_en }}</p>
                                @if($cat->name_ar)
                                    <p class="text-xs text-[var(--app-muted)]">{{ $cat->name_ar }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span @class(['pos-status-pill', 'pos-status-pill--paid' => $cat->is_active, 'pos-status-pill--cancelled' => ! $cat->is_active])>
                                {{ $cat->is_active ? __('catalog.active') : __('catalog.inactive') }}
                            </span>
                            @if($canWrite)
                                <button type="button" class="tap-action-muted text-xs" wire:click="startCategory({{ $cat->id }})">{{ __('catalog.edit') }}</button>
                                <x-ui.livewire-action wire:click="deleteCategory({{ $cat->id }})" :target="'deleteCategory('.$cat->id.')'" loading="saving" variant="muted" class="tap-action-muted text-xs text-rose-600">{{ __('catalog.delete') }}</x-ui.livewire-action>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="app-empty"><p class="text-sm text-[var(--app-muted)]">{{ __('catalog.empty_categories') }}</p></li>
                @endforelse
            </ul>
        </section>
    @endif

    @if ($tab === 'products')
        <section class="mt-4">
            @if($canWrite)
                <x-app.add-button type="button" wire:click="startProduct()">{{ __('catalog.add_product') }}</x-app.add-button>
            @endif
            <ul class="grid gap-3.5 sm:grid-cols-2">
                @forelse($products as $product)
                    <li class="app-card overflow-hidden p-0 flex flex-col justify-between shadow-sm hover:shadow-md transition-shadow" wire:key="product-card-{{ $product->id }}">
                        <div class="flex gap-3.5 p-3.5">
                            @if($product->image_url)
                                <img src="{{ asset($product->image_url) }}" alt="{{ $product->name_en }}" class="h-20 w-20 shrink-0 rounded-xl object-cover border border-[var(--app-border)] bg-[var(--app-surface-hover,#f1f5f9)] shadow-sm" loading="lazy">
                            @else
                                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl border border-[var(--app-border)] bg-[var(--cafe-latte,#f4efe9)] text-slate-400">
                                    <svg class="h-8 w-8 text-[var(--app-muted)] opacity-50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                        <path d="M17 8h1a4 4 0 1 1 0 8h-1"/>
                                        <path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/>
                                        <line x1="6" y1="2" x2="6" y2="4"/>
                                        <line x1="10" y1="2" x2="10" y2="4"/>
                                        <line x1="14" y1="2" x2="14" y2="4"/>
                                    </svg>
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-1.5">
                                    <p class="truncate font-bold text-sm sm:text-base text-[var(--app-text)] leading-snug" title="{{ $product->name_en }}">{{ $product->name_en }}</p>
                                    @if(! $product->is_active)
                                        <span class="pos-status-pill pos-status-pill--cancelled text-[0.65rem] shrink-0 font-medium">{{ __('catalog.inactive') }}</span>
                                    @endif
                                </div>
                                @if($product->name_ar)
                                    <p class="truncate text-xs text-[var(--app-muted)] font-medium mt-0.5" dir="rtl">{{ $product->name_ar }}</p>
                                @endif
                                <p class="text-xs text-[var(--app-muted)] mt-1 flex items-center gap-1.5">
                                    <span class="inline-block h-1.5 w-1.5 rounded-full bg-[var(--app-accent,#c68b59)]"></span>
                                    <span class="truncate">{{ $product->category?->name_en ?? __('catalog.uncategorized_en') }}</span>
                                    @if($product->calories !== null)
                                        <span class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                                            {{ $product->calories }} {{ __('catalog.calories_unit') }}
                                        </span>
                                    @endif
                                </p>
                                @php
                                    $cardModPrices = $product->modifiers
                                        ->map(fn ($m) => \App\Support\VatPricing::incFromEx(
                                            $m->pivot?->price_ex_vat !== null ? (float) $m->pivot->price_ex_vat : (float) $product->price_ex_vat,
                                            (float) $product->vat_rate
                                        ))
                                        ->filter(fn ($v) => $v >= 0);
                                    $cardMin = $cardModPrices->isNotEmpty() ? $cardModPrices->min() : \App\Support\VatPricing::incFromEx((float) $product->price_ex_vat, (float) $product->vat_rate);
                                    $cardMax = $cardModPrices->isNotEmpty() ? $cardModPrices->max() : $cardMin;
                                @endphp
                                <p class="mt-2 text-sm font-extrabold tabular-nums text-[var(--cafe-espresso,#2c1810)]">
                                    @if($cardMax > $cardMin)
                                        {{ number_format($cardMin, 2) }} – {{ number_format($cardMax, 2) }}
                                    @else
                                        {{ number_format($cardMin, 2) }}
                                    @endif
                                    <span class="text-xs font-semibold text-[var(--app-muted)]">SAR</span>
                                </p>
                            </div>
                        </div>
                        @if($canWrite)
                            <div class="flex flex-wrap items-center justify-between gap-2 border-t px-3.5 py-2 bg-slate-50/60 dark:bg-white/[0.02]" style="border-color: var(--app-border)">
                                @if($storefrontVisibilityReady ?? false)
                                    <div class="flex items-center gap-3">
                                        {{-- Homepage Switch --}}
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs select-none" title="{{ $product->show_on_homepage ? __('catalog.hide_on_homepage') : __('catalog.show_on_homepage') }}">
                                            <button
                                                type="button"
                                                dir="ltr"
                                                role="switch"
                                                aria-checked="{{ $product->show_on_homepage ? 'true' : 'false' }}"
                                                wire:click="toggleProductShowOnHomepage({{ $product->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="toggleProductShowOnHomepage({{ $product->id }})"
                                                @class([
                                                    'relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[var(--app-accent)] focus:ring-offset-1',
                                                    'bg-emerald-600' => $product->show_on_homepage,
                                                    'bg-slate-300' => ! $product->show_on_homepage,
                                                ])
                                                data-testid="toggle-homepage-{{ $product->id }}"
                                            >
                                                <span class="sr-only">{{ __('catalog.show_on_homepage') }}</span>
                                                <span
                                                    aria-hidden="true"
                                                    @class([
                                                        'pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out',
                                                        'translate-x-4' => $product->show_on_homepage,
                                                        'translate-x-0' => ! $product->show_on_homepage,
                                                    ])
                                                ></span>
                                            </button>
                                            <span class="text-[0.75rem] font-medium text-[var(--app-muted)]">{{ __('catalog.home') }}</span>
                                        </label>

                                        {{-- Menu Switch --}}
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs select-none" title="{{ $product->show_on_menu ? __('catalog.hide_on_menu') : __('catalog.show_on_menu') }}">
                                            <button
                                                type="button"
                                                dir="ltr"
                                                role="switch"
                                                aria-checked="{{ $product->show_on_menu ? 'true' : 'false' }}"
                                                wire:click="toggleProductShowOnMenu({{ $product->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="toggleProductShowOnMenu({{ $product->id }})"
                                                @class([
                                                    'relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[var(--app-accent)] focus:ring-offset-1',
                                                    'bg-emerald-600' => $product->show_on_menu,
                                                    'bg-slate-300' => ! $product->show_on_menu,
                                                ])
                                                data-testid="toggle-menu-{{ $product->id }}"
                                            >
                                                <span class="sr-only">{{ __('catalog.show_on_menu') }}</span>
                                                <span
                                                    aria-hidden="true"
                                                    @class([
                                                        'pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out',
                                                        'translate-x-4' => $product->show_on_menu,
                                                        'translate-x-0' => ! $product->show_on_menu,
                                                    ])
                                                ></span>
                                            </button>
                                            <span class="text-[0.75rem] font-medium text-[var(--app-muted)]">{{ __('catalog.menu') }}</span>
                                        </label>
                                    </div>
                                @endif

                                <div class="flex items-center gap-1 ms-auto">
                                    @if(($googleMapsConnected ?? false) && filled($googleMapsLocationTitle ?? null))
                                        @php
                                            $isGoogleSynced = isset($googleMapsSyncedProducts[(string) $product->id]);
                                        @endphp
                                        <button
                                            type="button"
                                            class="tap-action-muted h-8 rounded-lg px-2 flex items-center gap-1 text-[11px] font-semibold {{ $isGoogleSynced ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-600' }}"
                                            wire:click="syncProductToGoogleMaps({{ $product->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="syncProductToGoogleMaps({{ $product->id }})"
                                            title="{{ $isGoogleSynced ? 'Synced to Google Maps — click to re-sync' : 'Sync to Google Maps' }}"
                                            data-testid="product-google-sync-btn-{{ $product->id }}"
                                        >
                                            <span>{{ $isGoogleSynced ? '✓ Maps' : 'Sync Maps' }}</span>
                                        </button>
                                    @endif
                                    @if($inventoryReady ?? false)
                                        <button
                                            type="button"
                                            class="tap-action-muted h-8 w-8 rounded-lg p-0 flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-[var(--app-surface-hover,#f1f5f9)]"
                                            wire:click="openProductIngredients({{ $product->id }})"
                                            title="{{ __('inventory.ingredients_button') }}"
                                            aria-label="{{ __('inventory.ingredients_button') }}"
                                            data-testid="product-ingredients-btn-{{ $product->id }}"
                                        >
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                                                <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                                            </svg>
                                        </button>
                                    @endif
                                    <button
                                        type="button"
                                        class="tap-action-muted h-8 w-8 rounded-lg p-0 flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-[var(--app-surface-hover,#f1f5f9)]"
                                        wire:click="startProduct({{ $product->id }})"
                                        title="{{ __('catalog.edit') }}"
                                        aria-label="{{ __('catalog.edit') }}"
                                        data-testid="product-edit-btn-{{ $product->id }}"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
                                            <path d="m15 5 4 4"/>
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        class="tap-action-muted h-8 w-8 rounded-lg p-0 flex items-center justify-center text-rose-600 hover:text-rose-700 hover:bg-rose-50"
                                        wire:click="deleteProduct({{ $product->id }})"
                                        wire:confirm="{{ __('catalog.confirm_delete_product', ['name' => $product->name_en]) }}"
                                        wire:loading.attr="disabled"
                                        wire:target="deleteProduct({{ $product->id }})"
                                        title="{{ __('catalog.delete') }}"
                                        aria-label="{{ __('catalog.delete') }}"
                                        data-testid="product-delete-btn-{{ $product->id }}"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 6h18"/>
                                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                            <line x1="10" y1="11" x2="10" y2="17"/>
                                            <line x1="14" y1="11" x2="14" y2="17"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        @endif
                    </li>
                @empty
                    <li class="app-empty sm:col-span-2"><p class="text-sm text-[var(--app-muted)]">{{ __('catalog.empty_products') }}</p></li>
                @endforelse
            </ul>
        </section>
    @endif

    @if ($tab === 'modifiers')
        <section class="mt-4">
            @if($canWrite)
                <x-app.add-button type="button" wire:click="startModifier()">{{ __('catalog.add_modifier') }}</x-app.add-button>
            @endif
            <ul class="space-y-3">
                @forelse($modifiers as $mod)
                    <li class="app-card flex items-center justify-between gap-2 p-3">
                        <div>
                            <p class="font-medium">{{ $mod->name_en }}</p>
                            @if($mod->name_ar)
                                <p class="text-xs text-[var(--app-muted)]" dir="rtl">{{ $mod->name_ar }}</p>
                            @endif
                        </div>
                        @if($canWrite)
                            <div class="flex gap-2">
                                <button type="button" class="tap-action-muted text-xs" wire:click="startModifier({{ $mod->id }})">{{ __('catalog.edit') }}</button>
                                <x-ui.livewire-action wire:click="deleteModifier({{ $mod->id }})" :target="'deleteModifier('.$mod->id.')'" loading="saving" variant="muted" class="tap-action-muted text-xs text-rose-600">{{ __('catalog.delete') }}</x-ui.livewire-action>
                            </div>
                        @endif
                    </li>
                @empty
                    <li class="app-empty"><p class="text-sm text-[var(--app-muted)]">{{ __('catalog.empty_modifiers') }}</p></li>
                @endforelse
            </ul>
        </section>
    @endif

    @if($showCategoryForm && $canWrite)
        <div class="app-sheet-backdrop fixed inset-0 z-40 bg-black/40" wire:click="$set('showCategoryForm', false)"></div>
        <div class="app-sheet fixed inset-x-0 bottom-0 z-50 max-h-[85vh] overflow-y-auto p-4 sm:inset-auto sm:start-1/2 sm:top-1/2 sm:w-full sm:max-w-md sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-2xl" role="dialog">
            <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--app-border)">
                <h2 class="text-lg font-semibold">{{ $editingCategoryId ? __('catalog.edit_category') : __('catalog.add_category') }}</h2>
                <button type="button" class="tap-action-muted h-8 w-8 rounded-full p-0 flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg font-bold" wire:click="$set('showCategoryForm', false)" aria-label="{{ __('catalog.cancel') }}">✕</button>
            </div>
            <form class="mt-4 space-y-3" wire:submit="saveCategory">
                <x-form.input :label="__('catalog.name_en')" name="categoryNameEn" wire:model="categoryNameEn" required />
                <x-form.input :label="__('catalog.name_ar')" name="categoryNameAr" wire:model="categoryNameAr" dir="rtl" />
                @if($catalogI18nReady ?? false)
                    <x-form.input :label="__('catalog.name_bn')" name="categoryNameBn" wire:model="categoryNameBn" />
                @endif
                <x-form.input :label="__('catalog.icon_key')" name="categoryIconKey" wire:model="categoryIconKey" />
                <x-form.toggle wire:model="categoryActive" name="categoryActive" :label="__('catalog.active')" />
                <x-ui.livewire-action type="submit" target="saveCategory" loading="saving" class="tap-action-primary w-full" variant="primary">{{ __('catalog.save') }}</x-ui.livewire-action>
            </form>
        </div>
    @endif

    @if($showProductForm && $canWrite)
        <div class="app-sheet-backdrop fixed inset-0 z-40 bg-black/40" wire:click="$set('showProductForm', false)"></div>
        <div class="app-sheet fixed inset-x-0 bottom-0 z-50 max-h-[90vh] overflow-y-auto p-4 sm:inset-auto sm:start-1/2 sm:top-1/2 sm:w-full sm:max-w-lg sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-2xl" role="dialog">
            <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--app-border)">
                <h2 class="text-lg font-semibold">{{ $editingProductId ? __('catalog.edit_product') : __('catalog.add_product') }}</h2>
                <button type="button" class="tap-action-muted h-8 w-8 rounded-full p-0 flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg font-bold" wire:click="$set('showProductForm', false)" aria-label="{{ __('catalog.cancel') }}">✕</button>
            </div>
            <form class="mt-4 grid gap-3 sm:grid-cols-2" wire:submit="saveProduct">
                <x-form.input :label="__('catalog.name_en')" name="productNameEn" wire:model="productNameEn" required wrapperClass="sm:col-span-2" />
                <x-form.input :label="__('catalog.name_ar')" name="productNameAr" wire:model="productNameAr" dir="rtl" required wrapperClass="sm:col-span-2" />
                @if($catalogI18nReady ?? false)
                    <x-form.input :label="__('catalog.name_bn')" name="productNameBn" wire:model="productNameBn" wrapperClass="sm:col-span-2" />
                @endif
                <x-form.input :label="__('catalog.sku')" name="productSku" wire:model="productSku" />
                <x-form.select :label="__('catalog.category')" name="productCategoryId" wire:model="productCategoryId">
                    <option value="">—</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name_en }}</option>
                    @endforeach
                </x-form.select>

                @php
                    $initialProductPreview = $productImageUrl ? asset($productImageUrl) : '';
                    $productImageLabels = [
                        'choose' => __('catalog.choose_image'),
                        'replace' => __('catalog.replace_image'),
                        'remove' => __('catalog.remove_image'),
                        'uploading' => __('catalog.uploading'),
                        'no_image' => __('catalog.no_image'),
                        'invalid_type' => __('catalog.image_errors.invalid_type'),
                        'too_small' => __('catalog.image_errors.too_small'),
                        'processing_failed' => __('catalog.image_errors.processing_failed'),
                        'failed_generic' => __('catalog.image_errors.failed_generic'),
                    ];
                @endphp
                <div class="sm:col-span-2 rounded-2xl border p-3 bg-[var(--app-card-bg,#fff)]/50 space-y-3"
                     style="border-color: var(--app-border)"
                     x-data="productImageUpload({
                         wireProp: 'productImageUpload',
                         initialPreview: @js($initialProductPreview),
                         labels: @js($productImageLabels),
                     })"
                >
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold uppercase tracking-wider text-[var(--app-muted)]">
                            {{ __('catalog.product_image') }}
                        </label>
                        <span x-show="metadata" x-text="metadata" class="text-[11px] text-[var(--app-muted)] tabular-nums"></span>
                    </div>

                    <div class="flex items-center gap-4">
                        <!-- Preview Thumbnail -->
                        <div class="relative h-20 w-20 flex-shrink-0 overflow-hidden rounded-xl border bg-slate-100 dark:bg-slate-800 flex items-center justify-center shadow-inner" style="border-color: var(--app-border)">
                            <template x-if="preview">
                                <img :src="preview" alt="Preview" class="h-full w-full object-cover">
                            </template>
                            <template x-if="!preview">
                                <div class="flex flex-col items-center justify-center text-slate-400">
                                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span class="text-[10px] mt-0.5 text-center px-1 leading-none text-slate-400">{{ __('catalog.no_image') }}</span>
                                </div>
                            </template>
                            <!-- Spinner during processing / upload -->
                            <div x-show="uploading || processing" x-cloak class="absolute inset-0 bg-black/60 flex flex-col items-center justify-center text-white">
                                <svg class="animate-spin h-5 w-5 text-amber-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- Actions & Progress -->
                        <div class="flex-1 min-w-0 space-y-2">
                            <input type="file"
                                   accept="image/*"
                                   class="sr-only"
                                   x-ref="fileInput"
                                   data-testid="product-image-file-input"
                                   @change="handleFileSelect($event)">

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button"
                                        class="tap-action-muted inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border shadow-sm transition hover:bg-[var(--app-accent)]/10"
                                        style="border-color: var(--app-border)"
                                        :disabled="uploading || processing"
                                        @click="triggerFilePicker()"
                                        data-testid="choose-product-image-btn">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    <span x-text="preview ? labels.replace : labels.choose"></span>
                                </button>

                                <button type="button"
                                        x-show="preview"
                                        x-cloak
                                        class="tap-action-muted inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-rose-600 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 transition"
                                        :disabled="uploading || processing"
                                        @click="clearImage()"
                                        data-testid="remove-product-image-btn">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    <span>{{ __('catalog.remove_image') }}</span>
                                </button>
                            </div>

                            <p class="text-[11px] text-[var(--app-muted)]">
                                Resized client-side to max 800×800px (WebP/JPEG) for optimal load speed.
                            </p>

                            <!-- Upload Progress Bar -->
                            <div x-show="uploading" x-cloak class="space-y-1">
                                <div class="flex items-center justify-between text-[11px] font-medium text-amber-700 dark:text-amber-400">
                                    <span>{{ __('catalog.uploading') }}</span>
                                    <span x-text="progress + '%'"></span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                    <div class="h-full bg-amber-600 transition-all duration-150 rounded-full"
                                         :style="'width: ' + progress + '%'"></div>
                                </div>
                            </div>

                            <!-- Error Alert with clear reasons -->
                            <div x-show="errorMessage" x-cloak class="rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50 p-2 text-xs text-rose-700 dark:text-rose-300 flex items-start gap-1.5">
                                <svg class="h-4 w-4 flex-shrink-0 mt-0.5 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <span x-text="errorMessage"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Collapsible direct path / URL override if needed -->
                    <details class="text-xs pt-1 border-t" style="border-color: var(--app-border)">
                        <summary class="cursor-pointer text-[11px] text-[var(--app-muted)] hover:underline select-none">
                            {{ __('catalog.or_enter_url') }}
                        </summary>
                        <div class="mt-2">
                            <x-form.input :label="__('catalog.image_url')" name="productImageUrl" wire:model="productImageUrl" placeholder="images/products/latte.webp" />
                        </div>
                    </details>
                </div>

                @php
                    $hasSelectedModifiers = count($productModifierIds) > 0;
                @endphp
                <div class="sm:col-span-2 rounded-2xl border p-3 space-y-3" style="border-color: var(--app-border)">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <x-form.toggle
                            wire:model.live="productPriceIncVat"
                            name="productPriceIncVat"
                            :label="__('catalog.inc_vat')"
                        />
                        @if(! $hasSelectedModifiers && is_numeric($productPriceInput) && (float) $productPriceInput >= 0)
                            @php
                                $previewRate = (float) $productVatRate;
                                $previewVal = (float) $productPriceInput;
                                $previewInc = $productPriceIncVat ? $previewVal : \App\Support\VatPricing::incFromEx($previewVal, $previewRate);
                                $previewEx = $productPriceIncVat ? \App\Support\VatPricing::exFromInc($previewVal, $previewRate) : $previewVal;
                            @endphp
                            <span class="text-xs font-medium tabular-nums text-[var(--app-muted)]">
                                {{ __('catalog.ex_vat') }}: {{ number_format($previewEx, 2) }} · {{ __('catalog.inc_vat') }}: {{ number_format($previewInc, 2) }} SAR
                            </span>
                        @endif
                    </div>
                    <div @class(['grid gap-3', 'sm:grid-cols-2' => true])>
                        @if(! $hasSelectedModifiers)
                            <x-form.input
                                type="number"
                                step="0.01"
                                min="0"
                                :label="__('catalog.price').' ('.($productPriceIncVat ? __('catalog.inc_short') : __('catalog.ex_short')).')'"
                                name="productPriceInput"
                                wire:model.live.debounce.250ms="productPriceInput"
                                required
                            />
                            <x-form.input
                                type="number"
                                step="0.01"
                                min="0"
                                :label="__('Cost (SAR)')"
                                name="productCostInput"
                                wire:model="productCostInput"
                                placeholder="Optional"
                            />
                        @endif
                        <x-form.input
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            :label="__('catalog.vat_rate')"
                            name="productVatRate"
                            wire:model.live.debounce.250ms="productVatRate"
                        />
                        <x-form.input
                            type="number"
                            step="1"
                            min="0"
                            :label="__('catalog.calories')"
                            name="productCalories"
                            wire:model="productCalories"
                            placeholder="e.g. 120"
                        />
                    </div>
                </div>
                @if($modifiers->isNotEmpty())
                    <fieldset class="sm:col-span-2 rounded-2xl border bg-[var(--app-surface,#fff)]/80 p-3.5 space-y-2.5" style="border-color: var(--app-border)">
                        <div class="flex items-center justify-between">
                            <legend class="text-xs font-bold uppercase tracking-wider text-[var(--app-muted)]">{{ __('catalog.modifiers') }}</legend>
                            <span class="text-[11px] font-medium text-[var(--app-muted)] tabular-nums">{{ count($productModifierIds) }} / {{ $modifiers->count() }}</span>
                        </div>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach($modifiers as $mod)
                                @php
                                    $isModSelected = in_array($mod->id, array_map('intval', $productModifierIds), true);
                                @endphp
                                <div
                                    wire:key="product-mod-switch-{{ $mod->id }}"
                                    @class([
                                        'rounded-xl border bg-[var(--app-surface,#fff)] p-3 shadow-xs transition',
                                        'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/40' => $isModSelected,
                                    ])
                                    style="{{ $isModSelected ? '' : 'border-color: var(--app-border)' }}"
                                >
                                    <label class="flex cursor-pointer items-center justify-between gap-2.5 text-xs font-semibold select-none">
                                        <span class="min-w-0 flex-1 truncate text-[var(--app-text)]">{{ $mod->name_en }}</span>
                                        <span class="relative inline-flex shrink-0 items-center" dir="ltr">
                                            <input
                                                type="checkbox"
                                                value="{{ $mod->id }}"
                                                wire:model.live="productModifierIds"
                                                class="peer sr-only"
                                            >
                                            <span class="h-5 w-9 rounded-full bg-slate-300 transition-colors duration-200 ease-in-out peer-checked:bg-emerald-600 peer-focus-visible:ring-2 peer-focus-visible:ring-[var(--app-accent)] peer-focus-visible:ring-offset-1 dark:bg-slate-600"></span>
                                            <span class="pointer-events-none absolute start-0.5 top-0.5 h-4 w-4 rounded-full bg-white shadow transition-transform duration-200 ease-in-out peer-checked:translate-x-4"></span>
                                        </span>
                                    </label>
                                    @if($isModSelected)
                                        <div class="mt-2.5 grid grid-cols-2 gap-2 border-t pt-2.5" style="border-color: var(--app-border)">
                                            <x-form.input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                :label="__('catalog.price').' ('.($productPriceIncVat ? __('catalog.inc_short') : __('catalog.ex_short')).')'"
                                                name="productModifierPrices.{{ $mod->id }}"
                                                wire:model="productModifierPrices.{{ $mod->id }}"
                                                placeholder="0.00"
                                                required
                                            />
                                            <x-form.input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                :label="__('Cost (SAR)')"
                                                name="productModifierCosts.{{ $mod->id }}"
                                                wire:model="productModifierCosts.{{ $mod->id }}"
                                                placeholder="Optional"
                                            />
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                <div class="sm:col-span-2 rounded-2xl border bg-[var(--app-surface,#fff)]/80 p-3.5 space-y-3" style="border-color: var(--app-border)">
                    <x-form.toggle wire:model="productActive" name="productActive" :label="__('catalog.active')" />
                    @if($storefrontVisibilityReady ?? false)
                        <div class="border-t pt-3 space-y-3" style="border-color: var(--app-border)">
                            <x-form.toggle wire:model="productShowOnHomepage" name="productShowOnHomepage" :label="__('catalog.show_on_homepage')" />
                            <x-form.toggle wire:model="productShowOnMenu" name="productShowOnMenu" :label="__('catalog.show_on_menu')" />
                        </div>
                    @endif
                </div>
                <x-ui.livewire-action type="submit" target="saveProduct" loading="saving" class="tap-action-primary w-full sm:col-span-2" variant="primary">{{ __('catalog.save') }}</x-ui.livewire-action>
            </form>
        </div>
    @endif

    @if($showIngredientsModal && $canWrite)
        <div class="app-sheet-backdrop fixed inset-0 z-40 bg-black/40" wire:click="$set('showIngredientsModal', false)"></div>
        <div class="app-sheet fixed inset-x-0 bottom-0 z-50 max-h-[90vh] overflow-y-auto p-4 sm:inset-auto sm:start-1/2 sm:top-1/2 sm:w-full sm:max-w-lg sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-2xl" role="dialog">
            <div class="flex items-center justify-between border-b pb-3 mb-4" style="border-color: var(--app-border)">
                <h2 class="text-lg font-bold">{{ __('inventory.ingredients_modal_title') }}</h2>
                <button type="button" class="tap-action-muted h-8 w-8 rounded-full p-0 flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg font-bold" wire:click="$set('showIngredientsModal', false)" aria-label="{{ __('catalog.cancel') }}" data-testid="close-ingredients-modal">✕</button>
            </div>
            <div class="space-y-3">
                @foreach($ingredientLines as $index => $line)
                    <div class="grid grid-cols-12 items-end gap-2 rounded-xl border p-2.5 sm:border-0 sm:p-0" style="border-color: var(--app-border)" wire:key="ing-line-{{ $index }}">
                        <div class="col-span-12 sm:col-span-6">
                            <x-form.select :label="__('inventory.nav')" name="ingredientLines.{{ $index }}.ingredient_id" wire:model="ingredientLines.{{ $index }}.ingredient_id">
                                <option value="">—</option>
                                @foreach($ingredientOptions as $opt)
                                    <option value="{{ $opt->id }}">{{ $opt->displayName() }} ({{ $opt->unit }})</option>
                                @endforeach
                            </x-form.select>
                        </div>
                        <div class="col-span-8 sm:col-span-4">
                            <x-form.input type="number" step="any" min="0" :label="__('inventory.quantity_per_unit')" name="ingredientLines.{{ $index }}.quantity_per_unit" wire:model="ingredientLines.{{ $index }}.quantity_per_unit" />
                        </div>
                        <div class="col-span-4 sm:col-span-2">
                            <button type="button" class="tap-action-muted w-full text-xs text-rose-600" wire:click="removeIngredientLine({{ $index }})">{{ __('catalog.delete') }}</button>
                        </div>
                    </div>
                @endforeach
                <button type="button" class="tap-action-muted text-sm" wire:click="addIngredientLine">{{ __('inventory.add') }}</button>
            </div>
            <form class="mt-4 rounded-xl border p-3" style="border-color: var(--app-border)" wire:submit="quickCreateIngredient">
                <p class="text-xs font-medium text-[var(--app-muted)]">{{ __('inventory.quick_create') }}</p>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <x-form.input :label="__('catalog.name_en')" name="quickIngredientNameEn" wire:model="quickIngredientNameEn" />
                    <x-form.input :label="__('inventory.unit')" name="quickIngredientUnit" wire:model="quickIngredientUnit" />
                </div>
                <x-ui.livewire-action type="submit" target="quickCreateIngredient" loading="saving" class="tap-action-muted mt-2 text-sm" variant="muted">{{ __('inventory.quick_create') }}</x-ui.livewire-action>
            </form>
            <x-ui.livewire-action wire:click="saveProductIngredients" target="saveProductIngredients" loading="saving" class="tap-action-primary mt-4 w-full" variant="primary">{{ __('catalog.save') }}</x-ui.livewire-action>
        </div>
    @endif

    @if($showModifierForm && $canWrite)
        <div class="app-sheet-backdrop fixed inset-0 z-40 bg-black/40" wire:click="$set('showModifierForm', false)"></div>
        <div class="app-sheet fixed inset-x-0 bottom-0 z-50 max-h-[85vh] overflow-y-auto p-4 sm:inset-auto sm:start-1/2 sm:top-1/2 sm:w-full sm:max-w-md sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-2xl" role="dialog">
            <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--app-border)">
                <h2 class="text-lg font-semibold">{{ $editingModifierId ? __('catalog.edit_modifier') : __('catalog.add_modifier') }}</h2>
                <button type="button" class="tap-action-muted h-8 w-8 rounded-full p-0 flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg font-bold" wire:click="$set('showModifierForm', false)" aria-label="{{ __('catalog.cancel') }}">✕</button>
            </div>
            <form class="mt-4 space-y-3" wire:submit="saveModifier">
                <x-form.input :label="__('catalog.name_en')" name="modifierNameEn" wire:model="modifierNameEn" required />
                <x-form.input :label="__('catalog.name_ar')" name="modifierNameAr" wire:model="modifierNameAr" dir="rtl" />
                <x-form.toggle wire:model="modifierActive" name="modifierActive" :label="__('catalog.active')" />
                <x-ui.livewire-action type="submit" target="saveModifier" loading="saving" class="tap-action-primary w-full" variant="primary">{{ __('catalog.save') }}</x-ui.livewire-action>
            </form>
        </div>
    @endif

    @if($showGoogleMapsModal && $canWrite)
        <div class="app-sheet-backdrop fixed inset-0 z-40 bg-black/40" wire:click="$set('showGoogleMapsModal', false)"></div>
        <div class="app-sheet fixed inset-x-0 bottom-0 z-50 max-h-[85vh] overflow-y-auto p-4 sm:inset-auto sm:start-1/2 sm:top-1/2 sm:w-full sm:max-w-md sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-2xl" role="dialog" data-testid="google-maps-modal">
            <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--app-border)">
                <h2 class="text-base font-bold text-[var(--app-text)]">Google Maps Menu Sync</h2>
                <button type="button" class="tap-action-muted h-8 w-8 rounded-full p-0 flex items-center justify-center text-sm font-bold" wire:click="$set('showGoogleMapsModal', false)" aria-label="{{ __('catalog.cancel') }}">✕</button>
            </div>
            <div class="mt-4 space-y-4">
                @if($googleMapsError)
                    <div class="rounded-xl border border-rose-300 bg-rose-50 p-3 text-xs text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                        {{ $googleMapsError }}
                    </div>
                @endif

                @if(! ($googleMapsConnected ?? false))
                    <p class="text-xs leading-relaxed text-[var(--app-muted)]">
                        Connect your Google Business Profile account to push your menu categories, products, modifier prices, and calories directly to Google Maps.
                    </p>
                    @if(! ($googleMapsConfigured ?? false))
                        <div class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                            Developer setup required: set <code>GOOGLE_MAPS_CLIENT_ID</code> and <code>GOOGLE_MAPS_CLIENT_SECRET</code> in <code>.env</code>.
                        </div>
                    @endif
                    <a
                        href="{{ route('admin.google-maps.connect') }}"
                        class="tap-action-primary flex min-h-11 w-full items-center justify-center gap-2 rounded-xl text-sm font-bold"
                        data-testid="google-maps-oauth-link"
                    >
                        <span>Sign in with Google</span>
                    </a>
                @else
                    <div class="rounded-xl border border-emerald-300 bg-emerald-50/70 p-3 text-xs text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                        <p class="font-bold">✓ Connected to Google Business Profile</p>
                        @if($googleMapsLastSyncedAt)
                            <p class="mt-0.5 opacity-80">Last synced: {{ \Carbon\Carbon::parse($googleMapsLastSyncedAt)->diffForHumans() }}</p>
                        @endif
                    </div>

                    @if(count($googleLocations) > 0)
                        <div class="space-y-2">
                            <x-form.select label="Google Business Location" name="selectedGoogleLocation" wire:model="selectedGoogleLocation">
                                <option value="">— Select location —</option>
                                @foreach($googleLocations as $loc)
                                    <option value="{{ $loc['location_name'] }}">{{ $loc['title'] }}{{ $loc['store_code'] ? ' ('.$loc['store_code'].')' : '' }}</option>
                                @endforeach
                            </x-form.select>
                            <x-ui.livewire-action type="button" wire:click="saveGoogleLocation" target="saveGoogleLocation" loading="saving" variant="primary" class="tap-action-primary w-full">
                                Save Location
                            </x-ui.livewire-action>
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-2 border-t pt-3" style="border-color: var(--app-border)">
                        <x-ui.livewire-action type="button" wire:click="syncAllToGoogleMaps" target="syncAllToGoogleMaps" loading="saving" variant="primary" class="tap-action-primary flex-1">
                            Sync All Products
                        </x-ui.livewire-action>
                        <button
                            type="button"
                            wire:click="disconnectGoogleMaps"
                            wire:confirm="Disconnect Google Maps account?"
                            class="tap-action-muted px-3 text-xs font-semibold text-rose-600"
                            data-testid="google-maps-disconnect-btn"
                        >
                            Disconnect
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
