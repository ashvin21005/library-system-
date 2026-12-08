<?php

namespace Tests\Feature;

use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_error_templates_render_without_database_access(): void
    {
        $errorPages = [
            403 => 'Access denied',
            404 => 'Page not found',
            419 => 'Page expired',
            429 => 'Please slow down',
            500 => 'Something went wrong',
            503 => 'Temporarily unavailable',
        ];

        foreach ($errorPages as $statusCode => $title) {
            $this->withViewErrors([])
                ->view("errors.{$statusCode}", [
                    'code' => $statusCode,
                    'title' => $title,
                    'message' => 'A safe error message.',
                ])
                ->assertSee("Error {$statusCode}")
                ->assertSee($title)
                ->assertSee('Skip to main content');
        }
    }
}
