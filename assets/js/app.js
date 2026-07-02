/* Kasirku — script global kecil yang dipakai di semua halaman */
document.addEventListener('DOMContentLoaded', function () {
  // Notifikasi flash otomatis hilang setelah beberapa detik
  document.querySelectorAll('.app-alert').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity .4s ease';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 400);
    }, 3500);
  });
});
