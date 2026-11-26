<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LoanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['sometimes', Rule::in(['active', 'returned', 'overdue'])],
            'book_id' => ['sometimes', 'integer', 'min:1'],
        ]);
        $loans = Loan::with('book:id,title,author')->latest('id');
        if (isset($filters['book_id'])) {
            $loans->where('book_id', $filters['book_id']);
        }
        $status = $filters['status'] ?? null;
        if ($status === 'returned') {
            $loans->whereNotNull('returned_at');
        } elseif ($status === 'active' || $status === 'overdue') {
            $loans->whereNull('returned_at');
            if ($status === 'overdue') {
                $loans->where('due_on', '<', today()->toDateString());
            }
        }

        return response()->json($loans->paginate(20)->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'book_id' => ['required', 'integer', Rule::exists('books', 'id')->whereNull('deleted_at')],
            'borrower_name' => ['required', 'string', 'max:120'],
            'borrower_reference' => ['required', 'string', 'max:80'],
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $loan = DB::transaction(function () use ($request, $data): Loan {
            $reserved = Book::whereKey($data['book_id'])->where('is_on_loan', false)->update(['is_on_loan' => true]);
            if (! $reserved) {
                Book::findOrFail($data['book_id']);
                abort(409, 'Este ejemplar ya está prestado.');
            }

            return Loan::create($data + ['issued_by' => $request->user()->id, 'loaned_at' => now()]);
        }, 3);

        return response()->json(['data' => $loan->refresh()->load('book:id,title,author')], 201);
    }

    public function show(Loan $loan): JsonResponse
    {
        return response()->json(['data' => $loan->load('book:id,title,author')]);
    }

    public function returnBook(Request $request, Loan $loan): JsonResponse
    {
        DB::transaction(function () use ($request, $loan): void {
            $closed = Loan::whereKey($loan->id)->whereNull('returned_at')->update([
                'returned_at' => now(),
                'returned_by' => $request->user()->id,
            ]);
            if ($closed) {
                Book::whereKey($loan->book_id)->update(['is_on_loan' => false]);
            }
        }, 3);

        return response()->json(['data' => $loan->refresh()->load('book:id,title,author')]);
    }
}
