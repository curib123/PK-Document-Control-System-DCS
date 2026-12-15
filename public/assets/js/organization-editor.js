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
    const submit = () => {
      body.set(form.dataset.csrfName, form.dataset.csrfToken);
      return fetch(form.action + "/" + action, { method: "POST", body, redirect: "error" });
    };
    let stale = false;
    try {
      let response = await submit();
      // Another tab may have rotated the HttpOnly CSRF cookie. Retry only an
      // explicit refusal, once, with a fresh Administrator token and original version.
      if (response.status === 403) {
        const latest = await chart.read(expectedVersion);
        if (latest.csrf && latest.csrf.value !== form.dataset.csrfToken) {
          syncCsrf(latest.csrf);
          response = await submit();
        }
      }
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

  // Pointer capture keeps a mouse, pen or touch drag active while crossing gaps.
  const stage = chart.stage, zone = find("#org-root-zone"), label = find("#org-drag-label");
  let drag = null, frame = 0, suppressClick = false;

  function decorate(card) {
    const grip = chart.icon("grip-vertical");
    grip.classList.add("org-grip");
    card.querySelector(".org-profile").append(grip);
  }
  function destination() {
    const hit = document.elementFromPoint(drag.x, drag.y);
    if (hit === zone) return { item: zone, side: "inside", manager: null, before: null, label: "Top level" };
    const item = hit?.closest(".org-tile");
    if (!item || item === drag.card) return null;
    const person = people.get(Number(item.dataset.id));
    const rect = item.getBoundingClientRect();
    const portion = (drag.x - rect.left) / rect.width;
    const side = portion < .25 ? "before" : portion > .75 ? "after" : "inside";
    const parent = side === "inside" ? person.id : person.manager_id;
    if (!canReport(drag.id, parent)) return { invalid: true, label: "Cannot move into this branch" };
    let before = null;
    if (side === "before") before = person.id;
    if (side === "after") {
      const peers = children.get(parent).filter(p => p.id !== drag.id);
      before = peers[peers.indexOf(person) + 1]?.id || null;
    }
    return { item, side, manager: parent, before,
      label: ({ inside: "Report to ", before: "Before ", after: "After " })[side] + person.name };
  }
  function track() {
    frame = 0;
    const area = stage.getBoundingClientRect();
    const dx = drag.x - area.left, dy = drag.y - area.top;
    const edge = (pos, size) => pos < 0 || pos > size ? 0 : pos < 28 ? 6 : pos > size - 28 ? -6 : 0;
    const scrollX = edge(dx, area.width), scrollY = edge(dy, area.height);
    const target = destination();
    if (drag.target) delete drag.target.dataset.drop;
    drag.target = target?.item;
    if (drag.target) drag.target.dataset.drop = target.side;
    label.textContent = target?.label || "Moving " + people.get(drag.id).name;
    const left = Math.max(4, Math.min(dx + 12, area.width - label.offsetWidth - 6));
    const top = dy < 65 ? 70 : Math.min(dy - 55, area.height - label.offsetHeight - 4);
    label.style.transform = "translate(" + left + "px," + top + "px)";
    if ((scrollX || scrollY) && drag.target !== zone) {
      chart.pan(scrollX, scrollY);
      frame = requestAnimationFrame(track);
    }
  }
  function stop(commit) {
    if (!drag) return;
    cancelAnimationFrame(frame);
    frame = 0;
    const target = commit && drag.active && destination();
    const { id, revision } = drag;
    suppressClick = drag.active;
    if (drag.target) delete drag.target.dataset.drop;
    drag.card.classList.remove("is-moving");
    stage.classList.remove("is-dragging");
    zone.hidden = label.hidden = true;
    drag = null;
    if (!target) return;
    if (target.invalid) return status(target.label + ".");
    const person = people.get(id);
    const peers = children.get(person.manager_id);
    const next = peers[peers.indexOf(person) + 1]?.id || null;
    if (person.manager_id === target.manager && next === target.before) return;
    const body = new FormData();
    body.set("id", id);
    body.set("manager_id", target.manager ?? "");
    body.set("before_id", target.before ?? "");
    publish("move", body, revision);
  }
  stage.addEventListener("pointerdown", event => {
    if (drag) return;
    suppressClick = false;
    const button = event.target.closest(".org-profile");
    if (!button || sending || event.button !== 0 || !event.isPrimary) return;
    const card = button.closest(".org-tile");
    button.setPointerCapture(event.pointerId);
    drag = { card, id: Number(card.dataset.id), pointer: event.pointerId, revision: chart.version(),
      startX: event.clientX, startY: event.clientY, active: false };
  });
  stage.addEventListener("pointermove", event => {
    if (!drag || event.pointerId !== drag.pointer) return;
    drag.x = event.clientX;
    drag.y = event.clientY;
    if (!drag.active) {
      if (Math.hypot(drag.x - drag.startX, drag.y - drag.startY) < 7) return;
      drag.active = true;
      drag.card.classList.add("is-moving");
      stage.classList.add("is-dragging");
      zone.hidden = label.hidden = false;
    }
    if (!frame) frame = requestAnimationFrame(track);
  });
  stage.addEventListener("pointerup", event => {
    if (drag?.pointer !== event.pointerId) return;
    drag.x = event.clientX;
    drag.y = event.clientY;
    stop(true);
  });
  for (const name of ["pointercancel", "lostpointercapture"]) {
    stage.addEventListener(name, event => { if (drag?.pointer === event.pointerId) stop(false); });
  }
  document.addEventListener("keydown", event => { if (event.key === "Escape") stop(false); });
  stage.addEventListener("click", event => {
    if (suppressClick && event.detail) {
      event.stopPropagation();
      suppressClick = false;
    }
  }, true);
  return { edit, busy: () => sending || !!drag, decorate, syncCsrf };
};
