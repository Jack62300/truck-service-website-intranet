import { Controller } from "@hotwired/stimulus";

/*
  Calendrier simple (sans FullCalendar)
  - Vue semaine / mois
  - Chargement AJAX
*/
console.log('calendar_controller FILE LOADED');
export default class extends Controller {
  static values = {
    url: String
  };

  connect() {
    this.currentDate = new Date();
    this.view = "week";
    this.load();
  }

  week() {
    this.view = "week";
    this.load();
  }

  month() {
    this.view = "month";
    this.load();
  }

  async load() {
    const { start, end } = this.getRange();
    const response = await fetch(
      `${this.urlValue}?start=${start.toISOString()}&end=${end.toISOString()}`
    );
    const events = await response.json();
    this.render(events, start, end);
  }

  getRange() {
    const d = new Date(this.currentDate);

    if (this.view === "month") {
      const start = new Date(d.getFullYear(), d.getMonth(), 1);
      const end = new Date(d.getFullYear(), d.getMonth() + 1, 0, 23, 59, 59);
      return { start, end };
    }

    // semaine (lundi -> dimanche)
    const day = d.getDay() || 7;
    const start = new Date(d);
    start.setDate(d.getDate() - day + 1);
    start.setHours(0, 0, 0, 0);

    const end = new Date(start);
    end.setDate(start.getDate() + 6);
    end.setHours(23, 59, 59, 999);

    return { start, end };
  }

  render(events, start, end) {
    this.element.innerHTML = `
      <div class="mb-2">
        <strong>Période :</strong>
        ${start.toLocaleDateString()} → ${end.toLocaleDateString()}
      </div>
      <div class="calendar-grid">
        ${events.map(e => `
          <div class="calendar-event" style="border-left: 6px solid ${e.backgroundColor}">
            <div><strong>${e.title}</strong></div>
            <div>${new Date(e.start).toLocaleString()} → ${new Date(e.end).toLocaleString()}</div>
          </div>
        `).join("") || '<div class="text-muted">Aucun créneau</div>'}
      </div>
    `;
  }
}
