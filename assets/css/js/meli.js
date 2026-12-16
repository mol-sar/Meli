
document.addEventListener("DOMContentLoaded", function () {
   
    const revealElements = document.querySelectorAll(
    // Homepage + Catalogue page
    ".section-heading, .category-card, .featured-card, .home-about, .catalogue-intro, .catalogue-heading, .catalogue-filters, .product-card, .catalogue-pagination"
);

    if (!("IntersectionObserver" in window)) {
        return;
    }

    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        return;
    }

    document.documentElement.classList.add("reveal-ready");

    revealElements.forEach(function (element, index) {
        element.classList.add("scroll-reveal");

        if (element.classList.contains("category-card") ||
            element.classList.contains("featured-card")) {
            element.style.transitionDelay = (index % 4) * 100 + "ms";
        }
    });

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add("is-visible");
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.12
    });

    revealElements.forEach(function (element) {
        observer.observe(element);
    });

});
