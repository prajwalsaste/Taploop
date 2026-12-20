<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Services\TenantCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        $categories = MenuCategory::with(['items' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('merchant.menu.index', compact('categories'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $imageUrl = $request->hasFile('image_file')
            ? $this->storeTenantMedia($request->file('image_file'), "tenants/{$request->user()->tenant_id}/categories", 'category')
            : null;

        MenuCategory::create([
            'tenant_id' => $request->user()->tenant_id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'image_url' => $imageUrl,
            'sort_order' => $validated['sort_order'] ?? (MenuCategory::count() + 1),
            'is_active' => true,
        ]);
        app(TenantCacheService::class)->invalidateTenant($request->user()->tenant_id);

        return back()->with('success', "Category '{$validated['name']}' created.");
    }

    public function deleteCategory(Request $request, MenuCategory $category): RedirectResponse
    {
        abort_unless($category->tenant_id === $request->user()->tenant_id, 403);
        $category->delete();
        app(TenantCacheService::class)->invalidateTenant($request->user()->tenant_id);

        return back()->with('success', 'Menu category deleted.');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'menu_category_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'description' => ['nullable', 'string', 'max:600'],
            'price_inr' => ['required', 'numeric', 'min:0', 'max:500000'],
            'diet_type' => ['required', 'in:veg,non_veg,vegan'],
            'variations_text' => ['nullable', 'string', 'max:600'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $category = MenuCategory::findOrFail($validated['menu_category_id']);

        $imageUrl = $request->hasFile('image_file')
            ? $this->storeTenantMedia($request->file('image_file'), "tenants/{$user->tenant_id}/menu", 'menu')
            : null;

        MenuItem::create([
            'tenant_id' => $user->tenant_id,
            'menu_category_id' => $category->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price_inr' => $validated['price_inr'],
            'diet_type' => $validated['diet_type'],
            'variations' => $this->parseVariations($validated['variations_text'] ?? null),
            'image_url' => $imageUrl,
            'is_available' => $request->boolean('is_available', true),
            'is_featured' => $request->boolean('is_featured', false),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);
        app(TenantCacheService::class)->invalidateTenant($user->tenant_id);

        return back()->with('success', "Menu item '{$validated['name']}' added.");
    }

    public function updateItem(Request $request, MenuItem $item): RedirectResponse
    {
        abort_unless($item->tenant_id === $request->user()->tenant_id, 403);

        $validated = $request->validate([
            'menu_category_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'description' => ['nullable', 'string', 'max:600'],
            'price_inr' => ['required', 'numeric', 'min:0', 'max:500000'],
            'diet_type' => ['required', 'in:veg,non_veg,vegan'],
            'variations_text' => ['nullable', 'string', 'max:600'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $category = MenuCategory::findOrFail($validated['menu_category_id']);

        $imageUrl = $this->replaceTenantMedia(
            $request->file('image_file'),
            $item->image_url,
            "tenants/{$request->user()->tenant_id}/menu",
            'menu',
            $request->boolean('remove_image_file'),
            $item->tenant_id,
        );

        $item->update([
            'menu_category_id' => $category->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price_inr' => $validated['price_inr'],
            'diet_type' => $validated['diet_type'],
            'variations' => $request->has('variations_text') ? $this->parseVariations($validated['variations_text']) : $item->variations,
            'image_url' => $imageUrl,
            'is_available' => $request->boolean('is_available'),
            'is_featured' => $request->boolean('is_featured'),
            'sort_order' => $validated['sort_order'] ?? $item->sort_order,
        ]);
        app(TenantCacheService::class)->invalidateTenant($item->tenant_id);

        return back()->with('success', "Updated '{$item->name}'.");
    }

    public function toggleItem(Request $request, MenuItem $item): RedirectResponse
    {
        abort_unless($item->tenant_id === $request->user()->tenant_id, 403);
        $item->update(['is_available' => ! $item->is_available]);
        app(TenantCacheService::class)->invalidateTenant($item->tenant_id);

        return back()->with('success', "{$item->name} marked as " . ($item->is_available ? 'available' : 'sold out') . '.');
    }

    public function deleteItem(Request $request, MenuItem $item): RedirectResponse
    {
        abort_unless($item->tenant_id === $request->user()->tenant_id, 403);
        app(\App\Services\MediaImageService::class)->deleteIfOwnedLocal($item->image_url, $item->tenant_id);
        $item->delete();
        app(TenantCacheService::class)->invalidateTenant($item->tenant_id);

        return back()->with('success', 'Menu item deleted.');
    }

    /**
     * Parse lines like "Regular: 190 | Large: 260" or comma/newline-separated items.
     *
     * @return array<int, array{label: string, price_inr: float}>
     */
    private function parseVariations(?string $raw): array
    {
        if (! $raw) {
            return [];
        }

        $lines = preg_split('/[\r\n|]+/', trim($raw)) ?: [];
        $parsed = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || ! str_contains($line, ':')) {
                continue;
            }
            [$label, $price] = array_map('trim', explode(':', $line, 2));
            if ($label !== '' && is_numeric($price)) {
                $parsed[] = ['label' => $label, 'price_inr' => round((float) $price, 2)];
            }
        }

        return $parsed;
    }
}
