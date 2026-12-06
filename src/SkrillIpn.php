<?php

namespace Obydul\LaraSkrill;

class SkrillIpn
{
    /** Skrill payment status codes */
    public const STATUS_PROCESSED = '2';
    public const STATUS_PENDING = '0';
    public const STATUS_CANCELLED = '-1';
    public const STATUS_FAILED = '-2';
    public const STATUS_CHARGEBACK = '-3';

    /** Fields signed by md5sig and sha2sig, in Skrill's order (the secret word goes after transaction_id) */
    private const SIGNED_FIELDS = ['merchant_id', 'transaction_id', 'mb_amount', 'mb_currency', 'status'];

    /**
     * Build the md5sig Skrill sends to status_url.
     * MD5 of: merchant_id + transaction_id + UPPER(MD5(secret word)) + mb_amount + mb_currency + status
     *
     * @param array $payload
     * @param string $secretWord Secret word set in Skrill account (Settings > Developer Settings)
     * @return string
     */
    public static function signature(array $payload, $secretWord)
    {
        return strtoupper(md5(self::signedString($payload, $secretWord)));
    }

    /**
     * Build the sha2sig Skrill sends to status_url (only when Skrill Merchant Services enabled it).
     * SHA-256 of the same string as md5sig.
     *
     * @param array $payload
     * @param string $secretWord
     * @return string
     */
    public static function sha2Signature(array $payload, $secretWord)
    {
        return strtoupper(hash('sha256', self::signedString($payload, $secretWord)));
    }

    /**
     * Check the IPN really comes from Skrill. Always call this before trusting status_url data.
     *
     * md5sig must always be valid. If Skrill also sends sha2sig, it must be valid too.
     * Pass $requireSha2 = true once Skrill sends sha2sig for your account, so a post without it is rejected.
     *
     * @param array $payload e.g. $request->all()
     * @param string $secretWord
     * @param bool $requireSha2
     * @return bool
     */
    public static function isValid(array $payload, $secretWord, $requireSha2 = false)
    {
        // Without a secret word anyone could build a valid signature, so never accept the IPN
        if (!is_string($secretWord) || $secretWord === '') {
            return false;
        }

        // A signed field sent as an array (e.g. status[]=2) is never a real Skrill post
        foreach (self::SIGNED_FIELDS as $key) {
            if (isset($payload[$key]) && !is_scalar($payload[$key])) {
                return false;
            }
        }

        if (!self::matches($payload, 'md5sig', self::signature($payload, $secretWord))) {
            return false;
        }

        if (!array_key_exists('sha2sig', $payload)) {
            return !$requireSha2;
        }

        return self::matches($payload, 'sha2sig', self::sha2Signature($payload, $secretWord));
    }

    /**
     * Human readable status
     *
     * @param string|int|null $status
     * @return string
     */
    public static function statusLabel($status)
    {
        switch ((string) $status) {
            case self::STATUS_PROCESSED:
                return 'Processed';
            case self::STATUS_PENDING:
                return 'Pending';
            case self::STATUS_CANCELLED:
                return 'Cancelled';
            case self::STATUS_FAILED:
                return 'Failed';
            case self::STATUS_CHARGEBACK:
                return 'Chargeback';
            default:
                return 'Unknown';
        }
    }

    /**
     * @param array $payload
     * @param string $secretWord
     * @return string
     */
    private static function signedString(array $payload, $secretWord)
    {
        return self::field($payload, 'merchant_id')
            . self::field($payload, 'transaction_id')
            . strtoupper(md5((string) $secretWord))
            . self::field($payload, 'mb_amount')
            . self::field($payload, 'mb_currency')
            . self::field($payload, 'status');
    }

    /**
     * Compare a posted signature with the expected one (case-insensitive, timing-safe)
     *
     * @param array $payload
     * @param string $key md5sig or sha2sig
     * @param string $expected upper-case signature
     * @return bool
     */
    private static function matches(array $payload, $key, $expected)
    {
        if (empty($payload[$key]) || !is_string($payload[$key])) {
            return false;
        }

        return hash_equals($expected, strtoupper($payload[$key]));
    }

    /**
     * @param array $payload
     * @param string $key
     * @return string
     */
    private static function field(array $payload, $key)
    {
        return isset($payload[$key]) && is_scalar($payload[$key]) ? (string) $payload[$key] : '';
    }
}
