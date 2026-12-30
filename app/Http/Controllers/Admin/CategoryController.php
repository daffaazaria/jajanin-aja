<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()->withCount('menuItems')->orderBy('name')->paginate(30),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
        ]);
        $category = Category::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
        ]);
        AdminAuditLog::query()->create([
            'admin_id' => $request->user()->id,
            'action' => 'category.create',
            'subject_type' => Category::class,
            'subject_id' => $category->id,
        ]);

        return back()->with('status', __('Kategori ditambahkan.'));
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $category->delete();
        AdminAuditLog::query()->create([
            'admin_id' => $request->user()->id,
            'action' => 'category.delete',
            'subject_type' => Category::class,
            'subject_id' => $category->id,
        ]);

        return back()->with('status', __('Kategori dihapus.'));
    }
}
