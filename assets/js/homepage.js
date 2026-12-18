/* INFERNO LEGEND homepage intro — plain JavaScript, no libraries.
   Intentionally plays on every homepage load, as requested. */
(function () {
    "use strict";

    var intro = document.getElementById("il-intro");
    if (!intro) return;

    var skipButton = document.getElementById("il-intro-skip");
    var reducedMotion = window.matchMedia &&
        window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    function hideIntro() {
        intro.classList.add("il-intro-hidden");
        intro.classList.remove("il-intro-playing");
        intro.setAttribute("aria-hidden", "true");
        document.body.classList.remove("il-intro-open");
    }

    if (reducedMotion) {
        hideIntro();
        return;
    }

    intro.classList.add("il-intro-playing");
    intro.setAttribute("aria-hidden", "false");
    document.body.classList.add("il-intro-open");

    var timeoutId = window.setTimeout(hideIntro, 5600);

    function skip() {
        window.clearTimeout(timeoutId);
        hideIntro();
    }

    if (skipButton) {
        skipButton.addEventListener("click", skip);
    }

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !intro.classList.contains("il-intro-hidden")) {
            skip();
        }
    });
})();
