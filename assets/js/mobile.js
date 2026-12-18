// Small helpers for phones and tablets
(function () {
    // Menu button for the simple top bar (booking and profile pages)
    document.querySelectorAll('.navbar').forEach(function (bar) {
        const nav = bar.querySelector(':scope > nav');

        if (!nav || bar.querySelector('.nav-buttons')) return;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'nav-toggle';
        button.textContent = '☰';
        button.setAttribute('aria-label', 'Toggle navigation');
        button.setAttribute('aria-expanded', 'false');

        button.addEventListener('click', function () {
            const open = nav.classList.toggle('open');
            button.setAttribute('aria-expanded', String(open));
        });

        bar.classList.add('has-toggle');
        bar.insertBefore(button, nav);
    });

    // Tap outside the admin sidebar to close it
    document.addEventListener('click', function (event) {
        const sidebar = document.querySelector('.sidebar.show');

        if (sidebar && !sidebar.contains(event.target) &&
            !event.target.closest('.menu-toggle')) {
            sidebar.classList.remove('show');
        }
    });

    // Shrink floor plans to fit the screen (saved positions do not change)
    function fitFloorPlans() {
        if (!window.Konva) return;

        Konva.stages.forEach(function (stage) {
            const box = stage.container();
            const available = box.parentElement.clientWidth - 12;

            if (available <= 0) return;

            const scale = Math.min(1, available / 900);

            stage.size({ width: 900 * scale, height: 620 * scale });
            stage.scale({ x: scale, y: scale });
            box.style.width = 900 * scale + 'px';
            box.style.height = 620 * scale + 'px';
            box.style.margin = '0 auto';
        });
    }

    window.addEventListener('load', fitFloorPlans);
    window.addEventListener('resize', fitFloorPlans);
    fitFloorPlans();
})();
