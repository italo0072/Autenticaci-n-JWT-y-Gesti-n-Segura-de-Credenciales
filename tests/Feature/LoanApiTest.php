<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Tests\TestCase;

class LoanApiTest extends TestCase
{
    public function test_prestamo_devolucion_y_conservacion_del_historial(): void
    {
        $issuer = User::factory()->create();
        $receiver = User::factory()->create();
        $issuerToken = $this->tokenFor($issuer);
        $book = Book::create(['title' => 'Cuentos de barro', 'author' => 'Salarrué']);
        $data = [
            'book_id' => $book->id, 'borrower_name' => 'Lector de prueba', 'borrower_reference' => 'L-01',
            'due_on' => today()->addWeek()->toDateString(),
        ];
        $loan = $this->api('POST', '/api/loans', $data, $issuerToken)->assertCreated()
            ->assertJsonPath('data.issued_by', $issuer->id)->assertJsonPath('data.due_on', $data['due_on']);
        $id = $loan->json('data.id');
        $this->api('GET', '/api/books/'.$book->id, token: $issuerToken)->assertJsonPath('data.is_on_loan', true);
        $this->api('POST', '/api/loans', $data, $issuerToken)->assertConflict();
        $this->api('DELETE', '/api/books/'.$book->id, token: $issuerToken)->assertConflict();
        $this->api('GET', '/api/loans?status=active', token: $issuerToken)->assertOk()->assertJsonPath('data.0.borrower_reference', 'L-01');
        $this->api('GET', '/api/loans?status=overdue', token: $issuerToken)->assertJsonCount(0, 'data');
        $this->travel(8)->days();
        $issuerToken = $this->tokenFor($issuer);
        $receiverToken = $this->tokenFor($receiver);
        $this->api('GET', '/api/loans?status=overdue', token: $issuerToken)->assertOk()->assertJsonPath('data.0.id', $id);
        $returned = $this->api('PATCH', "/api/loans/$id/return", token: $receiverToken)->assertOk()
            ->assertJsonPath('data.returned_by', $receiver->id)->json('data.returned_at');
        $this->assertNotNull($returned);
        $this->assertFalse($book->refresh()->is_on_loan);
        $this->api('GET', '/api/loans?status=returned&book_id='.$book->id, token: $issuerToken)->assertJsonCount(1, 'data');

        $data['due_on'] = today()->addWeek()->toDateString();
        $next = $this->api('POST', '/api/loans', $data, $issuerToken)->assertCreated()->json('data.id');
        $this->api('PATCH', "/api/loans/$id/return", token: $issuerToken)->assertOk()
            ->assertJsonPath('data.returned_at', $returned)->assertJsonPath('data.returned_by', $receiver->id);
        $this->assertTrue($book->refresh()->is_on_loan);
        $this->api('PATCH', "/api/loans/$next/return", token: $receiverToken)->assertOk();
        $this->api('DELETE', '/api/books/'.$book->id, token: $issuerToken)->assertNoContent();
        $this->api('GET', "/api/loans/$id", token: $issuerToken)->assertOk()->assertJsonPath('data.book.title', $book->title);
    }

    public function test_rechaza_un_ejemplar_inexistente_y_una_fecha_pasada(): void
    {
        $token = $this->tokenFor(User::factory()->create());
        $this->api('POST', '/api/loans', ['book_id' => 999, 'due_on' => today()->subDay()->toDateString()], $token)
            ->assertUnprocessable()->assertJsonValidationErrors(['book_id', 'borrower_name', 'borrower_reference', 'due_on']);
    }
}
