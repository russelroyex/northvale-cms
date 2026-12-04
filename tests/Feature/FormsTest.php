<?php

use App\Models\Lead;
use App\Models\NewsletterSubscriber;

beforeEach(fn () => installCms());

function lead(array $over = []): array
{
    return $over + ['name' => 'Jane Cooper', 'email' => 'jane@example.com', 'message' => 'Hello', '_ts' => now()->subSeconds(10)->getTimestampMs()];
}

it('stores a contact enquiry as a lead', function () {
    $this->postJson('/forms/contact', lead(['service' => 'Brand & Identity']))->assertOk()->assertJson(['ok' => true]);
    expect(Lead::where('email', 'jane@example.com')->first())->service->toBe('Brand & Identity')->status->toBe('new');
});

it('silently drops honeypot submissions', function () {
    $this->postJson('/forms/contact', lead(['website' => 'http://spam.example']))->assertOk();
    expect(Lead::count())->toBe(0);
});

it('silently drops submissions sent too fast', function () {
    $this->postJson('/forms/contact', lead(['_ts' => now()->getTimestampMs()]))->assertOk();
    expect(Lead::count())->toBe(0);
});

it('validates the email address', function () {
    $this->postJson('/forms/contact', lead(['email' => 'not-an-email']))->assertStatus(422)->assertJsonValidationErrors('email');
});

it('strips markup from enquiries', function () {
    $this->postJson('/forms/contact', lead(['message' => '<script>alert(1)</script>Hi']))->assertOk();
    expect(Lead::first()->message)->toBe('alert(1)Hi');
});

it('subscribes to the newsletter once', function () {
    $this->postJson('/forms/newsletter', ['email' => 'News@Example.com', '_ts' => now()->subSeconds(5)->getTimestampMs()])->assertOk();
    $this->postJson('/forms/newsletter', ['email' => 'news@example.com', '_ts' => now()->subSeconds(5)->getTimestampMs()])->assertOk();
    expect(NewsletterSubscriber::where('email', 'news@example.com')->count())->toBe(1);
});

it('rate limits the forms', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/forms/contact', lead(['email' => "u$i@example.com"]))->assertOk();
    }
    $this->postJson('/forms/contact', lead())->assertStatus(429);
});
