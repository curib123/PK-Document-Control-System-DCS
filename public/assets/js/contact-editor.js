(() => {
  "use strict";

  const modal = document.getElementById("edit-contact");
  const form = modal.querySelector("form");
  const remove = form.querySelector("[name=remove]");
  const save = form.querySelector("button.btn-primary");
  const fields = Array.from(form.querySelectorAll(".form-control"));

  function validateContact() {
    const empty = fields.every((field) => !field.value.trim());
    fields[0].setCustomValidity(empty ? "Enter at least one contact detail." : "");
  }
  form.addEventListener("input", validateContact);

  // Only a fresh Add or Edit opens a different entry. Cancelling confirmation keeps the draft.
  document.querySelectorAll('[data-bs-target="#edit-contact"]').forEach((button) => {
    button.addEventListener("click", () => {
      const adding = button.dataset.contactId === "new";
      const details = adding ? {} : JSON.parse(button.dataset.contact);
      form.elements.contact_id.value = button.dataset.contactId;
      fields.forEach((field) => {
        field.value = details[field.name] ?? "";
      });
      validateContact();
      modal.querySelector(".modal-title").textContent = adding ? "Add contact" : "Edit contact";
      save.textContent = adding ? "Publish contact" : "Save changes";
      remove.hidden = remove.disabled = adding;
      if (!adding) {
        const name = button.closest("li").querySelector("strong").textContent;
        remove.dataset.confirm = "Remove " + name + " from the sign-in page and Contact Us?";
      }
    });
  });
})();
