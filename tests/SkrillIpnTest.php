<?php

namespace Obydul\LaraSkrill\Tests;

use Obydul\LaraSkrill\SkrillIpn;
use PHPUnit\Framework\TestCase;

class SkrillIpnTest extends TestCase
{
    private function payload(): array
    {
        $payload = [
            'merchant_id' => '123456',
            'transaction_id' => 'INV_1',
            'mb_amount' => '10.50',
            'mb_currency' => 'USD',
            'status' => '2',
        ];
        // reference formula from Skrill Quick Checkout guide
        $payload['md5sig'] = strtoupper(md5('123456' . 'INV_1' . strtoupper(md5('skrill')) . '10.50' . 'USD' . '2'));

        return $payload;
    }

    public function test_valid_signature_passes(): void
    {
        $this->assertTrue(SkrillIpn::isValid($this->payload(), 'skrill'));
    }

    public function test_lowercase_signature_passes(): void
    {
        $payload = $this->payload();
        $payload['md5sig'] = strtolower($payload['md5sig']);

        $this->assertTrue(SkrillIpn::isValid($payload, 'skrill'));
    }

    public function test_wrong_secret_fails(): void
    {
        $this->assertFalse(SkrillIpn::isValid($this->payload(), 'wrong'));
    }

    public function test_tampered_amount_fails(): void
    {
        $payload = $this->payload();
        $payload['mb_amount'] = '0.01';

        $this->assertFalse(SkrillIpn::isValid($payload, 'skrill'));
    }

    public function test_missing_or_invalid_signature_fails(): void
    {
        $payload = $this->payload();
        unset($payload['md5sig']);
        $this->assertFalse(SkrillIpn::isValid($payload, 'skrill'));

        $payload['md5sig'] = ['array'];
        $this->assertFalse(SkrillIpn::isValid($payload, 'skrill'));
    }

    public function test_empty_or_missing_secret_word_always_fails(): void
    {
        // a payload signed with md5('') must not pass when the secret word is not configured
        $payload = $this->payload();
        $payload['md5sig'] = SkrillIpn::signature($payload, '');

        $this->assertFalse(SkrillIpn::isValid($payload, ''));
        $this->assertFalse(SkrillIpn::isValid($payload, null));
    }

    public function test_array_in_signed_field_fails_without_warning(): void
    {
        $payload = $this->payload();
        $payload['status'] = ['2'];

        $this->assertFalse(SkrillIpn::isValid($payload, 'skrill'));
    }

    private function sha2Payload(): array
    {
        $payload = $this->payload();
        // SHA-256 of the same string as md5sig (Skrill Quick Checkout guide, section 8.5)
        $payload['sha2sig'] = strtoupper(hash('sha256', '123456' . 'INV_1' . strtoupper(md5('skrill')) . '10.50' . 'USD' . '2'));

        return $payload;
    }

    public function test_sha2_signature_matches_reference_formula(): void
    {
        $this->assertSame($this->sha2Payload()['sha2sig'], SkrillIpn::sha2Signature($this->payload(), 'skrill'));
    }

    public function test_valid_sha2sig_passes_in_any_case(): void
    {
        $payload = $this->sha2Payload();
        $this->assertTrue(SkrillIpn::isValid($payload, 'skrill'));
        $this->assertTrue(SkrillIpn::isValid($payload, 'skrill', true));

        $payload['sha2sig'] = strtolower($payload['sha2sig']);
        $this->assertTrue(SkrillIpn::isValid($payload, 'skrill'));
    }

    public function test_wrong_sha2sig_fails_even_with_valid_md5sig(): void
    {
        $payload = $this->sha2Payload();
        $payload['sha2sig'] = str_repeat('A', 64);
        $this->assertFalse(SkrillIpn::isValid($payload, 'skrill'));

        $payload['sha2sig'] = '';
        $this->assertFalse(SkrillIpn::isValid($payload, 'skrill'));

        $payload['sha2sig'] = ['array'];
        $this->assertFalse(SkrillIpn::isValid($payload, 'skrill'));
    }

    public function test_sha2sig_does_not_replace_md5sig(): void
    {
        $payload = $this->sha2Payload();
        unset($payload['md5sig']);

        $this->assertFalse(SkrillIpn::isValid($payload, 'skrill'));
    }

    public function test_require_sha2_rejects_post_without_sha2sig(): void
    {
        $this->assertTrue(SkrillIpn::isValid($this->payload(), 'skrill'));
        $this->assertFalse(SkrillIpn::isValid($this->payload(), 'skrill', true));
    }

    public function test_status_labels(): void
    {
        $this->assertSame('Processed', SkrillIpn::statusLabel('2'));
        $this->assertSame('Pending', SkrillIpn::statusLabel(0));
        $this->assertSame('Cancelled', SkrillIpn::statusLabel('-1'));
        $this->assertSame('Failed', SkrillIpn::statusLabel('-2'));
        $this->assertSame('Chargeback', SkrillIpn::statusLabel('-3'));
        $this->assertSame('Unknown', SkrillIpn::statusLabel('9'));
    }
}
