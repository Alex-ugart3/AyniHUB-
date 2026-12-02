(function () {
  "use strict";
  const A = window.AyniApp;
  if (!A) return;
  const { BASE, request, toast, t, el, money, showError } = A;

  const MAX_FOTOS = 4;
  const MAX_BYTES = 2 * 1024 * 1024;
  const TIPOS = ["image/jpeg", "image/png", "image/webp"];
  const CHINCHERO = [-13.3939, -72.0466];
  const $ = (s, r = document) => r.querySelector(s);
  const asset = (path) => BASE + "/" + path;
  const round6 = (n) => Math.round(n * 1e6) / 1e6;

  
  const googleLink = (lat, lng) => `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`;
  const googleEmbed = (lat, lng) => `https://www.google.com/maps?q=${lat},${lng}&z=16&output=embed`;

  let map = null;
  let marker = null;

 
  const zona = (() => {
    try { return JSON.parse($("#fpMapa").dataset.bounds); } catch (e) { return { lat: [-13.46, -13.33], lng: [-72.13, -71.96] }; }
  })();
  const dentro = (lat, lng) => lat >= zona.lat[0] && lat <= zona.lat[1] && lng >= zona.lng[0] && lng <= zona.lng[1];

  
  function setPoint(lat, lng, fly = false) {
    $("#fpLat").value = lat === null ? "" : round6(lat);
    $("#fpLng").value = lat === null ? "" : round6(lng);
    $("#fpCoords").textContent = lat === null ? t("coordsNone") : `${t("coordsSet")}: ${round6(lat)}, ${round6(lng)}`;
    if (!map) return;
    if (lat === null) {
      if (marker) { marker.remove(); marker = null; }
      return;
    }
    if (!marker) {
      marker = L.marker([lat, lng], { draggable: true }).addTo(map);
      marker.on("dragend", () => { const p = marker.getLatLng(); setPoint(p.lat, p.lng); });
    } else marker.setLatLng([lat, lng]);
    if (fly) map.setView([lat, lng], 16);
  }

 
  function ensureMap() {
    if (typeof L === "undefined") { $("#fpMapa").textContent = t("mapaNo"); return; }
    if (map) { map.invalidateSize(); return; }
    L.Icon.Default.imagePath = BASE + "/vendor/leaflet/images/";
    const limites = L.latLngBounds([zona.lat[0], zona.lng[0]], [zona.lat[1], zona.lng[1]]);
    // El mapa queda encerrado en Chinchero: no se puede alejar ni mover fuera de la zona.
    map = L.map("fpMapa", { maxBounds: limites, maxBoundsViscosity: 1, minZoom: 12 }).setView(CHINCHERO, 14);
    L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: '© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>',
    }).addTo(map);
    map.on("click", (e) => {
      if (!dentro(e.latlng.lat, e.latlng.lng)) return toast(t("fueraChinchero"));
      setPoint(e.latlng.lat, e.latlng.lng);
    });
  }

  /* ------------------------------------------------------------------ */
  /*  Formulario de producto                                             */
  /* ------------------------------------------------------------------ */
  let existing = []; // fotos ya guardadas {id, path}
  let selected = []; // fotos nuevas (File) aún no enviadas
  let urls = [];     // URLs temporales de vista previa (se liberan al repintar)

  function renderPreview() {
    urls.forEach((u) => URL.revokeObjectURL(u));
    urls = [];
    const box = $("#fpPreview");
    box.replaceChildren();
    const add = (src, label, onRemove, isCover) => {
      const item = el("figure", null, "foto-item");
      const img = el("img");
      img.src = src;
      img.alt = label;
      const rm = el("button", "✕", "foto-quitar");
      rm.type = "button";
      rm.setAttribute("aria-label", t("quitarFoto") + ": " + label);
      rm.addEventListener("click", onRemove);
      item.append(img, rm);
      if (isCover) item.append(el("figcaption", t("portada"), "foto-portada"));
      box.append(item);
    };
    existing.forEach((im, i) =>
      add(asset(im.path), `${t("fotoActual")} ${i + 1}`, async () => {
        if (!confirm(t("confirmQuitarFoto"))) return;
        try {
          const res = await request(`/productos/${$("#fpId").value}/imagenes/${im.id}`, "DELETE");
          existing = res.images || [];
          renderPreview();
          toast(t("toastFotoQuitada"));
          A.reloadProducts();
        } catch (err) { showError($("#formProducto"), err.message); }
      }, i === 0),
    );
    selected.forEach((file, i) => {
      const u = URL.createObjectURL(file);
      urls.push(u);
      add(u, file.name, () => { selected.splice(i, 1); renderPreview(); }, existing.length === 0 && i === 0);
    });
  }

  /** Valida tipo, peso y cantidad ANTES de subir (el servidor vuelve a validar). */
  function addFiles(fileList) {
    const f = $("#formProducto");
    showError(f, "");
    for (const file of fileList) {
      if (existing.length + selected.length >= MAX_FOTOS) return showError(f, t("maxFotos"));
      if (!TIPOS.includes(file.type)) { showError(f, t("fotoTipo")); continue; }
      if (file.size > MAX_BYTES) { showError(f, t("fotoPeso")); continue; }
      selected.push(file);
    }
    renderPreview();
  }

  function openForm(p = null) {
    const user = A.getUser();
    if (!user || user.role !== "productor") {
      toast(t("toastLoginProd"));
      location.hash = "#Login";
      return;
    }
    const f = $("#formProducto");
    f.reset();
    showError(f, "");
    $("#fpId").value = p?.id || "";
    existing = p?.images || [];
    selected = [];
    $("#fpNombre").value = p?.name || "";
    $("#fpPrecio").value = p?.price || "";
    $("#fpUnidad").value = p?.unit || "kilo";
    $("#fpUbicacion").value = p?.location || user.location || "";
    $("#fpDesc").value = p?.description || "";
    $("#fpTitulo").textContent = p ? t("editFormTitle") : t("addProdTitle");
    f.hidden = false;
    renderPreview();
    ensureMap();
    setPoint(p?.latitude ?? null, p?.longitude ?? null, true);
    if (!p?.latitude && map) map.setView(CHINCHERO, 14);
    f.scrollIntoView({ behavior: "smooth", block: "start" });
    $("#fpNombre").focus({ preventScroll: true });
  }

  function initForm() {
    const f = $("#formProducto");
    if (!f) return;
    $("#fpFotos").addEventListener("change", (e) => { addFiles(Array.from(e.target.files)); e.target.value = ""; });
    $("#btnCancelarProducto").addEventListener("click", () => { f.hidden = true; });
    $("#fpQuitarPin").addEventListener("click", () => setPoint(null));
    $("#fpMiUbicacion").addEventListener("click", () => {
      if (!navigator.geolocation) return toast(t("gpsNo"));
      navigator.geolocation.getCurrentPosition(
        (pos) => {
          if (!dentro(pos.coords.latitude, pos.coords.longitude)) return toast(t("fueraChinchero"));
          setPoint(pos.coords.latitude, pos.coords.longitude, true);
        },
        () => toast(t("gpsError")),
        { enableHighAccuracy: true, timeout: 10000 },
      );
    });
    f.addEventListener("submit", async (e) => {
      e.preventDefault();
      showError(f, "");
      const id = $("#fpId").value;
      const name = $("#fpNombre").value.trim();
      const price = parseFloat($("#fpPrecio").value);
      const place = $("#fpUbicacion").value.trim();
      if (name.length < 3) return showError(f, t("errNombre"));
      if (!(price >= 0.1)) return showError(f, t("errPrecio"));
      if (place.length < 3) return showError(f, t("errLugar"));
      if (existing.length + selected.length === 0) return showError(f, t("fotoRequerida"));

      const fd = new FormData();
      fd.append("name", name);
      fd.append("price", String(price));
      fd.append("unit", $("#fpUnidad").value);
      fd.append("location", place);
      fd.append("description", $("#fpDesc").value.trim());
      if ($("#fpLat").value !== "") { fd.append("latitude", $("#fpLat").value); fd.append("longitude", $("#fpLng").value); }
      selected.forEach((file) => fd.append("images[]", file));

      const btn = $("button[type=submit]", f);
      btn.disabled = true;
      try {
        await request(id ? "/productos/" + id : "/productos", "POST", fd);
        f.hidden = true;
        await A.reloadProducts();
        toast(id ? t("toastActualizado") : t("toastGuardado"));
      } catch (err) {
        showError(f, err.message);
      } finally {
        btn.disabled = false;
      }
    });
  }

  /* ------------------------------------------------------------------ */
  /*  Ventanas (modales)                                                 */
  /* ------------------------------------------------------------------ */
  let lastFocus = null;

  function closeModal() {
    document.querySelectorAll(".prod-overlay").forEach((n) => n.remove());
    document.removeEventListener("keydown", onKey);
    lastFocus?.focus?.();
  }
  function onKey(e) {
    if (e.key === "Escape") closeModal();
  }

  /** Crea el marco de una ventana accesible (role=dialog, Esc, clic fuera). */
  function modal(title) {
    closeModal();
    lastFocus = document.activeElement;
    const overlay = el("div", null, "modal-overlay open prod-overlay");
    const box = el("div", null, "modal modal-wide");
    box.setAttribute("role", "dialog");
    box.setAttribute("aria-modal", "true");
    const head = el("div", null, "modal-head");
    const h = el("h2", title);
    h.id = "modalTitulo";
    h.style.fontSize = "16px";
    box.setAttribute("aria-labelledby", "modalTitulo");
    const x = el("button", "✕");
    x.type = "button";
    x.setAttribute("aria-label", t("cerrar"));
    x.addEventListener("click", closeModal);
    head.append(h, x);
    const body = el("div", null, "modal-body");
    box.append(head, body);
    overlay.append(box);
    overlay.addEventListener("click", (e) => { if (e.target === overlay) closeModal(); });
    document.body.append(overlay);
    document.addEventListener("keydown", onKey);
    x.focus();
    return body;
  }

  /* ---------------- Ficha de producto ---------------- */
  function openDetail(p) {
    const body = modal(p.name);
    const paths = p.images?.length ? p.images.map((i) => i.path) : [p.image || "images/papa1.jpg"];

    const gallery = el("div", null, "gallery");
    const main = el("img", null, "gallery-main");
    main.alt = p.name;
    main.src = asset(paths[0]);
    gallery.append(main);
    if (paths.length > 1) {
      const thumbs = el("div", null, "gallery-thumbs");
      paths.forEach((path, i) => {
        const b = el("button", null, "gallery-thumb" + (i === 0 ? " active" : ""));
        b.type = "button";
        b.setAttribute("aria-label", `${t("foto")} ${i + 1}`);
        const im = el("img");
        im.src = asset(path);
        im.alt = "";
        b.append(im);
        b.addEventListener("click", () => {
          main.src = asset(path);
          thumbs.querySelectorAll(".gallery-thumb").forEach((x) => x.classList.toggle("active", x === b));
        });
        thumbs.append(b);
      });
      gallery.append(thumbs);
    }

    const info = el("div", null, "prod-info");
    info.append(el("p", "S/ " + Number(p.price).toFixed(2) + " / " + t("u_" + p.unit), "price big"));
    const who = el("p", `${t("ofrecidoPor")} ${p.producer_name}`, "who");
    if (p.user?.verified_at) who.append(el("span", "✔ " + t("verificado"), "badge-verif"));
    info.append(who, el("p", "📍 " + p.location, "loc"));
    if (p.description) info.append(el("p", p.description, "prod-desc"));

    const user = A.getUser();
    if (user && user.role === "comprador") {
      const buy = el("button", t("pedir"), "btn btn-primary");
      buy.type = "button";
      buy.addEventListener("click", () => openOrder(p));
      info.append(buy);
    } else if (!user) {
      const login = el("a", t("loginParaPedir"), "btn btn-ghost");
      login.href = "#Login";
      login.addEventListener("click", closeModal);
      info.append(login);
    }

    const layout = el("div", null, "prod-detail");
    layout.append(gallery, info);
    body.append(layout);

    // Mapa de Google Maps con el punto que señaló el productor
    const mapBox = el("section", null, "map-view");
    mapBox.append(el("h3", t("ubicacionH")));
    if (p.latitude != null && p.longitude != null) {
      const frame = el("iframe");
      frame.src = googleEmbed(p.latitude, p.longitude);
      frame.title = `${t("ubicacionH")}: ${p.name}`;
      frame.loading = "lazy";
      frame.referrerPolicy = "no-referrer-when-downgrade";
      frame.setAttribute("allowfullscreen", "");
      const link = el("a", "↗ " + t("abrirGoogle"), "btn btn-ghost btn-small");
      link.href = googleLink(p.latitude, p.longitude);
      link.target = "_blank";
      link.rel = "noopener noreferrer";
      mapBox.append(frame, link);
    } else mapBox.append(el("p", t("mapaNo"), "empty-msg"));
    body.append(mapBox);
  }

  /* ---------------- Módulo de pedido ---------------- */
  function openOrder(p) {
    const user = A.getUser();
    if (!user || user.role !== "comprador") {
      toast(t("e_login"));
      location.hash = "#Login";
      return;
    }
    const body = modal(t("ordTitulo"));
    const form = el("form", null, "order-form");
    form.noValidate = true;

    const field = (label, control, id) => {
      const w = el("div", null, "field");
      const l = el("label", label);
      control.id = id;
      l.htmlFor = id;
      w.append(l, control);
      return w;
    };

    // Resumen del producto
    const sum = el("div", null, "order-product");
    const img = el("img");
    img.src = asset(p.image || "images/papa1.jpg");
    img.alt = p.name;
    const txt = el("div");
    txt.append(el("strong", p.name), el("span", `${money(p.price)} / ${t("u_" + p.unit)}`), el("small", `${t("ofrecidoPor")} ${p.producer_name}`));
    sum.append(img, txt);

    const qty = el("input"); qty.type = "number"; qty.min = "1"; qty.max = "1000"; qty.step = "1"; qty.value = "1"; qty.inputMode = "numeric";

    // Forma de entrega
    const delivery = el("fieldset", null, "radio-group");
    delivery.append(el("legend", t("ordEntrega")));
    const radios = {};
    [["recojo", t("ordRecojo") + " — " + p.location], ["envio", t("ordEnvio")]].forEach(([v, label], i) => {
      const lab = el("label", null, "radio-card");
      const r = el("input"); r.type = "radio"; r.name = "delivery_method"; r.value = v; r.checked = i === 0;
      radios[v] = r;
      lab.append(r, el("span", label));
      delivery.append(lab);
    });
    const address = el("input"); address.type = "text"; address.maxLength = 160; address.autocomplete = "street-address";
    const addressField = field(t("ordDireccion"), address, "ordDireccion");
    addressField.hidden = true;
    const toggleAddress = () => { addressField.hidden = !radios.envio.checked; };
    Object.values(radios).forEach((r) => r.addEventListener("change", toggleAddress));

    const date = el("input"); date.type = "date";
    const today = new Date();
    const iso = (d) => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    date.min = iso(today);
    date.max = iso(new Date(today.getTime() + 60 * 864e5));

    const pay = el("select");
    ["yape", "plin", "efectivo"].forEach((v) => { const o = el("option", t("pay_" + v)); o.value = v; pay.append(o); });

    // QR de Yape del productor: se muestra cuando el comprador elige pagar con Yape
    const yapeBox = el("div", null, "yape-box yape-order");
    yapeBox.hidden = true;
    let yapeData = null;
    let yapeTurn = 0;
    const showYape = async () => {
      const turn = ++yapeTurn;
      yapeBox.replaceChildren();
      yapeBox.hidden = pay.value !== "yape";
      if (yapeBox.hidden) return;
      try {
        yapeData = yapeData || (await request(`/productos/${p.id}/yape`));
      } catch (e) {
        yapeData = null;
      }
      if (turn !== yapeTurn) return; // el comprador ya cambió de forma de pago
      if (!yapeData || (!yapeData.qr && !yapeData.phone)) {
        yapeBox.append(el("p", t("yapeNoConfig"), "modal-note"));
        return;
      }
      yapeBox.append(el("strong", `${t("yapePagaA")} ${yapeData.producer}`));
      if (yapeData.qr) {
        const qr = el("img", null, "yape-qr");
        qr.src = asset(yapeData.qr);
        qr.alt = t("yapeQrAlt");
        yapeBox.append(qr);
      }
      if (yapeData.phone) yapeBox.append(el("p", `${t("yapeCelular")}: ${yapeData.phone}`, "yape-phone"));
      yapeBox.append(el("p", t("yapeInstruccion"), "modal-note"));
    };
    pay.addEventListener("change", showYape);

    const note = el("textarea"); note.rows = 2; note.maxLength = 255;

    const total = el("p", null, "order-total");
    const refresh = () => {
      const q = parseInt(qty.value, 10);
      total.textContent = `${t("ordTotal")}: ${money(Number.isInteger(q) && q > 0 ? q * Number(p.price) : 0)}`;
    };
    qty.addEventListener("input", refresh);
    refresh();

    const submit = el("button", t("ordConfirmar"), "btn btn-primary");
    submit.type = "submit";
    const cancel = el("button", t("cancelar"), "btn btn-ghost");
    cancel.type = "button";
    cancel.addEventListener("click", closeModal);
    const actions = el("div", null, "form-actions");
    actions.append(submit, cancel);

    form.append(sum, field(t("ordCantidad") + ` (${t("u_" + p.unit)})`, qty, "ordCantidad"), delivery, addressField,
      field(t("ordFecha"), date, "ordFecha"), field(t("ordPago"), pay, "ordPago"), el("p", t("ordPagoNota"), "modal-note"), yapeBox,
      field(t("ordNota"), note, "ordNota"), total, actions);
    body.append(form);
    showYape();
    qty.focus();

    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      showError(form, "");
      const q = parseInt(qty.value, 10);
      if (!Number.isInteger(q) || q < 1 || q > 1000) return showError(form, t("errQty"));
      const method = radios.envio.checked ? "envio" : "recojo";
      if (method === "envio" && address.value.trim().length < 5) return showError(form, t("errDireccion"));
      submit.disabled = true;
      try {
        await request("/pedidos", "POST", {
          product_id: p.id,
          quantity: q,
          delivery_method: method,
          delivery_address: method === "envio" ? address.value.trim() : null,
          delivery_date: date.value || null,
          payment_method: pay.value,
          note: note.value.trim() || null,
        });
        closeModal();
        toast(t("toastOrder"));
        A.goPanel();
      } catch (err) {
        showError(form, err.message);
        submit.disabled = false;
      }
    });
  }

  window.AyniProductos = { openForm, openDetail, openOrder };
  document.addEventListener("DOMContentLoaded", initForm);
})();
