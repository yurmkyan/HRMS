    </div>
  </div>
</div>
<script>
  (() => {
    const toggle = document.querySelector('.menu-toggle');
    const sidebar = document.querySelector('#main-sidebar');
    const closeTargets = document.querySelectorAll('[data-sidebar-close], .sidebar a');
    if (toggle && sidebar) {
      const setOpen = (open) => {
        document.body.classList.toggle('sidebar-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      };
      toggle.addEventListener('click', () => setOpen(!document.body.classList.contains('sidebar-open')));
      closeTargets.forEach((target) => target.addEventListener('click', () => setOpen(false)));
      document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setOpen(false); });
    }

    document.querySelectorAll('.alert').forEach((alert) => {
      const close = document.createElement('button');
      close.type = 'button';
      close.className = 'alert-close';
      close.setAttribute('aria-label', 'Close');
      close.innerHTML = '&times;';
      close.addEventListener('click', () => alert.remove());
      alert.appendChild(close);
      if (alert.classList.contains('alert-success') || alert.classList.contains('alert-warning')) {
        setTimeout(() => {
          alert.classList.add('alert-hide');
          setTimeout(() => alert.remove(), 400);
        }, 6000);
      }
    });
  })();
</script>
</body>
</html>