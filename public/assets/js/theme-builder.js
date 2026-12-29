(function () {
  "use strict";

  var picker = document.getElementById("themeColorPicker");
  var hexInput = document.getElementById("themeColorHex");
  var swatches = document.getElementById("themeSwatches");
  if (!picker || !hexInput || !swatches) return;

  var shades = {
    950: ["dark", 0.76], 900: ["dark", 0.60], 800: ["dark", 0.42],
    700: ["dark", 0.24], 600: ["dark", 0.12], 500: ["base", 0],
    400: ["light", 0.20], 300: ["light", 0.40], 200: ["light", 0.62],
    150: ["light", 0.75], 100: ["light", 0.87], 50: ["light", 0.95]
  };

  function mix(hex, ratio, target) {
    var channels = hex.slice(1).match(/.{2}/g).map(function (part) {
      return Math.round(parseInt(part, 16) * (1 - ratio) + target * ratio);
    });
    return "#" + channels.map(function (channel) {
      return channel.toString(16).padStart(2, "0");
    }).join("").toUpperCase();
  }

  function update(value) {
    if (!/^#[0-9A-F]{6}$/i.test(value)) return;
    var color = value.toUpperCase();
    var palette = {};
    var channels = color.slice(1).match(/.{2}/g).map(function (part) { return parseInt(part, 16); });
    Object.keys(shades).forEach(function (shade) {
      var setup = shades[shade];
      palette[shade] = setup[0] === "base" ? color : mix(color, setup[1], setup[0] === "dark" ? 0 : 255);
    });
    swatches.querySelectorAll("[data-shade]").forEach(function (item) {
      var shade = item.dataset.shade;
      item.querySelector(".theme-swatch-color").style.backgroundColor = palette[shade];
      item.querySelector("code").textContent = palette[shade];
    });
    var linear = channels.map(function (channel) {
      var value = channel / 255;
      return value <= 0.04045 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
    });
    var luminance = 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2];
    var paletteCss = Object.keys(palette).map(function (shade) {
      return "--ui-brand-" + shade + ":" + palette[shade];
    });
    var dangerRgb = palette[700].slice(1).match(/.{2}/g).map(function (part) { return parseInt(part, 16); });
    paletteCss.push("--ui-document-header-bg:var(--ui-brand-700)");
    paletteCss.push("--bs-primary-rgb:" + channels.join(","));
    paletteCss.push("--bs-danger-rgb:" + dangerRgb.join(","));
    paletteCss.push("--ui-on-accent:" + (luminance > 0.179 ? "#241B22" : "#FFFFFF"));
    paletteCss.push("--ui-login-brand-text:" + palette[200]);
    paletteCss.push("--ui-login-brand-muted:" + palette[100]);
    var preview = document.getElementById("theme-builder-live-preview");
    if (!preview) {
      preview = document.createElement("style");
      preview.id = "theme-builder-live-preview";
      document.head.appendChild(preview);
    }
    preview.textContent = ":root,:root[data-theme=\"dark\"]{" + paletteCss.join(";") + "}";
  }

  picker.addEventListener("input", function () {
    hexInput.value = picker.value.toUpperCase();
    update(hexInput.value);
  });
  hexInput.addEventListener("input", function () {
    var value = hexInput.value.trim();
    if (/^#[0-9A-F]{6}$/i.test(value)) {
      picker.value = value;
      update(value);
    }
  });
})();
