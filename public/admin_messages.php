<?php
// Messages sent through the contact page
require_once 'admin_auth.php';
require_once dirname(__DIR__) . '/includes/booking.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_once dirname(__DIR__) . '/includes/mailer.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = ['id' => (int)($_POST['id'] ?? 0)];

    if (isset($_POST['send_reply'])) {
        $reply = trim($_POST['reply'] ?? '');

        if (strlen($reply) < 2 || strlen($reply) > 4000) {
            flashAndGo('admin_messages.php', 'Please write a reply of 2 to 4,000 characters.', 'error');
        }

        $m = query('SELECT * FROM contact_messages WHERE message_id = :id', $id)->fetch();

        if (!$m) {
            flashAndGo('admin_messages.php', 'That message no longer exists.', 'error');
        }

        try {
            query(
                'UPDATE contact_messages
                 SET reply = :reply, replied_at = :at, replied_by = :admin, is_read = 1
                 WHERE message_id = :id',
                ['reply' => $reply, 'at' => date('Y-m-d H:i:s'), 'admin' => (int)$_SESSION['user_id'], 'id' => $id['id']]
            );
        } catch (PDOException $problem) {
            error_log($problem->getMessage());
            flashAndGo('admin_messages.php', 'The reply could not be saved. Run lunar_update8.sql in HeidiSQL first.', 'error');
        }

        // Find the customer's account: by the saved user, otherwise by the email address
        $userId = (int)($m['user_id'] ?? 0);

        if (!$userId) {
            $userId = (int)query(
                "SELECT user_id FROM users WHERE email = :email AND role = 'customer'",
                ['email' => strtolower($m['email'])]
            )->fetchColumn();
        }

        notifyUser(
            $userId, 'message', 'Lunar replied to your message',
            'Your message "' . $m['subject'] . "\":\n\n" . $reply,
            'notifications.php'
        );

        $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $emailed = sendMail(
            $m['email'], 'Re: ' . $m['subject'],
            '<div style="font-family:Arial,sans-serif;max-width:480px"><h2 style="color:#1E0427">Reply from Lunar</h2>'
            . '<p>Hi ' . $e($m['fullname']) . ',</p><p>' . nl2br($e($reply)) . '</p>'
            . '<hr><p style="color:#777;font-size:12px">Your message: ' . nl2br($e($m['message'])) . '</p></div>'
        );

        flashAndGo(
            'admin_messages.php',
            'Reply sent.' . ($userId ? ' The customer was notified.' : ' This sender has no account, so there is no notification.')
            . ($emailed ? ' A copy was emailed.' : '')
        );
    }

    if (isset($_POST['delete'])) {
        query('DELETE FROM contact_messages WHERE message_id = :id', $id);
        flashAndGo('admin_messages.php', 'Message deleted.');
    }

    query('UPDATE contact_messages SET is_read = 1 - is_read WHERE message_id = :id', $id);
    flashAndGo('admin_messages.php', 'Message updated.');
}

$messages = query('SELECT * FROM contact_messages ORDER BY message_id DESC LIMIT 200')->fetchAll();
$unread = (int)query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();

adminHeader('Messages', 'Sent through the contact page');
?>
<style>
.reply-box { margin: 10px 0; padding: 10px 14px; border-left: 3px solid #16e6ff; background: #f3fcfe; border-radius: 4px; }
.reply-box b { font-size: 11px; color: #078da4; }
.reply-form { margin: 12px 0 0; }
.reply-form[hidden] { display: none; }
.reply-form textarea { display: block; width: 100%; margin: 10px 0; padding: 10px; border: 1px solid #d8cfe0; border-radius: 6px; font: inherit; font-size: 13px; resize: vertical; }
</style>

<section class="panel">
    <h2>Inbox (<?= $unread ?> unread)</h2>
    <p>The newest 200 messages are shown.</p>

    <?php if (!$messages): ?><p>No messages yet.</p><?php endif; ?>

    <?php foreach ($messages as $m): ?>
        <article class="message <?= $m['is_read'] ? '' : 'unread' ?>">
            <strong><?= e($m['subject']) ?></strong>
            <small><?= e($m['fullname']) ?> · <?= e($m['email']) ?> ·
                <?= e(date('M d, Y h:i A', strtotime($m['created_at']))) ?></small>
            <p><?= e($m['message']) ?></p>
            <?php if (!empty($m['reply'])): ?>
                <div class="reply-box">
                    <b>Your reply · <?= e(date('M d, Y h:i A', strtotime($m['replied_at']))) ?></b>
                    <p><?= e($m['reply']) ?></p>
                </div>
            <?php endif; ?>
            <div class="row-actions">
                <button type="button" class="btn light" onclick="var f=document.getElementById('reply-<?= (int)$m['message_id'] ?>');f.hidden=!f.hidden;if(!f.hidden)f.querySelector('textarea').focus();"><?= empty($m['reply']) ? 'Reply' : 'Reply again' ?></button>
                <form method="POST">
                    <input type="hidden" name="id" value="<?= (int)$m['message_id'] ?>">
                    <button type="submit" name="toggle" class="btn light"><?= $m['is_read'] ? 'Mark unread' : 'Mark read' ?></button>
                </form>
                <form method="POST" onsubmit="return confirm('Delete this message?');">
                    <input type="hidden" name="id" value="<?= (int)$m['message_id'] ?>">
                    <button type="submit" name="delete" class="btn danger">Delete</button>
                </form>
            </div>
            <form method="POST" class="reply-form" id="reply-<?= (int)$m['message_id'] ?>" hidden>
                <input type="hidden" name="id" value="<?= (int)$m['message_id'] ?>">
                <textarea name="reply" rows="4" maxlength="4000" required placeholder="Write your reply. The customer will see it under the bell icon."></textarea>
                <button type="submit" name="send_reply" class="btn">Send reply</button>
            </form>
        </article>
    <?php endforeach; ?>
</section>
<?php adminFooter(); ?>