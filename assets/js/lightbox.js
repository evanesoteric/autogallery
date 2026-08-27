/* autogallery lightbox — no dependencies.
 *
 * Progressive enhancement: without JavaScript every thumbnail is still a plain
 * link to the full-size picture, which works fine. This just keeps the visitor
 * on the page and adds arrow-key paging. */

(function () {
  "use strict";

  var gallery = document.querySelector("[data-lightbox-gallery]");
  if (!gallery) return;

  var links = Array.prototype.slice.call(
    gallery.querySelectorAll(".tile-link")
  );
  if (links.length === 0) return;

  var index = 0;
  var lastFocused = null;
  var box, stage, image, caption, position;

  function build() {
    box = document.createElement("div");
    box.className = "lightbox";
    box.setAttribute("role", "dialog");
    box.setAttribute("aria-modal", "true");
    box.setAttribute("aria-label", "Picture viewer");
    // Starts hidden. open()/close() flip this in step with the .is-open class,
    // so assistive tech and the pointer-events state agree on when it's live.
    box.setAttribute("aria-hidden", "true");

    stage = document.createElement("div");
    stage.className = "lightbox-stage";

    image = document.createElement("img");
    image.alt = "";
    stage.appendChild(image);

    var bar = document.createElement("div");
    bar.className = "lightbox-bar";

    caption = document.createElement("p");
    caption.className = "lightbox-caption";

    position = document.createElement("p");
    position.className = "lightbox-position";

    var controls = document.createElement("div");
    controls.className = "lightbox-controls";
    controls.appendChild(button("Previous picture", "\u2190", function () { step(-1); }));
    controls.appendChild(button("Next picture", "\u2192", function () { step(1); }));
    controls.appendChild(button("Close viewer", "Close", close));

    bar.appendChild(caption);
    bar.appendChild(position);
    bar.appendChild(controls);

    box.appendChild(stage);
    box.appendChild(bar);

    box.addEventListener("click", function (event) {
      if (event.target === box || event.target === stage) close();
    });

    document.body.appendChild(box);
  }

  function button(label, glyph, onClick) {
    var el = document.createElement("button");
    el.type = "button";
    el.className = "lightbox-button";
    el.setAttribute("aria-label", label);
    el.textContent = glyph;
    el.addEventListener("click", onClick);
    return el;
  }

  function show(i) {
    index = (i + links.length) % links.length;
    var link = links[index];
    var alt = link.getAttribute("data-caption") || "";

    image.src = link.getAttribute("data-full") || link.href;
    image.alt = alt;
    caption.textContent = alt;
    position.textContent = index + 1 + " / " + links.length;
  }

  function step(delta) {
    show(index + delta);
  }

  function open(i) {
    if (!box) build();
    lastFocused = document.activeElement;
    show(i);
    document.body.classList.add("lightbox-open");
    // Force a frame so the opacity transition actually runs.
    requestAnimationFrame(function () {
      box.classList.add("is-open");
    });
    box.setAttribute("aria-hidden", "false");
    var first = box.querySelector(".lightbox-button");
    if (first) first.focus();
    document.addEventListener("keydown", onKeydown);
  }

  function close() {
    if (!box) return;
    box.classList.remove("is-open");
    box.setAttribute("aria-hidden", "true");
    document.body.classList.remove("lightbox-open");
    document.removeEventListener("keydown", onKeydown);
    window.setTimeout(function () {
      if (!box.classList.contains("is-open")) image.src = "";
    }, 200);
    if (lastFocused && typeof lastFocused.focus === "function") {
      lastFocused.focus();
    }
  }

  function onKeydown(event) {
    switch (event.key) {
      case "Escape":
        close();
        break;
      case "ArrowRight":
        event.preventDefault();
        step(1);
        break;
      case "ArrowLeft":
        event.preventDefault();
        step(-1);
        break;
      case "Tab":
        trapFocus(event);
        break;
    }
  }

  function trapFocus(event) {
    var focusable = box.querySelectorAll(".lightbox-button");
    if (focusable.length === 0) return;
    var first = focusable[0];
    var last = focusable[focusable.length - 1];

    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  }

  links.forEach(function (link, i) {
    link.addEventListener("click", function (event) {
      // Let modifier-clicks open in a new tab, as the visitor expects.
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
        return;
      }
      event.preventDefault();
      open(i);
    });
  });
})();
