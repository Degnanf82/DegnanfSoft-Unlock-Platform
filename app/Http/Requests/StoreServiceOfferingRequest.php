<?php

namespace App\Http\Requests;

use App\Models\ServiceCategory;
use App\Models\ServiceProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreServiceOfferingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('catalogue.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'service_category_id' => ['required', 'integer', Rule::exists('service_categories', 'id')->where('is_active', true)],
            'service_provider_id' => ['required', 'integer', 'exists:service_providers,id'],
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:service_offerings,slug'],
            'description' => ['required', 'string', 'max:20000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'turnaround_min_hours' => ['nullable', 'integer', 'min:0', 'max:8760'],
            'turnaround_max_hours' => ['nullable', 'integer', 'min:0', 'max:8760'],
            'status' => ['required', Rule::in(['draft', 'published', 'paused'])],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $minimum = $this->input('turnaround_min_hours');
                $maximum = $this->input('turnaround_max_hours');

                if ($minimum !== null && $maximum !== null && (int) $maximum < (int) $minimum) {
                    $validator->errors()->add('turnaround_max_hours', 'Maximum turnaround must not be shorter than the minimum.');
                }

                if ($this->input('status') === 'published') {
                    $category = ServiceCategory::query()->find($this->input('service_category_id'));
                    $provider = ServiceProvider::query()->find($this->input('service_provider_id'));

                    if (! $category?->is_active) {
                        $validator->errors()->add('service_category_id', 'A published offering must belong to an active category.');
                    }

                    if (! $provider?->isAuthorizedForPublication()) {
                        $validator->errors()->add('service_provider_id', 'A published offering requires an active provider with current authorization verification.');
                    }
                }
            },
        ];
    }
}
