<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BookRequest extends FormRequest
{
    public function rules(): array
    {
        $required = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        return [
            'title' => [...$required, 'string', 'max:255'],
            'author' => [...$required, 'string', 'max:160'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'is_on_loan' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->isMethod('patch') && ! $this->hasAny(['title', 'author', 'isbn'])) {
                $validator->errors()->add('book', 'Incluye al menos un campo del libro para actualizar.');
            }
        }];
    }
}
