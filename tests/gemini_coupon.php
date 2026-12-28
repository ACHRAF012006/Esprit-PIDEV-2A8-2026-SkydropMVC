<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../models/GeminiCouponDraft.php';

function sampleResponse(array $draft): string
{
    return json_encode(['candidates' => [[
        'finishReason' => 'STOP',
        'content' => ['parts' => [['text' => json_encode($draft)]]],
    ]]]);
}

$draft = [
    'code' => 'SAVE15', 'kind' => 'percent', 'value' => 15, 'min_order' => 50,
    'starts_at' => '2027-01-01', 'ends_at' => '2027-01-07',
    'max_uses' => null, 'per_user_limit' => 1,
];
$types = [];
foreach (['percent' => 15, 'fixed' => 2.525, 'free_delivery' => null] as $kind => $value) {
    $id = count($types) + 10;
    $types[] = ['key_name' => $kind, 'is_active' => 1, 'id' => $id];
    $input = compact('kind', 'value') + $draft;
    if (GeminiCouponDraft::parse(sampleResponse($input), $types) !== $input + ['type_id' => $id]) {
        throw new Exception("Wrong mapping for $kind");
    }
}
$invalid = ['bad JSON', sampleResponse([])];
foreach ([
    ['value' => 101], ['value' => 0], ['kind' => 'free_delivery'], ['code' => '<script>'],
    ['ends_at' => '2027-02-29'], ['ends_at' => '2026-12-31'], ['max_uses' => -1],
    ['per_user_limit' => 1.5], ['type_id' => 1], ['min_order' => -1],
] as $change) {
    $invalid[] = sampleResponse($change + $draft);
}
foreach (array_merge($invalid, [sampleResponse($draft)]) as $index => $response) {
    if ($index === count($invalid)) {
        $types[0]['is_active'] = 0;
    }
    try {
        GeminiCouponDraft::parse($response, $types);
        throw new Exception("Accepted invalid response $index");
    } catch (UnexpectedValueException $expected) {
    }
}
echo "Coupon draft tests passed.\n";
