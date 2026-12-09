<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Publisher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim($validated['search'] ?? '');

        $books = Book::query()
            ->with(['genre', 'publisher', 'authors'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($bookQuery) use ($search) {
                    $bookQuery
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%")
                        ->orWhereHas('authors', function ($authorQuery) use ($search) {
                            $authorQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        return view('books.index', [
            'books' => $books,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('books.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->bookRules());

        $this->saveBook($validated);

        return redirect()
            ->route('books.index')
            ->with('success', 'تمت إضافة الكتاب بنجاح.');
    }

    public function edit(Book $book): View
    {
        $book->load('authors');

        return view('books.create', [
            ...$this->formOptions(),
            'book' => $book,
        ]);
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate($this->bookRules($book));

        $this->saveBook($validated, $book);

        return redirect()
            ->route('books.index')
            ->with('success', 'تم تحديث بيانات الكتاب بنجاح.');
    }

    public function toggleStatus(Book $book): RedirectResponse
    {
        $book->update([
            'is_active' => ! $book->is_active,
        ]);

        $message = $book->is_active
            ? 'تم تفعيل الكتاب.'
            : 'تم إيقاف الكتاب.';

        return redirect()
            ->route('books.index')
            ->with('success', $message);
    }

    private function formOptions(): array
    {
        return [
            'genres' => Genre::query()->orderBy('name')->get(),
            'authors' => Author::query()->orderBy('name')->get(),
            'publishers' => Publisher::query()->orderBy('name')->get(),
        ];
    }

    private function bookRules(?Book $book = null): array
    {
        $isbnRule = Rule::unique('books', 'isbn');

        if ($book !== null) {
            $isbnRule->ignore($book->id);
        }

        return [
            'title' => ['required', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:20', $isbnRule],
            'language' => ['nullable', 'string', 'max:10'],
            'genre_id' => ['nullable', 'integer', 'exists:genres,id'],
            'publisher_id' => ['nullable', 'integer', 'exists:publishers,id'],
            'author_ids' => ['nullable', 'array'],
            'author_ids.*' => ['integer', 'distinct', 'exists:authors,id'],
            'cost_price_jod' => ['required', 'decimal:0,3', 'min:0', 'max:999999.999'],
            'selling_price_jod' => ['required', 'decimal:0,3', 'min:0', 'max:999999.999'],
        ];
    }

    private function saveBook(array $data, ?Book $book = null): void
    {
        $authorIds = $data['author_ids'] ?? [];

        DB::transaction(function () use ($data, $authorIds, $book): void {
            $book ??= new Book();

            $book->fill([
                'title' => $data['title'],
                'isbn' => $data['isbn'] ?? null,
                'language' => $data['language'] ?? null,
                'genre_id' => $data['genre_id'] ?? null,
                'publisher_id' => $data['publisher_id'] ?? null,
                'cost_price_fils' => $this->jodToFils($data['cost_price_jod']),
                'selling_price_fils' => $this->jodToFils($data['selling_price_jod']),
            ]);

            $book->save();
            $book->authors()->sync($authorIds);
        });
    }

    private function jodToFils(string $amount): int
    {
        [$dinars, $fils] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $dinars * 1000)
            + (int) str_pad($fils, 3, '0');
    }
}