$(document).ready(function () {

    const app = $.spapp({
        defaultView: "#home",
        templateDir: "./",
        pageNotFound: false
    });

    function initializePage(page) {

        if (typeof window.initializePageFeatures === "function") {
            window.initializePageFeatures();
        }

        if (typeof window.updateAccountNavigation === "function") {
        window.updateAccountNavigation();
        }

        if (typeof window.initializeDynamicPage === "function") {
            window.initializeDynamicPage(page);
        }
    }

    const pages = [
        "home",
        "shop",
        "about",
        "blog",
        "contact",
        "cart",
        "checkout",
        "product",
        "profile",
        "orders",
        "admin",
    ];

    pages.forEach(function (page) {

        app.route({
            view: page,
            load: "pages/" + page + ".html",

            onCreate: function () {
                initializePage(page);
            },

            onReady: function () {
                initializePage(page);
            }
        });

    });

    function updateActiveNav() {

        const currentPage = window.location.hash || "#home";

        $(".custom-navbar-nav li").removeClass("active");

        $(".custom-navbar-nav a").each(function () {

            if ($(this).attr("href") === currentPage) {
                $(this).closest("li").addClass("active");
            }

        });
    }

    $(window).on("hashchange", updateActiveNav);

    app.run();
    updateActiveNav();

});