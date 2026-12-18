// Asks "Are you sure?" before any Logout link ends the session.
(function () {
    var css = '.lx-modal{position:fixed;inset:0;z-index:99999;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(10,0,16,.72);font-family:Montserrat,Arial,sans-serif}'
        + '.lx-modal.open{display:flex}'
        + '.lx-box{width:100%;max-width:380px;padding:28px 26px;border-radius:14px;background:#1E0427;color:#eaf2ff;border:1px solid rgba(22,230,255,.45);box-shadow:0 20px 60px rgba(0,0,0,.5);text-align:center}'
        + '.lx-box h3{margin:0 0 10px;font-size:18px;letter-spacing:1px}'
        + '.lx-box p{margin:0 0 22px;font-size:13px;line-height:1.6;color:#c9c0d3}'
        + '.lx-actions{display:flex;gap:10px;justify-content:center}'
        + '.lx-actions button,.lx-actions a{flex:1;padding:11px 14px;border-radius:8px;font:600 12px Montserrat,Arial,sans-serif;letter-spacing:1px;cursor:pointer;text-decoration:none;text-align:center;border:1px solid #16e6ff}'
        + '.lx-cancel{background:transparent;color:#16e6ff}'
        + '.lx-confirm{background:#16e6ff;color:#1E0427}';
    var style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);

    var modal = document.createElement('div');
    modal.className = 'lx-modal';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-labelledby', 'lxLogoutTitle');
    modal.innerHTML = '<div class="lx-box"><h3 id="lxLogoutTitle">LOG OUT?</h3>'
        + '<p>Are you sure you want to log out of LUNAR?</p>'
        + '<div class="lx-actions"><button type="button" class="lx-cancel">STAY LOGGED IN</button>'
        + '<a class="lx-confirm" href="#">YES, LOG OUT</a></div></div>';
    document.body.appendChild(modal);

    var confirmLink = modal.querySelector('.lx-confirm');
    var cancelBtn = modal.querySelector('.lx-cancel');

    function close() { modal.classList.remove('open'); }

    document.addEventListener('click', function (event) {
        var link = event.target.closest ? event.target.closest('a[href$="logout.php"]') : null;

        if (!link || modal.contains(link)) { return; }

        event.preventDefault();
        confirmLink.href = link.getAttribute('href');
        modal.classList.add('open');
        cancelBtn.focus();
    });

    cancelBtn.addEventListener('click', close);
    modal.addEventListener('click', function (event) { if (event.target === modal) { close(); } });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape') { close(); } });
})();
