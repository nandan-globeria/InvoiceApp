/**
 * Invoice create/edit form behaviour:
 *  - item autocomplete (calls /api/items/search)
 *  - dynamic add/remove line rows
 *  - live totals preview (calls /api/invoices/calculate) — purely a UI
 *    convenience; the server recomputes everything authoritatively on save.
 */
(function () {
  const form = document.getElementById('invoice-form');
  if (!form) return;

  const rowsBody = document.getElementById('item-rows');
  const addRowBtn = document.getElementById('add-row-btn');
  const rowTemplate = document.getElementById('item-row-template');
  const customerSelect = document.getElementById('customer_id');
  let rowSeq = 0;

  function csrfToken() {
    return form.querySelector('input[name="csrf_token"]').value;
  }

  function addRow(prefill) {
    rowSeq++;
    const tr = rowTemplate.content.cloneNode(true).querySelector('tr');
    tr.dataset.rowId = rowSeq;
    rowsBody.appendChild(tr);

    const searchInput = tr.querySelector('.item-search-input');
    const resultsBox = tr.querySelector('.item-autocomplete-results');
    const itemIdInput = tr.querySelector('input[name="item_id[]"]');
    const hsnCell = tr.querySelector('.hsn-cell');
    const unitCell = tr.querySelector('.unit-cell');
    const gstCell = tr.querySelector('.gst-cell');
    const rateInput = tr.querySelector('input[name="rate[]"]');
    const qtyInput = tr.querySelector('input[name="quantity[]"]');
    const discInput = tr.querySelector('input[name="discount_amount[]"]');
    const removeBtn = tr.querySelector('.remove-row-btn');

    if (prefill) {
      searchInput.value = prefill.item_name + ' (' + prefill.item_code + ')';
      itemIdInput.value = prefill.item_id;
      hsnCell.textContent = prefill.hsn_sac || '';
      unitCell.textContent = prefill.unit;
      gstCell.textContent = prefill.gst_rate + '%';
      rateInput.value = prefill.rate;
      qtyInput.value = prefill.quantity;
      discInput.value = prefill.discount_amount || 0;
    }

    let debounceTimer;
    searchInput.addEventListener('input', () => {
      itemIdInput.value = '';
      clearTimeout(debounceTimer);
      const q = searchInput.value.trim();
      debounceTimer = setTimeout(() => {
        fetch('/api/items/search?q=' + encodeURIComponent(q))
          .then(r => r.json())
          .then(data => {
            resultsBox.innerHTML = '';
            (data.results || []).forEach(item => {
              const div = document.createElement('div');
              div.textContent = item.item_code + ' — ' + item.name + ' (₹' + item.price + ', GST ' + item.gst_rate + '%)';
              div.addEventListener('click', () => {
                searchInput.value = item.name + ' (' + item.item_code + ')';
                itemIdInput.value = item.id;
                hsnCell.textContent = item.hsn_sac || '';
                unitCell.textContent = item.unit;
                gstCell.textContent = item.gst_rate + '%';
                if (!rateInput.value) rateInput.value = item.price;
                if (!qtyInput.value) qtyInput.value = 1;
                resultsBox.innerHTML = '';
                resultsBox.style.display = 'none';
                recalculate();
              });
              resultsBox.appendChild(div);
            });
            resultsBox.style.display = (data.results || []).length ? 'block' : 'none';
          });
      }, 200);
    });

    document.addEventListener('click', (e) => {
      if (!tr.contains(e.target)) resultsBox.style.display = 'none';
    });

    [rateInput, qtyInput, discInput].forEach(el => el.addEventListener('input', recalculate));
    removeBtn.addEventListener('click', () => { tr.remove(); recalculate(); });
  }

  addRowBtn.addEventListener('click', () => addRow(null));

  function recalculate() {
    const rows = Array.from(rowsBody.querySelectorAll('tr'));
    const itemIds = rows.map(r => r.querySelector('input[name="item_id[]"]').value);
    if (!itemIds.some(v => v)) {
      renderTotals({ subtotal: 0, discount_total: 0, taxable_total: 0, cgst_total: 0, sgst_total: 0, igst_total: 0, grand_total: 0 });
      return;
    }

    const body = new URLSearchParams();
    body.append('csrf_token', csrfToken());
    body.append('customer_id', customerSelect.value);
    rows.forEach(r => {
      body.append('item_id[]', r.querySelector('input[name="item_id[]"]').value);
      body.append('rate[]', r.querySelector('input[name="rate[]"]').value || 0);
      body.append('quantity[]', r.querySelector('input[name="quantity[]"]').value || 0);
      body.append('discount_amount[]', r.querySelector('input[name="discount_amount[]"]').value || 0);
    });

    fetch('/api/invoices/calculate', { method: 'POST', body })
      .then(r => r.json())
      .then(renderTotals);
  }

  function renderTotals(t) {
    const fmt = n => Number(n || 0).toFixed(2);
    document.getElementById('t-subtotal').textContent = '₹' + fmt(t.subtotal);
    document.getElementById('t-discount').textContent = '₹' + fmt(t.discount_total);
    document.getElementById('t-taxable').textContent = '₹' + fmt(t.taxable_total);
    document.getElementById('t-cgst').textContent = '₹' + fmt(t.cgst_total);
    document.getElementById('t-sgst').textContent = '₹' + fmt(t.sgst_total);
    document.getElementById('t-igst').textContent = '₹' + fmt(t.igst_total);
    document.getElementById('t-grand').textContent = '₹' + fmt(t.grand_total);
  }

  customerSelect.addEventListener('change', recalculate);

  // Expose for the view's inline init script (create mode adds one blank row;
  // edit mode adds one prefilled row per existing invoice_item).
  window.__invoiceAddRow = addRow;
  window.__invoiceRecalculate = recalculate;
})();
