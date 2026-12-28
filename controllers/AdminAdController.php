<?php

/**
 * S5 Karim - Administrator: every ad (JOIN placements and users), filter by status and by payment, one ad in detail,
 * approve, reject, suspend, activate again, delete, and the overall advertising statistics.
 *
 * Business rules checked here:
 *   - only a pending ad can be approved or rejected; rejecting and suspending need a note shown to the advertiser;
 *   - an ad whose last day is over cannot be approved or activated again;
 *   - a placement never shows more than max_ads ads on the same day (checked when approving and when activating);
 *   - only an approved or active ad can be suspended, only a suspended ad can be activated again;
 *   - a paid ad that is not over cannot be deleted: suspend it instead;
 *   - click fraud: the ads with suspicious clicks (AdController::recordClick()) are flagged in the list, the overview and
 *     the statistics, and each ad page shows its click check (verdicts and sources).
 * Auth::requireRole('admin') is the first line of every action, Csrf::check() the second of every POST.
 */
final class AdminAdController extends Controller
{
    protected string $layout = 'admin';
    private \PDO $db;

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    // =================================================================================================
    // READ
    // =================================================================================================

    public function index(): void
    {
        Auth::requireRole('admin');
        (new AdController())->refreshStatuses();
        // Only a key of the fixed lists reaches the SQL, and always as a parameter.
        $status = (string) ($_GET['status'] ?? '');
        $status = isset(AdModel::STATUSES[$status]) ? $status : '';
        $payment = (string) ($_GET['payment'] ?? '');
        $payment = in_array($payment, ['paid', 'unpaid'], true) ? $payment : '';
        $fraud = ($_GET['fraud'] ?? '') === '1'; // only the ads with suspicious clicks

        $where = [];
        $args = [];
        if ($fraud) {
            $where[] = "a.id IN (SELECT ad_id FROM ad_clicks WHERE verdict = 'suspicious')";
        }
        if ($status !== '') {
            $where[] = 'a.status = :status';
            $args['status'] = $status;
        }
        if ($payment !== '') {
            $where[] = 'a.payment_status = :payment';
            $args['payment'] = $payment;
        }
        $sql = AdController::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . " ORDER BY FIELD(a.status, 'pending', 'active', 'approved', 'suspended', 'rejected', 'expired'), a.starts_at, a.id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        $this->render('admin/ads', [
            'title' => 'Ads | SKYDROP Admin',
            'ads' => array_map([AdModel::class, 'fromArray'], $stmt->fetchAll()),
            'status' => $status,
            'payment' => $payment,
            'fraud' => $fraud,
            'suspicious' => (new AdController())->suspiciousByAd(),
            'statuses' => AdModel::STATUSES,
            'counts' => $this->countByStatus(),
            'pageStyles' => ['css/ads.css'],
        ]);
    }

    public function show(string $id): void
    {
        Auth::requireRole('admin');
        (new AdController())->refreshStatuses();
        $ad = (new AdController())->findById((int) $id) ?? abort(404);
        $this->render('admin/ad', [
            'title' => $ad->getTitle() . ' | SKYDROP Admin',
            'ad' => $ad,
            'placement' => (new AdminPlacementController())->findById($ad->getPlacementId()),
            'clicks' => (new AdController())->clickReport($ad->getId()),
            'verdicts' => AdController::CLICK_VERDICTS,
            'pageStyles' => ['css/ads.css'],
        ] + $this->formState());
    }

    /** Overall statistics: totals, ads by status, by placement (JOIN) and by area, and the ads with the best click-through rate. */
    public function stats(): void
    {
        Auth::requireRole('admin');
        (new AdController())->refreshStatuses();
        $totals = $this->db->query("SELECT COUNT(*) AS ads, COALESCE(SUM(views), 0) AS views, COALESCE(SUM(clicks), 0) AS clicks,
                COALESCE(SUM(payment_status = 'paid'), 0) AS paid,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_price ELSE 0 END), 0) AS revenue
            FROM ads")->fetch();
        $byPlacement = $this->db->query("SELECT p.id, p.name, p.price_per_day, p.is_active, COUNT(a.id) AS ads,
                COALESCE(SUM(a.status = 'active'), 0) AS active, COALESCE(SUM(a.views), 0) AS views, COALESCE(SUM(a.clicks), 0) AS clicks,
                COALESCE(SUM(CASE WHEN a.payment_status = 'paid' THEN a.total_price ELSE 0 END), 0) AS revenue
            FROM ad_placements p LEFT JOIN ads a ON a.placement_id = p.id
            GROUP BY p.id, p.name, p.price_per_day, p.is_active ORDER BY revenue DESC, p.name")->fetchAll();
        $byArea = $this->db->query("SELECT area, COUNT(*) AS ads, COALESCE(SUM(views), 0) AS views, COALESCE(SUM(clicks), 0) AS clicks,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_price ELSE 0 END), 0) AS revenue
            FROM ads GROUP BY area ORDER BY ads DESC, area")->fetchAll();
        $top = $this->db->query(AdController::SELECT . ' WHERE a.views > 0 ORDER BY ctr DESC, a.clicks DESC LIMIT 5')->fetchAll();
        $fraud = $this->db->query("SELECT COUNT(*) AS clicks, COUNT(DISTINCT ad_id) AS ads FROM ad_clicks WHERE verdict = 'suspicious'")->fetch();

        $views = (int) $totals['views'];
        $this->render('admin/ad-stats', [
            'title' => 'Ad statistics | SKYDROP Admin',
            'totals' => [
                'ads' => (int) $totals['ads'],
                'paid' => (int) $totals['paid'],
                'revenue' => (float) $totals['revenue'],
                'views' => $views,
                'clicks' => (int) $totals['clicks'],
                'ctr' => $views > 0 ? round((int) $totals['clicks'] * 100 / $views, 1) : 0.0,
            ],
            'counts' => $this->countByStatus(),
            'statuses' => AdModel::STATUSES,
            'byPlacement' => $byPlacement,
            'byArea' => $byArea,
            'top' => array_map([AdModel::class, 'fromArray'], $top),
            'fraud' => ['clicks' => (int) $fraud['clicks'], 'ads' => (int) $fraud['ads']],
        ]);
    }

    // =================================================================================================
    // DECISIONS
    // =================================================================================================

    public function approve(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $ad = $this->adFor((int) $id, ['pending'], 'Only a pending ad can be approved or rejected.');
        $this->checkDatesAndRoom($ad);
        $stmt = $this->db->prepare("UPDATE ads SET status = 'approved', review_note = NULL WHERE id = :id AND status = 'pending'");
        $stmt->execute(['id' => $ad->getId()]);
        flash('success', 'The ad "' . $ad->getTitle() . '" is approved. It is shown from ' . $ad->getStartsAt()
            . ' once the advertiser pays ' . number_format($ad->getTotalPrice(), 3) . ' TND.');
        $this->redirect(route('admin-ad', ['id' => $ad->getId()]));
    }

    /** Rule: rejecting needs a review note; the advertiser reads it, corrects the ad and sends it again. */
    public function reject(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $ad = $this->adFor((int) $id, ['pending'], 'Only a pending ad can be approved or rejected.');
        $note = $this->noteOrBack($ad);
        $stmt = $this->db->prepare("UPDATE ads SET status = 'rejected', review_note = :note WHERE id = :id AND status = 'pending'");
        $stmt->execute(['note' => $note, 'id' => $ad->getId()]);
        flash('success', 'The ad "' . $ad->getTitle() . '" is rejected. The advertiser sees your note.');
        $this->redirect(route('admin-ad', ['id' => $ad->getId()]));
    }

    /** Rule: an approved or active ad can be stopped, with a reason shown to the advertiser. */
    public function suspend(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $ad = $this->adFor((int) $id, ['approved', 'active'], 'Only an approved or active ad can be suspended.');
        $note = $this->noteOrBack($ad);
        $stmt = $this->db->prepare("UPDATE ads SET status = 'suspended', review_note = :note WHERE id = :id AND status IN ('approved', 'active')");
        $stmt->execute(['note' => $note, 'id' => $ad->getId()]);
        flash('success', 'The ad "' . $ad->getTitle() . '" is suspended: it is no longer shown. The advertiser sees your note.');
        $this->redirect(route('admin-ad', ['id' => $ad->getId()]));
    }

    /** Rule: a suspended ad goes back to approved (and to active at once when it is paid and today is in its dates). */
    public function activate(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $ad = $this->adFor((int) $id, ['suspended'], 'Only a suspended ad can be activated again.');
        $this->checkDatesAndRoom($ad);
        $stmt = $this->db->prepare("UPDATE ads SET status = 'approved', review_note = NULL WHERE id = :id AND status = 'suspended'");
        $stmt->execute(['id' => $ad->getId()]);
        (new AdController())->refreshStatuses();
        flash('success', 'The ad "' . $ad->getTitle() . '" is activated again.');
        $this->redirect(route('admin-ad', ['id' => $ad->getId()]));
    }

    /** Rule: a paid ad that is not over cannot be deleted (the advertiser bought its days): suspend it instead. */
    public function delete(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        (new AdController())->refreshStatuses();
        $ad = (new AdController())->findById((int) $id) ?? abort(404);
        if ($ad->isPaid() && $ad->getStatus() !== 'expired') {
            flash('error', 'The ad "' . $ad->getTitle() . '" is paid and not over yet, so it cannot be deleted. Suspend it instead.');
            $this->redirect(route('admin-ad', ['id' => $ad->getId()]));
        }
        $stmt = $this->db->prepare("DELETE FROM ads WHERE id = :id AND (payment_status = 'unpaid' OR status = 'expired')");
        $stmt->execute(['id' => $ad->getId()]);
        (new AdController())->deleteImage($ad->getImage());
        flash('success', 'The ad "' . $ad->getTitle() . '" is deleted.');
        $this->redirect(route('admin-ads'));
    }

    /**
     * For the tile of the administrator overview (slot "admin-dashboard", views/admin/ad-approvals.php):
     * ['count' => number of pending ads, 'ads' => the $limit pending ads that start first]. Empty for a non-admin.
     */
    public function waitingForApproval(int $limit = 5): array
    {
        if (!Auth::hasRole('admin')) {
            return ['count' => 0, 'ads' => [], 'fraudAds' => 0];
        }
        $stmt = $this->db->prepare(AdController::SELECT . " WHERE a.status = 'pending' ORDER BY a.starts_at, a.id LIMIT :limit");
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return [
            'count' => $this->countByStatus()['pending'],
            'ads' => array_map([AdModel::class, 'fromArray'], $stmt->fetchAll()),
            'fraudAds' => count((new AdController())->suspiciousByAd()), // ads with suspicious clicks, for the alert line
        ];
    }

    // =================================================================================================

    /** The ad, after refreshing the statuses; when its status is not one of $allowed, back to its page with $message. */
    private function adFor(int $id, array $allowed, string $message): AdModel
    {
        (new AdController())->refreshStatuses();
        $ad = (new AdController())->findById($id) ?? abort(404);
        if (!in_array($ad->getStatus(), $allowed, true)) {
            flash('error', 'This ad is ' . strtolower($ad->getStatusLabel()) . '. ' . $message);
            $this->redirect(route('admin-ad', ['id' => $ad->getId()]));
        }
        return $ad;
    }

    /** The review note of the form (5 to 255 characters), or back to the ad page with the error under the field. */
    private function noteOrBack(AdModel $ad): string
    {
        $v = (new Validator($_POST))->required('review_note')->minLen('review_note', 5)->maxLen('review_note', 255);
        if ($v->fails()) {
            $_SESSION['errors'] = $v->errors();
            $_SESSION['old'] = ['review_note' => (string) ($_POST['review_note'] ?? '')];
            $this->redirect(route('admin-ad', ['id' => $ad->getId()]));
        }
        return $v->get('review_note');
    }

    /** Rules for approving and activating: the ad is not over, and its placement has room on every one of its days. */
    private function checkDatesAndRoom(AdModel $ad): void
    {
        $back = route('admin-ad', ['id' => $ad->getId()]);
        if ($ad->getEndsAt() < date('Y-m-d')) {
            flash('error', 'The last day of this ad (' . $ad->getEndsAt() . ') is over. The advertiser must send it again with new dates.');
            $this->redirect($back);
        }
        $placement = (new AdminPlacementController())->findById($ad->getPlacementId()) ?? abort(404);
        $fullDay = $this->firstFullDay($ad, $placement->getMaxAds());
        if ($fullDay !== null) {
            flash('error', sprintf('%s is full for %s on %s: visitors there already see %d ad%s (at most %d at the same time). '
                . 'Reject this ad with a note asking for other dates, or raise the limit of the placement.',
                $placement->getName(), $ad->getArea(), $fullDay, $placement->getMaxAds(), $placement->getMaxAds() === 1 ? '' : 's', $placement->getMaxAds()));
            $this->redirect($back);
        }
    }

    /** status => number of ads (every status, 0 when none). */
    private function countByStatus(): array
    {
        $out = array_fill_keys(array_keys(AdModel::STATUSES), 0);
        foreach ($this->db->query('SELECT status, COUNT(*) AS n FROM ads GROUP BY status') as $row) {
            $out[$row['status']] = (int) $row['n'];
        }
        return $out;
    }

    /**
     * The first day of the ad on which a visitor of its area would already see $maxAds ads of the placement, or null
     * when every day has room. A visitor of a governorate sees the ads of that governorate plus the "All Tunisia" ads,
     * so on each day: (ads for All Tunisia) + (ads of the governorate) must stay under $maxAds. An "All Tunisia" ad is
     * seen in every governorate, so it is checked against the fullest one.
     * The SQL fetches the approved and active ads of the placement that overlap the ad's dates; PHP counts them day by
     * day (at most 30 days), so two ads that do not overlap each other are not counted together.
     */
    private function firstFullDay(AdModel $ad, int $maxAds): ?string
    {
        $stmt = $this->db->prepare("SELECT area, starts_at, ends_at FROM ads WHERE placement_id = :placement
            AND status IN ('approved', 'active') AND id <> :id AND starts_at <= :end AND ends_at >= :start");
        $stmt->execute(['placement' => $ad->getPlacementId(), 'id' => $ad->getId(), 'start' => $ad->getStartsAt(), 'end' => $ad->getEndsAt()]);
        $others = $stmt->fetchAll();
        for ($day = $ad->getStartsAt(); $day <= $ad->getEndsAt(); $day = date('Y-m-d', strtotime($day . ' +1 day'))) {
            $national = 0;
            $local = []; // governorate => number of its own ads on that day
            foreach ($others as $other) {
                if ($other['starts_at'] <= $day && $other['ends_at'] >= $day) {
                    if ($other['area'] === 'All Tunisia') {
                        $national++;
                    } else {
                        $local[$other['area']] = ($local[$other['area']] ?? 0) + 1;
                    }
                }
            }
            $seen = $national + ($ad->getArea() === 'All Tunisia' ? ($local ? max($local) : 0) : ($local[$ad->getArea()] ?? 0));
            if ($seen >= $maxAds) {
                return $day;
            }
        }
        return null;
    }

    /** Errors and typed values of the last failed POST (kept in the session across the redirect), read once. */
    private function formState(): array
    {
        $errors = $_SESSION['errors'] ?? [];
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['errors'], $_SESSION['old']);
        return ['errors' => $errors, 'old' => $old];
    }
}
