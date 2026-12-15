<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogGenreDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'is_active' => true])->save();

        return $user;
    }

    public function test_admin_can_delete_genre_without_books(): void
    {
        $admin = $this->makeUser('admin');
        $genre = Genre::create(['name' => 'Poetry']);

        $this->actingAs($admin)
            ->delete(route('books.metadata.genres.destroy', $genre))
            ->assertRedirect(route('books.metadata'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('genres', ['id' => $genre->id]);
    }

    public function test_admin_cannot_delete_genre_that_has_books(): void
    {
        $admin = $this->makeUser('admin');
        $genre = Genre::create(['name' => 'Fiction']);
        Book::forceCreate(['title' => 'Test Book', 'genre_id' => $genre->id]);

        $this->actingAs($admin)
            ->delete(route('books.metadata.genres.destroy', $genre))
            ->assertRedirect(route('books.metadata'))
            ->assertSessionHasErrors('genre');

        $this->assertDatabaseHas('genres', ['id' => $genre->id]);
    }

    public function test_non_admin_cannot_delete_genre(): void
    {
        $staff = $this->makeUser('staff');
        $genre = Genre::create(['name' => 'History']);

        $this->actingAs($staff)
            ->delete(route('books.metadata.genres.destroy', $genre))
            ->assertForbidden();

        $this->assertDatabaseHas('genres', ['id' => $genre->id]);
    }
}