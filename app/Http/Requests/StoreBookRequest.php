<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'isbn' => ['nullable', 'string', 'max:32', Rule::unique('books', 'isbn')->ignore($this->route('book'))],
            'publisher' => 'nullable|string|max:255',
            'synopsis' => 'nullable|string|max:10000',
            'read_url' => ['nullable', 'url', 'max:2048'],
            'year' => 'nullable|integer|min:-1000|max:2100',
            'category_id' => 'nullable|exists:categories,id',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'cover_url' => ['nullable', 'url', 'max:2048'],
            'cover_credit' => ['nullable', 'string', 'max:2048'],
            'copy_count' => 'nullable|integer|min:1|max:100',
        ];
    }
}
