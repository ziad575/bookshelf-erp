<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InactiveUserPasswordAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_user_is_logged_out_before_opening_password_page(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)
            ->get(route('password.edit'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_change_password_from_existing_session(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);
        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'current-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertTrue(Hash::check('current-password', $user->fresh()->password));
    }
}
