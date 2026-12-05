<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DanhGiaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'so_sao' => ['required', 'integer', 'between:1,5'],
            'noi_dung' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * Custom Vietnamese validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'so_sao.required' => 'Vui lòng chọn số sao đánh giá từ 1 đến 5.',
            'so_sao.integer' => 'Số sao đánh giá phải là số nguyên.',
            'so_sao.between' => 'Số sao đánh giá phải nằm trong khoảng từ 1 đến 5.',
            'noi_dung.required' => 'Vui lòng nhập nội dung nhận xét.',
            'noi_dung.min' => 'Nội dung nhận xét phải có tối thiểu 5 ký tự.',
            'noi_dung.max' => 'Nội dung nhận xét không được vượt quá 1000 ký tự.',
        ];
    }
}
