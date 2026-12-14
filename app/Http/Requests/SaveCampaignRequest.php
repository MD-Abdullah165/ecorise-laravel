<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $campaign = $this->route('campaign');
        $title = Rule::unique('campaigns', 'title');

        if ($campaign) {
            $title->ignore($campaign);
        }

        return [
            'title' => ['required', 'string', 'max:255', $title],
            'location' => ['required', 'string', 'max:255'],
            'goal' => ['required', 'string', 'max:10000'],
            'target_amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:9999999999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
