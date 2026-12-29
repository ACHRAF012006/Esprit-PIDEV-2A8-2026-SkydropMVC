<?php
// S3 Islem
final class PromotionController extends Controller
{
    public function manage(): void
    {
        Auth::requireRole('shop_owner');
        $shop = (new ShopController())->ofOwner((int) Auth::id());
        if (!$shop || $shop->getStatus() !== 'approved') $this->redirect(route('owner-products'));
        $model = new PromotionModel();
        $this->render('owner/promotions', [
            'title' => 'Offres flash | SKYDROP',
            'pageStyles' => ['css/promotions.css'],
            'products' => (new ProductController())->ofShop($shop->getId()),
            'promotions' => $model->forOwner((int) Auth::id()),
        ], 'owner');
    }

    public function save(): void
    {
        Auth::requireRole('shop_owner');
        Csrf::check();
        $model = new PromotionModel();
        $owner = (int) Auth::id();
        $id = (int) ($_POST['id'] ?? 0);
        if (isset($_POST['remove'])) {
            $model->remove($owner, $id);
            $this->redirect(route('owner-promotions'));
        }
        $v = (new Validator($_POST))->required('discount')->int('discount', 1, 99)
            ->required('product_id')->int('product_id', 1);
        $start = $v->get('starts_at');
        $end = $v->get('ends_at');
        if ($v->errors() || !$this->validDate($start) || !$this->validDate($end) || $start >= $end) {
            flash('error', 'Choisissez un produit, une remise de 1 à 99 % et une fin après le début.');
        } elseif (!$model->save($owner, $id, (int) $v->get('product_id'), (int) $v->get('discount'), $start, $end)) {
            flash('error', 'Produit indisponible ou période déjà réservée pour ce produit.');
        } else {
            flash('success', 'Offre enregistrée.');
        }
        $this->redirect(route('owner-promotions'));
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $date);
        return $parsed && $parsed->format('Y-m-d\TH:i') === $date;
    }

    public function home(): array
    {
        $model = new PromotionModel();
        $offers = $model->offers();
        $featured = null;
        foreach ($offers as $offer) {
            if (!$featured || $offer['discount_percent'] > $featured['discount_percent']) {
                $featured = $offer;
            }
        }
        return [
            'featured' => $featured,
            'nextExpiry' => $offers[0]['seconds_left'] ?? 0,
            'leaders' => $model->bestSellers(),
            'lastChance' => array_filter($offers, static fn($offer) => $offer['seconds_left'] < 86400),
        ];
    }

    public function index(): void
    {
        $this->render('front/flash-offers', [
            'title' => 'Offres flash | SKYDROP',
            'pageStyles' => ['css/promotions.css'],
            'pageScripts' => ['js/promotions.js'],
            'offers' => (new PromotionModel())->offers(),
        ]);
    }
}
