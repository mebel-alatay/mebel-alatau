  </div><!-- /.content -->
</div><!-- /.main -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Hamburger sidebar
(function() {
  var btn     = document.getElementById('hamburger');
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sbOverlay');
  if (!btn) return;
  function open()  { sidebar.classList.add('open');    overlay.classList.add('open'); }
  function close() { sidebar.classList.remove('open'); overlay.classList.remove('open'); }
  btn.addEventListener('click', function() {
    sidebar.classList.contains('open') ? close() : open();
  });
  overlay.addEventListener('click', close);
  sidebar.querySelectorAll('.sb-link, .cat-tab').forEach(function(link) {
    link.addEventListener('click', function() {
      if (window.innerWidth <= 768) close();
    });
  });
})();

// Live image preview on file input change
document.querySelectorAll('.upload-area').forEach(function(area) {
  const input   = area.querySelector('input[type=file]');
  const preview = area.querySelector('.upload-preview');
  if (!input || !preview) return;
  input.addEventListener('change', function() {
    if (this.files && this.files[0]) {
      preview.src = URL.createObjectURL(this.files[0]);
      preview.style.display = 'block';
      area.querySelector('.ua-icon') && (area.querySelector('.ua-icon').style.display = 'none');
      area.querySelector('.ua-text') && (area.querySelector('.ua-text').style.display = 'none');
      area.querySelector('.ua-hint') && (area.querySelector('.ua-hint').style.display = 'none');
    }
  });
});

// Color checkbox toggle with per-color highlight
(function() {
  function hexToRgba(hex, a) {
    if (!hex || hex.length < 7) return null;
    var r = parseInt(hex.slice(1,3),16);
    var g = parseInt(hex.slice(3,5),16);
    var b = parseInt(hex.slice(5,7),16);
    return 'rgba('+r+','+g+','+b+','+a+')';
  }

  function applyColor(item, checked) {
    var hex  = item.dataset.color || '';
    var tick = item.querySelector('.c-tick');
    var ph   = item.querySelector('.c-ph');
    item.classList.toggle('is-checked', checked);
    if (checked && hex) {
      item.style.borderColor = hex;
      item.style.background  = hexToRgba(hex, 0.13);
      if (tick) tick.style.background = hex;
      if (ph)   { ph.style.background = hexToRgba(hex, 0.13); ph.style.color = hex; }
    } else {
      item.style.borderColor = '';
      item.style.background  = '';
      if (tick) tick.style.background = '';
      if (ph)   { ph.style.background = ''; ph.style.color = ''; }
    }
  }

  document.querySelectorAll('.color-check-item').forEach(function(item) {
    var input = item.querySelector('input[type=checkbox]');
    if (!input) return;
    item.addEventListener('click', function() {
      setTimeout(function() { applyColor(item, input.checked); }, 0);
    });
  });
})();

// Delete confirm
document.querySelectorAll('.btn-delete').forEach(function(btn) {
  btn.addEventListener('click', function(e) {
    if (!confirm('Удалить запись? Это действие нельзя отменить.')) e.preventDefault();
  });
});
</script>
</body>
</html>
