<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Genre;
use App\Models\Publisher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogMetadataController extends Controller
{
    public function index(): View
    {
        return view('books.metadata', [
            'genres' => Genre::query()->withCount('books')->orderBy('name')->get(),
            'authors' => Author::query()->withCount('books')->orderBy('name')->get(),
            'publishers' => Publisher::query()->withCount('books')->orderBy('name')->get(),
        ]);
    }

    public function storeGenre(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'genre_name' => ['required', 'string', 'max:255', Rule::unique('genres', 'name')],
            'genre_description' => ['nullable', 'string', 'max:2000'],
        ], [
            'genre_name.required' => 'اكتب اسم النوع.',
            'genre_name.unique' => 'هذا النوع مسجل مسبقًا.',
        ]);

        Genre::create([
            'name' => $validated['genre_name'],
            'description' => $validated['genre_description'] ?? null,
        ]);

        return $this->success('تمت إضافة النوع بنجاح.');
    }

    public function updateGenre(Request $request, Genre $genre): RedirectResponse
    {
        $validated = $request->validate([
            'genre_name' => ['required', 'string', 'max:255', Rule::unique('genres', 'name')->ignore($genre->id)],
            'genre_description' => ['nullable', 'string', 'max:2000'],
        ], [
            'genre_name.required' => 'اكتب اسم النوع.',
            'genre_name.unique' => 'هذا النوع مسجل مسبقًا.',
        ]);

        $genre->update([
            'name' => $validated['genre_name'],
            'description' => $validated['genre_description'] ?? null,
        ]);

        return $this->success('تم تحديث النوع بنجاح.');
    }

    public function destroyGenre(Genre $genre): RedirectResponse
    {
        if ($genre->books()->exists()) {
            return redirect()
                ->route('books.metadata')
                ->withErrors(['genre' => 'لا يمكن حذف النوع لأنه مرتبط بكتب موجودة.']);
        }

        $genre->delete();

        return $this->success('تم حذف النوع بنجاح.');
    }
    public function storeAuthor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'author_name' => ['required', 'string', 'max:255'],
            'author_bio' => ['nullable', 'string', 'max:5000'],
        ], [
            'author_name.required' => 'اكتب اسم الكاتب.',
        ]);

        Author::create([
            'name' => $validated['author_name'],
            'bio' => $validated['author_bio'] ?? null,
        ]);

        return $this->success('تمت إضافة الكاتب بنجاح.');
    }

    public function updateAuthor(Request $request, Author $author): RedirectResponse
    {
        $validated = $request->validate([
            'author_name' => ['required', 'string', 'max:255'],
            'author_bio' => ['nullable', 'string', 'max:5000'],
        ], [
            'author_name.required' => 'اكتب اسم الكاتب.',
        ]);

        $author->update([
            'name' => $validated['author_name'],
            'bio' => $validated['author_bio'] ?? null,
        ]);

        return $this->success('تم تحديث بيانات الكاتب بنجاح.');
    }

    public function storePublisher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'publisher_name' => ['required', 'string', 'max:255', Rule::unique('publishers', 'name')],
            'publisher_country' => ['nullable', 'string', 'max:255'],
        ], [
            'publisher_name.required' => 'اكتب اسم الناشر.',
            'publisher_name.unique' => 'هذا الناشر مسجل مسبقًا.',
        ]);

        Publisher::create([
            'name' => $validated['publisher_name'],
            'country' => $validated['publisher_country'] ?? null,
        ]);

        return $this->success('تمت إضافة الناشر بنجاح.');
    }

    public function updatePublisher(Request $request, Publisher $publisher): RedirectResponse
    {
        $validated = $request->validate([
            'publisher_name' => ['required', 'string', 'max:255', Rule::unique('publishers', 'name')->ignore($publisher->id)],
            'publisher_country' => ['nullable', 'string', 'max:255'],
        ], [
            'publisher_name.required' => 'اكتب اسم الناشر.',
            'publisher_name.unique' => 'هذا الناشر مسجل مسبقًا.',
        ]);

        $publisher->update([
            'name' => $validated['publisher_name'],
            'country' => $validated['publisher_country'] ?? null,
        ]);

        return $this->success('تم تحديث بيانات الناشر بنجاح.');
    }

    private function success(string $message): RedirectResponse
    {
        return redirect()
            ->route('books.metadata')
            ->with('success', $message);
    }
}
