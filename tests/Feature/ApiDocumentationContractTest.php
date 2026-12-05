<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiDocumentationContractTest extends TestCase
{
    public function test_openapi_and_postman_document_the_live_api_contract(): void
    {
        $openApi = json_decode(
            file_get_contents(base_path('docs/openapi.yaml')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $postman = json_decode(
            file_get_contents(base_path('docs/postman/CBT-API.postman_collection.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertSame('3.1.0', $openApi['openapi']);
        $this->assertSame(
            ['/api/health', '/api/register', '/api/login', '/api/logout', '/api/me'],
            array_keys($openApi['paths']),
        );
        $this->assertSame(['get'], array_keys($openApi['paths']['/api/health']));
        $this->assertSame(
            ['success' => true, 'service' => 'cbt-api'],
            $openApi['paths']['/api/health']['get']['responses']['200']['content']['application/json']['example'],
        );
        $schema = $openApi['paths']['/api/health']['get']['responses']['200']['content']['application/json']['schema'];

        $this->assertSame('object', $schema['type']);
        $this->assertFalse($schema['additionalProperties']);
        $this->assertSame(['success', 'service'], $schema['required']);
        $this->assertEqualsCanonicalizing(['success', 'service'], array_keys($schema['properties']));
        $this->assertSame(
            ['type' => 'boolean', 'const' => true],
            $schema['properties']['success'],
        );
        $this->assertSame(
            ['type' => 'string', 'const' => 'cbt-api'],
            $schema['properties']['service'],
        );

        // Autentikasi internal: peran peserta tidak bisa diubah klien.
        $register = $openApi['paths']['/api/register']['post'];
        $this->assertSame(
            'instruktur',
            $register['requestBody']['content']['application/json']['example']['role'],
        );
        $this->assertSame(
            'peserta',
            $register['responses']['201']['content']['application/json']['example']['data']['user']['role'],
        );
        $this->assertArrayHasKey('token', $register['responses']['201']['content']['application/json']['example']['data']);
        $this->assertArrayHasKey('422', $openApi['paths']['/api/login']['post']['responses']);
        $this->assertSame(
            'Email atau kata sandi tidak valid.',
            $openApi['paths']['/api/login']['post']['responses']['422']['content']['application/json']['example']['message'],
        );
        $this->assertSame(['bearerAuth'], array_keys($openApi['components']['securitySchemes']));
        $this->assertSame([['bearerAuth' => []]], $openApi['paths']['/api/logout']['post']['security']);
        $this->assertSame([['bearerAuth' => []]], $openApi['paths']['/api/me']['get']['security']);

        $this->assertSame(
            'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
            $postman['info']['schema'],
        );
        $this->assertSame(['baseUrl', 'token'], array_column($postman['variable'], 'key'));
        $this->assertCount(5, $postman['item']);
        $this->assertSame('Pemeriksaan kesehatan', $postman['item'][0]['name']);
        $this->assertSame('baseUrl', $postman['variable'][0]['key']);
        $this->assertSame('http://localhost:8000', $postman['variable'][0]['value']);
        $this->assertSame('GET', $postman['item'][0]['request']['method']);
        $this->assertSame('{{baseUrl}}/api/health', $postman['item'][0]['request']['url']['raw']);
        $this->assertSame(
            ['Pemeriksaan kesehatan', 'Registrasi peserta internal', 'Login internal', 'Profil pengguna (me)', 'Logout (cabut token saat ini)'],
            array_column($postman['item'], 'name'),
        );
        $this->assertSame(
            '{{baseUrl}}/api/register',
            $postman['item'][1]['request']['url']['raw'],
        );
        $this->assertSame(
            'Bearer {{token}}',
            $postman['item'][3]['request']['header'][1]['value'],
        );
    }
}
