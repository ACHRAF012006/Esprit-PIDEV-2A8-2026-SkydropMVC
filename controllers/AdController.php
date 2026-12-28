<?php

/**
 * S5 Karim - Ads in the front office, and the parts shared by the advertiser pages (OwnerAdController) and the
 * administrator pages (AdminAdController).
 *
 * Front office: the slot "home-top" (config/routes.php) shows views/front/ads-home.php inside the home page; that view
 * asks homeBanner() for the ads to show. A visitor says where they live (saveArea(): one of the 24 governorates, saved
 * with the account in user_areas, or in the session for a guest): only the ads of that governorate and of "All Tunisia"
 * are shown. Each display counts a view, and the link of an ad goes through click() which counts a click.
 *
 * Business rule: an ad is shown publicly only when it is ACTIVE, that is approved by an administrator, paid, and today
 * between its first and last day, on a placement that is available. refreshStatuses() keeps the stored status true.
 */
final class AdController extends Controller
{
    /** Id of the demo placement "Home banner" (database/skydrop.sql). */
    public const HOME_BANNER = 1;
    /** Id of the demo placement "Home discovery": the mosaic of ads under the shop blocks of the home page. */
    public const HOME_DISCOVERY = 5;
    /** At most this many ads in the mosaic, so that the ads never take more room than the shop itself. */
    public const DISCOVERY_SIZE = 6;
    /** At most this many ads of the visitor's governorate at the top of the mosaic. */
    public const DISCOVERY_NEAR = 2;

    /** Folder of the uploaded ad images (not in git: uploads/ads/.gitignore). */
    public const IMAGE_DIR = 'uploads/ads';

    /** Click-fraud check: from the same IP, at most CLICK_LIMIT clicks on one ad within CLICK_WINDOW minutes are believed. */
    public const CLICK_LIMIT = 3;
    public const CLICK_WINDOW = 10;
    /** The verdicts of a click (ad_clicks.verdict), with their labels. */
    public const CLICK_VERDICTS = [
        'counted'    => 'Counted',
        'repeat'     => 'Repeat in the same visit',
        'own'        => "Advertiser's own click",
        'suspicious' => 'Suspicious (too many from one IP)',
    ];

    /**
     * An ad with the name of its placement (JOIN ad_placements) and of its advertiser (JOIN users), plus the
     * click-through rate computed by MySQL: clicks / views x 100 (NULLIF: no division by zero when views = 0).
     */
    public const SELECT = "SELECT a.*, p.name AS placement_name, u.full_name AS advertiser_name,
            COALESCE(ROUND(a.clicks * 100 / NULLIF(a.views, 0), 1), 0) AS ctr
        FROM ads a
        JOIN ad_placements p ON p.id = a.placement_id
        JOIN users u ON u.id = a.advertiser_id";

    private \PDO $db;

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    // =================================================================================================
    // STATUSES (called before every page that lists or shows ads)
    // =================================================================================================

    /**
     * Keeps the stored status in line with the calendar and the payment:
     *   approved, active or suspended + last day over      -> expired
     *   approved + paid + today between the two dates      -> active
     */
    public function refreshStatuses(): void
    {
        $this->db->exec("UPDATE ads SET status = 'expired'
            WHERE status IN ('approved', 'active', 'suspended') AND ends_at < CURDATE()");
        $this->db->exec("UPDATE ads SET status = 'active'
            WHERE status = 'approved' AND payment_status = 'paid' AND CURDATE() BETWEEN starts_at AND ends_at");
    }

    // =================================================================================================
    // FRONT OFFICE
    // =================================================================================================

    /**
     * For views/front/ads-home.php: the active ads of the home banner for the governorate where the visitor lives
     * (saved by saveArea(): in user_areas for a signed-in user, in the session for a guest).
     * Without a governorate, only the ads for "All Tunisia" are shown.
     */
    public function homeBanner(): array
    {
        $area = $this->currentArea();
        return [
            'ads' => $this->running(self::HOME_BANNER, $area),
            'area' => $area,
            'governorates' => self::governorates(),
            'signedIn' => Auth::isAuthenticated(),
        ];
    }

    /**
     * POST index.php?page=ad-area: "Where do you live?". The governorate must be one of the 24 of the list.
     * Signed-in user: saved in user_areas (INSERT ... ON DUPLICATE KEY UPDATE: one row per user). Guest: in the session.
     */
    public function saveArea(): void
    {
        Csrf::check();
        $back = ($_POST['back'] ?? '') === 'profile' && Auth::isAuthenticated() ? 'profile' : 'home';
        $v = (new Validator($_POST))->required('area')->in('area', self::governorates());
        if ($v->fails()) {
            flash('error', 'Choose your governorate from the list.');
            $this->redirect(route($back));
        }
        if (Auth::isAuthenticated()) {
            $stmt = $this->db->prepare('INSERT INTO user_areas (user_id, area) VALUES (:user, :area)
                ON DUPLICATE KEY UPDATE area = VALUES(area)');
            $stmt->execute(['user' => Auth::id(), 'area' => $v->get('area')]);
        } else {
            $_SESSION['ad_area'] = $v->get('area');
        }
        flash('success', 'Saved: you see the offers of ' . $v->get('area') . ' and of all Tunisia.');
        $this->redirect(route($back));
    }

    /** For the block of the profile page (slot "profile"): the governorate saved by this user, or ''. */
    public function areaOf(int $userId): string
    {
        $stmt = $this->db->prepare('SELECT area FROM user_areas WHERE user_id = :user');
        $stmt->execute(['user' => $userId]);
        return (string) ($stmt->fetchColumn() ?: '');
    }

    /** The 24 governorates (the list of areas without "All Tunisia"). */
    public static function governorates(): array
    {
        return array_values(array_diff(AdModel::AREAS, ['All Tunisia']));
    }

    /**
     * @return AdModel[] the active ads of a placement for one governorate: the ads of that governorate and the ads for
     * "All Tunisia" ('' = only "All Tunisia"), at most max_ads of the placement. Showing them counts one view for each ad.
     */
    public function running(int $placementId, string $area = ''): array
    {
        $this->refreshStatuses();
        $sql = self::SELECT . " WHERE a.placement_id = :placement AND a.status = 'active' AND a.payment_status = 'paid'
            AND p.is_active = 1 AND CURDATE() BETWEEN a.starts_at AND a.ends_at AND a.area IN (:area, 'All Tunisia')";
        $args = ['placement' => $placementId, 'area' => $area !== '' ? $area : 'All Tunisia'];
        $stmt = $this->db->prepare($sql . ' ORDER BY a.starts_at, a.id');
        $stmt->execute($args);
        $placement = (new AdminPlacementController())->findById($placementId);
        $ads = array_slice(array_map([AdModel::class, 'fromArray'], $stmt->fetchAll()), 0, $placement ? $placement->getMaxAds() : 0);
        foreach ($ads as $ad) {
            $this->count('views', $ad);
        }
        return $ads;
    }

    /**
     * For views/front/ads-discover.php (slot "home", under the shop blocks): the mosaic of the placement "Home discovery".
     * First at most DISCOVERY_NEAR ads of the visitor's governorate ('near'), then other active ads of the whole country
     * in a new random order on every visit ('others'), DISCOVERY_SIZE ads in all. Showing them counts one view for each.
     * The SQL only filters (active, paid, available placement, today in the dates); ORDER BY RAND() gives the random order.
     */
    public function discovery(): array
    {
        $this->refreshStatuses();
        $area = $this->currentArea();
        $stmt = $this->db->prepare(self::SELECT . " WHERE a.placement_id = :placement AND a.status = 'active'
            AND a.payment_status = 'paid' AND p.is_active = 1 AND CURDATE() BETWEEN a.starts_at AND a.ends_at
            ORDER BY RAND() LIMIT 30");
        $stmt->execute(['placement' => self::HOME_DISCOVERY]);
        $near = [];
        $others = [];
        foreach (array_map([AdModel::class, 'fromArray'], $stmt->fetchAll()) as $ad) {
            if ($area !== '' && $ad->getArea() === $area && count($near) < self::DISCOVERY_NEAR) {
                $near[] = $ad;
            } else {
                $others[] = $ad;
            }
        }
        $others = array_slice($others, 0, self::DISCOVERY_SIZE - count($near));
        foreach (array_merge($near, $others) as $ad) {
            $this->count('views', $ad);
        }
        return ['near' => $near, 'others' => $others, 'area' => $area];
    }

    /**
     * GET index.php?page=ad-click&id=5: judges the click (click-fraud check), counts it only when it is real, then opens
     * the link of the ad (only an active ad with a link). The visitor always reaches the offer: only the counting changes.
     */
    public function click(string $id): void
    {
        $ad = $this->findById((int) $id);
        if ($ad === null || $ad->getStatus() !== 'active' || $ad->getLink() === null) {
            abort(404);
        }
        $this->recordClick($ad);
        // The link was checked when the ad was saved (http:// or https:// only), so this is not an open redirect:
        // only the address stored with the ad can be opened.
        header('Location: ' . $ad->getLink());
        exit;
    }

    /**
     * The click-fraud check. Every click is written in ad_clicks with its verdict; only a 'counted' click adds 1 to
     * ads.clicks (what the advertiser pays for and sees):
     *   own        - the advertiser clicking their own ad;
<<<<<<< HEAD
     *   repeat     - the same visitor again in the same session (refresh, double click);
     *   suspicious - the same IP already clicked this ad CLICK_LIMIT times in the last CLICK_WINDOW minutes, for example
     *                a script that deletes its cookies to look like a new visitor each time;
=======
     *   suspicious - this IP already made CLICK_LIMIT non-owner clicks on this ad in the window, even in one session;
     *   repeat     - the same session clicked again below the IP limit;
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
     *   counted    - every other click.
     */
    private function recordClick(AdModel $ad): string
    {
        $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        if (Auth::id() === $ad->getAdvertiserId()) {
            $verdict = 'own';
<<<<<<< HEAD
        } elseif (!empty($_SESSION['ad_counted']['clicks'][$ad->getId()])) {
            $verdict = 'repeat';
        } else {
            // Every click of this IP on this ad in the window, whatever its verdict: a script that keeps clicking stays blocked.
=======
        } else {
            // Check the IP limit before session duplicates so repeated clicks can trigger an alert.
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM ad_clicks WHERE ad_id = :ad AND ip_address = :ip
                AND verdict <> 'own' AND clicked_at > NOW() - INTERVAL :minutes MINUTE");
            $stmt->bindValue('ad', $ad->getId(), \PDO::PARAM_INT);
            $stmt->bindValue('ip', $ip);
            $stmt->bindValue('minutes', self::CLICK_WINDOW, \PDO::PARAM_INT);
            $stmt->execute();
<<<<<<< HEAD
            $verdict = (int) $stmt->fetchColumn() >= self::CLICK_LIMIT ? 'suspicious' : 'counted';
=======
            if ((int) $stmt->fetchColumn() >= self::CLICK_LIMIT) {
                $verdict = 'suspicious';
            } elseif (!empty($_SESSION['ad_counted']['clicks'][$ad->getId()])) {
                $verdict = 'repeat';
            } else {
                $verdict = 'counted';
            }
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
        }
        $stmt = $this->db->prepare('INSERT INTO ad_clicks (ad_id, user_id, ip_address, verdict) VALUES (:ad, :user, :ip, :verdict)');
        $stmt->execute(['ad' => $ad->getId(), 'user' => Auth::id(), 'ip' => $ip, 'verdict' => $verdict]);
        if ($verdict === 'counted') {
            $_SESSION['ad_counted']['clicks'][$ad->getId()] = true;
            $stmt = $this->db->prepare('UPDATE ads SET clicks = clicks + 1 WHERE id = :id');
            $stmt->execute(['id' => $ad->getId()]);
        }
        return $verdict;
    }

    /**
     * For the ad pages of the administrator and the advertiser: how many clicks of each verdict the ad received, and its
     * last suspicious clicks (time and IP, the end of the IP hidden).
     */
    public function clickReport(int $adId): array
    {
        $counts = array_fill_keys(array_keys(self::CLICK_VERDICTS), 0);
        $stmt = $this->db->prepare('SELECT verdict, COUNT(*) AS n FROM ad_clicks WHERE ad_id = :ad GROUP BY verdict');
        $stmt->execute(['ad' => $adId]);
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['verdict']] = (int) $row['n'];
        }
        $stmt = $this->db->prepare("SELECT ip_address, COUNT(*) AS n, MIN(clicked_at) AS first_at, MAX(clicked_at) AS last_at
            FROM ad_clicks WHERE ad_id = :ad AND verdict = 'suspicious' GROUP BY ip_address ORDER BY last_at DESC LIMIT 10");
        $stmt->execute(['ad' => $adId]);
        $sources = array_map(fn (array $r): array => ['ip' => self::maskIp((string) $r['ip_address'])] + $r, $stmt->fetchAll());
        return ['counts' => $counts, 'sources' => $sources];
    }

    /** ad id => number of suspicious clicks, for the alerts of the administrator's list (only ads that have some). */
    public function suspiciousByAd(): array
    {
        $out = [];
        foreach ($this->db->query("SELECT ad_id, COUNT(*) AS n FROM ad_clicks WHERE verdict = 'suspicious' GROUP BY ad_id") as $row) {
            $out[(int) $row['ad_id']] = (int) $row['n'];
        }
        return $out;
    }

    /** "41.226.17.88" -> "41.226.17.x"; an IPv6 address keeps its first 4 groups: the administrator sees the source, not the person. */
    public static function maskIp(string $ip): string
    {
        if (str_contains($ip, ':')) {
            return implode(':', array_slice(explode(':', $ip), 0, 4)) . ':...';
        }
        $parts = explode('.', $ip);
        return count($parts) === 4 ? $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.x' : $ip;
    }

    // =================================================================================================
    // SHARED BY THE ADVERTISER AND ADMINISTRATOR PAGES
    // =================================================================================================

    /** One ad (any advertiser): for the administrator pages and the click counter. */
    public function findById(int $id): ?AdModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE a.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? AdModel::fromArray($row) : null;
    }

    /** Deletes the image file of an ad (after the ad is deleted or its image replaced). Only a plain file name is accepted. */
    public function deleteImage(?string $image): void
    {
        if ($image !== null && preg_match('/^[0-9a-f]{32}\.(jpg|png|webp)$/', $image)) {
            $file = ROOT_PATH . '/' . self::IMAGE_DIR . '/' . $image;
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    // =================================================================================================

    /** The governorate of the visitor: saved with the account when signed in, otherwise in the session ('' = unknown). */
    private function currentArea(): string
    {
        return Auth::isAuthenticated() ? $this->areaOf((int) Auth::id()) : (string) ($_SESSION['ad_area'] ?? '');
    }

    /**
     * Counts a view, at most once per visitor session for each ad (refreshing the page does not add more), and never the
     * advertiser looking at their own ad. (Clicks go through recordClick(), which also checks for click fraud.)
     */
    private function count(string $what, AdModel $ad): void
    {
        if (Auth::id() === $ad->getAdvertiserId() || !empty($_SESSION['ad_counted'][$what][$ad->getId()])) {
            return;
        }
        $_SESSION['ad_counted'][$what][$ad->getId()] = true;
        $stmt = $this->db->prepare('UPDATE ads SET views = views + 1 WHERE id = :id');
        $stmt->execute(['id' => $ad->getId()]);
    }
}
