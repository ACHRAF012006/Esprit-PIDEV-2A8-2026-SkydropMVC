<?php
// S1 Achref - Controller: email reminders of the coupons that end soon (back office, admin only).
// Every customer who can still use a coupon gets ONE email during the last 7 days of that coupon.
//   - sendDue(): finds the customers and sends the emails. Called every day by cron/coupon-reminders.php,
//     and by the "Send now" button of the admin page.
//   - The email is sent with SMTP (Gmail). Without mail settings in config/config.php it is only simulated.

class AdminCouponReminderController extends Controller
{
    // ============ CRUD ============

    // Read: the last reminders, with the coupon code (JOIN coupons) and the customer name (JOIN users).
    public function listReminders()
    {
        $sql = 'SELECT r.*, c.code, u.full_name
                FROM coupon_reminders r
                JOIN coupons c ON c.id = r.coupon_id
                JOIN users u ON u.id = r.user_id
                ORDER BY r.sent_at DESC
                LIMIT 100';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Read: the customers to remind, one row per coupon and customer.
    // Coupon: active, started, ends within 7 days, total limit not reached.
    // Customer: active, own limit not reached, not reminded yet (a failed email is tried again).
    public function listDue()
    {
        $sql = 'SELECT c.*, t.key_name AS type_key, DATEDIFF(c.ends_at, CURDATE()) AS days_left,
                       us.id AS user_id, us.email, us.full_name
                FROM coupons c
                JOIN coupon_types t ON t.id = c.type_id
                JOIN users us ON us.role = :role AND us.is_active = 1
                LEFT JOIN coupon_reminders r ON r.coupon_id = c.id AND r.user_id = us.id
                WHERE c.is_active = 1 AND t.is_active = 1
                  AND c.starts_at <= CURDATE()
                  AND c.ends_at BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                  AND (r.id IS NULL OR r.status = :failed)
                  AND (c.max_uses IS NULL
                       OR (SELECT COUNT(*) FROM coupon_uses a WHERE a.coupon_id = c.id) < c.max_uses)
                  AND (c.per_user_limit IS NULL
                       OR (SELECT COUNT(*) FROM coupon_uses b WHERE b.coupon_id = c.id AND b.user_id = us.id) < c.per_user_limit)
                ORDER BY c.ends_at, c.code';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['role' => 'customer', 'failed' => 'failed']);
            return $query->fetchAll();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Create (or update a failed one): the unique key (coupon_id, user_id) allows one reminder per coupon and customer.
    public function saveReminder($reminder)
    {
        $sql = 'INSERT INTO coupon_reminders (coupon_id, user_id, email, subject, message, status, error)
                VALUES (:coupon_id, :user_id, :email, :subject, :message, :status, :error)
                ON DUPLICATE KEY UPDATE email = :email2, subject = :subject2, message = :message2,
                    status = :status2, error = :error2, sent_at = NOW()';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'coupon_id' => $reminder->getCouponId(),
                'user_id' => $reminder->getUserId(),
                'email' => $reminder->getEmail(),
                'subject' => $reminder->getSubject(),
                'message' => $reminder->getMessage(),
                'status' => $reminder->getStatus(),
                'error' => $reminder->getError(),
                'email2' => $reminder->getEmail(),
                'subject2' => $reminder->getSubject(),
                'message2' => $reminder->getMessage(),
                'status2' => $reminder->getStatus(),
                'error2' => $reminder->getError(),
            ]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // ============ Sending ============

    // Send one email to each customer to remind. Returns the counts: total, sent, simulated, failed.
    public function sendDue()
    {
        $counts = ['total' => 0, 'sent' => 0, 'simulated' => 0, 'failed' => 0];
        $couponController = new CouponController();

        foreach ($this->listDue() as $row) {
            // The text of the email
            if ($row['days_left'] == 0) {
                $when = 'ends today';
            } elseif ($row['days_left'] == 1) {
                $when = 'ends tomorrow';
            } else {
                $when = 'ends in ' . $row['days_left'] . ' days';
            }
            $subject = 'Your SKYDROP coupon ' . $row['code'] . ' ' . $when;
            $message = "Hello " . $row['full_name'] . ",\n\n"
                . "Your coupon " . $row['code'] . " " . $when . " (last day: " . $row['ends_at'] . ").\n"
                . "It gives you: " . $couponController->describeCoupon($row) . "\n\n"
                . "Type the code at checkout before it expires.\n\n"
                . "The SKYDROP team\n";

            // Send it, then save the result
            $result = $this->sendMail($row['email'], $subject, $message);
            $reminder = new CouponReminderModel($row['id'], $row['user_id'], $row['email'], $subject, $message,
                $result['status'], $result['error']);
            $this->saveReminder($reminder);

            $counts['total']++;
            $counts[$result['status']]++;
        }
        return $counts;
    }

    // The mail settings of config/config.php: ['host' => ..., 'port' => ..., 'user' => ..., 'pass' => ..., 'from' => ...]
    public function mailSettings()
    {
        $file = CONFIG_PATH . '/config.php';
        if (!file_exists($file)) {
            $file = CONFIG_PATH . '/config.example.php';
        }
        $config = require $file;
        if (isset($config['mail']) && $config['mail']['host'] != '' && $config['mail']['from'] != '') {
            return $config['mail'];
        }
        return null; // no mail server: the emails are simulated
    }

    // Send one email. Returns ['status' => sent, simulated or failed, 'error' => the reason of a failure].
    public function sendMail($to, $subject, $message)
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'failed', 'error' => 'Invalid email address.'];
        }
        $mail = $this->mailSettings();
        if ($mail == null) {
            return ['status' => 'simulated', 'error' => ''];
        }

        // SMTP: we talk to the mail server line by line. Each answer starts with a code (220, 250, 334...).
        // tls (port 587): normal connection, then STARTTLS. ssl (port 465): encrypted from the start.
        $address = 'tcp://' . $mail['host'] . ':' . $mail['port'];
        if ($mail['encryption'] == 'ssl') {
            $address = 'ssl://' . $mail['host'] . ':' . $mail['port'];
        }
        $socket = @stream_socket_client($address, $errorNumber, $errorText, 15);
        if (!$socket) {
            return ['status' => 'failed', 'error' => 'Mail server not reachable: ' . $errorText];
        }
        stream_set_timeout($socket, 15); // wait at most 15 seconds for each answer

        $error = $this->smtp($socket, '', 220);
        if ($error == '') { $error = $this->smtp($socket, 'EHLO skydrop.local', 250); }
        if ($error == '' && $mail['encryption'] == 'tls') {
            $error = $this->smtp($socket, 'STARTTLS', 220);
            if ($error == '' && !stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                $error = 'The secure connection failed.';
            }
            if ($error == '') { $error = $this->smtp($socket, 'EHLO skydrop.local', 250); }
        }
        if ($error == '' && $mail['user'] != '') {
            $error = $this->smtp($socket, 'AUTH LOGIN', 334);
            if ($error == '') { $error = $this->smtp($socket, base64_encode($mail['user']), 334); }
            if ($error == '') { $error = $this->smtp($socket, base64_encode($mail['pass']), 235); }
        }
        if ($error == '') { $error = $this->smtp($socket, 'MAIL FROM:<' . $mail['from'] . '>', 250); }
        if ($error == '') { $error = $this->smtp($socket, 'RCPT TO:<' . $to . '>', 250); }
        if ($error == '') { $error = $this->smtp($socket, 'DATA', 354); }
        if ($error == '') {
            // The headers, an empty line, the text, and a line with only a dot to end the email.
            $email = "From: SKYDROP <" . $mail['from'] . ">\r\n"
                . "To: <" . $to . ">\r\n"
                . "Subject: " . $subject . "\r\n"
                . "Date: " . date('r') . "\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "\r\n"
                . str_replace("\n", "\r\n", $message)
                . "\r\n.";
            $error = $this->smtp($socket, $email, 250);
        }
        $this->smtp($socket, 'QUIT', 221);
        fclose($socket);

        if ($error != '') {
            return ['status' => 'failed', 'error' => $error];
        }
        return ['status' => 'sent', 'error' => ''];
    }

    // Send one SMTP command and read the answer. Returns '' if the answer code is the expected one, else the answer.
    private function smtp($socket, $command, $expectedCode)
    {
        if ($command != '') {
            fwrite($socket, $command . "\r\n");
        }
        // The answer can take several lines: "250-..." means more lines follow, "250 ..." is the last one.
        $answer = '';
        while (($line = fgets($socket, 515)) !== false) {
            $answer = $line;
            if (substr($line, 3, 1) == ' ') {
                break;
            }
        }
        if ((int) substr($answer, 0, 3) == $expectedCode) {
            return '';
        }
        return 'Mail server: ' . trim($answer);
    }

    // ============ Pages ============

    // GET admin-coupon-reminders
    public function index()
    {
        Auth::requireRole('admin');
        // The variables used by the view, then the view itself
        $title = 'Email reminders | SKYDROP Admin';
        $reminders = $this->listReminders();
        $waiting = count($this->listDue());
        $simulated = $this->mailSettings() == null;
        require VIEW_PATH . '/admin/coupon-reminders.php';
    }

    // POST admin-coupon-reminders-send: the same work as the daily task, on demand.
    public function send()
    {
        Auth::requireRole('admin');
        Csrf::check();
        $counts = $this->sendDue();
        if ($counts['total'] == 0) {
            flash('success', 'No reminder to send: every customer was already told about the coupons that end soon.');
        } else {
            $text = $counts['total'] . ' reminder(s): ' . $counts['sent'] . ' sent, ' . $counts['simulated'] . ' simulated, '
                . $counts['failed'] . ' failed.';
            if ($counts['failed'] > 0) {
                flash('error', $text);
            } else {
                flash('success', $text);
            }
        }
        $this->redirect(route('admin-coupon-reminders'));
    }
}
