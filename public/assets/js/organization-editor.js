/* Loaded only on the Administrator chart page. All writes also require a server role check. */
window.PKOrganizationEditor = function (chart) {
  "use strict";
  const { find, people, children, avatar, status } = chart;
  const dialog = find("#org-editor"), form = dialog.querySelector("form");
  const manager = find("#org-manager"), order = find("#org-order");
  const save = find("#org-save"), remove = find("#org-remove");
  const photo = find("#org-photo"), clearPhoto = find("#org-clear-photo");
  const errors = find("#org-error");
  let current, version, removing, sending = false, processing = false;
  let thumbnail, clear, previewUrl, photoRequest = 0;

  function error(message) {
    if (!dialog.open) return status(message);
    errors.textContent = message;
    errors.hidden = !message;
  }
  function csrf(body) {
    const prefix = form.dataset.csrfCookie + "=";
    const cookie = document.cookie.split("; ").find(value => value.startsWith(prefix));
    body.set(form.dataset.csrfName, cookie ? decodeURIComponent(cookie.slice(prefix.length)) : form.dataset.csrfToken);
  }
  function syncCsrf(token) {
    form.dataset.csrfToken = token.value;
    document.getElementsByName(token.name).forEach(field => { field.value = token.value; });
  }
  async function publish(action, body, expectedVersion) {
    if (sending || processing) return;
    sending = true;
    form.querySelectorAll("button,fieldset").forEach(control => { control.disabled = true; });
    status("Saving…");
    body.set("confirmed", "yes");
    body.set("version", expectedVersion);
    csrf(body);
    let stale = false;
    try {
      const response = await fetch(form.action + "/" + action, { method: "POST", body, redirect: "error" });
      if (!response.headers.get("content-type")?.includes("application/json"))
        throw new Error("Your session or permissions changed. Refresh and sign in again.");
      const data = await response.json();
      if (data.csrf) syncCsrf(data.csrf);
      stale = response.status === 409;
      if (!response.ok) throw new Error(data.error || "The chart could not be saved.");
      if (dialog.open) dialog.close();
      chart.published(data.chart, data.id);
      status(data.warning || ({ add: "Member added.", edit: "Member updated.", move: "Member moved.", remove: "Member removed." })[action]);
    } catch (reason) {
      status("");
      error(reason instanceof TypeError ? "Could not save. Check your connection and try again." : reason.message);
    } finally {
      sending = false;
      form.querySelectorAll("button,fieldset").forEach(control => { control.disabled = false; });
      if (stale) {
        if (dialog.open) { save.disabled = true; remove.disabled = true; }
        else chart.refresh();
      }
    }
  }

  function canReport(id, parent) {
    for (let at = parent; at; at = people.get(at)?.manager_id) if (at === id) return false;
    return true;
  }
  function positions(useCurrent) {
    const siblings = children.get(Number(manager.value) || null) || [];
    order.replaceChildren(new Option("Last in group", ""));
    for (const person of siblings) {
      if (person.id !== current?.id) order.add(new Option("Before " + person.name, person.id));
    }
    if (useCurrent && current) {
      const next = siblings[siblings.indexOf(current) + 1];
      order.value = next?.id || "";
    }
  }
  manager.addEventListener("change", () => positions(false));

  function releasePreview() {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
  }
  function preview() {
    const person = { ...current, name: form.elements.namedItem("name").value.trim() || "?" };
    if (clear || thumbnail) person.photo_key = null;
    const box = avatar(person);
    releasePreview();
    if (thumbnail) {
      const image = new Image();
      previewUrl = URL.createObjectURL(thumbnail);
      image.src = previewUrl;
      image.alt = "";
      box.append(image);
    }
    find("#org-photo-preview").replaceChildren(box);
    clearPhoto.hidden = !thumbnail && !person.photo_key;
  }
  function resetPhoto() {
    photoRequest++;
    photo.value = "";
    thumbnail = null;
    processing = false;
    save.disabled = false;
    clear = false;
    releasePreview();
  }
  clearPhoto.addEventListener("click", () => {
    resetPhoto();
    clear = true;
    error("");
    preview();
  });
  form.elements.namedItem("name").addEventListener("input", () => {
    if (!thumbnail && (clear || !current?.photo_key)) preview();
  });

  // Crop once in the browser. Only the small, metadata-free thumbnail is sent.
  async function makeThumbnail(file) {
    if (!["image/jpeg","image/png","image/webp"].includes(file.type) || file.size > 10 * 1024 * 1024)
      throw new Error("Choose a JPG, PNG or WebP image up to 10 MB.");
    const bitmap = await createImageBitmap(file);
    const canvas = document.createElement("canvas");
    canvas.width = canvas.height = 320;
    const ctx = canvas.getContext("2d");
    ctx.fillStyle = "#fff";
    ctx.fillRect(0, 0, 320, 320);
    const side = Math.min(bitmap.width, bitmap.height);
    ctx.drawImage(bitmap, (bitmap.width - side) / 2, (bitmap.height - side) / 2, side, side, 0, 0, 320, 320);
    bitmap.close();
    const blob = await new Promise(resolve => canvas.toBlob(resolve, "image/jpeg", .88));
    if (!blob) throw new Error("Choose a photo that can be resized.");
    return blob;
  }
  photo.addEventListener("change", async () => {
    const file = photo.files[0];
    if (!file) return;
    const request = ++photoRequest;
    processing = save.disabled = true;
    error("");
    try {
      const result = await makeThumbnail(file);
      if (request !== photoRequest) return;
      thumbnail = result;
      clear = false;
      preview();
    } catch (reason) {
      if (request !== photoRequest) return;
      photo.value = "";
      error(reason instanceof DOMException ? "Choose a valid image file." : reason.message);
    } finally {
      if (request === photoRequest) processing = save.disabled = false;
    }
  });

  function edit(person = null) {
    if (sending || dialog.open) return;
    current = person;
    version = chart.version();
    removing = false;
    form.reset();
    resetPhoto();
    find("#org-editor-title").textContent = person ? "Edit member" : "Add member";
    save.textContent = person ? "Save changes" : "Add member";
    save.className = "btn btn-primary";
    remove.hidden = !person;
    remove.disabled = false;
    find(".org-form-fields").hidden = find(".org-form-fields").disabled = false;
    find("#org-removal").hidden = errors.hidden = true;
    for (const key of ["name", "department", "job_title"]) form.elements.namedItem(key).value = person?.[key] || "";
    const all = Array.from(people.values()).sort((a,b) => a.name.localeCompare(b.name));
    const departments = new Set(all.map(p => p.department));
    find("#org-departments").replaceChildren(...Array.from(departments, name => new Option(name, name)));
    manager.replaceChildren(new Option("Top level", ""));
    for (const p of all) {
      if (canReport(person?.id, p.id)) manager.add(new Option(p.name + " · " + p.department, p.id));
    }
    manager.value = person?.manager_id || "";
    positions(true);
    preview();
    dialog.showModal();
    form.elements.namedItem("name").focus();
  }
  find("#org-add").addEventListener("click", () => edit());
  remove.addEventListener("click", () => {
    removing = true;
    resetPhoto();
    const count = children.get(current.id)?.length || 0;
    const parent = people.get(current.manager_id);
    const message = find("#org-removal");
    find("#org-editor-title").textContent = "Remove member?";
    message.textContent = "Remove " + current.name + " from the chart?" +
      (count ? " Their " + count + (count === 1 ? " direct report" : " direct reports") +
        " will move " + (parent ? "under " + parent.name : "to the top level") + " in the same order." : "");
    message.hidden = false;
    find(".org-form-fields").hidden = find(".org-form-fields").disabled = errors.hidden = remove.hidden = true;
    save.textContent = "Remove member";
    save.className = "btn btn-danger";
    find("#org-cancel").focus();
  });
  dialog.addEventListener("cancel", event => { if (sending) event.preventDefault(); });
  dialog.addEventListener("close", () => {
    resetPhoto();
    if (!sending) chart.refresh();
  });
  form.addEventListener("submit", event => {
    event.preventDefault();
    const body = removing ? new FormData() : new FormData(form);
    if (current) body.set("id", current.id);
    if (thumbnail) body.set("photo", thumbnail, "profile.jpg");
    if (clear) body.set("remove_photo", "1");
    publish(removing ? "remove" : current ? "edit" : "add", body, version);
  });

  return { edit, busy: () => sending, decorate() {} };
};
