<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_aplikasi_mengembalikan_respons_berhasil(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
