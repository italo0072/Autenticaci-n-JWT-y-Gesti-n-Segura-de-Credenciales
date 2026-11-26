<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class BookController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Book::orderBy('id')->paginate(20));
    }

    public function store(BookRequest $request): JsonResponse
    {
        $book = Book::create($request->validated());

        return response()->json(['data' => $book->refresh()], 201);
    }

    public function show(Book $book): JsonResponse
    {
        return response()->json(['data' => $book]);
    }

    public function update(BookRequest $request, Book $book): JsonResponse
    {
        $fields = $request->validated();
        if ($request->isMethod('put')) {
            $fields += ['isbn' => null];
        }
        Book::whereKey($book->id)->update($fields);

        return response()->json(['data' => Book::findOrFail($book->id)]);
    }

    public function destroy(Book $book): Response
    {
        $deleted = Book::whereKey($book->id)->where('is_on_loan', false)->delete();
        if (! $deleted) {
            Book::findOrFail($book->id);
            abort(409, 'Registra la devolución antes de eliminar este ejemplar.');
        }

        return response()->noContent();
    }
}
