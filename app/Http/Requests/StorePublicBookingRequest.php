<?php

namespace App\Http\Requests;

use App\Support\VietnamesePhone;
use Illuminate\Foundation\Http\FormRequest;

class StorePublicBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:'.VietnamesePhone::REGEX],
            'email' => ['required', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'departure_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today(config('app.timezone'))->toDateString()],
            'participant_count' => ['required', 'integer', 'min:1', 'max:50'],
            'submission_token' => ['required', 'uuid'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge(['phone' => VietnamesePhone::normalize($this->input('phone'))]);
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Vui lòng nhập :attribute.',
            'string' => ':Attribute phải là chuỗi ký tự.',
            'name.max' => 'Họ và tên tối đa 255 ký tự.',
            'phone.regex' => 'Số điện thoại không hợp lệ, ví dụ: 0912345678 hoặc +84912345678.',
            'email.email' => 'Địa chỉ email không hợp lệ.',
            'email.max' => 'Email tối đa 255 ký tự.',
            'address.max' => 'Địa chỉ tối đa 1000 ký tự.',
            'departure_date.date_format' => 'Ngày khởi hành không hợp lệ.',
            'departure_date.after_or_equal' => 'Ngày khởi hành không được trước ngày hôm nay.',
            'participant_count.integer' => 'Số khách phải là số nguyên.',
            'participant_count.min' => 'Số khách tối thiểu là 1 khách.',
            'participant_count.max' => 'Số khách tối đa là 50 khách.',
            'submission_token.uuid' => 'Biểu mẫu đặt tour không hợp lệ. Vui lòng tải lại trang và thử lại.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'họ và tên', 'phone' => 'số điện thoại', 'email' => 'email',
            'address' => 'địa chỉ', 'departure_date' => 'ngày khởi hành',
            'participant_count' => 'số khách', 'submission_token' => 'mã biểu mẫu',
        ];
    }
}
