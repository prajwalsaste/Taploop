@extends('layouts.dashboard')

@section('title', 'Digital Menu — TapLoop')
@section('page_title', 'Digital Menu Builder')
@section('page_subtitle', 'Manage categories, INR prices, Veg/Non-Veg badges, product images, and availability.')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    {{-- Left Forms: Category + Item --}}
    <div class="space-y-6 lg:col-span-4">
        <div class="tl-card p-5">
            <h2 class="text-sm font-bold text-stone-950">Add Menu Category</h2>
            <form method="POST" action="{{ route('merchant.menu.categories.store') }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                @csrf
                <input name="name" type="text" required placeholder="e.g. Cold Brews & Matcha" class="tl-input text-sm">
                <input name="description" type="text" placeholder="Optional short subtitle" class="tl-input text-xs">
                <input name="sort_order" type="number" min="0" placeholder="Display order (e.g. 1)" class="tl-input text-xs">
                <x-ui.media-uploader name="image_file" label="Category Photo (Optional)" profile="category" />
                <button type="submit" class="tl-btn-dark w-full text-xs">Create Category</button>
            </form>
        </div>

        <div class="tl-card p-5">
            <h2 class="text-sm font-bold text-stone-950">Add Menu Item</h2>
            @if ($categories->isEmpty())
                <p class="mt-2 text-xs text-stone-500">Create a category above before adding menu items.</p>
            @else
                <form method="POST" action="{{ route('merchant.menu.items.store') }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-stone-500">Category</label>
                        <select name="menu_category_id" required class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-stone-500">Item Name</label>
                        <input name="name" type="text" required placeholder="Iced Hazelnut Latte" class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-stone-500">Description</label>
                        <textarea name="description" rows="2" placeholder="Ingredients & tasting notes" class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-stone-500">Price (INR ₹)</label>
                            <input name="price_inr" type="number" step="0.01" min="0" required placeholder="280" class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-stone-500">Dietary</label>
                            <select name="diet_type" class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                                <option value="veg">Veg</option>
                                <option value="non_veg">Non-Veg</option>
                                <option value="vegan">Vegan</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <x-ui.media-uploader name="image_file" label="Product Photo" profile="menu" hint="Auto-compressed under 200 KB for fast mobile menus" />
                    </div>
                    <div>
                        <label class="tl-label">Half/Full or Size Prices (Optional)</label>
                        <input name="variations_text" type="text" placeholder="Half: 150 | Full: 240 · or Regular: 190 | Large: 250" class="tl-input mt-1 text-xs">
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold text-[#17221D]">
                        <input type="checkbox" name="is_available" value="1" checked class="text-[#176B54]"> Available on menu
                    </label>
                    <button type="submit" class="tl-btn-primary w-full py-2.5 text-sm">Add Menu Item</button>
                </form>
            @endif
        </div>
    </div>

    {{-- Right: Categories & Items List --}}
    <div class="space-y-5 lg:col-span-8">
        @forelse ($categories as $category)
            <div class="tl-card p-5">
                <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                    <div>
                        <h3 class="text-base font-extrabold text-stone-950">{{ $category->name }}</h3>
                        @if ($category->description)
                            <p class="text-xs text-stone-500">{{ $category->description }}</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('merchant.menu.categories.destroy', $category) }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.confirm-button message="Delete this category and all its items?" buttonClass="rounded-xl border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                            Delete Category
                        </x-ui.confirm-button>
                    </form>
                </div>

                <div class="mt-4 space-y-3">
                    @forelse ($category->items as $item)
                        <div x-data="{ editing: false }" class="rounded-2xl border border-stone-200/80 bg-stone-50/50 p-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-center gap-3.5">
                                    @if ($item->image_url)
                                        <img src="{{ $item->image_url }}" alt="{{ $item->name }}" loading="lazy" decoding="async" class="h-14 w-14 shrink-0 rounded-xl object-cover border border-stone-200">
                                    @else
                                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-stone-200 text-stone-500">
                                            <i data-lucide="utensils" class="h-5 w-5"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="inline-block h-2.5 w-2.5 rounded-full {{ $item->diet_type === 'non_veg' ? 'bg-rose-600' : 'bg-emerald-600' }}" title="{{ $item->diet_type }}"></span>
                                            <p class="text-sm font-bold text-stone-950">{{ $item->name }}</p>
                                            <span class="font-mono text-xs font-bold text-emerald-700">₹{{ number_format((float)$item->price_inr, 2) }}</span>
                                        </div>
                                        <p class="mt-0.5 text-xs text-stone-500">{{ $item->description }}</p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('merchant.menu.items.toggle', $item) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-xl px-3 py-1.5 text-xs font-bold {{ $item->is_available ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-600' }}">
                                            {{ $item->is_available ? 'Available' : 'Sold Out' }}
                                        </button>
                                    </form>
                                    <button type="button" @click="editing = !editing" class="rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 hover:bg-stone-100">Edit</button>
                                    <form method="POST" action="{{ route('merchant.menu.items.destroy', $item) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.confirm-button message="Remove this menu item?" buttonClass="rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                            Delete
                                        </x-ui.confirm-button>
                                    </form>
                                </div>
                            </div>

                            {{-- Inline Edit Form --}}
                            <form x-show="editing" x-cloak method="POST" action="{{ route('merchant.menu.items.update', $item) }}" enctype="multipart/form-data" class="mt-4 grid gap-3 border-t border-[#E4E9E5] pt-3 sm:grid-cols-4">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="menu_category_id" value="{{ $category->id }}">
                                <input name="name" type="text" value="{{ $item->name }}" required class="tl-input text-xs sm:col-span-2">
                                <input name="price_inr" type="number" step="0.01" value="{{ $item->price_inr }}" required class="tl-input text-xs">
                                <select name="diet_type" class="tl-input text-xs">
                                    <option value="veg" @selected($item->diet_type === 'veg')>Veg</option>
                                    <option value="non_veg" @selected($item->diet_type === 'non_veg')>Non-Veg</option>
                                    <option value="vegan" @selected($item->diet_type === 'vegan')>Vegan</option>
                                </select>
                                <input name="description" type="text" value="{{ $item->description }}" placeholder="Description" class="tl-input text-xs sm:col-span-2">
                                <input name="variations_text" type="text" value="{{ collect($item->variations ?? [])->map(fn ($v) => ($v['label'] ?? '') . ': ' . ($v['price_inr'] ?? ''))->implode(' | ') }}" placeholder="Regular: 190 | Large: 250" class="tl-input text-xs">
                                <input name="sort_order" type="number" value="{{ $item->sort_order }}" class="tl-input text-xs">
                                <div class="sm:col-span-3">
                                    <x-ui.media-uploader name="image_file" label="Update Product Photo" profile="menu" :initialUrl="$item->image_url" />
                                </div>
                                <input type="hidden" name="is_available" value="{{ $item->is_available ? '1' : '0' }}">
                                <div class="flex items-end">
                                    <button type="submit" class="tl-btn-primary w-full text-xs">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <p class="py-4 text-center text-xs text-stone-500">No items in this category yet.</p>
                    @endforelse
                </div>
            </div>
        @empty
            <x-ui.empty-state icon="utensils" title="No menu categories yet" description="Add your first category on the left to build a mobile-friendly INR digital menu." />
        @endforelse
    </div>
</div>
@endsection
