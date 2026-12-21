(function () {
    "use strict";

    let profileLoading = false;
    let profileSaving = false;
    let ordersLoading = false;
    let detailsLoading = false;
    let profileUserId = null;

    function money(value) {
        return "$" + Number(value).toFixed(2);
    }

    function requireLogin() {
        if (!Auth.isLoggedIn()) {
            Api.redirectToLogin();
            return false;
        }

        return true;
    }

    function message(selector, text, type = "danger") {
        $(selector)
            .removeClass(
                "alert alert-danger alert-success " +
                "alert-info alert-warning"
            )
            .addClass(text ? "alert alert-" + type : "")
            .text(text);
    }

    function statusBadge(status) {

        const colors = {
            pending: "warning",
            processing: "info",
            shipped: "primary",
            delivered: "success",
            completed: "success",
            cancelled: "danger"
        };

        return $("<span>", {
            class: "badge bg-" +
                (colors[status] || "secondary")
        }).text(status || "Unknown");
    }

    async function loadProfile() {

        if (!$("#profile-form").length ||
            profileLoading || profileSaving ||
            !requireLogin()) {
            return;
        }

        profileLoading = true;
        profileUserId = null;

        $("#save-profile").prop("disabled", true);

        message("#profile-message", "");

        try {

            const response = await Api.get("/auth/me");
            const user = response.user || response;

            profileUserId = Number(user.id);

            $("#profile-name").val(user.full_name);
            $("#profile-email").val(user.email);
            $("#profile-role").val(user.role);
            $("#profile-created").val(
                user.created_at || "Not available"
            );

            $("#save-profile").prop("disabled", false);

        } catch (error) {

            message(
                "#profile-message",
                error.message || "Unable to load profile."
            );

        } finally {
            profileLoading = false;
        }
    }

    async function saveProfile(event) {

        event.preventDefault();

        if (profileSaving || profileLoading ||
            !profileUserId || !requireLogin()) {
            return;
        }

        const fullName = $("#profile-name").val().trim();
        const email = $("#profile-email").val().trim();

        if (!fullName || !email) {
            message(
                "#profile-message",
                "Name and email are required."
            );
            return;
        }

        profileSaving = true;

        $("#save-profile")
            .prop("disabled", true)
            .text("Saving...");

        try {

            await Api.put("/users/" + profileUserId, {
                full_name: fullName,
                email: email
            });

            const response = await Api.get("/auth/me");
            const user = response.user || response;

            const remember = Boolean(
                localStorage.getItem("furniera_token")
            );

            Api.saveSession(
                Api.getToken(),
                user,
                remember
            );

            $("#nav-user-name").text(user.full_name);
            $("#profile-name").val(user.full_name);
            $("#profile-email").val(user.email);

            message(
                "#profile-message",
                "Profile updated successfully!",
                "success"
            );

        } catch (error) {

            message(
                "#profile-message",
                error.message || "Unable to update profile."
            );

        } finally {

            profileSaving = false;

            $("#save-profile")
                .prop("disabled", false)
                .text("Save Changes");
        }
    }

    async function loadOrders() {

        if (!$("#customer-orders").length ||
            ordersLoading || !requireLogin()) {
            return;
        }

        ordersLoading = true;

        $("#order-details").addClass("d-none");

        message("#orders-message", "");

        try {

            const orders = await Api.get("/orders/me");

            const container = $("#customer-orders");

            container.empty();

            if (!orders.length) {

                container.append(
                    $("<tr>").append(
                        $("<td>", { colspan: 5 })
                            .text("You have no orders yet.")
                    )
                );

                return;
            }

            orders.forEach(function (order) {

                const button = $("<button>", {
                    type: "button",
                    class: "btn btn-black btn-sm"
                }).text("View Details");

                button.on("click", function () {
                    loadOrderDetails(Number(order.id));
                });

                const row = $("<tr>");

                row.append(
                    $("<td>").text("#" + order.id),
                    $("<td>").text(order.created_at),
                    $("<td>").text(money(order.total_amount)),
                    $("<td>").append(statusBadge(order.status)),
                    $("<td>").append(button)
                );

                container.append(row);
            });

        } catch (error) {

            $("#customer-orders").empty();

            message(
                "#orders-message",
                error.message || "Unable to load orders."
            );

        } finally {
            ordersLoading = false;
        }
    }

    async function loadOrderDetails(orderId) {

        if (detailsLoading || !requireLogin()) {
            return;
        }

        if (!Number.isInteger(orderId) || orderId <= 0) {
            return;
        }

        detailsLoading = true;

        message("#orders-message", "");

        $("#order-details").addClass("d-none");

        try {

            const [order, items, products] = await Promise.all([
                Api.get("/orders/" + orderId),
                Api.get("/orders/" + orderId + "/items"),
                Api.get("/products")
            ]);

            $("#order-details-title").text(
                "Order #" + order.id
            );

            $("#order-details-status")
                .empty()
                .append(
                    document.createTextNode("Status: "),
                    statusBadge(order.status)
                );

            const container = $("#order-details-items");

            container.empty();

            items.forEach(function (item) {

                const product = products.find(
                    p => Number(p.id) === Number(item.product_id)
                );

                const name = item.product_name ||
                    product?.name ||
                    "Product #" + item.product_id;

                container.append(
                    $("<tr>").append(
                        $("<td>").text(name),
                        $("<td>").text(item.quantity),
                        $("<td>").text(money(item.unit_price)),
                        $("<td>").text(
                            money(
                                Number(item.unit_price) *
                                Number(item.quantity)
                            )
                        )
                    )
                );
            });

            $("#order-details-total").text(
                "Total: " + money(order.total_amount)
            );

            if (location.hash === "#orders") {
                $("#order-details").removeClass("d-none");
            }

        } catch (error) {

            message(
                "#orders-message",
                error.message || "Unable to load order details."
            );

        } finally {
            detailsLoading = false;
        }
    }

    window.Account = {
        loadProfile,
        loadOrders,
        loadOrderDetails
    };

    $(document).ready(function () {

        $(document).on(
            "submit",
            "#profile-form",
            saveProfile
        );

        $(document).on(
            "click",
            "#close-order-details",
            function () {
                $("#order-details").addClass("d-none");
            }
        );
    });

})();