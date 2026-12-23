/* Member 4 — AJAX / JSON warranty search for the PHP/MySQL customer module. */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
  const search = document.getElementById('warrantySearch');
  const tbody = document.getElementById('warrantyRows');
  const empty = document.getElementById('warrantyEmpty');

  // This script also loads on other customer pages; leave them unchanged.
  if (!search || !tbody || !empty) return;

  let request = null;
  let timeout = null;
  let sequence = 0;

  function addCell(row, content) {
    const cell = document.createElement('td');
    cell.textContent = String(content);
    row.appendChild(cell);
    return cell;
  }

  function render(warranties) {
    const fragment = document.createDocumentFragment();
    for (const warranty of warranties) {
      const row = document.createElement('tr');
      addCell(row, warranty.product);
      addCell(row, warranty.serial_number);
      addCell(row, warranty.purchased);
      addCell(row, warranty.expires);
      const statusCell = document.createElement('td');
      const badge = document.createElement('span');
      const statusClass = warranty.status === 'Active' ? 'badge-active'
        : warranty.status === 'Expiring Soon' ? 'badge-expiring' : 'badge-expired';
      badge.className = 'badge ' + statusClass;
      badge.textContent = warranty.status;
      statusCell.appendChild(badge);
      row.appendChild(statusCell);
      const actionCell = document.createElement('td');
      actionCell.className = 'customer-table-actions';
      if (warranty.eligible) {
        const link = document.createElement('a');
        link.className = 'btn btn-small';
        link.href = 'index.php?page=customer_submit_claim&warranty=' + encodeURIComponent(warranty.warranty_id);
        link.textContent = 'Submit claim';
        actionCell.appendChild(link);
      } else {
        const span = document.createElement('span');
        span.className = 'customer-meta';
        span.textContent = 'Not eligible';
        actionCell.appendChild(span);
      }
      row.appendChild(actionCell);
      fragment.appendChild(row);
    }
    tbody.replaceChildren(fragment);
    empty.hidden = warranties.length !== 0;
    empty.textContent = search.value.trim() ? 'No matching warranties.' : 'No registered warranties found.';
  }

  async function runSearch() {
    if (request) request.abort();
    request = new AbortController();
    const mySequence = ++sequence;
    const query = search.value.trim();
    try {
      const response = await fetch('index.php?page=customer_warranty_search&q=' + encodeURIComponent(query), {
        method: 'GET',
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' },
        signal: request.signal
      });
      if (!response.ok) throw new Error('HTTP ' + response.status);
      const result = await response.json();
      if (!Array.isArray(result.warranties)) throw new Error('Unexpected response');
      if (mySequence === sequence) render(result.warranties);
    } catch (error) {
      if (error.name === 'AbortError' || mySequence !== sequence) return;
      // Failure leaves the last successful table visible; tell user instead of replacing it.
      empty.hidden = false;
      empty.textContent = 'Search could not load. Please refresh or try again.';
    }
  }

  search.addEventListener('input', () => {
    clearTimeout(timeout);
    timeout = setTimeout(runSearch, 200);
  });
});
