<?php
// The top bar of every customer page. Change it here and it changes everywhere.
require_once __DIR__ . '/notifications.php';

function userNav($active = '', array $options = [])
{
    $links = [
        'home' => ['homepage.php', 'HOME'],
        'about' => ['about.php', 'ABOUT'],
        'services' => ['services.php', 'SERVICES'],
        'events' => ['events.php', 'EVENTS'],
        'contact' => ['contact.php', 'CONTACT'],
    ];
    $role = $_SESSION['role'] ?? '';
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $isCustomer = $userId > 0 && $role === 'customer';

    // Staff and administrators get a shortcut back to their own screens
    if ($role === 'admin') {
        $links['staff'] = ['admin_dashboard.php', 'DASHBOARD'];
    } elseif ($role === 'staff') {
        $links['staff'] = ['pos.php', 'POS'];
    }

    $unread = $isCustomer ? unreadNotifications($userId) : 0;
    $latest = $isCustomer ? latestNotifications($userId, 5) : [];
    $icons = ['reservation' => 'fa-calendar-check', 'food_order' => 'fa-utensils', 'ticket' => 'fa-ticket', 'message' => 'fa-envelope'];
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    ?>
<header class="lx-nav">
    <a class="lx-brand" href="homepage.php"><img src="../assets/img/logonobg_trim.png" alt="Lunar"></a>
    <button class="lx-toggle" type="button" aria-label="Toggle navigation"><i class="fa-solid fa-bars"></i></button>
    <nav class="lx-links">
        <?php foreach ($links as $key => [$href, $label]): ?>
            <a href="<?= $href ?>"<?= $key === $active ? ' class="active" aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
        <?php if (!empty($options['cta'])): ?>
            <a class="lx-cta" href="<?= $h($options['cta'][1]) ?>"><?= $h($options['cta'][0]) ?> <i class="fa-solid fa-arrow-right"></i></a>
        <?php endif; ?>
    </nav>
    <div class="lx-actions">
        <?php if ($isCustomer): ?>
            <div class="lx-bell-wrap">
                <button class="lx-bell" type="button" aria-label="Notifications" aria-expanded="false" aria-haspopup="true" title="Notifications">
                    <i class="fa-solid fa-bell"></i>
                    <span class="lx-badge"<?= $unread ? '' : ' hidden' ?>><?= $unread > 9 ? '9+' : $unread ?></span>
                </button>
                <div class="lx-drop" hidden>
                    <div class="lx-drop-head"><strong>Notifications</strong><a href="notifications.php">View all</a></div>
                    <?php if (!$latest): ?>
                        <p class="lx-empty">You have no notifications yet.</p>
                    <?php endif; ?>
                    <?php foreach ($latest as $n): ?>
                        <a class="lx-item<?= $n['is_read'] ? '' : ' unread' ?>" href="notifications.php#n<?= (int)$n['notification_id'] ?>">
                            <i class="fa-solid <?= $icons[$n['type']] ?? 'fa-bell' ?>"></i>
                            <span><b><?= $h($n['title']) ?></b>
                                <em><?= $h(mb_strimwidth($n['body'], 0, 90, '…')) ?></em>
                                <small><?= $h(timeAgo($n['created_at'])) ?></small></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        <a class="lx-profile<?= $active === 'profile' ? ' active' : '' ?>" href="profile.php" aria-label="My profile" title="My profile">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
        </a>
    </div>
</header>
<script>
(function () {
    var nav = document.querySelector('.lx-nav');
    if (!nav) return;
    var toggle = nav.querySelector('.lx-toggle'), links = nav.querySelector('.lx-links');
    toggle.addEventListener('click', function () { links.classList.toggle('open'); });

    var bell = nav.querySelector('.lx-bell'), drop = nav.querySelector('.lx-drop'), badge = nav.querySelector('.lx-badge');
    if (!bell) return;
    function close() { drop.hidden = true; bell.setAttribute('aria-expanded', 'false'); }
    bell.addEventListener('click', function (e) {
        e.stopPropagation();
        drop.hidden = !drop.hidden;
        bell.setAttribute('aria-expanded', String(!drop.hidden));
    });
    document.addEventListener('click', function (e) { if (!drop.contains(e.target)) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

    // Check for new notifications every 30 seconds
    setInterval(function () {
        fetch('notifications.php?count=1', {credentials: 'same-origin'})
            .then(function (r) { return r.json(); })
            .then(function (d) {
                var n = d.unread || 0;
                badge.hidden = n < 1;
                badge.textContent = n > 9 ? '9+' : n;
            }).catch(function () {});
    }, 30000);
})();
</script>
    <?php
}
