(() => {
  "use strict";

  const panel = document.getElementById("login-contact-details");
  const contacts = panel.querySelectorAll(".info-contact");
  const navigation = document.querySelector(".login-contact-nav");
  const [previous, next] = navigation.querySelectorAll("button");
  const position = navigation.querySelector("span");
  let current = 0;

  // Keep the login form still as contacts of different heights share one grid cell.
  function show(index) {
    current = (index + contacts.length) % contacts.length;
    contacts.forEach((contact, i) => {
      contact.setAttribute("aria-hidden", String(i !== current));
    });
    position.textContent = (current + 1) + " / " + contacts.length;
  }

  previous.addEventListener("click", () => show(current - 1));
  next.addEventListener("click", () => show(current + 1));
  panel.classList.add("is-paged");
  show(0);
  navigation.hidden = false;
})();
