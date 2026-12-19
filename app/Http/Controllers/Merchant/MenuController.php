<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Services\TenantCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
        ]);

        MenuCategory::create([
            'tenant_id' => $request->user()->tenant_id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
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
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_url' => ['nullable', 'url', 'max:500'],
        ]);

        $category = MenuCategory::findOrFail($validated['menu_category_id']);

        $imageUrl = $validated['image_url'] ?? null;
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store("tenants/{$user->tenant_id}/menu", 'public');
            $imageUrl = Storage::url($path);
        }

        MenuItem::create([
            'tenant_id' => $user->tenant_id,
            'menu_category_id' => $category->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price_inr' => $validated['price_inr'],
            'diet_type' => $validated['diet_type'],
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
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_url' => ['nullable', 'url', 'max:500'],
        ]);

        $category = MenuCategory::findOrFail($validated['menu_category_id']);

        $imageUrl = $validated['image_url'] ?? $item->image_url;
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store("tenants/{$request->user()->tenant_id}/menu", 'public');
            $imageUrl = Storage::url($path);
        }

        $item->update([
            'menu_category_id' => $category->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price_inr' => $validated['price_inr'],
            'diet_type' => $validated['diet_type'],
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
        $item->delete();
        app(TenantCacheService::class)->invalidateTenant($item->tenant_id);

        return back()->with('success', 'Menu item deleted.');
    }
}
