<?php

final class GeminiCouponDraft
{
    private const FIELDS = [
        'code' => ['type' => 'string'],
        'kind' => ['type' => 'string', 'enum' => ['percent', 'fixed', 'free_delivery']],
        'value' => ['type' => ['number', 'null']],
        'min_order' => ['type' => 'number'],
        'starts_at' => ['type' => 'string'],
        'ends_at' => ['type' => 'string'],
        'max_uses' => ['type' => ['integer', 'null']],
        'per_user_limit' => ['type' => ['integer', 'null']],
    ];

    public static function generate(string $description, array $types): array
    {
        $file = __DIR__ . '/../config/config.php';
        $config = is_file($file) ? require $file : [];
        $key = trim(getenv('GEMINI_API_KEY') ?: ($config['gemini_api_key'] ?? ''));
        if ($key === '') {
            throw new RuntimeException('Set GEMINI_API_KEY on the server to enable Gemini.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Enable PHP cURL to use Gemini.');
        }
        $today = date('Y-m-d');
        $instructions = "Extract one coupon. Today is $today. Use YYYY-MM-DD and inclusive dates.
            For N days, end N minus one days after the start. For example, five days starting Dec 15 ends Dec 19.
            Default to today through 6 days later, minimum order 0 TND, unlimited total uses,
            once per customer. Unlimited counts are null. Use 3-20 uppercase ASCII letters or digits
            for code, suggesting one if omitted. Percent value is 1-100, fixed is positive TND,
            free_delivery has null value. Use up to three decimal places. If the discount is missing
            or conditions cannot be represented, return an empty code.";
        $payload = [
            'systemInstruction' => ['parts' => [['text' => $instructions]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $description]]]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseJsonSchema' => [
                    'type' => 'object', 'properties' => self::FIELDS,
                    'required' => array_keys(self::FIELDS),
                ],
            ],
        ];
        $model = rawurlencode(getenv('GEMINI_MODEL') ?: 'gemini-3.1-flash-lite');
        $curl = curl_init("https://generativelanguage.googleapis.com/v1beta/models/$model:generateContent");
        curl_setopt_array($curl, [
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $key],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 30,
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        if ($body === false || $status !== 200) {
            throw new RuntimeException($status === 429 ? 'Gemini quota reached. Try later.'
                : 'Gemini request failed. Check the server connection, API key and model.');
        }
        return self::parse($body, $types);
    }

    public static function parse(string $body, array $types): array
    {
        $candidate = json_decode($body, true)['candidates'][0] ?? [];
        $text = $candidate['content']['parts'][0]['text'] ?? null;
        $draft = is_string($text) ? json_decode($text, true) : null;
        $invalid = new UnexpectedValueException('Could not create a valid draft. Specify the discount, dates and limits.');
        if (($candidate['finishReason'] ?? '') !== 'STOP' || !is_array($draft)
            || count($draft) !== count(self::FIELDS) || array_diff_key(self::FIELDS, $draft)
            || !is_string($draft['code']) || !preg_match('/^[A-Z0-9]{3,20}$/D', $draft['code'])
            || !in_array($draft['kind'], self::FIELDS['kind']['enum'], true)) {
            throw $invalid;
        }
        foreach (['starts_at', 'ends_at'] as $field) {
            $date = $draft[$field];
            if (!is_string($date) || !preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D', $date)
                || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8), (int) substr($date, 0, 4))) {
                throw $invalid;
            }
        }
        if ($draft['ends_at'] < $draft['starts_at']) {
            throw $invalid;
        }
        foreach (['max_uses', 'per_user_limit'] as $field) {
            $limit = $draft[$field];
            if ($limit !== null && (!is_int($limit) || $limit < 1 || $limit > 4294967295)) {
                throw $invalid;
            }
        }
        $amount = static fn($n) => (is_float($n) || is_int($n)) && $n >= 0 && $n < 10000000 && round($n, 3) == $n;
        $value = $draft['value'];
        if (!$amount($draft['min_order'])
            || ($draft['kind'] === 'free_delivery' ? $value !== null : (!$amount($value) || $value <= 0))
            || ($draft['kind'] === 'percent' && ($value < 1 || $value > 100))) {
            throw $invalid;
        }
        foreach ($types as $type) {
            if ($type['is_active'] && $type['key_name'] === $draft['kind']) {
                $draft['type_id'] = (int) $type['id'];
                return $draft;
            }
        }
        throw new UnexpectedValueException('Enable the requested coupon type before generating this draft.');
    }
}
