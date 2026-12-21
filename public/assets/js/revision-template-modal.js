(function () {
  "use strict";
  var modalElement = document.getElementById("revisionTemplateUploadModal");
  var body = document.getElementById("revisionTemplateUploadBody");
  if (!modalElement || !body) return;
  var modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
  var loading = '<div class="text-center py-4" role="status"><span class="spinner-border spinner-border-sm me-2"></span>Loading upload form…</div>';

  document.addEventListener("click", async function (event) {
    var trigger = event.target.closest(".js-template-upload");
    if (!trigger) return;
    event.preventDefault();
    body.innerHTML = loading;
    modal.show();
    try {
      var response = await window.fetch(trigger.dataset.uploadUrl, {
        credentials: "same-origin",
        headers: { "X-PK-Table": "1", "Accept": "text/html" }
      });
      if (!response.ok) throw new Error("Could not load the editable template form.");
      body.innerHTML = await response.text();
    } catch (error) {
      body.innerHTML = '<div class="alert alert-danger mb-0" role="alert"></div>';
      body.querySelector(".alert").textContent = error.message;
    }
  });
  modalElement.addEventListener("hidden.bs.modal", function () {
    body.innerHTML = loading;
  });
})();
