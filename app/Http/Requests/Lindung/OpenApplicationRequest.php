<?php

namespace App\Http\Requests\Lindung;

use App\Enums\Lindung\ProductStatus;
use App\Models\Lindung\Product;
use App\Support\Lindung\LeadMustBeWorkable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Start an application on a lead: an approved product of the lead's
 * category, or the plan's name as typed when it is not in the catalogue yet.
 */
class OpenApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('work', $this->route('lead'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['nullable', 'integer', Rule::exists(Product::class, 'id')
                ->where('category_id', $this->route('lead')->category_id)
                ->where('approval_status', ProductStatus::Published->value)],
            'plan_name' => ['nullable', 'required_without:product_id', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => LeadMustBeWorkable::check($validator, $this->route('lead'), 'plan_name')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'product_id' => __('lindung.panel.applications.product'),
            'plan_name' => __('lindung.panel.applications.plan_name'),
        ];
    }

    public function product(): ?Product
    {
        return $this->validated('product_id') ? Product::find($this->validated('product_id')) : null;
    }
}
