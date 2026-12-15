(() => {
  "use strict";
  const root = document.querySelector("#organization-chart");
  if (!root) return;
  const find = selector => root.querySelector(selector);
  const stage = find(".org-stage");
  const tree = find(".org-tree");
  const search = find("#org-search");
  const collapsed = new Set();
  const people = new Map(), children = new Map(), photos = new Map();
  const channel = window.BroadcastChannel ? new BroadcastChannel("pk-organization") : null;
  let version = 0, editor, refreshing = false;
  let x = 0, y = 0, scale = 1, fitted = true, readableFit = true, match = null;
  const pointers = new Map();

  function element(tag, cls, text) {
    const item = document.createElement(tag);
    if (cls) item.className = cls;
    if (text != null) item.textContent = text;
    return item;
  }
  function icon(cls) {
    const i = element("i", "fa-solid fa-" + cls);
    i.setAttribute("aria-hidden", "true");
    return i;
  }
  function avatar(person, reuse = false) {
    const initials = person.name.trim().split(/\s+/u);
    const text = (Array.from(initials[0])[0] || "") +
      (initials.length > 1 ? Array.from(initials.at(-1))[0] : "");
    const box = element("span", "org-avatar", text.toUpperCase());
    box.setAttribute("aria-hidden", "true");
    if (person.photo_key) {
      const key = person.id + "/" + person.photo_key;
      let image = reuse && photos.get(key);
      if (!image) {
        image = new Image();
        image.alt = "";
        image.draggable = false;
        image.loading = "lazy";
        image.onerror = () => { image.hidden = true; };
        image.src = root.dataset.photoUrl + "/" + key;
        if (reuse) photos.set(key, image);
      }
      box.append(image);
    }
    return box;
  }

  function profile(person) {
    const button = element("button", "org-profile");
    button.type = "button";
    button.setAttribute("aria-label", (editor ? "Edit " : "View ") + person.name);
    button.title = [person.name, person.job_title, person.department].join(" · ");
    const identity = element("span", "org-identity");
    const dept = element("span", "org-dept", person.department);
    let hash = 0;
    for (const char of person.department.toLowerCase()) hash = (hash * 31 + char.codePointAt(0)) >>> 0;
    dept.dataset.tone = hash % 4;
    identity.append(element("strong", "", person.name), element("span", "org-job", person.job_title), dept);
    button.append(avatar(person, true), identity);
    return button;
  }

  function branch(parent) {
    const list = element("ul");
    for (const person of children.get(parent) || []) {
      const item = element("li");
      const card = element("div", "org-tile");
      card.dataset.id = person.id;
      if (match === person.id) card.classList.add("is-match");
      card.append(profile(person));
      if (editor) editor.decorate(card, person);
      item.append(card);
      const reports = children.get(person.id);
      if (reports) {
        const open = !collapsed.has(person.id);
        const toggle = element("button", "org-toggle", reports.length);
        toggle.type = "button";
        toggle.setAttribute("aria-expanded", String(open));
        toggle.setAttribute("aria-label", (open ? "Collapse " : "Expand ") + person.name + " · " + reports.length + " direct reports");
        toggle.append(icon(open ? "chevron-up" : "chevron-down"));
        card.append(toggle);
        if (open) item.append(branch(person.id));
      }
      list.append(item);
    }
    return list;
  }

  function draw() {
    tree.replaceChildren(branch(null));
    find(".org-empty").hidden = people.size > 0;
    const departments = new Set(Array.from(people.values(), p => p.department.toLowerCase()));
    find("#org-summary").textContent = people.size + (people.size === 1 ? " member" : " members") +
      " · " + departments.size + (departments.size === 1 ? " department" : " departments");
  }

  // Keep a part of the tree reachable and use a single transform for cards and lines.
  function paint() {
    const w = tree.offsetWidth * scale, h = tree.offsetHeight * scale;
    x = Math.max(Math.min(80, w) - w, Math.min(stage.clientWidth - Math.min(80, w), x));
    y = Math.max(Math.min(64, h) - h, Math.min(stage.clientHeight - Math.min(64, h), y));
    tree.style.transform = "translate(" + x + "px," + y + "px) scale(" + scale + ")";
    find("#org-zoom").textContent = Math.round(scale * 100) + "%";
  }
  function fit(readable = false) {
    if (!people.size || !stage.clientWidth || !stage.clientHeight) return;
    readableFit = readable;
    const ratio = Math.min(1, (stage.clientWidth - 24) / tree.offsetWidth, (stage.clientHeight - 44) / tree.offsetHeight);
    scale = Math.max(readable ? .75 : .04, ratio);
    x = (stage.clientWidth - tree.offsetWidth * scale) / 2;
    y = Math.max(22, (stage.clientHeight - tree.offsetHeight * scale) / 2);
    fitted = true;
    paint();
  }
  function zoom(factor, cx = stage.clientWidth / 2, cy = stage.clientHeight / 2) {
    const next = Math.max(.04, Math.min(2.5, scale * factor));
    x = cx - (cx - x) * next / scale;
    y = cy - (cy - y) * next / scale;
    scale = next;
    fitted = false;
    paint();
  }
  const tile = id => find('.org-tile[data-id="' + id + '"]');
  function center(id) {
    const card = tile(id);
    if (!card) return;
    const frame = stage.getBoundingClientRect(), box = card.getBoundingClientRect();
    x += frame.left + (frame.width - box.width) / 2 - box.left;
    y += frame.top + (frame.height - box.height) / 2 - box.top;
    fitted = false;
    paint();
  }
  function reveal(id) {
    for (let p = people.get(id); p && p.manager_id; p = people.get(p.manager_id)) collapsed.delete(p.manager_id);
  }
  function status(message) { find("#org-status").textContent = message; }

  function showDetails(person) {
    find("#org-person-photo").replaceChildren(avatar(person));
    find("#org-person-name").textContent = person.name;
    find("#org-person-job").textContent = person.job_title;
    find("#org-person-dept").textContent = person.department;
    find("#org-person-manager").textContent = people.get(person.manager_id)?.name || "Top level";
    find("#org-person-reports").textContent = children.get(person.id)?.map(p => p.name).join(", ") || "None";
    find("#org-details").showModal();
  }
  root.addEventListener("click", event => {
    if (event.target.closest("[data-org-close]")) event.target.closest("dialog").close();
    const card = event.target.closest(".org-tile");
    if (!card) return;
    const id = Number(card.dataset.id);
    if (event.target.closest(".org-toggle")) {
      const before = card.getBoundingClientRect();
      if (!collapsed.delete(id)) collapsed.add(id);
      draw();
      const after = tile(id).getBoundingClientRect();
      x += before.left - after.left;
      y += before.top - after.top;
      fitted = false;
      paint();
      tile(id).querySelector(".org-toggle").focus({ preventScroll: true });
    } else if (event.target.closest(".org-profile")) {
      if (editor) editor.edit(people.get(id));
      else showDetails(people.get(id));
    }
  });

  function locate(next = false) {
    const term = search.value.trim().toLowerCase();
    const results = term ? Array.from(people.values()).filter(person =>
      [person.name, person.job_title, person.department].some(text => text.toLowerCase().includes(term))) : [];
    const i = next && results.length ? (results.findIndex(p => p.id === match) + 1) % results.length : 0;
    match = results[i]?.id || null;
    find("#org-matches").textContent = !term ? "" : results.length ? (i + 1) + "/" + results.length : "0";
    if (match) reveal(match);
    draw();
    if (match) {
      if (scale < .9) zoom(1 / scale);
      center(match);
    } else if (!term) fit(true);
  }
  search.addEventListener("input", () => locate());
  search.addEventListener("keydown", event => {
    if (event.key === "Enter") { event.preventDefault(); locate(true); }
  });

  function fullLabel() {
    const active = document.fullscreenElement === root || root.classList.contains("is-full");
    const button = find('[data-tool="fullscreen"]');
    button.title = active ? "Exit fullscreen" : "Fullscreen";
    button.setAttribute("aria-label", button.title);
    button.replaceChildren(icon(active ? "compress" : "expand"));
  }
  async function fullscreen() {
    if (document.fullscreenElement === root) await document.exitFullscreen();
    else if (root.classList.contains("is-full")) root.classList.remove("is-full");
    else {
      try { await root.requestFullscreen(); }
      catch { root.classList.add("is-full"); }
    }
    fullLabel();
  }
  document.addEventListener("fullscreenchange", fullLabel);
  document.addEventListener("keydown", event => {
    if (event.key === "Escape" && root.classList.contains("is-full") && !find("dialog[open]")) fullscreen();
  });
  find(".org-tools").addEventListener("click", event => {
    const action = event.target.closest("button")?.dataset.tool;
    if (action === "fullscreen") fullscreen();
    if (action === "in") zoom(1.2);
    if (action === "out") zoom(1 / 1.2);
    if (action === "fit") fit();
    if (action === "collapse" || action === "expand") {
      collapsed.clear();
      if (action === "collapse") for (const id of children.keys()) if (id) collapsed.add(id);
      search.value = "";
      locate();
    }
  });

  function pan(dx, dy) { fitted = false; x += dx; y += dy; paint(); }
  stage.addEventListener("wheel", event => {
    if (!people.size) return;
    event.preventDefault();
    const frame = stage.getBoundingClientRect();
    zoom(Math.exp(-event.deltaY * .002), event.clientX - frame.left, event.clientY - frame.top);
  }, { passive: false });
  stage.addEventListener("pointerdown", event => {
    if (!people.size || event.button !== 0 || event.target.closest("button")) return;
    stage.setPointerCapture(event.pointerId);
    stage.classList.add("is-panning");
    pointers.set(event.pointerId, event);
  });
  stage.addEventListener("pointermove", event => {
    const last = pointers.get(event.pointerId);
    if (!last) return;
    pointers.set(event.pointerId, event);
    if (pointers.size === 1) return pan(event.clientX - last.clientX, event.clientY - last.clientY);
    const other = Array.from(pointers.values()).find(p => p.pointerId !== event.pointerId);
    const dist = p => Math.hypot(p.clientX - other.clientX, p.clientY - other.clientY);
    const frame = stage.getBoundingClientRect();
    if (dist(last)) zoom(dist(event) / dist(last), (event.clientX + other.clientX) / 2 - frame.left,
      (event.clientY + other.clientY) / 2 - frame.top);
  });
  stage.addEventListener("lostpointercapture", event => {
    pointers.delete(event.pointerId);
    if (!pointers.size) stage.classList.remove("is-panning");
  });
  stage.addEventListener("keydown", event => {
    if (event.key === "+" || event.key === "=") zoom(1.2);
    else if (event.key === "-") zoom(1 / 1.2);
    else if (event.key === "0") fit();
    else if (event.key === "ArrowLeft") pan(50, 0);
    else if (event.key === "ArrowRight") pan(-50, 0);
    else if (event.key === "ArrowUp") pan(0, 50);
    else if (event.key === "ArrowDown") pan(0, -50);
    else return;
    event.preventDefault();
  });
  stage.addEventListener("focusin", event => {
    const card = event.target.closest(".org-tile");
    if (!card || !event.target.matches(":focus-visible")) return;
    const box = card.getBoundingClientRect(), frame = stage.getBoundingClientRect();
    if (box.top < frame.top || box.left < frame.left || box.bottom > frame.bottom || box.right > frame.right)
      center(Number(card.dataset.id));
  });
  new ResizeObserver(() => {
    if (!stage.clientWidth || !stage.clientHeight) return;
    if (fitted) fit(readableFit);
    else paint();
  }).observe(stage);

  function display(chart, focusId) {
    version = chart.version;
    people.clear();
    children.clear();
    for (const person of chart.members) {
      people.set(person.id, person);
      if (!children.has(person.manager_id)) children.set(person.manager_id, []);
      children.get(person.manager_id).push(person);
    }
    for (const key of photos.keys()) {
      const [id, hash] = key.split("/");
      if (people.get(Number(id))?.photo_key !== hash) photos.delete(key);
    }
    const date = document.querySelector("[data-org-date]");
    if (date) {
      date.hidden = !people.size && !document.querySelector(".info-about");
      date.querySelector(".info-date").textContent = chart.updated_at;
    }
    if (focusId) reveal(focusId);
    search.value = "";
    match = null;
    find("#org-matches").textContent = "";
    draw();
    fit(true);
    if (focusId && people.has(focusId) &&
        (tree.offsetWidth * scale > stage.clientWidth || tree.offsetHeight * scale > stage.clientHeight)) center(focusId);
  }
  async function read(knownVersion) {
    const response = await fetch(root.dataset.chartUrl + "?version=" + knownVersion, { cache: "no-store", redirect: "error" });
    if (!response.ok) throw new Error("Unable to load the latest chart.");
    return response.json();
  }
  async function refresh() {
    if (refreshing || document.hidden || pointers.size || find("dialog[open]") || editor?.busy()) return;
    refreshing = true;
    try {
      const chart = await read(version);
      if (chart.csrf && !editor?.busy()) editor?.syncCsrf(chart.csrf);
      if (chart.members && chart.version > version && !find("dialog[open]") && !editor?.busy()) {
        display(chart);
        status("Chart updated.");
      }
    } catch { status("Unable to refresh the chart. Check your connection or sign in again."); }
    finally { refreshing = false; }
  }
  if (channel) channel.onmessage = refresh;
  if (find("#org-editor")) {
    editor = window.PKOrganizationEditor({
      stage, people, children, avatar, find, icon, status, refresh, read, pan,
      version: () => version,
      published(chart, id) {
        display(chart, id);
        channel?.postMessage("changed");
      },
    });
  }
  find("#org-details")?.addEventListener("close", refresh);
  document.addEventListener("visibilitychange", refresh);
  window.addEventListener("pageshow", event => { if (event.persisted) refresh(); });
  setInterval(refresh, 12000);
  display(JSON.parse(find("#org-data").textContent));
})();
