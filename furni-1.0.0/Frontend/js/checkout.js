(function () {
    "use strict";

    let submitting = false;
    let loading = false;
    let uncertainOrder = false;
    let readyItems = null;

    function money(value) {
        return "$" + Number(value).toFixed(2);
    }

    function showMessage(message, type = "danger") {

        $("#checkout-message")
            .removeClass(
                "alert alert-danger alert-success " +
                "alert-warning alert-info"
            )
            .addClass("alert alert-" + type)
            .text(message);
    }

    function clearMessage() {

        $("#checkout-message")
            .removeClass(
                "alert alert-danger alert-success " +
                "alert-warning alert-info"
            )
            .text("");
    }

    async function render() {

        if (!$("#checkout-items").length ||
            loading || submitting) {
            return;
        }

        loading = true;
        readyItems = null;

        $("#place-order-btn").prop("disabled", true);

        clearMessage();

        if (uncertainOrder) {
            showMessage(
                "A previous order request could not be confirmed. " +
                "Check whether the order exists before trying again.",
                "warning"
            );

            loading = false;
            return;
        }

        if (!Auth.isLoggedIn()) {

            loading = false;
            Api.redirectToLogin();
            return;
        }

        try {

            const response = await Api.get("/auth/me");

            const user = response.user || response;

            $("#checkout-name").val(user.full_name);
            $("#checkout-email").val(user.email);

            const items = await Cart.getDetails();

            const container = $("#checkout-items");

            container.empty();

            if (!items.length) {

                container.append(
                    $("<tr>").append(
                        $("<td>", { colspan: 2 })
                            .text("Your cart is empty.")
                    )
                );

                $("#checkout-subtotal, #checkout-total")
                    .text("$0.00");

                showMessage(
                    "Add products to your cart first.",
                    "warning"
                );

                return;
            }

            let total = 0;
            let valid = true;

            items.forEach(function (item) {

                if (!item.valid) {
                    valid = false;
                }

                total += item.total;

                const row = $("<tr>");

                const name = $("<td>").text(
                    (item.product?.name || "Unavailable product") +
                    " × " + item.quantity
                );

                if (!item.valid) {

                    name.append(
                        $("<p>", {
                            class: "small text-danger"
                        }).text("Insufficient stock or unavailable.")
                    );
                }

                row.append(name);

                row.append(
                    $("<td>").text(money(item.total))
                );

                container.append(row);
            });

            $("#checkout-subtotal").text(money(total));
            $("#checkout-total").text(money(total));

            if (!valid) {

                showMessage(
                    "Please return to your cart and correct " +
                    "unavailable products or quantities."
                );

                return;
            }

            readyItems = JSON.stringify(Cart.getItems());

            $("#place-order-btn").prop("disabled", false);

        } catch (error) {

            showMessage(
                error.message || "Unable to load checkout."
            );

        } finally {

            loading = false;
        }
    }

    async function placeOrder() {

        if (submitting || loading ||
            uncertainOrder || !readyItems) {
            return;
        }

        if (!Auth.isLoggedIn()) {

            Api.redirectToLogin();
            return;
        }

        const button = $("#place-order-btn");

        submitting = true;

        button
            .prop("disabled", true)
            .text("Placing Order...");

        clearMessage();

        let requestSent = false;

        try {

            const items = await Cart.getDetails();

            if (!items.length) {
                throw new Error("Your cart is empty.");
            }

            if (items.some(item => !item.valid)) {
                throw new Error(
                    "Some products are no longer available " +
                    "in the requested quantity."
                );
            }

            const payload = {
                items: items.map(function (item) {
                    return {
                        product_id: item.product_id,
                        quantity: item.quantity
                    };
                })
            };

            if (JSON.stringify(payload.items) !== readyItems) {
                throw new Error(
                    "Your cart has changed. Review it again."
                );
            }

            const latestTotal = items.reduce(
                (sum, item) => sum + item.total, 0
            );

            if (money(latestTotal) !==
                $("#checkout-total").text()) {
                throw new Error(
                    "Product prices have changed. " +
                    "Review your updated order."
                );
            }

            requestSent = true;

            const order = await Api.post("/orders", payload);

            if (!order || !order.id) {
                throw new Error(
                    "The order response could not be confirmed."
                );
            }

            readyItems = null;

            Cart.clear();

            $("#checkout-items").empty();

            const confirmation = $("<div>", {
                class: "text-center py-4"
            });

            confirmation.append(
                $("<h2>", {
                    class: "text-success"
                }).text("Thank you for your order!")
            );

            confirmation.append(
                $("<p>").text(
                    "Order #" + order.id +
                    " has been successfully created."
                )
            );

            confirmation.append(
                $("<p>").text(
                    "Order status: " + order.status
                )
            );

            confirmation.append(
                $("<h4>").text(
                    "Total: " + money(order.total_amount)
                )
            );

            confirmation.append(
                $("<a>", {
                    href: "#shop",
                    class: "btn btn-black mt-3"
                }).text("Continue Shopping")
            );

            $("#checkout-items").append(
                $("<tr>").append(
                    $("<td>", {
                        colspan: 2
                    }).append(confirmation)
                )
            );

            $("#checkout-subtotal, #checkout-total")
                .text(money(order.total_amount));

            button.hide();

            showMessage(
                "Your order has been placed successfully.",
                "success"
            );

        } catch (error) {

            if (requestSent &&
                ![400, 401, 403, 404, 409, 422]
                    .includes(error.status)) {

                uncertainOrder = true;

                showMessage(
                    "The order could not be confirmed. " +
                    "Check your database before submitting again.",
                    "warning"
                );

            } else {

                showMessage(
                    error.message || "Unable to place order."
                );
            }

            readyItems = null;

        } finally {

            submitting = false;

            button
                .text("Place Order")
                .prop("disabled", true);
        }
    }

    window.Checkout = {
        render,
        placeOrder
    };

    $(document).ready(function () {

        $(document).on(
            "click",
            "#place-order-btn",
            placeOrder
        );
    });

})();