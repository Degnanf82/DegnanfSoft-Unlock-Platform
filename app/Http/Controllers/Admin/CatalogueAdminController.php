<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceOfferingRequest;
use App\Models\AuditEvent;
use App\Models\ServiceCategory;
use App\Models\ServiceOffering;
use App\Models\ServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CatalogueAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.catalogue.index', [
            'categories' => ServiceCategory::query()->orderBy('name')->get(),
            'providers' => ServiceProvider::query()->orderBy('name')->get(),
            'offerings' => ServiceOffering::query()->with(['category', 'provider'])->latest()->paginate(20),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:service_categories,slug'],
            'description' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        $category = ServiceCategory::query()->create($data + ['is_active' => true]);
        $this->audit($request, 'catalogue.category.created', $category, ['slug' => $category->slug]);

        return back()->with('status', 'Category created.');
    }

    public function storeProvider(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:service_providers,slug'],
            'contact_email' => ['nullable', 'email', 'max:255'],
        ]);

        $provider = ServiceProvider::query()->create($data + ['is_active' => false]);
        $this->audit($request, 'catalogue.provider.created_unverified', $provider, []);

        return back()->with('status', 'Provider added as unverified and inactive.');
    }

    public function verifyProvider(Request $request, ServiceProvider $provider): RedirectResponse
    {
        $data = $request->validate([
            'confirmed_authorized' => ['required', 'accepted'],
            'verification_reference' => ['required', 'string', 'max:190'],
            'authorization_expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        $provider->update([
            'is_active' => true,
            'authorization_verified_at' => now(),
            'authorization_expires_at' => $data['authorization_expires_at'] ?? null,
            'verification_reference' => $data['verification_reference'],
        ]);

        $this->audit($request, 'catalogue.provider.authorization_verified', $provider, [
            'verification_reference' => $provider->verification_reference,
            'authorization_expires_at' => $provider->authorization_expires_at?->toISOString(),
        ]);

        return back()->with('status', 'Provider authorization recorded. Re-check the supporting evidence before approving providers.');
    }

    public function disableProvider(Request $request, ServiceProvider $provider): RedirectResponse
    {
        $provider->update(['is_active' => false]);
        $this->audit($request, 'catalogue.provider.disabled', $provider, []);

        return back()->with('status', 'Provider disabled. Its offerings are no longer publicly visible.');
    }

    public function storeOffering(StoreServiceOfferingRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $offering = ServiceOffering::query()->create($data + [
            'requires_customer_authorization' => true,
            'published_at' => $data['status'] === 'published' ? now() : null,
            'created_by' => $request->user()->getKey(),
            'updated_by' => $request->user()->getKey(),
        ]);

        $this->audit($request, 'catalogue.offering.created', $offering, [
            'slug' => $offering->slug,
            'status' => $offering->status,
            'currency' => $offering->currency,
        ]);

        return back()->with('status', 'Service offering saved.');
    }

    private function audit(Request $request, string $event, object $subject, array $metadata): void
    {
        AuditEvent::query()->create([
            'event_key' => $event,
            'actor_type' => $request->user()::class,
            'actor_id' => $request->user()->getKey(),
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);
    }
}
