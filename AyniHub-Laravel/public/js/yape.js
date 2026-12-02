/**
 * AyniHub - QR de Yape del productor.
 * El productor sube su QR (y opcionalmente su celular) desde su panel;
 * el comprador lo ve en el modal de pedido (ver productos.js) al elegir Yape.
 * Todo texto se inserta con textContent (previene XSS).
 */
(function () {
  "use strict";
  const A = window.AyniApp;
  if (!A) return;
  const { BASE, request, toast, t, el, showError } = A;

  const MAX_BYTES = 2 * 1024 * 1024;
  const TIPOS = ["image/jpeg", "image/png", "image/webp"];
  const asset = (path) => BASE + "/" + path;

  function mountBox() {
    const box = document.getElementById("yapeBox");
    if (!box) return;
    const user = A.getUser();
    box.replaceChildren();
    box.hidden = !user || user.role !== "productor";
    if (box.hidden) return;

    box.append(el("h3", t("yapeTitulo")), el("p", t("yapeAyuda"), "modal-note"));

    if (user.yape_qr) {
      const img = el("img", null, "yape-qr");
      img.src = asset(user.yape_qr);
      img.alt = t("yapeQrAlt");
      box.append(img);
    } else {
      box.append(el("p", t("yapeSinQr"), "empty-msg"));
    }

    const form = el("form", null, "yape-form");
    form.noValidate = true;

    const file = el("input");
    file.type = "file";
    file.id = "yapeFile";
    file.accept = TIPOS.join(",");
    const fileLabel = el("label", t("yapeArchivoL"));
    fileLabel.htmlFor = "yapeFile";

    const phone = el("input");
    phone.type = "text";
    phone.id = "yapePhone";
    phone.inputMode = "numeric";
    phone.maxLength = 15;
    phone.autocomplete = "tel";
    phone.value = user.yape_phone || "";
    const phoneLabel = el("label", t("yapeCelularL"));
    phoneLabel.htmlFor = "yapePhone";

    const save = el("button", t("yapeGuardar"), "btn btn-primary");
    save.type = "submit";
    const actions = el("div", null, "form-actions");
    actions.append(save);

    if (user.yape_qr || user.yape_phone) {
      const remove = el("button", t("yapeQuitar"), "btn btn-ghost");
      remove.type = "button";
      remove.addEventListener("click", async () => {
        if (!confirm(t("yapeConfirmQuitar"))) return;
        remove.disabled = true;
        try {
          Object.assign(user, await request("/perfil/yape", "DELETE"));
          toast(t("yapeQuitado"));
          mountBox();
        } catch (err) {
          showError(form, err.message);
          remove.disabled = false;
        }
      });
      actions.append(remove);
    }

    form.append(fileLabel, file, phoneLabel, phone, actions);
    box.append(form);

    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      showError(form, "");
      const f = file.files[0];
      if (f && !TIPOS.includes(f.type)) return showError(form, t("yapeErrTipo"));
      if (f && f.size > MAX_BYTES) return showError(form, t("yapeErrPeso"));
      if (!f && !user.yape_qr) return showError(form, t("yapeErrFalta"));

      const fd = new FormData();
      if (f) fd.append("qr", f);
      fd.append("phone", phone.value.trim());
      save.disabled = true;
      try {
        Object.assign(user, await request("/perfil/yape", "POST", fd));
        toast(t("yapeGuardado"));
        mountBox();
      } catch (err) {
        showError(form, err.message);
        save.disabled = false;
      }
    });
  }

  window.AyniYape = { mountBox };
})();
