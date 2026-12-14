<?php

namespace Tests\Feature;

use App\Support\Csv;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    public function test_web_responses_carry_the_hardening_headers(): void
    {
        $this->signOut();

        $this->get('/login')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; object-src 'none'")
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_is_sent_over_https_only(): void
    {
        $this->signOut();

        $this->get('https://localhost/login')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_csv_cells_that_would_run_as_formulas_are_neutralised(): void
    {
        $out = fopen('php://memory', 'w+');
        Csv::put($out, ['=HYPERLINK("http://x","y")', '+A1*2', '@SUM(A1)', '-cmd', "\tx", 'Jane', -12.5, '-12.50', '', null]);
        rewind($out);

        $this->assertSame(
            "\"'=HYPERLINK(\"\"http://x\"\",\"\"y\"\")\",'+A1*2,'@SUM(A1),'-cmd,\"'\tx\",Jane,-12.5,-12.50,,\n",
            stream_get_contents($out),
        );
    }
}
