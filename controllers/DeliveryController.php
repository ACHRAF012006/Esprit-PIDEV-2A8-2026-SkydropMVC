<?php

/**
 * S6 Hedi - Customer: which delivery types can serve one of my addresses from the demo shop, with the distance and the fee.
 * The positions, distances and fees are a simulation. Every query is a prepared statement.
 * quote() is the public method for the other parts (orders): keep its signature.
 */
final class DeliveryController extends Controller
{
    private \PDO $db;

    /** The demo shop the parcels leave from (simulation: no shop table yet). */
    public const SHOP_NAME = 'SKYDROP demo shop, Tunis Centre';
    public const SHOP_LAT = 36.806500;
    public const SHOP_LNG = 10.181500;

    /** The parcel weight in grams: allowed range and the value shown first. */
    public const DRONE_WIND_LIMIT = 30;
    public const WEIGHT_MIN = 1;
    public const WEIGHT_MAX = 100000;
    public const WEIGHT_DEFAULT = 1000;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // =================================================================================================
    // PAGE
    // =================================================================================================

    /** The customer picks one of HIS addresses and a parcel weight, and sees the delivery types that can serve it. */
    public function options(): void
    {
        Auth::requireAuth();
        $addresses = (new AddressController())->allOf((int) Auth::id());

        // The address: one of mine (?address=), otherwise my default address (first of the list).
        $chosenId = (int) ($_GET['address'] ?? 0);
        $address = null;
        foreach ($addresses as $a) {
            if ($a->getId() === $chosenId) {
                $address = $a;
            }
        }
        $address ??= $addresses[0] ?? null;

        // The weight: the same check as the JavaScript of the form, with the same messages.
        $input = ['weight' => (string) ($_GET['weight'] ?? self::WEIGHT_DEFAULT)];
        $errors = (new Validator($input))->required('weight')->int('weight')->errors();
        $weight = (int) $input['weight'];
        if (!isset($errors['weight']) && ($weight < self::WEIGHT_MIN || $weight > self::WEIGHT_MAX)) {
            $errors['weight'] = 'Number out of range (' . self::WEIGHT_MIN . ' to ' . self::WEIGHT_MAX . ').';
        }

        $weather = null;
        $distance = null;
        $rows = [];
        if ($address !== null && !$errors) {
            $distance = round($this->distanceKm(self::SHOP_LAT, self::SHOP_LNG, $address->getLat(), $address->getLng()), 2);
            $weather = $this->weather($address->getLat(), $address->getLng());
            $rows = $this->compare($distance, $weight, $weather);
        }

        $this->render('front/delivery-options', [
            'title' => 'Delivery options | SKYDROP',
            'activeMenu' => 'my-addresses',
            'addresses' => $addresses,
            'address' => $address,
            'weight' => $input['weight'],
            'errors' => $errors,
            'distance' => $distance,
            'weather' => $weather,
            'rows' => $rows,
            'shopName' => self::SHOP_NAME,
        ]);
    }

    // =================================================================================================
    // PUBLIC METHOD FOR THE OTHER PARTS
    // =================================================================================================

    /**
     * The active delivery types that can carry this weight this far, cheapest first.
     * fee = base_fee + fee_per_km x distance (TND, 3 decimals).
     * @return array [['type_id' => .., 'name' => .., 'fee' => ..], ...]
     */
    public function quote(float $distanceKm, int $weightGrams): array
    {
        $stmt = $this->db->prepare('SELECT id, name, base_fee, fee_per_km FROM delivery_types
            WHERE is_active = 1 AND max_distance_km >= :distance AND max_weight_grams >= :weight');
        $stmt->execute(['distance' => $distanceKm, 'weight' => $weightGrams]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = [
                'type_id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'fee' => round((float) $row['base_fee'] + (float) $row['fee_per_km'] * $distanceKm, 3),
            ];
        }
        usort($out, static fn (array $a, array $b): int => $a['fee'] <=> $b['fee']);
        return $out;
    }

    // =================================================================================================
    // HELPERS
    // =================================================================================================

    // Météo approximative du quartier, conservée 10 minutes par session.
    private function weather(float $lat, float $lng): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $location = 'latitude=' . round($lat, 2) . '&longitude=' . round($lng, 2);
        $cache = $_SESSION['delivery_weather'][$location] ?? null;
        if (isset($cache['data']['temperature_2m']) && $cache['expires'] > time()) {
            return $cache['data'];
        }

        $url = 'https://api.open-meteo.com/v1/forecast?' . $location . '&current=temperature_2m,precipitation,wind_speed_10m';
        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 3);
        if (defined('CURLSSLOPT_NATIVE_CA')) {
            curl_setopt($curl, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }

        $data = json_decode((string) curl_exec($curl), true)['current'] ?? null;
        if (!is_numeric($data['precipitation'] ?? null) || !is_numeric($data['wind_speed_10m'] ?? null)) {
            return null;
        }

        $_SESSION['delivery_weather'][$location] = ['data' => $data, 'expires' => time() + 600];
        return $data;
    }

    /**
     * Every active type for the page: the ones quote() accepts with their fee, the others with the reason.
     * @return array [['name' => .., 'kind' => .., 'ok' => bool, 'text' => fee or reason], ...], the types that can serve first
     */
    private function compare(float $distance, int $weight, ?array $weather = null): array
    {
        $rows = [];
        foreach ($this->quote($distance, $weight) as $q) { // already sorted: the cheapest first
            $rows[$q['type_id']] = ['ok' => true, 'text' => $this->price($q['fee'])];
        }
        // Règle du simulateur uniquement. Les tarifs ne changent pas.
        $blockDrone = $weather && ($weather['precipitation'] > 0 || $weather['wind_speed_10m'] >= self::DRONE_WIND_LIMIT);
        $refused = [];
        foreach ((new AdminDeliveryTypeController())->all(true) as $type) {
            $id = $type->getId();
            if (isset($rows[$id]) && $type->getKind() === 'drone' && $blockDrone) {
                unset($rows[$id]);
                $reason = $weather['precipitation'] > 0 ? 'Drone unavailable: precipitation.' : 'Drone unavailable: strong wind.';
                $refused[] = ['name' => $type->getName(), 'kind' => $type->getKindLabel(), 'ok' => false, 'text' => $reason];
            } elseif (isset($rows[$id])) {
                $rows[$type->getId()] += ['name' => $type->getName(), 'kind' => $type->getKindLabel()];
            } elseif ($distance > $type->getMaxDistanceKm()) {
                $refused[] = ['name' => $type->getName(), 'kind' => $type->getKindLabel(), 'ok' => false,
                    'text' => 'Too far: at most ' . (float) $type->getMaxDistanceKm() . ' km.'];
            } else {
                $refused[] = ['name' => $type->getName(), 'kind' => $type->getKindLabel(), 'ok' => false,
                    'text' => 'Too heavy: at most ' . number_format($type->getMaxWeightGrams(), 0, '.', ' ') . ' g.'];
            }
        }
        return array_merge(array_values($rows), $refused);
    }

    /** Distance in km between two positions (haversine). Uses the shared km() helper when it exists. */
    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        if (function_exists('km')) {
            return km($lat1, $lng1, $lat2, $lng2);
        }
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 6371.0 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /** A price in TND with 3 decimals. Uses the shared money() helper when it exists. */
    private function price(float $amount): string
    {
        return function_exists('money') ? money($amount) : number_format($amount, 3, '.', ' ') . ' TND';
    }
}
