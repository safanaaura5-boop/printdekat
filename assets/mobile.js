// Mengisi label kolom pada tabel agar tampil rapi sebagai kartu di layar HP.
(function () {
  function labelTables() {
    document.querySelectorAll('table').forEach(function (table) {
      var headRow = table.querySelector('thead tr');
      if (!headRow) return;
      var heads = [];
      Array.prototype.forEach.call(headRow.children, function (th) {
        var span = parseInt(th.getAttribute('colspan') || '1', 10);
        for (var i = 0; i < span; i++) heads.push((th.textContent || '').trim());
      });
      table.querySelectorAll('tbody tr').forEach(function (tr) {
        var col = 0;
        Array.prototype.forEach.call(tr.children, function (cell) {
          var span = parseInt(cell.getAttribute('colspan') || '1', 10);
          if (span === 1 && heads[col] && !cell.hasAttribute('data-label')) cell.setAttribute('data-label', heads[col]);
          col += span;
        });
      });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', labelTables);
  else labelTables();
})();
