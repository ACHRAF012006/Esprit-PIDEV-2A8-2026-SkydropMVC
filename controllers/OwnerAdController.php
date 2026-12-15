<?php

/**
 * S5 Karim - The advertiser's space (an advertiser or a shop owner who advertises their shop): MY ads.
 * List, detail, create, edit, delete, simulated payment and statistics (views, clicks, click-through rate).
 *
 * Business rules checked here:
 *   - creating an ad costs CREATION_FEE (100 TND) from the wallet, in the same transaction as the INSERT (no money, no ad);
 *   - the price is duration x the placement's price per day, computed from the database (never read from the form);
 *   - an ad can be edited only while it is pending or rejected; editing a rejected ad sends it again for approval;
 *   - an ad can be paid only once it is approved, and only once;
 *   - a paid ad cannot be deleted before it is over (its days are bought);
 *   - an ad is shown on the site only when it is approved AND paid AND today is between its dates (AdController).
 * Security: Auth::requireRole('advertiser', 'shop_owner') first, Csrf::check() on every POST, and every query on an ad
 * has "AND a.advertiser_id = :me": an advertiser never sees or changes the ad of another one.
 */
final class OwnerAdController extends Controller
{
    protected string $layout = 'owner';
    private \PDO $db;

    /** The first day is at most this many days from today. */
    public const MAX_START_DAYS = 90;
    /** Largest image, in bytes (2 MB). */
    public const MAX_IMAGE_BYTES = 2097152;
    /** Accepted image types (checked on the file content, not on its name) and the extension they are saved with. */
    public const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    /** Creating an ad costs this fee, taken from the advertiser's wallet (Mili's WalletController), in TND. */
    public const CREATION_FEE = 100;

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    // =================================================================================================
    // READ: list, detail, statistics
    // =================================================================================================

    public function index(): void
    {
        Auth::requireRole('advertiser', 'shop_owner');
        $this->render('owner/ads', [
            'title' => 'My ads | SKYDROP Back office',
            'ads' => $this->findAllMine(),
            'pageStyles' => ['css/ads.css'],
        ]);
    }

    public function show(string $id): void
    {
        Auth::requireRole('advertiser', 'shop_owner');
        (new AdController())->refreshStatuses();
        $ad = $this->findMine((int) $id) ?? abort(404);
        $this->render('owner/ad', [
            'title' => $ad->getTitle() . ' | SKYDROP Back office',
            'ad' => $ad,
            'clicks' => (new AdController())->clickReport($ad->getId()),
            'pageStyles' => ['css/ads.css'],
        ]);
    }

    /** Statistics of all my ads: totals, then one line per ad. Views and clicks are counted on the site (AdController). */
    public function stats(): void
    {
        Auth::requireRole('advertiser', 'shop_owner');
        $ads = $this->findAllMine();
        usort($ads, static fn (AdModel $a, AdModel $b): int => $b->getViews() <=> $a->getViews());
        $this->render('owner/ad-stats', [
            'title' => 'Ad statistics | SKYDROP Back office',
            'ads' => $ads,
            'totals' => $this->totals(),
        ]);
    }

    /**
     * For the tile of the advertiser overview (slot "owner-dashboard", views/owner/ad-tile.php): my totals,
     * or null for an account that cannot advertise.
     */
    public function dashboardSummary(): ?array
    {
        if (!Auth::hasRole('advertiser', 'shop_owner')) {
            return null;
        }
        (new AdController())->refreshStatuses();
        return $this->totals();
    }

    // =================================================================================================
    // CREATE / UPDATE
    // =================================================================================================

    /** Create (no id) or edit (?id=, only while pending or rejected). */
    public function form(): void
    {
        Auth::requireRole('advertiser', 'shop_owner');
        $ad = null;
        if (isset($_GET['id'])) {
            $ad = $this->findMine((int) $_GET['id']) ?? abort(404);
            $this->onlyEditable($ad);
        }
        $today = new \DateTimeImmutable('today');
        $this->render('owner/ad-form', [
            'title' => ($ad ? 'Edit an ad' : 'Create an ad') . ' | SKYDROP Back office',
            'ad' => $ad,
            'placements' => (new AdminPlacementController())->active(),
            'areas' => AdModel::AREAS,
            'durations' => AdModel::DURATIONS,
            'today' => $today->format('Y-m-d'),
            'lastStart' => $today->modify('+' . self::MAX_START_DAYS . ' days')->format('Y-m-d'),
            'maxStartDays' => self::MAX_START_DAYS,
            'maxImageMb' => self::MAX_IMAGE_BYTES / 1048576,
            // Only a new ad pays the creation fee: the form shows it with the balance of the wallet.
            'fee' => $ad === null ? (float) self::CREATION_FEE : null,
            'balance' => $ad === null ? (new WalletController())->balanceOf((int) Auth::id()) : null,
            'pageStyles' => ['css/ads.css'],
            'pageScripts' => ['js/ads.js'],
        ] + $this->formState());
    }

    public function save(): void
    {
        Auth::requireRole('advertiser', 'shop_owner');
        Csrf::check();
        $id = (int) ($_POST['id'] ?? 0);
        $existing = $id > 0 ? ($this->findMine($id) ?? abort(404)) : null;
        if ($existing) {
            $this->onlyEditable($existing);
        }

        $v = (new Validator($_POST))
            ->required('placement_id')
            ->required('title')->minLen('title', 5)->maxLen('title', 80)
            ->required('description')->minLen('description', 10)->maxLen('description', 300)
            ->maxLen('link', 255)
            ->required('area')->in('area', AdModel::AREAS)
            ->required('duration_days')->in('duration_days', array_map('strval', AdModel::DURATIONS))
            ->required('starts_at');
        $errors = $v->errors();

        // The placement must be one of the available placements of the list.
        $placement = null;
        if (!isset($errors['placement_id'])) {
            $placement = (new AdminPlacementController())->findById((int) $v->get('placement_id'));
            if ($placement === null || !$placement->isActive()) {
                $errors['placement_id'] = 'Choose a placement from the list.';
            }
        }

        // Link: empty, or a web address that starts with http:// or https://.
        $link = $v->get('link');
        if (!isset($errors['link']) && $link !== ''
            && (!preg_match('#^https?://\S+$#', $link) || filter_var($link, FILTER_VALIDATE_URL) === false)) {
            $errors['link'] = 'Write a link that starts with http:// or https://, or leave it empty.';
        }

        // First day: a real date, today or later, at most MAX_START_DAYS days from today.
        $start = $this->date($v->get('starts_at'));
        $today = new \DateTimeImmutable('today');
        if (!isset($errors['starts_at']) && $start === null) {
            $errors['starts_at'] = 'Write a date, for example 2026-12-01.';
        } elseif (!isset($errors['starts_at']) && $start < $today) {
            $errors['starts_at'] = 'The start must be today or later.';
        } elseif (!isset($errors['starts_at']) && $start > $today->modify('+' . self::MAX_START_DAYS . ' days')) {
            $errors['starts_at'] = 'The start must be within the next ' . self::MAX_START_DAYS . ' days.';
        }

        // Image: required when the ad has none yet; checked last, and saved only when everything else is right.
        $hasFile = isset($_FILES['image']) && is_array($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if (!$hasFile && ($existing === null || $existing->getImage() === null)) {
            $errors['image'] = 'This field is required.';
        } elseif ($hasFile) {
            $imageError = $this->imageError($_FILES['image']);
            if ($imageError !== null) {
                $errors['image'] = $imageError;
            }
        }

        if ($errors) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old'] = array_intersect_key($_POST, array_flip(['placement_id', 'title', 'description', 'link', 'area', 'duration_days', 'starts_at']));
            $this->redirect($existing ? route('owner-ad-form', ['id' => $id]) : route('owner-ad-form'));
        }

        // Rule: creating an ad costs CREATION_FEE TND from the wallet. Checked here first for a clear message (before the
        // image is saved); the payment itself is checked again inside the transaction below.
        $wallet = new WalletController();
        if ($existing === null && $wallet->balanceOf((int) Auth::id()) < self::CREATION_FEE) {
            $this->notEnoughForFee($wallet);
        }

        // Rule: the last day and the price are computed on the server, from the duration and the database price.
        $days = (int) $v->get('duration_days');
        $end = $start->modify('+' . ($days - 1) . ' days');
        $total = round($days * $placement->getPricePerDay(), 3);
        $image = $hasFile ? $this->storeImage($_FILES['image']) : $existing->getImage();

        $args = [
            'placement' => $placement->getId(),
            'title' => $v->get('title'),
            'description' => $v->get('description'),
            'image' => $image,
            'link' => $link !== '' ? $link : null,
            'area' => $v->get('area'),
            'days' => $days,
            'start' => $start->format('Y-m-d'),
            'end' => $end->format('Y-m-d'),
            'price' => $total,
            'me' => Auth::id(),
        ];
        if ($existing) {
            // Saving a rejected ad sends it again for approval: back to pending, the old review note is removed.
            $stmt = $this->db->prepare("UPDATE ads SET placement_id = :placement, title = :title, description = :description,
                image = :image, link = :link, area = :area, duration_days = :days, starts_at = :start, ends_at = :end,
                total_price = :price, status = 'pending', review_note = NULL
                WHERE id = :id AND advertiser_id = :me AND status IN ('pending', 'rejected')");
            $stmt->execute($args + ['id' => $id]);
            if ($hasFile) {
                (new AdController())->deleteImage($existing->getImage()); // the old file is no longer used
            }
        } else {
            // The ad and its creation fee are saved together, in one transaction: both or nothing.
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("INSERT INTO ads (advertiser_id, placement_id, title, description, image, link, area,
                duration_days, starts_at, ends_at, total_price, status)
                VALUES (:me, :placement, :title, :description, :image, :link, :area, :days, :start, :end, :price, 'pending')");
            $stmt->execute($args);
            $feeRef = 'SIM-' . strtoupper(bin2hex(random_bytes(4)));
            if ($wallet->chargeAdFee((int) Auth::id(), (int) $this->db->lastInsertId(), (float) self::CREATION_FEE, $feeRef) === null) {
                // The wallet was emptied meanwhile (another tab): no ad, no fee, and the saved image is removed.
                $this->db->rollBack();
                (new AdController())->deleteImage($image);
                $this->notEnoughForFee($wallet);
            }
            $this->db->commit();
            flash('success', sprintf('Your ad "%s" is sent for approval: %d days x %s TND = %s TND, to pay once an administrator approves it. '
                . 'The creation fee of %s was taken from your wallet (reference %s).',
                $args['title'], $days, number_format($placement->getPricePerDay(), 3), number_format($total, 3), money(self::CREATION_FEE), $feeRef));
            $this->redirect(route('owner-ads'));
        }
        flash('success', sprintf('Your ad "%s" is sent for approval: %d days x %s TND = %s TND. You pay once an administrator approves it.',
            $args['title'], $days, number_format($placement->getPricePerDay(), 3), number_format($total, 3)));
        $this->redirect(route('owner-ads'));
    }

    /** Back to the form, the typed values kept: the wallet cannot pay the creation fee. */
    private function notEnoughForFee(WalletController $wallet): never
    {
        $_SESSION['old'] = array_intersect_key($_POST, array_flip(['placement_id', 'title', 'description', 'link', 'area', 'duration_days', 'starts_at']));
        flash('error', sprintf('Creating an ad costs %s from your wallet, and your wallet has %s. Top up your wallet in My wallet, then send the ad again.',
            money(self::CREATION_FEE), money($wallet->balanceOf((int) Auth::id()))));
        $this->redirect(route('owner-ad-form'));
    }

    // =================================================================================================
    // DELETE
    // =================================================================================================

    /** Rule: a paid ad cannot be deleted before it is over (pending, rejected, unpaid or expired ads can). */
    public function delete(string $id): void
    {
        Auth::requireRole('advertiser', 'shop_owner');
        Csrf::check();
        (new AdController())->refreshStatuses();
        $ad = $this->findMine((int) $id) ?? abort(404);
        if ($ad->isPaid() && $ad->getStatus() !== 'expired') {
            flash('error', 'The ad "' . $ad->getTitle() . '" is paid and not over yet, so it cannot be deleted.');
            $this->redirect(route('owner-ads'));
        }
        $stmt = $this->db->prepare("DELETE FROM ads WHERE id = :id AND advertiser_id = :me
            AND (payment_status = 'unpaid' OR status = 'expired')");
        $stmt->execute(['id' => $ad->getId(), 'me' => Auth::id()]);
        (new AdController())->deleteImage($ad->getImage());
        flash('success', 'The ad "' . $ad->getTitle() . '" is deleted.');
        $this->redirect(route('owner-ads'));
    }

    // =================================================================================================
    // PAYMENT (simulated: no card number is asked, no money moves)
    // =================================================================================================

    public function payForm(string $id): void
    {
        Auth::requireRole('advertiser', 'shop_owner');
        (new AdController())->refreshStatuses();
        $ad = $this->findMine((int) $id) ?? abort(404);
        $this->onlyPayable($ad);
        $this->render('owner/ad-pay', [
            'title' => 'Pay an ad | SKYDROP Back office',
            'ad' => $ad,
            'methods' => AdModel::PAYMENT_METHODS,
            'pageStyles' => ['css/ads.css'],
        ] + $this->formState());
    }

    public function pay(string $id): void
    {
        Auth::requireRole('advertiser', 'shop_owner');
        Csrf::check();
        (new AdController())->refreshStatuses();
        $ad = $this->findMine((int) $id) ?? abort(404);
        $this->onlyPayable($ad);
        $v = (new Validator($_POST))
            ->required('payment_method')->in('payment_method', array_keys(AdModel::PAYMENT_METHODS))
            ->required('accept');
        if ($v->fails()) {
            $_SESSION['errors'] = $v->errors();
            $_SESSION['old'] = array_intersect_key($_POST, array_flip(['payment_method']));
            $this->redirect(route('owner-ad-pay', ['id' => $ad->getId()]));
        }
        // The amount is the price stored with the ad, never a value of the form. "payment_status = 'unpaid'" in the
        // UPDATE: a second click on "Pay" cannot pay twice.
        $ref = 'SIM-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $this->db->prepare("UPDATE ads SET payment_status = 'paid', payment_method = :method, payment_ref = :ref, paid_at = NOW()
            WHERE id = :id AND advertiser_id = :me AND status = 'approved' AND payment_status = 'unpaid'");
        $stmt->execute(['method' => $v->get('payment_method'), 'ref' => $ref, 'id' => $ad->getId(), 'me' => Auth::id()]);
        if ($stmt->rowCount() !== 1) {
            flash('error', 'This ad cannot be paid now.');
            $this->redirect(route('owner-ad', ['id' => $ad->getId()]));
        }
        (new AdController())->refreshStatuses(); // paid + today in its dates -> active at once
        flash('success', sprintf('Payment of %s TND accepted (simulation, reference %s). The ad is shown from %s to %s.',
            number_format($ad->getTotalPrice(), 3), $ref, $ad->getStartsAt(), $ad->getEndsAt()));
        $this->redirect(route('owner-ad', ['id' => $ad->getId()]));
    }

    // =================================================================================================
    // DATA ACCESS AND RULES
    // =================================================================================================

    /** @return AdModel[] all my ads, newest first. */
    private function findAllMine(): array
    {
        (new AdController())->refreshStatuses();
        $stmt = $this->db->prepare(AdController::SELECT . ' WHERE a.advertiser_id = :me ORDER BY a.created_at DESC, a.id DESC');
        $stmt->execute(['me' => Auth::id()]);
        return array_map([AdModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** One of MY ads, or null (the ad of another advertiser is "not found", never shown). */
    private function findMine(int $id): ?AdModel
    {
        $stmt = $this->db->prepare(AdController::SELECT . ' WHERE a.id = :id AND a.advertiser_id = :me');
        $stmt->execute(['id' => $id, 'me' => Auth::id()]);
        $row = $stmt->fetch();
        return $row ? AdModel::fromArray($row) : null;
    }

    /** My totals: number of ads, active ads, views, clicks, click-through rate and the money paid. */
    private function totals(): array
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS ads, COALESCE(SUM(status = 'active'), 0) AS active,
                COALESCE(SUM(views), 0) AS views, COALESCE(SUM(clicks), 0) AS clicks,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_price ELSE 0 END), 0) AS spent
            FROM ads WHERE advertiser_id = :me");
        $stmt->execute(['me' => Auth::id()]);
        $row = $stmt->fetch();
        $views = (int) $row['views'];
        return [
            'ads' => (int) $row['ads'],
            'active' => (int) $row['active'],
            'views' => $views,
            'clicks' => (int) $row['clicks'],
            'ctr' => $views > 0 ? round((int) $row['clicks'] * 100 / $views, 1) : 0.0,
            'spent' => (float) $row['spent'],
        ];
    }

    /** Rule: a pending or rejected ad can be edited; an approved, active, expired or suspended one cannot. */
    private function onlyEditable(AdModel $ad): void
    {
        if (!in_array($ad->getStatus(), ['pending', 'rejected'], true)) {
            flash('error', 'The ad "' . $ad->getTitle() . '" is ' . strtolower($ad->getStatusLabel())
                . ', so it cannot be changed. Only a pending or rejected ad can be edited.');
            $this->redirect(route('owner-ads'));
        }
    }

    /** Rule: only an approved ad that is not paid yet can be paid. */
    private function onlyPayable(AdModel $ad): void
    {
        if ($ad->getStatus() !== 'approved' || $ad->isPaid()) {
            flash('error', $ad->isPaid()
                ? 'The ad "' . $ad->getTitle() . '" is already paid.'
                : 'The ad "' . $ad->getTitle() . '" is ' . strtolower($ad->getStatusLabel()) . ': only an approved ad can be paid.');
            $this->redirect(route('owner-ad', ['id' => $ad->getId()]));
        }
    }

    /**
     * The message of a wrong upload, or null. The type is read from the file content (finfo), never from its name or
     * from the type sent by the browser, which anybody can change.
     */
    private function imageError(array $file): ?string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || ($error === UPLOAD_ERR_OK && (int) $file['size'] > self::MAX_IMAGE_BYTES)) {
            return 'The image must be 2 MB or less.';
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            return 'The image could not be uploaded. Try again.';
        }
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        if (!isset(self::IMAGE_TYPES[$type]) || @getimagesize((string) $file['tmp_name']) === false) {
            return 'Choose a JPG, PNG or WEBP image.';
        }
        return null;
    }

    /** Saves a checked upload under a random name (never the name sent by the browser) and returns that name. */
    private function storeImage(array $file): string
    {
        $dir = ROOT_PATH . '/' . AdController::IMAGE_DIR;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        $name = bin2hex(random_bytes(16)) . '.' . self::IMAGE_TYPES[$type];
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('The ad image could not be saved in ' . AdController::IMAGE_DIR . '.');
        }
        return $name;
    }

    /** "2026-12-01" -> a date, or null when the text is not a real date in this format. */
    private function date(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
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
