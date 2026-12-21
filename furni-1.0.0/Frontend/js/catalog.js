(function () {
    "use strict";

    let products = [];
    let categories = [];
    let selectedCategory = "all";
    let selectedCurrency = "USD";
    let exchangeRate = 1;
    let currencyRequest = 0;
    let catalogRequest = 0;
    let productRequest = 0;

    function imagePath(path) {

        const fallback = "../images/sofa.png";

        if (!path) return fallback;

        if (/^https?:\/\//i.test(path)) {
            return path;
        }

        if (/^images\/[\w .-]+$/i.test(path)) {
            return "../" + path;
        }

        return fallback;
    }

    function formatPrice(price, converted = false) {

        const currency = converted
            ? selectedCurrency
            : "USD";

        const amount = Number(price) *
            (converted ? exchangeRate : 1);

        return new Intl.NumberFormat("en-US", {
            style: "currency",
            currency: currency
        }).format(amount);
    }

    // ==========================================
    // PRODUCT CARD
    // ==========================================

    function productCard(product, converted = false) {

        const column = $("<div>", {
            class: "col-12 col-md-4 col-lg-3 mb-5"
        });

        const link = $("<a>", {
            class: "product-item",
            href: "#product"
        });

        link.on("click", function (event) {

            event.preventDefault();

            sessionStorage.setItem(
                "furniera_product_id",
                product.id
            );

            window.location.hash = "#product";
        });

        const image = $("<img>", {
            src: imagePath(product.image_url),
            alt: product.name,
            class: "img-fluid product-thumbnail"
        });

        image.one("error", function () {
            this.src = "../images/sofa.png";
        });

        const name = $("<h3>", {
            class: "product-title"
        }).text(product.name);

        const price = $("<strong>", {
            class: "product-price"
        }).text(formatPrice(product.price, converted));

        const stock = $("<p>", {
            class: Number(product.stock) > 0
                ? "text-success small"
                : "text-danger small"
        }).text(
            Number(product.stock) > 0
                ? "In stock"
                : "Out of stock"
        );

        const icon = $("<span>", {
            class: "icon-cross"
        }).append(
            $("<img>", {
                src: "../images/cross.svg",
                class: "img-fluid",
                alt: "View product"
            })
        );

        link.append(image, name, price, stock, icon);

        column.append(link);

        return column;
    }

    // ==========================================
    // RENDER PRODUCTS
    // ==========================================

    function renderProducts() {

        const container = $("#shop-products");

        if (!container.length) return;

        container.empty();

        const search = ($("#product-search").val() || "")
            .toLowerCase()
            .trim();

        const filtered = products.filter(function (product) {

            const categoryMatches =
                selectedCategory === "all" ||
                String(product.category_id) ===
                String(selectedCategory);

            const searchMatches =
                product.name.toLowerCase().includes(search) ||
                String(product.description || "")
                    .toLowerCase().includes(search);

            return categoryMatches && searchMatches;
        });

        if (!filtered.length) {

            container.append(
                $("<p>").text("No products found.")
            );

            return;
        }

        filtered.forEach(function (product) {

            container.append(
                productCard(product, true)
            );
        });
    }

    // ==========================================
    // CATEGORY FILTERS
    // ==========================================

    function renderCategories() {

        const container = $("#category-filters");

        container.empty();

        const options = [
            { id: "all", name: "All" },
            ...categories
        ];

        options.forEach(function (category) {

            const item = $("<li>").text(category.name);

            if (
                String(category.id) ===
                String(selectedCategory)
            ) {
                item.addClass("active");
            }

            item.on("click", function () {

                selectedCategory = category.id;

                container.find("li").removeClass("active");

                item.addClass("active");

                renderProducts();
            });

            container.append(item);
        });
    }

    // ==========================================
    // LOAD SHOP
    // ==========================================

    async function loadShop() {

        const request = ++catalogRequest;

        $("#shop-message").text("Loading products...");

        try {

            const results = await Promise.all([
                Api.get("/products"),
                Api.get("/categories")
            ]);

            if (request !== catalogRequest) return;

            products = results[0];

            categories = results[1];

            renderCategories();

            renderProducts();

            $("#shop-message").text("");

            $("#product-search")
                .off(".catalog")
                .on("input.catalog", renderProducts);

            // Currency conversion

            $("#currency-select")
                .val(selectedCurrency)
                .off(".catalog")
                .on("change.catalog", async function () {

                    const currentRequest = ++currencyRequest;

                    const currency = this.value;

                    try {

                        let rate = 1;

                        if (currency !== "USD") {

                            const response = await Api.get(
                                "/currency?from=USD&to=" +
                                encodeURIComponent(currency)
                            );

                            rate = Number(
                                response.rate ??
                                response.conversion_rate
                            );

                            if (
                                !Number.isFinite(rate) ||
                                rate <= 0
                            ) {

                                throw new Error(
                                    "Invalid exchange rate."
                                );
                            }
                        }

                        if (
                            currentRequest !== currencyRequest
                        ) {
                            return;
                        }

                        selectedCurrency = currency;

                        exchangeRate = rate;

                        renderProducts();

                        $("#shop-message").text(
                            currency === "USD"
                                ? ""
                                : "Converted prices are estimates. " +
                                  "Orders are charged in USD."
                        );

                    } catch (error) {

                        if (
                            currentRequest !== currencyRequest
                        ) {
                            return;
                        }

                        $("#currency-select")
                            .val(selectedCurrency);

                        $("#shop-message").text(
                            error.message ||
                            "Currency conversion failed."
                        );
                    }
                });

        } catch (error) {

            if (request !== catalogRequest) return;

            $("#shop-products").empty();

            $("#shop-message").text(
                error.message ||
                "Unable to load products."
            );
        }
    }

    // ==========================================
    // LOAD HOME PAGE PRODUCTS
    // ==========================================

    async function loadHome() {

        const container = $("#featured-products");

        if (!container.length) return;

        try {

            const data = await Api.get("/products");

            container.empty();

            data.slice(0, 3).forEach(function (product) {

                container.append(
                    productCard(product)
                );
            });

        } catch (error) {

            container.text(
                error.message ||
                "Unable to load products."
            );
        }
    }

    // ==========================================
    // LOAD PRODUCT DETAILS
    // ==========================================

    async function loadProduct() {

        const request = ++productRequest;

        const id = Number(
            sessionStorage.getItem("furniera_product_id")
        );

        function isCurrentProduct() {

            return request === productRequest &&
                window.location.hash === "#product" &&
                Number(
                    sessionStorage.getItem("furniera_product_id")
                ) === id;
        }

        $("#product-content").hide();

        $("#product-reviews").hide();

        $("#detail-add-to-cart").prop("disabled", true);

        $("#product-message")
            .removeClass("text-success text-danger")
            .text("Loading product...");

        if (!Number.isInteger(id) || id <= 0) {

            $("#product-message").text(
                "Please select a product from the shop."
            );

            return;
        }

        try {

            const product = await Api.get("/products/" + id);

            if (!isCurrentProduct()) return;

            $("#detail-name").text(product.name);

            $("#detail-description").text(
                product.description
            );

            $("#detail-price").text(
                formatPrice(product.price)
            );

            $("#detail-image")
                .off(".catalog")
                .one("error.catalog", function () {
                    this.src = "../images/sofa.png";
                })
                .attr("src", imagePath(product.image_url))
                .attr("alt", product.name);

            const stock = Number(product.stock);

            $("#detail-stock").text(
                stock > 0
                    ? stock + " items available"
                    : "Out of stock"
            );

            $("#detail-quantity")
                .attr("max", Math.max(1, stock))
                .val(1)
                .prop("disabled", stock <= 0);

            // Add product to cart

            $("#detail-add-to-cart")
                .prop("disabled", stock <= 0)
                .off(".cart")
                .on("click.cart", async function () {

                    const button = $(this);

                    const quantity = Number(
                        $("#detail-quantity").val()
                    );

                    if (
                        !Number.isInteger(quantity) ||
                        quantity < 1 ||
                        quantity > stock
                    ) {

                        $("#product-message")
                            .removeClass("text-success")
                            .addClass("text-danger")
                            .text("Please enter a valid quantity.");

                        return;
                    }

                    button.prop("disabled", true);

                    try {

                        await Cart.add(product.id, quantity);

                        if (!isCurrentProduct()) return;

                        $("#product-message")
                            .removeClass("text-danger")
                            .addClass("text-success")
                            .text(
                                "Product successfully added to cart!"
                            );

                    } catch (error) {

                        if (!isCurrentProduct()) return;

                        $("#product-message")
                            .removeClass("text-success")
                            .addClass("text-danger")
                            .text(
                                error.message ||
                                "Unable to add product to cart."
                            );

                    } finally {

                        if (isCurrentProduct()) {

                            button.prop(
                                "disabled",
                                stock <= 0
                            );
                        }
                    }
                });

            $("#product-message").text("");

            $("#product-content").show();

        } catch (error) {

            if (!isCurrentProduct()) return;

            $("#product-message")
                .addClass("text-danger")
                .text(
                    error.message ||
                    "Unable to load product."
                );

            return;
        }

        // ==========================================
        // LOAD CUSTOMER REVIEWS
        // ==========================================

        if (!isCurrentProduct()) return;

        $("#product-reviews").show();

        $("#review-summary").text("Loading reviews...");

        $("#review-list").empty();

        $("#review-message").empty();

        $("#review-form").addClass("d-none");

        $("#review-login-message").addClass("d-none");

        try {

            if (
                typeof Reviews === "undefined" ||
                typeof Reviews.load !== "function"
            ) {

                throw new Error(
                    "Reviews module is not available."
                );
            }

            await Reviews.load(id);

        } catch (error) {

            if (!isCurrentProduct()) return;

            $("#review-summary").text(
                "Unable to load customer reviews."
            );

            $("#review-message")
                .removeClass("text-success")
                .addClass("text-danger")
                .text(
                    error.message ||
                    "Please try again later."
                );

            console.error("Reviews error:", error);
        }
    }

    // ==========================================
    // SPA PAGE INITIALIZATION
    // ==========================================

    window.initializeDynamicPage = function (page) {

        if (page === "shop") {

            loadShop();
        }

        if (page === "home") {

            loadHome();
        }

        if (page === "product") {

            loadProduct();
        }

        if (page === "cart") {

            Cart.render();
        }

        if (page === "checkout") {

            $("#place-order-btn").show();

            Checkout.render();
        }

        if (page === "profile") {

            Account.loadProfile();
        }

        if (page === "orders") {

            Account.loadOrders();
        }
        if( page === "admin") {

            Admin.load();
        }
    };

})();