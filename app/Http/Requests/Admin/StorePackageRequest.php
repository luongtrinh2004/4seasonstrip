<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StorePackageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create packages') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'destination' => ['required', 'string', 'max:255'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'is_featured' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'cover' => ['required', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max('5mb')],
            'gallery' => ['nullable', 'array', 'max:12'],
            'gallery.*' => ['required', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max('5mb')],
        ];
    }

    /**
     * Tên trường hiển thị trong thông báo lỗi (khớp nhãn trên form).
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'tên khách sạn',
            'description' => 'dịch vụ bao gồm',
            'destination' => 'ghi chú',
            'price' => 'giá mỗi đêm',
        ];
    }
}
