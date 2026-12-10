<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Publisher;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $search = trim($filters['search'] ?? '');

        $books = $this->filteredBooks($filters)
            ->paginate(10)
            ->withQueryString();

        return view('books.index', [
            'books' => $books,
            'search' => $search,
            'filters' => $filters,
            'genres' => Genre::query()->orderBy('name')->get(),
            'publishers' => Publisher::query()->orderBy('name')->get(),
        ]);
    }

    public function cover(Book $book): StreamedResponse
    {
        $disk = Storage::disk('public');

        abort_if(! $book->cover_path || ! $disk->exists($book->cover_path), 404);

        return $disk->response(
            $book->cover_path,
            basename($book->cover_path),
            ['Cache-Control' => 'private, max-age=3600'],
            'inline'
        );
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);

        return response()->streamDownload(function () use ($filters): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                throw new \RuntimeException('تعذر إنشاء ملف التصدير.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, [
                    'ISBN',
                    'الكتاب',
                    'الكتّاب',
                    'النوع',
                    'الناشر',
                    'اللغة',
                    'سعر البيع (د.أ)',
                    'الحالة',
                ], ',', '"', '\\');

                $this->filteredBooks($filters)
                    ->orderBy('title')
                    ->chunk(300, function ($books) use ($output): void {
                        foreach ($books as $book) {
                            fputcsv($output, [
                                $this->safeCsvText($book->isbn ?? ''),
                                $this->safeCsvText($book->title),
                                $this->safeCsvText($book->authors->pluck('name')->implode('، ')),
                                $this->safeCsvText($book->genre?->name ?? ''),
                                $this->safeCsvText($book->publisher?->name ?? ''),
                                $this->safeCsvText($book->language ?? ''),
                                number_format($book->selling_price_fils / 1000, 3, '.', ''),
                                $book->is_active ? 'نشط' : 'متوقف',
                            ], ',', '"', '\\');
                        }
                    });
            } finally {
                fclose($output);
            }
        }, 'books-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** @return array<string, mixed> */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'genre_id' => ['nullable', 'integer', 'exists:genres,id'],
            'publisher_id' => ['nullable', 'integer', 'exists:publishers,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function filteredBooks(array $filters): Builder
    {
        $search = trim($filters['search'] ?? '');

        return Book::query()
            ->with(['genre', 'publisher', 'authors'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($bookQuery) use ($search) {
                    $bookQuery
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%")
                        ->orWhereHas('authors', function ($authorQuery) use ($search) {
                            $authorQuery->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('publisher', function ($publisherQuery) use ($search) {
                            $publisherQuery->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('genre', function ($genreQuery) use ($search) {
                            $genreQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(isset($filters['genre_id']), fn (Builder $query) => $query->where('genre_id', $filters['genre_id']))
            ->when(isset($filters['publisher_id']), fn (Builder $query) => $query->where('publisher_id', $filters['publisher_id']))
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active'));
    }

    private function safeCsvText(string $value): string
    {
        if (
            preg_match('/^[\p{Z}\s]*[=+\-@]/u', $value) === 1
            || preg_match('/^0\d+$/', $value) === 1
        ) {
            return "'{$value}";
        }

        return $value;
    }

    public function create(): View
    {
        return view('books.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->bookRules());
        $coverPath = $request->file('cover')?->store('book-covers', 'public');

        if ($request->hasFile('cover') && ! is_string($coverPath)) {
            throw new \RuntimeException('تعذر حفظ صورة الغلاف.');
        }

        try {
            $this->saveBook([
                ...$validated,
                'cover_path' => $coverPath,
            ]);
        } catch (\Throwable $exception) {
            if ($coverPath !== null) {
                Storage::disk('public')->delete($coverPath);
            }

            throw $exception;
        }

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
        $oldCoverPath = $book->cover_path;
        $coverPath = $request->file('cover')?->store('book-covers', 'public');

        if ($request->hasFile('cover') && ! is_string($coverPath)) {
            throw new \RuntimeException('تعذر حفظ صورة الغلاف.');
        }

        try {
            $this->saveBook([
                ...$validated,
                'cover_path' => $coverPath ?? $oldCoverPath,
            ], $book);
        } catch (\Throwable $exception) {
            if ($coverPath !== null) {
                Storage::disk('public')->delete($coverPath);
            }

            throw $exception;
        }

        if ($coverPath !== null && $oldCoverPath !== null) {
            Storage::disk('public')->delete($oldCoverPath);
        }

        return redirect()
            ->route('books.index')
            ->with('success', 'تم تحديث بيانات الكتاب بنجاح.');
    }

    public function toggleStatus(Book $book): RedirectResponse
    {
        $isActive = DB::transaction(function () use ($book): bool {
            $lockedBook = Book::query()
                ->lockForUpdate()
                ->findOrFail($book->id);

            $lockedBook->update([
                'is_active' => ! $lockedBook->is_active,
            ]);

            return (bool) $lockedBook->is_active;
        });

        $message = $isActive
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
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2000,max_height=2000'],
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
            $book ??= new Book;

            $book->fill([
                'title' => $data['title'],
                'cover_path' => $data['cover_path'] ?? $book->cover_path,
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
