import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
  autoSubmit(event) {
    const form = event.currentTarget.closest("form");
    if (!form) return;
    // évite de spam si un champ texte est en cours de frappe
    if (event.target && event.target.tagName === "INPUT" && event.target.type === "text") return;
    form.requestSubmit();
  }
}
