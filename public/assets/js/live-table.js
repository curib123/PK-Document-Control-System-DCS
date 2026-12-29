/* In-place GETs reuse server-rendered, permission-scoped tables and folders. */
(function () {
  "use strict";
  var host = document.querySelector("[data-live-table]");
  if (!host || !window.fetch || !window.AbortController) return;
  var form = host.querySelector("#tableFilter");
  var status = host.querySelector("[data-table-status]");
  var dialogs = document.querySelector("[data-table-dialogs]");
  if (!form || !status) return;
  var viewSwitcher = host.querySelector(".document-tools .document-layout-switch");
  var listing = host.closest(".document-register-listing");
  var folderState;
  host.setAttribute("data-live-ready", "yes");
  var timer,
    controller,
    version = 0,
    composing = false,
    pendingUrl;

  function cancel() {
    window.clearTimeout(timer);
    version++;
    if (controller) controller.abort();
    host.removeAttribute("aria-busy");
    message("");
  }
  function formUrl() {
    var url = new URL(form.action, window.location.href);
    url.search = new URLSearchParams(new FormData(form)).toString();
    return url;
  }
  function message(text, retry) {
    status.replaceChildren(document.createTextNode(text));
    status.hidden = !text;
    status.classList.toggle("is-error", !!retry);
    if (retry) {
      var button = document.createElement("button");
      button.type = "button";
      button.className = "btn btn-light btn-sm";
      button.textContent = "Retry";
      button.addEventListener("click", function () {
        update(pendingUrl, "replace");
      });
      status.append(button);
    }
  }
  function folderContext() {
    var params = new URLSearchParams(new FormData(form));
    params.delete("layout");
    params.delete("page");
    return params.toString();
  }

  // Switch the results only. Keep the same controls, focus and filter form.
  function syncView(next, results) {
    if (!viewSwitcher) return;
    var incoming = next.querySelector(".document-layout-switch");
    var nextListing = next.closest(".document-register-listing");
    var current = form.elements.layout.value;
    var layout = next.querySelector('[name="layout"]')?.value;
    if (!incoming || !layout) throw new Error("Unable to switch views. Please try again.");
    if (current !== layout) {
      if (current === "folder") {
        folderState = { context: folderContext(), open: new Set() };
        host.querySelectorAll("[data-folder-key] > details[open]").forEach(function (node) {
          folderState.open.add(node.parentElement.dataset.folderKey);
        });
      }
      if (layout === "folder" && folderState && folderState.context === folderContext()) {
        results.querySelectorAll("[data-folder-key] > details").forEach(function (node) {
          node.open = folderState.open.has(node.parentElement.dataset.folderKey);
        });
      }
      results.classList.add("view-changed");
    } else {
      folderState = null;
    }
    if (listing && nextListing) {
      listing.dataset.layout = nextListing.dataset.layout;
      listing.classList.toggle("hardcopy-table", nextListing.classList.contains("hardcopy-table"));
    }
    viewSwitcher.querySelectorAll("[data-layout-choice]").forEach(function (link) {
      var choice = link.dataset.layoutChoice;
      link.href = incoming.querySelector('[data-layout-choice="' + choice + '"]').href;
      link.classList.toggle("is-active", choice === layout);
      if (choice === layout) link.setAttribute("aria-current", "page");
      else link.removeAttribute("aria-current");
    });
  }

  async function update(url, historyMode) {
    cancel();
    var ticket = version;
    var request = new AbortController();
    controller = request;
    pendingUrl = url;
    host.setAttribute("aria-busy", "true");
    message("Updating records…");
    var timeout = window.setTimeout(function () {
      request.abort();
    }, 15000);
    try {
      var response = await fetch(url.href, {
        credentials: "same-origin",
        cache: "no-store",
        signal: request.signal,
        headers: { "X-PK-Table": "1" },
      });
      if (ticket !== version) return;
      if (
        response.redirected &&
        new URL(response.url).origin === window.location.origin
      ) {
        window.location.assign(response.url);
        return;
      }
      if (!response.ok || response.headers.get("X-PK-Table") !== "1")
        throw new Error("Unable to update records. Please try again.");
      var html = await response.text();
      if (ticket !== version) return;
      var fragment = new DOMParser().parseFromString(html, "text/html");
      var next = fragment.querySelector("[data-live-table]");
      var results = next && next.querySelector("[data-table-results]");
      var nextDialogs = dialogs && fragment.querySelector("[data-table-dialogs]");
      if (!results || (dialogs && !nextDialogs))
        throw new Error(
          "Unable to read the updated records. Please try again.",
        );
      var active = document.activeElement;
      var focusName =
        active && active.closest("[data-table-results]") ? active.name : "";
      // Row-specific dialogs live outside the card so its overflow cannot clip them.
      if (dialogs) {
        dialogs.querySelectorAll(".modal").forEach(function (modal) {
          window.bootstrap?.Modal.getInstance?.(modal)?.dispose();
        });
        dialogs.replaceChildren(...nextDialogs.childNodes);
      }
      syncView(next, results);
      host.querySelector("[data-table-results]").replaceWith(results);
      // Keep the search input (including caret/IME), date controls and forms alive.
      Array.from(form.elements).forEach(function (field) {
        var incoming = next.querySelector('[name="' + field.name + '"]');
        if (incoming && (field !== active || historyMode === "none"))
          field.value = incoming.value;
      });
      var clear = host.querySelector("[data-table-clear]");
      var nextClear = next.querySelector("[data-table-clear]");
      if (clear && nextClear) {
        clear.hidden = nextClear.hidden;
        clear.href = nextClear.href;
      }
      if (focusName)
        Array.from(form.elements)
          .find(function (field) {
            return field.name === focusName;
          })
          ?.focus();
      if (historyMode !== "none") {
        var historyMethod =
          historyMode === "replace" ? "replaceState" : "pushState";
        window.history[historyMethod]({ pkTable: true }, "", url.href);
      }
      message("");
      document.dispatchEvent(new CustomEvent("pk:table-updated", { detail: { source: fragment } }));
    } catch (error) {
      if (ticket !== version) return;
      message(
        error.name === "AbortError"
          ? "The update timed out. Please try again."
          : error.message,
        true,
      );
    } finally {
      window.clearTimeout(timeout);
      if (ticket === version) {
        host.removeAttribute("aria-busy");
        controller = null;
      }
    }
  }
  function schedule() {
    cancel();
    if (composing) return;
    timer = window.setTimeout(function () {
      form.requestSubmit();
    }, 250);
  }
  // A late search response must never detach an editor the user just opened.
  if (dialogs) dialogs.addEventListener("show.bs.modal", cancel);
  var search = form.querySelector('[name="q"]');
  search.addEventListener("input", schedule);
  search.addEventListener("compositionstart", function () {
    composing = true;
    cancel();
  });
  search.addEventListener("compositionend", function () {
    composing = false;
    schedule();
  });
  document.addEventListener("submit", function (event) {
    if (event.target !== form) return;
    event.preventDefault();
    form.querySelector('[name="page"]').value = "1";
    update(formUrl(), "replace");
  });
  host.addEventListener("change", function (event) {
    if (event.target.matches("[data-auto-submit]")) form.requestSubmit();
    if (
      event.target.matches("[data-date-custom] input") &&
      form.checkValidity() &&
      form.elements.from.value &&
      form.elements.to.value
    )
      form.requestSubmit();
  });
  function navigate(event) {
    if (
      event.defaultPrevented ||
      event.button !== 0 ||
      event.ctrlKey ||
      event.metaKey ||
      event.shiftKey ||
      event.altKey
    )
      return;
    var link = event.target.closest("a[href]");
    if (!link || link.target || link.hasAttribute("download")) return;
    // Switching assignment types also replaces both assignment forms outside the table.
    if (link.closest(".assignments-tabs")) return;
    var url = new URL(link.href, window.location.href);
    if (
      url.origin !== window.location.origin ||
      url.pathname !== new URL(form.action).pathname
    )
      return;
    event.preventDefault();
    if (link.matches("[data-layout-choice]")) {
      if (!form.reportValidity()) return;
      var target = link.dataset.layoutChoice;
      if (target === form.elements.layout.value && !controller) return;
      // Include a search typed just before the click, even during debounce.
      var changed = controller || search.value !== (new URL(location.href).searchParams.get("q") || "");
      url = formUrl();
      url.searchParams.set("layout", target);
      url.searchParams.set("page", changed ? "1" : host.querySelector("[data-table-results]").dataset.page);
    }
    update(url, "push");
  }
  host.addEventListener("click", navigate);
  window.addEventListener("popstate", function () {
    // Disposing an open dialog during a table swap leaves Bootstrap's scroll
    // lock behind. Let the destination page rebuild the whole modal stack.
    if (dialogs && document.body.classList.contains("modal-open")) {
      window.location.reload();
      return;
    }
    update(new URL(window.location.href), "none");
  });
  window.addEventListener("pagehide", cancel);
  // Search and filters are interactive before this deferred script has loaded.
  var filterChanged = Array.from(host.querySelectorAll("select[data-auto-submit]")).some(function (field) {
    var initial = field.querySelector("option[selected]") || field.options[0];
    return field.form === form && initial && field.value !== initial.value;
  });
  if (filterChanged || search.value !== search.defaultValue) schedule();
})();
