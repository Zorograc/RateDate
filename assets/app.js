document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-chart]').forEach((chart) => {
    const rows = JSON.parse(chart.dataset.chart || '[]');
    chart.innerHTML = '';

    if (!rows.length) {
      chart.innerHTML = '<p class="muted">Za graf se ni dovolj javnih podatkov.</p>';
      return;
    }

    const max = 10;
    rows.forEach((row) => {
      const item = document.createElement('div');
      const bar = document.createElement('div');
      const label = document.createElement('small');
      const average = Number(row.average_rating);
      const hasData = Number(row.total) > 0 && !Number.isNaN(average);
      const date = new Date(`${row.rating_date}T00:00:00`);
      const day = String(date.getDate()).padStart(2, '0');
      const month = String(date.getMonth() + 1).padStart(2, '0');

      item.className = 'chart-item';
      bar.className = `chart-bar${hasData ? '' : ' empty'}`;
      bar.style.height = hasData ? `${Math.max(8, (average / max) * 100)}%` : '8%';
      bar.title = hasData ? `${row.rating_date}: ${row.average_rating}/10 (${row.total})` : `${row.rating_date}: ni javnih ocen`;
      bar.innerHTML = `<span>${hasData ? row.average_rating : '-'}</span>`;
      label.textContent = `${day}. ${month}.`;

      item.appendChild(bar);
      item.appendChild(label);
      chart.appendChild(item);
    });
  });

  const addEventButton = document.querySelector('[data-add-event]');
  const events = document.querySelector('[data-events]');
  if (addEventButton && events) {
    addEventButton.addEventListener('click', () => {
      const row = document.createElement('div');
      row.className = 'event-row';
      row.innerHTML = `
        <input name="event_title[]" maxlength="120" placeholder="Naslov dogodka">
        <input name="event_description[]" maxlength="1000" placeholder="Kratek opis">
        <button class="button danger small event-remove" type="button" data-remove-event title="Odstrani dogodek" aria-label="Odstrani dogodek">
          <i class="fa-solid fa-trash" aria-hidden="true"></i>
        </button>
      `;
      events.appendChild(row);
    });

    events.addEventListener('click', (event) => {
      const removeButton = event.target.closest('[data-remove-event]');
      if (!removeButton) {
        return;
      }

      removeButton.closest('.event-row')?.remove();
    });
  }
});
