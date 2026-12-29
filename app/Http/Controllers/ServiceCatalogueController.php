<?php

namespace App\Http\Controllers;

use App\Models\ServiceCategory;
use App\Models\ServiceOffering;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceCatalogueController extends Controller
{
    public function index(Request $request): View
    {
        $offerings = ServiceOffering::query()
            ->publiclyVisible()
            ->with(['category', 'provider'])
            ->when($request->filled('category'), function ($query) use ($request): void {
                $query->whereHas('category', fn ($category) => $category->where('slug', $request->string('category')->toString()));
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $categories = ServiceCategory::query()
            ->where('is_active', true)
            ->whereHas('offerings', fn ($query) => $query->publiclyVisible())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('services.index', compact('offerings', 'categories'));
    }

    public function show(string $slug): View
    {
        $offering = ServiceOffering::query()
            ->publiclyVisible()
            ->with(['category', 'provider'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('services.show', compact('offering'));
    }
}
