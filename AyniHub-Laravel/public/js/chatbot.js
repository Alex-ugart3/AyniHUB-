(function () {
  "use strict";
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "";
  const BASE = document.querySelector('meta[name="base-url"]')?.content || "";
  const UI = {
    es: { title: "Asistente AyniHub", open: "Abrir asistente virtual", close: "Cerrar asistente", ph: "Escribe tu pregunta…", send: "Enviar", hello: "¡Hola! Soy el asistente de AyniHub. ¿En qué te ayudo?", err: "No pude responder ahora. Inténtalo de nuevo en un momento.", typing: "Escribiendo…", unit: { kilo: "kilo", unidad: "unidad", arroba: "arroba" } },
    qu: { title: "AyniHub yanapaq", open: "Yanapaqta kkichay", close: "Yanapaqta wisq'ay", ph: "Tapuyniykita qillqay…", send: "Kachay", hello: "¡Allillanchu! Ñuqa AyniHub yanapaqniyki kani. ¿Imaynata yanapayman?", err: "Kunanqa mana kutichiyta atirqanichu. Huk kutita ruway.", typing: "Qillqachkan…", unit: { kilo: "kilo", unidad: "huk", arroba: "arroba" } },
  };
  const lang = () => { try { return localStorage.getItem("ayni_lang") === "qu" ? "qu" : "es"; } catch (e) { return "es"; } };
  const L = () => UI[lang()];
  const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; };

  let panel, list, input, fab, started = false, busy = false;

  function build() {
    fab = el("button", "chat-fab"); fab.type = "button"; fab.textContent = "💬";
    panel = el("section", "chat-panel"); panel.hidden = true; panel.setAttribute("role", "dialog");
    const head = el("header", "chat-head");
    const title = el("strong", "", ""); title.id = "chatTitle";
    const closeBtn = el("button", "chat-close", "×"); closeBtn.type = "button";
    head.append(title, closeBtn);
    list = el("div", "chat-list"); list.setAttribute("aria-live", "polite");
    const chips = el("div", "chat-chips"); chips.id = "chatChips";
    const form = el("form", "chat-form");
    input = el("input"); input.type = "text"; input.maxLength = 200; input.autocomplete = "off";
    const send = el("button", "chat-send"); send.type = "submit";
    form.append(input, send);
    panel.append(head, list, chips, form);
    panel.setAttribute("aria-labelledby", "chatTitle");
    document.body.append(fab, panel);

    const paint = () => { const u = L(); title.textContent = u.title; input.placeholder = u.ph; input.setAttribute("aria-label", u.ph); send.textContent = u.send; closeBtn.setAttribute("aria-label", u.close); fab.setAttribute("aria-label", u.open); fab.title = u.open; };
    paint();
    new MutationObserver(paint).observe(document.documentElement, { attributes: true, attributeFilter: ["lang"] });

    fab.addEventListener("click", () => toggle(true));
    closeBtn.addEventListener("click", () => toggle(false));
    panel.addEventListener("keydown", (e) => { if (e.key === "Escape") toggle(false); });
    form.addEventListener("submit", (e) => { e.preventDefault(); ask(input.value); });
    document.querySelectorAll("[data-open-chat]").forEach((b) => b.addEventListener("click", (e) => { e.preventDefault(); toggle(true); }));
  }

  function toggle(open) {
    panel.hidden = !open; fab.hidden = open;
    if (open) {
      if (!started) { started = true; bot(L().hello); ask(null); }
      input.focus();
    } else fab.focus();
  }

  function bubble(text, who) {
    const b = el("div", "chat-msg " + who, text); list.append(b); list.scrollTop = list.scrollHeight; return b;
  }
  const bot = (t) => bubble(t, "bot");

  function productList(products) {
    const ul = el("ul", "chat-products");
    products.forEach((p) => {
      const li = el("li");
      li.append(el("span", "", p.name), el("strong", "", "S/ " + p.price + " / " + (L().unit[p.unit] || p.unit)));
      ul.append(li);
    });
    list.append(ul); list.scrollTop = list.scrollHeight;
  }

  function chips(items) {
    const box = document.getElementById("chatChips"); box.replaceChildren();
    (items || []).forEach((t) => { const c = el("button", "chat-chip", t); c.type = "button"; c.addEventListener("click", () => ask(t)); box.append(c); });
  }

  async function ask(text) {
    if (busy) return;
    const first = text === null;
    if (!first) { text = (text || "").trim(); if (!text) return; bubble(text, "user"); input.value = ""; }
    busy = true;
    const wait = bubble(L().typing, "bot typing");
    try {
      const res = await fetch(BASE + "/chatbot", {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": csrf },
        body: JSON.stringify({ message: first ? "ayuda" : text, lang: lang() }),
      });
      if (!res.ok) throw new Error(String(res.status));
      const data = await res.json();
      wait.remove();
      if (!first) { bot(data.reply); if (data.products?.length) productList(data.products); }
      chips(data.suggestions);
    } catch (e) {
      wait.remove(); if (!first) bot(L().err);
    } finally { busy = false; }
  }

  document.addEventListener("DOMContentLoaded", build);
})();
