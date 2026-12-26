<?php

namespace Tests\Feature;

use Tests\TestCase;

class LanguageTest extends TestCase
{
    public function test_indonesian_is_the_default_locale(): void
    {
        config(['app.locale' => 'id']);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('Daftar');
    }

    public function test_selected_english_locale_persists_across_requests(): void
    {
        config(['app.locale' => 'id']);

        $this->from('/login')
            ->post('/language', ['locale' => 'en'])
            ->assertRedirect('/login')
            ->assertSessionHas('locale', 'en');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Log in')
            ->assertSee('Sign up');
    }

    public function test_unsupported_locale_is_rejected(): void
    {
        config(['app.locale' => 'id']);

        $this->from('/login')
            ->post('/language', ['locale' => 'fr'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('locale');

        self::assertFalse(session()->has('locale'));

        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk');
    }
}
