<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiResponseFormatTest extends TestCase
{
    /**
     * Memastikan route API yang tidak ditemukan mengembalikan format JSON standar PRD Bab 8.
     */
    public function test_api_not_found_returns_standardized_json_error(): void
    {
        $response = $this->getJson('/api/endpoint-tidak-ada');

        $response->assertNotFound()
            ->assertExactJson([
                'success' => false,
                'message' => 'Resource atau endpoint tidak ditemukan.',
                'errors' => null,
            ]);
    }

    /**
     * Memastikan helper Trait ApiResponse menghasilkan format sukses yang sesuai.
     */
    public function test_api_response_trait_success_format(): void
    {
        $dummy = new class {
            use \App\Traits\ApiResponse;
            public function testSuccess() {
                return $this->successResponse(['id' => 1], 'Data berhasil diambil', 200);
            }
        };

        $response = $dummy->testSuccess();
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSame([
            'success' => true,
            'message' => 'Data berhasil diambil',
            'data' => ['id' => 1],
        ], $response->getData(true));
    }

    /**
     * Memastikan helper Trait ApiResponse menghasilkan format error yang sesuai.
     */
    public function test_api_response_trait_error_format(): void
    {
        $dummy = new class {
            use \App\Traits\ApiResponse;
            public function testError() {
                return $this->errorResponse('Validasi gagal', ['title' => ['Wajib diisi']], 422);
            }
        };

        $response = $dummy->testError();
        $this->assertEquals(422, $response->getStatusCode());
        $this->assertSame([
            'success' => false,
            'message' => 'Validasi gagal',
            'errors' => ['title' => ['Wajib diisi']],
        ], $response->getData(true));
    }
}
