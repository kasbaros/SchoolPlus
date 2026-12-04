<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserStoreRequest extends FormRequest
{
  public function authorize(): bool
  {
    return true;
  }

  public function rules(): array
  {
    return [
      'name' => 'required|string|max:255',
      'email' => [
        'required',
        'email',
        \Illuminate\Validation\Rule::unique('users', 'email')->where(function ($query) {
          return $query->where('school_id', auth()->user()->school_id);
        })
      ],
      'password' => 'sometimes|string|min:8|regex:/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$/',
      'gender' => 'required|in:male,female,other',
      'phone_number' => 'nullable|string|regex:/^([0-9\s\-\+\(\)]*)$/|min:10',
      'date_of_birth' => 'required|date|before:today',
      'address' => 'nullable|string|max:500',
    ];
  }
}
