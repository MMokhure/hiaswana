<?php

namespace App\Support;

use App\Models\OnlinePayment;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * PayGate PayWeb3: initiate a transaction, send the payer to PayGate's
 * hosted page, then confirm the result with a server-to-server query.
 * Every message is signed with md5(values in order + encryption key).
 */
class PayGate
{
    public const INITIATE_URL = 'https://secure.paygate.co.za/payweb3/initiate.trans';
    public const PROCESS_URL  = 'https://secure.paygate.co.za/payweb3/process.trans';
    public const QUERY_URL    = 'https://secure.paygate.co.za/payweb3/query.trans';

    public const STATUS = [
        '0' => 'not_done',
        '1' => 'paid',
        '2' => 'declined',
        '3' => 'cancelled', // PayGate: "Cancelled"
        '4' => 'cancelled', // PayGate: "User Cancelled"
        '5' => 'received',
        '7' => 'settlement_voided',
    ];

    public static function enabled(): bool
    {
        return filled(config('services.paygate.id')) && filled(config('services.paygate.encryption_key'));
    }

    public static function checksum(array $values): string
    {
        return md5(implode('', array_map('strval', $values)) . config('services.paygate.encryption_key'));
    }

    /** Checks the CHECKSUM field of a PayGate message, using the other fields in the order received. */
    public static function validChecksum(array $fields): bool
    {
        $given = (string) ($fields['CHECKSUM'] ?? '');
        unset($fields['CHECKSUM']);

        return $given !== '' && hash_equals(self::checksum($fields), strtolower($given));
    }

    /**
     * Registers the transaction with PayGate.
     *
     * @return array{PAY_REQUEST_ID:string,CHECKSUM:string} the fields to POST to PROCESS_URL
     */
    public static function initiate(OnlinePayment $payment): array
    {
        $fields = [
            'PAYGATE_ID'       => (string) config('services.paygate.id'),
            'REFERENCE'        => $payment->reference,
            'AMOUNT'           => (string) (int) round($payment->amount * 100),
            'CURRENCY'         => $payment->currency,
            'RETURN_URL'       => route('pay.return'),
            'TRANSACTION_DATE' => now()->format('Y-m-d H:i:s'),
            'LOCALE'           => (string) config('services.paygate.locale', 'en'),
            'COUNTRY'          => (string) config('services.paygate.country', 'BWA'),
            'EMAIL'            => (string) $payment->payer_email,
            'NOTIFY_URL'       => route('pay.notify'),
        ];
        $fields['CHECKSUM'] = self::checksum($fields);

        $reply = self::post(self::INITIATE_URL, $fields);

        if (! isset($reply['PAY_REQUEST_ID']) || ! self::validChecksum($reply)
            || ($reply['REFERENCE'] ?? null) !== $payment->reference) {
            throw new RuntimeException('PayGate did not accept the payment request: ' . ($reply['ERROR'] ?? 'invalid response'));
        }

        return [
            'PAY_REQUEST_ID' => $reply['PAY_REQUEST_ID'],
            'CHECKSUM'       => self::checksum([config('services.paygate.id'), $reply['PAY_REQUEST_ID'], $payment->reference]),
        ];
    }

    /** Asks PayGate for the final state of a transaction. */
    public static function query(OnlinePayment $payment): array
    {
        $fields = [
            'PAYGATE_ID'     => (string) config('services.paygate.id'),
            'PAY_REQUEST_ID' => (string) $payment->pay_request_id,
            'REFERENCE'      => $payment->reference,
        ];
        $fields['CHECKSUM'] = self::checksum($fields);

        $reply = self::post(self::QUERY_URL, $fields);

        if (! self::validChecksum($reply) || ($reply['PAY_REQUEST_ID'] ?? null) !== $payment->pay_request_id) {
            throw new RuntimeException('PayGate query failed: ' . ($reply['ERROR'] ?? 'invalid response'));
        }

        return $reply;
    }

    /** @return array<string,string> the reply, keys in the order PayGate sent them */
    private static function post(string $url, array $fields): array
    {
        $response = Http::asForm()->timeout(20)->post($url, $fields);
        $response->throw();

        $out = [];
        foreach (explode('&', trim($response->body())) as $pair) {
            if ($pair === '') {
                continue;
            }
            [$k, $v] = array_pad(explode('=', $pair, 2), 2, '');
            $out[urldecode($k)] = urldecode($v);
        }

        return $out;
    }
}
