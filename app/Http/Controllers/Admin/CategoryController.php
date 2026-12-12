<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CategoryController extends Controller
{
    public function index(): InertiaResponse
    {
        $categories = Category::query()
            ->with('parent:id,name')
            ->withCount(['products', 'children'])
            ->orderBy('name')
            ->get()
            ->map(static fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'parentId' => $category->parent_id,
                'parentName' => $category->parent?->name,
                'productCount' => $category->products_count,
                'childCount' => $category->children_count,
                'updateUrl' => route('admin.categories.update', $category),
                'deleteUrl' => route('admin.categories.destroy', $category),
            ]);

        return Inertia::render('Admin/Categories', [
            'categories' => $categories->all(),
            'parentOptions' => Category::query()->orderBy('name')->get(['id', 'name']),
            'storeUrl' => route('admin.categories.store'),
            'labels' => [
                'pageTitle' => __('Category management'),
                'createTitle' => __('Add category'),
                'editTitle' => __('Edit category'),
                'name' => __('Name'),
                'slug' => __('Slug'),
                'parent' => __('Parent category'),
                'noParent' => __('No parent category'),
                'products' => __('Products'),
                'subcategories' => __('Subcategories'),
                'actions' => __('Actions'),
                'save' => __('Save category'),
                'update' => __('Update category'),
                'delete' => __('Delete'),
                'cancel' => __('Cancel'),
                'empty' => __('No categories have been created yet.'),
                'cannotDelete' => __('A category with products or subcategories cannot be deleted.'),
                'invalidParent' => __('A category cannot be its own ancestor.'),
                'saved' => __('Category saved.'),
                'deleted' => __('Category deleted.'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedCategory($request);
        $parentId = isset($validated['parent_id']) ? (int) $validated['parent_id'] : null;

        if ($parentId !== null && ! Category::query()->whereKey($parentId)->exists()) {
            return back()->withErrors(['parent_id' => __('Choose a valid parent category.')])->withInput();
        }

        Category::query()->create([
            'name' => $validated['name'],
            'slug' => $this->categorySlug($validated['slug'] ?? null, $validated['name']),
            'parent_id' => $parentId,
        ]);

        return redirect()->route('admin.categories.index')->with('success', __('Category saved.'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $this->validatedCategory($request, $category);
        $parentId = isset($validated['parent_id']) ? (int) $validated['parent_id'] : null;

        if ($parentId !== null && $this->parentWouldCreateCycle($parentId, $category)) {
            return back()->withErrors(['parent_id' => __('A category cannot be its own ancestor.')])->withInput();
        }

        $category->update([
            'name' => $validated['name'],
            'slug' => $this->categorySlug($validated['slug'] ?? null, $validated['name'], $category),
            'parent_id' => $parentId,
        ]);

        return redirect()->route('admin.categories.index')->with('success', __('Category saved.'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->withErrors(['category' => __('A category with products or subcategories cannot be deleted.')]);
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', __('Category deleted.'));
    }

    /**
     * @return array{name: string, slug?: string|null, parent_id?: int|null}
     */
    private function validatedCategory(Request $request, ?Category $category = null): array
    {
        $slugRule = Rule::unique('categories', 'slug');

        if ($category !== null) {
            $slugRule->ignore($category->id);
        }

        $parentRules = ['nullable', 'integer', 'exists:categories,id'];

        if ($category !== null) {
            $parentRules[] = Rule::notIn([$category->id]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', $slugRule],
            'parent_id' => $parentRules,
        ]);
    }

    private function categorySlug(?string $slug, string $name, ?Category $except = null): string
    {
        $baseSlug = Str::slug(filled($slug) ? $slug : $name) ?: 'category';
        $candidate = $baseSlug;
        $suffix = 1;

        while (Category::query()
            ->where('slug', $candidate)
            ->when($except, static fn ($query) => $query->where('id', '!=', $except->id))
            ->exists()) {
            $candidate = $baseSlug.'-'.$suffix++;
        }

        return $candidate;
    }

    private function parentWouldCreateCycle(int $parentId, Category $category): bool
    {
        $visited = [];

        while ($parentId > 0 && ! in_array($parentId, $visited, true)) {
            if ($parentId === $category->id) {
                return true;
            }

            $visited[] = $parentId;
            $parentId = (int) Category::query()->whereKey($parentId)->value('parent_id');
        }

        return false;
    }
}
