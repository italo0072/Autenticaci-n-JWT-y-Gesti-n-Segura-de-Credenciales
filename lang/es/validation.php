<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'integer' => 'El campo :attribute debe ser un entero.',
    'email' => 'El correo debe tener un formato válido.',
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
        'numeric' => 'El campo :attribute debe ser como mínimo :min.',
    ],
    'max' => ['string' => 'El campo :attribute admite hasta :max caracteres.'],
    'same' => 'El campo :attribute debe coincidir con :other.',
    'date_format' => 'El campo :attribute debe usar el formato :format.',
    'after_or_equal' => 'La fecha prevista debe ser hoy o una fecha posterior.',
    'exists' => 'El valor seleccionado para :attribute no existe.',
    'in' => 'El valor seleccionado para :attribute es inválido.',
    'prohibited' => 'El campo :attribute se actualiza al prestar o devolver el libro.',
    'attributes' => [
        'name' => 'nombre', 'email' => 'correo', 'password' => 'contraseña',
        'password_confirmation' => 'confirmación de contraseña', 'title' => 'título',
        'author' => 'autor', 'book_id' => 'ejemplar', 'status' => 'estado',
        'borrower_name' => 'nombre del lector', 'borrower_reference' => 'código del lector',
        'due_on' => 'fecha prevista', 'is_on_loan' => 'estado de préstamo',
    ],
];
