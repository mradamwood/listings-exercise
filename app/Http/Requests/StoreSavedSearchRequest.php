<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesSearchCriteria;
use App\Support\SearchCriteria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSavedSearchRequest extends FormRequest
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
        $rules = $this->searchCriteriaRules();

        // A saved search is stored and matched against every new listing, so
        // its region must be one we actually have, not free text.
        $rules['region'][] = Rule::exists('branches', 'region');

        return $rules;
    }

    /**
     * A search with no criteria would alert on every new listing.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->criteria()->isEmpty()) {
                    $validator->errors()->add('criteria', 'Choose at least one thing to search by.');
                }
            },
        ];
    }

    /**
     * Read from all input rather than validated(): this is also called from the
     * after() hook, where validated() would run validation again. It's safe:
     * SearchCriteria only reads the five criteria keys, and the controller only
     * calls it once validation has passed.
     */
    public function criteria(): SearchCriteria
    {
        return SearchCriteria::fromArray($this->all());
    }
}
