(function () {
    "use strict";

    const STORAGE_KEY = "furniera_cart";

    function getItems() {
        try {
            const items = JSON.parse(
                localStorage.getItem(STORAGE_KEY) || "[]"
            );

            return Array.isArray(items)
                ? items.filter(item =>
                    Number.isInteger(item.product_id) &&
                    item.product_id > 0 &&
                    Number.isInteger(item.quantity) &&
                    item.quantity > 0
                )
                : [];

        } catch {
            return [];
        }
    }

    function saveItems(items) {
        localStorage.setItem(
            STORAGE_KEY,
            JSON.stringify(items)
        );

        updateCount();
    }

    function updateCount() {
        const count = getItems().reduce(
            (sum, item) => sum + item.quantity, 0
        );

        $("#cart-count").text(count).css("opacity", "1");
    }

    function money(value) {
        return "$" + Number(value).toFixed(2);
    }

    function imagePath(path) {
        if (path && /^images\/[\w .-]+$/i.test(path)) {
            return "../" + path;
        }

        if (path && /^https?:\/\//i.test(path)) {
            return path;
        }

        return "../images/sofa.png";
    }

    async function add(productId, quantity) {

        productId = Number(productId);
        quantity = Number(quantity);

        if (!Number.isInteger(productId) || productId <= 0) {
            throw new Error("Invalid product.");
        }

        if (!Number.isInteger(quantity) || quantity < 1) {
            throw new Error("Invalid quantity.");
        }

        const product = await Api.get(
            "/products/" + productId
        );

        const items = getItems();

        const existing = items.find(
            item => item.product_id === productId
        );

        const newQuantity =
            (existing ? existing.quantity : 0) + quantity;

        if (newQuantity > Number(product.stock)) {
            throw new Error(
                "Only " + product.stock + " items available."
            );
        }

        if (existing) {
            existing.quantity = newQuantity;
        } else {
            items.push({
                product_id: productId,
                quantity: quantity
            });
        }

        saveItems(items);
    }

    function remove(productId) {
        saveItems(
            getItems().filter(
                item => item.product_id !== productId
            )
        );
    }

    function clear() {
        saveItems([]);
    }

    async function getDetails() {

        const items = getItems();

        if (!items.length) return [];

        const products = await Api.get("/products");

        return items.map(item => {

            const product = products.find(
                p => Number(p.id) === item.product_id
            );

            return {
                ...item,
                product: product || null,
                valid: Boolean(
                    product &&
                    item.quantity <= Number(product.stock)
                ),
                total: product
                    ? Number(product.price) * item.quantity
                    : 0
            };
        });
    }

    let rendering = false;
    let changingQuantity = false;

    async function render() {

        const container = $("#cart-items");

        if (!container.length || rendering) return;

        rendering = true;

        $("#cart-message").text("Loading cart...");
        $("#proceed-checkout").prop("disabled", true);
        $("#update-cart").prop("disabled", true);

        try {

            const items = await getDetails();

            container.empty();

            let total = 0;
            let valid = items.length > 0;

            if (!items.length) {
                container.append(
                    $("<tr>").append(
                        $("<td>", { colspan: 6 })
                            .text("Your shopping cart is empty.")
                    )
                );
            }

            items.forEach(function (item) {

                const product = item.product;
                const row = $("<tr>");

                if (!item.valid) valid = false;

                total += item.total;

                const image = $("<img>", {
                    src: imagePath(product?.image_url),
                    alt: product?.name || "Unavailable product",
                    class: "img-fluid"
                }).css({
                    width: "100px",
                    height: "100px",
                    objectFit: "contain"
                });

                image.one("error", function () {
                    this.src = "../images/sofa.png";
                });

                row.append(
                    $("<td>").append(image)
                );

                const name = $("<td>").text(
                    product?.name || "Product unavailable"
                );

                if (!item.valid) {
                    name.append(
                        $("<p>", {
                            class: "text-danger small"
                        }).text(
                            product
                                ? "Available stock: " + product.stock
                                : "This product no longer exists."
                        )
                    );
                }

                row.append(name);

                row.append(
                    $("<td>").text(
                        product ? money(product.price) : "—"
                    )
                );

                const decrease = $("<button>", {
                    type: "button",
                    class: "btn btn-outline-black btn-sm"
                }).text("−");

                decrease.prop("disabled", item.quantity <= 1);

                decrease.on("click", function () {
                    changeQuantity(item.product_id, -1);
                });

                const increase = $("<button>", {
                    type: "button",
                    class: "btn btn-outline-black btn-sm"
                }).text("+");

                increase.prop(
                    "disabled",
                    !product ||
                    item.quantity >= Number(product.stock)
                );

                increase.on("click", function () {
                    changeQuantity(item.product_id, 1);
                });

                const quantity = $("<span>", {
                    class: "mx-3"
                }).text(item.quantity);

                row.append(
                    $("<td>").append(
                        decrease, quantity, increase
                    )
                );

                row.append(
                    $("<td>").text(money(item.total))
                );

                const removeButton = $("<button>", {
                    type: "button",
                    class: "btn btn-black btn-sm"
                }).text("X");

                removeButton.on("click", function () {
                    remove(item.product_id);
                    render();
                });

                row.append(
                    $("<td>").append(removeButton)
                );

                container.append(row);
            });

            $("#subtotal").text(money(total));
            $("#total").text(money(total));

            $("#proceed-checkout").prop("disabled", !valid);

            $("#cart-message").text(
                items.length && !valid
                    ? "Please correct unavailable quantities."
                    : ""
            );

        } catch (error) {

            $("#subtotal, #total").text("—");

            $("#cart-message").text(
                error.message || "Unable to load cart."
            );

        } finally {
            rendering = false;
            $("#update-cart").prop("disabled", false);
        }
    }

    async function changeQuantity(productId, change) {

        if (rendering || changingQuantity) return;

        changingQuantity = true;

        try {

            if (change > 0) {

                await add(productId, change);

            } else {

                const items = getItems();

                const item = items.find(
                    item => item.product_id === productId
                );

                if (item && item.quantity > 1) {
                    item.quantity--;
                    saveItems(items);
                }
            }

            await render();

        } catch (error) {

            $("#cart-message").text(error.message);

        } finally {

            changingQuantity = false;

        }
    }

    window.Cart = {
        getItems,
        getDetails,
        add,
        remove,
        clear,
        render,
        updateCount
    };

    $(document).ready(function () {

        updateCount();

        $(document).on("click", "#update-cart", function () {
            render();
        });

        $(document).on(
            "click",
            "#proceed-checkout",
            function () {

                if (!Auth.isLoggedIn()) {
                    Api.redirectToLogin();
                    return;
                }

                window.location.hash = "#checkout";
            }
        );

        window.addEventListener("storage", function (event) {
            if (event.key === STORAGE_KEY) {
                updateCount();

                if (location.hash === "#cart") {
                    render();
                }
            }
        });
    });

})();