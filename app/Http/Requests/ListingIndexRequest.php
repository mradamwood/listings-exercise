<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesSearchCriteria;
use App\Support\SearchCriteria;
use Illuminate\Foundation\Http\FormRequest;

class ListingIndexRequest extends FormRequest
{
    use ValidatesSearchCriteria;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->searchCriteriaRules(),
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function criteria(): SearchCriteria
    {
        return SearchCriteria::fromArray($this->validated());
    }
}
