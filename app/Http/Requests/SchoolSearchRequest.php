<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * School Search Request
 *
 * Validates input for the unified school search endpoint in StudentController.
 *
 * INSTALLATION:
 * Save this file as: app/Http/Requests/SchoolSearchRequest.php
 *
 * Usage modes:
 * - Direct ID lookup: ?id=123
 * - Direct msacco lookup: ?msacco_number=MS12345
 * - Query search: ?query=school+name
 * - Return all schools: ? (no parameters) OR empty parameters
 */
class SchoolSearchRequest extends FormRequest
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
   */
  public function rules(): array
  {
    return [
      // All search parameters are optional - empty parameters return all schools
      'id' => ['nullable', 'integer', 'min:1'],
      'msacco_number' => ['nullable', 'string', 'max:50'],
      'query' => ['nullable', 'string', 'max:100'],

      // Options
      'limit' => [
        'nullable',
        'integer',
        'min:1',
        'max:50',
      ],
      'include_inactive' => [
        'nullable',
        'boolean',
      ],
    ];
  }

  /**
   * Custom validation messages.
   */
  public function messages(): array
  {
    return [
      'id.integer' => 'ID must be a valid number.',
      'id.min' => 'ID must be a positive number.',
      'msacco_number.max' => 'Msacco number cannot exceed 50 characters.',
      'query.max' => 'Search query cannot exceed 100 characters.',
      'limit.max' => 'Maximum limit is 50 results.',
      'limit.min' => 'Limit must be at least 1.',
    ];
  }

  /**
   * Add custom validation logic.
   */
  public function withValidator(Validator $validator): void
  {
    $validator->after(function (Validator $validator) {
      $data = $validator->getData();

      // Check which parameters have non-empty values
      $hasId = isset($data['id']) && $data['id'] !== '' && $data['id'] !== null;
      $hasMsacco = isset($data['msacco_number']) && $data['msacco_number'] !== '' && $data['msacco_number'] !== null;
      $hasQuery = isset($data['query']) && $data['query'] !== '' && $data['query'] !== null;

      $filledParams = [];
      if ($hasId) $filledParams[] = 'id';
      if ($hasMsacco) $filledParams[] = 'msacco_number';
      if ($hasQuery) $filledParams[] = 'query';

      // Only validate mutual exclusivity if more than one parameter has a value
      if (count($filledParams) > 1) {
        $validator->errors()->add(
          'search',
          'Use only one search parameter at a time. Provide only one of: id, msacco_number, or query. Empty parameters return all schools.'
        );
      }

      // Validate query minimum length only if it has a value
      if ($hasQuery && strlen($data['query']) < 2) {
        $validator->errors()->add(
          'query',
          'Search query must be at least 2 characters. Empty query returns all schools.'
        );
      }
    });
  }

  /**
   * Prepare the data for validation.
   */
  protected function prepareForValidation(): void
  {
    $merge = [];

    // Normalize boolean
    if ($this->has('include_inactive')) {
      $merge['include_inactive'] = filter_var(
        $this->input('include_inactive'),
        FILTER_VALIDATE_BOOLEAN,
        FILTER_NULL_ON_FAILURE
      ) ?? false;
    }

    // Handle query parameter - convert empty to null
    if ($this->has('query')) {
      $queryValue = $this->input('query');
      if (is_string($queryValue)) {
        $trimmed = trim($queryValue);
        $merge['query'] = $trimmed === '' ? null : $trimmed;
      } else {
        $merge['query'] = null;
      }
    }

    // Handle msacco_number parameter - convert empty to null
    if ($this->has('msacco_number')) {
      $msaccoValue = $this->input('msacco_number');
      if (is_string($msaccoValue)) {
        $trimmed = trim($msaccoValue);
        $merge['msacco_number'] = $trimmed === '' ? null : $trimmed;
      } else {
        $merge['msacco_number'] = null;
      }
    }

    // Handle id parameter - convert empty to null
    if ($this->has('id')) {
      $idValue = $this->input('id');
      if ($idValue === '' || $idValue === null) {
        $merge['id'] = null;
      } elseif (is_numeric($idValue)) {
        $merge['id'] = (int)$idValue;
      }
    }

    // Handle limit parameter
    if ($this->has('limit') && $this->input('limit') !== null && $this->input('limit') !== '') {
      $limit = $this->input('limit');
      if (is_numeric($limit)) {
        $merge['limit'] = (int)$limit;
      }
    }

    if (!empty($merge)) {
      $this->merge($merge);
    }
  }

  /**
   * Handle failed validation with JSON response.
   */
  protected function failedValidation(Validator $validator): void
  {
    throw new HttpResponseException(
      response()->json([
        'success' => false,
        'message' => 'Validation failed',
        'errors' => $validator->errors()->toArray(),
      ], 422)
    );
  }
}
