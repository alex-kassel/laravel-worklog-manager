<?php

namespace AlexKassel\LaravelWorklogManager\Tests\Unit;

use PHPUnit\Framework\TestCase;
use AlexKassel\LaravelWorklogManager\Services\SignalNormalizer;

class SignalNormalizerTest extends TestCase
{
    protected SignalNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->normalizer = new SignalNormalizer();
    }

    public function test_signal_normalizer_converts_raw_array_to_valid_context_dto(): void
    {
        $rawPayload = [
            'session_id' => 'S-001',
            'user_id' => 'alex',
            'client_slug' => 'tenant-alpha',
            'scope' => 'scraper-core',
            'status' => 'CLOSED',
            'boundary' => 'Phase 7 Diagnostics',
            'started_at' => '2026-08-18T10:00:00+02:00',
            'closed_at' => '2026-08-18T12:00:00+02:00',
            'wall_clock_seconds' => 7200,
            'pause_seconds' => 1800,
            'active_seconds' => 5400,
            'outcome' => 'Diagnostics passed',
            'next_action' => 'Initiate Phase 8',
            'metrics' => ['items_discovered' => 150],
        ];

        $context = $this->normalizer->normalize($rawPayload);

        $this->assertEquals('S-001', $context->sessionId);
        $this->assertEquals('alex', $context->userId);
        $this->assertEquals('tenant-alpha', $context->clientSlug);
        $this->assertEquals('scraper-core', $context->scope);
        $this->assertEquals('CLOSED', $context->status);
        $this->assertEquals(5400, $context->activeSeconds);
        $this->assertEquals(['items_discovered' => 150], $context->metrics);
    }
}
