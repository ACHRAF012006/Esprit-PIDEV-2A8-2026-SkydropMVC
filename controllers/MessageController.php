<?php

/**
 * S3 Islem - Messages between a customer and a shop (tables conversations and messages).
 *
 * Customer (front office): "Message the shop" on a shop page or "Ask the shop a question" on a product page opens
 * the form; one conversation per customer and shop (UNIQUE shop_id + customer_id), every new message goes into it.
 * Shop owner (back office): the conversations of MY shop, and the answer form.
 *
 * Rules:
 *  - every action starts with Auth::requireRole(); every POST checks the CSRF token first;
 *  - a customer reads only conversations where customer_id = me; an owner only those of the shop where owner_id = me
 *    (the condition is inside the SQL, so another id in the URL gives 404, never someone else's messages);
 *  - the shop must be approved to receive a new conversation; the product a message is about must belong to that shop;
 *  - a message is 2 to 1000 characters (same checks in PHP and forms.js); opening a conversation marks the other
 *    side's messages as read.
 */
final class MessageController extends Controller
{
    private \PDO $db;

    public const BODY_MIN = 2;
    public const BODY_MAX = 1000;

    /** Columns of a conversation row in the lists: shop, customer, last message, messages the viewer has not read. */
    private const LIST_SQL = 'SELECT c.*, s.name AS shop_name, s.logo AS shop_logo, s.owner_id AS shop_owner_id,
            u.username AS customer_name,
            (SELECT m.body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_body,
            (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id <> :me1 AND m.is_read = 0) AS unread
        FROM conversations c
        JOIN shops s ON s.id = c.shop_id
        JOIN users u ON u.id = c.customer_id';

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    // =================================================================================================
    // CUSTOMER (front office)
    // =================================================================================================

    /** GET /messages: my conversations with the shops, the newest first. */
    public function inbox(): void
    {
        Auth::requireRole('customer');
        $me = (int) Auth::id();
        $stmt = $this->db->prepare(self::LIST_SQL . ' WHERE c.customer_id = :me2 ORDER BY c.last_message_at DESC, c.id DESC');
        $stmt->execute(['me1' => $me, 'me2' => $me]);
        $this->render('front/messages', [
            'title' => 'My messages | SKYDROP',
            'pageStyles' => ['css/products.css'],
            'conversations' => array_map([ConversationModel::class, 'fromArray'], $stmt->fetchAll()),
        ]);
    }

    /** GET /messages/new?shop=&product=: the form to write to a shop; my existing conversation with it opens instead. */
    public function newForm(): void
    {
        Auth::requireRole('customer');
        [$shop, $product] = $this->target($_GET);
        $existing = $this->conversationWith($shop->getId(), (int) Auth::id());
        if ($existing !== null) {
            $this->redirect(route('conversation', array_filter(['id' => $existing, 'product' => $product?->getId()])) . '#reply');
        }
        $state = $this->formState();
        $this->render('front/message-new', [
            'title' => 'Message ' . $shop->getName() . ' | SKYDROP',
            'pageStyles' => ['css/products.css'],
            'shop' => $shop,
            'product' => $product,
            'activeMenu' => 'messages',
        ] + $state);
    }

    /** POST /messages/new: opens my conversation with the shop (or reuses it) and adds the first message. */
    public function start(): void
    {
        Auth::requireRole('customer');
        Csrf::check();
        [$shop, $product] = $this->target($_POST);
        $back = route('message-new', array_filter(['shop' => $shop->getId(), 'product' => $product?->getId()]));
        $body = $this->checkedBody($back);

        // One conversation per customer and shop: INSERT, or take the existing row (LAST_INSERT_ID gives its id).
        $stmt = $this->db->prepare('INSERT INTO conversations (shop_id, customer_id) VALUES (:shop, :me)
            ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)');
        $stmt->execute(['shop' => $shop->getId(), 'me' => (int) Auth::id()]);
        $id = (int) $this->db->lastInsertId();
        $this->addMessage($id, $body, $product?->getId());
        flash('success', 'Your message is sent to ' . $shop->getName() . '. You will see the answer here.');
        $this->redirect(route('conversation', ['id' => $id]) . '#reply');
    }

    /** GET /messages/{id}: one of MY conversations; the shop's messages become read. ?product= attaches a product. */
    public function show(string $id): void
    {
        Auth::requireRole('customer');
        $conversation = $this->findForCustomer((int) $id) ?? abort(404, 'This conversation does not exist.');
        $this->markRead($conversation->getId());
        $product = $this->productOfShop($_GET['product'] ?? null, $conversation->getShopId());
        $this->render('front/conversation', [
            'title' => $conversation->getShopName() . ' | My messages | SKYDROP',
            'pageStyles' => ['css/products.css'],
            'conversation' => $conversation,
            'messages' => $this->messagesOf($conversation->getId()),
            'product' => $product,
            'activeMenu' => 'messages',
        ] + $this->formState());
    }

    /** POST /messages/{id}: my answer in one of MY conversations. */
    public function reply(string $id): void
    {
        Auth::requireRole('customer');
        Csrf::check();
        $conversation = $this->findForCustomer((int) $id) ?? abort(404, 'This conversation does not exist.');
        $product = $this->productOfShop($_POST['product'] ?? null, $conversation->getShopId());
        $body = $this->checkedBody(route('conversation', array_filter(['id' => $conversation->getId(), 'product' => $product?->getId()])) . '#reply');
        $this->addMessage($conversation->getId(), $body, $product?->getId());
        $this->redirect(route('conversation', ['id' => $conversation->getId()]) . '#reply');
    }

    // =================================================================================================
    // SHOP OWNER (back office)
    // =================================================================================================

    /** GET /owner/messages: the conversations of MY shop, the newest first, unread ones marked. */
    public function ownerInbox(): void
    {
        Auth::requireRole('shop_owner');
        $me = (int) Auth::id();
        $stmt = $this->db->prepare(self::LIST_SQL . ' WHERE s.owner_id = :me2 ORDER BY c.last_message_at DESC, c.id DESC');
        $stmt->execute(['me1' => $me, 'me2' => $me]);
        $this->render('owner/messages', [
            'title' => 'Messages | SKYDROP Back office',
            'pageStyles' => ['css/products.css'],
            'conversations' => array_map([ConversationModel::class, 'fromArray'], $stmt->fetchAll()),
            'hasShop' => (new ShopController())->ofOwner($me) !== null,
        ], 'owner');
    }

    /** GET /owner/messages/{id}: one conversation of MY shop; the customer's messages become read. */
    public function ownerShow(string $id): void
    {
        Auth::requireRole('shop_owner');
        $conversation = $this->findForOwner((int) $id) ?? abort(404, 'This conversation does not exist.');
        $this->markRead($conversation->getId());
        $this->render('owner/conversation', [
            'title' => $conversation->getCustomerName() . ' | Messages | SKYDROP Back office',
            'pageStyles' => ['css/products.css'],
            'conversation' => $conversation,
            'messages' => $this->messagesOf($conversation->getId()),
            'activeMenu' => 'owner-messages',
        ] + $this->formState(), 'owner');
    }

    /** POST /owner/messages/{id}: my answer to a customer of MY shop. */
    public function ownerReply(string $id): void
    {
        Auth::requireRole('shop_owner');
        Csrf::check();
        $conversation = $this->findForOwner((int) $id) ?? abort(404, 'This conversation does not exist.');
        $body = $this->checkedBody(route('owner-conversation', ['id' => $conversation->getId()]) . '#reply');
        $this->addMessage($conversation->getId(), $body, null);
        $this->redirect(route('owner-conversation', ['id' => $conversation->getId()]) . '#reply');
    }

    /** Number of messages waiting for the signed-in user (customer: from shops; owner: from customers of my shop). */
    public function unreadCount(): int
    {
        if (!Auth::isAuthenticated() || !(new ProductController())->hasTable('messages')) {
            return 0;
        }
        $me = (int) Auth::id();
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM messages m
            JOIN conversations c ON c.id = m.conversation_id JOIN shops s ON s.id = c.shop_id
            WHERE m.is_read = 0 AND m.sender_id <> :me1 AND (c.customer_id = :me2 OR s.owner_id = :me3)');
        $stmt->execute(['me1' => $me, 'me2' => $me, 'me3' => $me]);
        return (int) $stmt->fetchColumn();
    }

    // =================================================================================================
    // HELPERS
    // =================================================================================================

    /** The approved shop (?shop=) and the optional product of that shop (?product=) of the new-message form, or 404. */
    private function target(array $input): array
    {
        $shop = (new ShopController())->findApproved((int) ($input['shop'] ?? 0))
            ?? abort(404, 'This shop does not exist or is not open on SKYDROP yet.');
        return [$shop, $this->productOfShop($input['product'] ?? null, $shop->getId())];
    }

    /** A shown product of that shop, or null (unknown id, hidden product, or a product of another shop). */
    private function productOfShop(mixed $id, int $shopId): ?ProductModel
    {
        if (!is_scalar($id) || (int) $id <= 0) {
            return null;
        }
        $product = (new ProductController())->find((int) $id);
        return $product !== null && $product->isActive() && $product->getShopId() === $shopId ? $product : null;
    }

    /** The message of the form, checked (2 to 1000 characters); back to $back with the error otherwise. */
    private function checkedBody(string $back): string
    {
        $v = (new Validator($_POST))->required('body')->minLen('body', self::BODY_MIN)->maxLen('body', self::BODY_MAX);
        if ($v->fails()) {
            $_SESSION['errors'] = $v->errors();
            $_SESSION['old'] = ['body' => $v->get('body')];
            $this->redirect($back);
        }
        return $v->get('body');
    }

    private function addMessage(int $conversationId, string $body, ?int $productId): void
    {
        $stmt = $this->db->prepare('INSERT INTO messages (conversation_id, sender_id, product_id, body) VALUES (:c, :me, :product, :body)');
        $stmt->execute(['c' => $conversationId, 'me' => (int) Auth::id(), 'product' => $productId, 'body' => $body]);
        $stmt = $this->db->prepare('UPDATE conversations SET last_message_at = NOW() WHERE id = :c');
        $stmt->execute(['c' => $conversationId]);
    }

    /** The messages of the other side become read (the viewer opened the conversation). */
    private function markRead(int $conversationId): void
    {
        $stmt = $this->db->prepare('UPDATE messages SET is_read = 1 WHERE conversation_id = :c AND sender_id <> :me AND is_read = 0');
        $stmt->execute(['c' => $conversationId, 'me' => (int) Auth::id()]);
    }

    /** @return MessageModel[] the messages of a conversation, oldest first, with the sender and the product names. */
    private function messagesOf(int $conversationId): array
    {
        $stmt = $this->db->prepare('SELECT m.*, u.username AS sender_name, p.name AS product_name
            FROM messages m JOIN users u ON u.id = m.sender_id LEFT JOIN products p ON p.id = m.product_id
            WHERE m.conversation_id = :c ORDER BY m.created_at ASC, m.id ASC');
        $stmt->execute(['c' => $conversationId]);
        return array_map([MessageModel::class, 'fromArray'], $stmt->fetchAll());
    }

    private function conversationWith(int $shopId, int $customerId): ?int
    {
        $stmt = $this->db->prepare('SELECT id FROM conversations WHERE shop_id = :shop AND customer_id = :me LIMIT 1');
        $stmt->execute(['shop' => $shopId, 'me' => $customerId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** One conversation where I am the customer ("AND c.customer_id = :me" inside the SQL). */
    private function findForCustomer(int $id): ?ConversationModel
    {
        $me = (int) Auth::id();
        $stmt = $this->db->prepare(self::LIST_SQL . ' WHERE c.id = :id AND c.customer_id = :me2 LIMIT 1');
        $stmt->execute(['me1' => $me, 'id' => $id, 'me2' => $me]);
        $row = $stmt->fetch();
        return $row ? ConversationModel::fromArray($row) : null;
    }

    /** One conversation of MY shop ("AND s.owner_id = :me" inside the SQL). */
    private function findForOwner(int $id): ?ConversationModel
    {
        $me = (int) Auth::id();
        $stmt = $this->db->prepare(self::LIST_SQL . ' WHERE c.id = :id AND s.owner_id = :me2 LIMIT 1');
        $stmt->execute(['me1' => $me, 'id' => $id, 'me2' => $me]);
        $row = $stmt->fetch();
        return $row ? ConversationModel::fromArray($row) : null;
    }

    private function formState(): array
    {
        $errors = $_SESSION['errors'] ?? [];
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['errors'], $_SESSION['old']);
        return ['errors' => $errors, 'old' => $old];
    }
}
