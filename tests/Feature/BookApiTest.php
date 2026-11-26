<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    public function test_crud_completo_con_put_y_patch(): void
    {
        $token = $this->tokenFor(User::factory()->create());
        $data = ['title' => 'Cuentos de barro', 'author' => 'Salarrué', 'isbn' => '9780000000002'];
        $book = $this->api('POST', '/api/books', $data, $token)->assertCreated()->assertJsonPath('data.is_on_loan', false);
        $url = '/api/books/'.$book->json('data.id');

        $this->api('GET', '/api/books', token: $token)->assertOk()->assertJsonPath('data.0.author', 'Salarrué');
        $this->api('GET', $url, token: $token)->assertOk()->assertJsonPath('data.title', $data['title']);
        $this->api('PATCH', $url, ['title' => 'Cuentos, edición revisada'], $token)
            ->assertOk()->assertJsonPath('data.author', $data['author'])->assertJsonPath('data.isbn', $data['isbn']);
        $this->api('PUT', $url, ['title' => 'Solo título'], $token)->assertUnprocessable()->assertJsonValidationErrors('author');
        $this->api('PUT', $url, ['title' => 'Otra edición', 'author' => 'Salarrué'], $token)->assertOk()->assertJsonPath('data.isbn', null);
        $this->api('DELETE', $url, token: $token)->assertNoContent();
        $this->api('GET', $url, token: $token)->assertNotFound();
        $this->api('GET', '/api/books', token: $token)->assertJsonCount(0, 'data');
    }

    public function test_valida_los_campos_del_catalogo(): void
    {
        $token = $this->tokenFor(User::factory()->create());
        $this->api('POST', '/api/books', ['is_on_loan' => true], $token)
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'author', 'is_on_loan']);
        $this->api('GET', '/api/books/99999', token: $token)->assertNotFound();
    }
}
