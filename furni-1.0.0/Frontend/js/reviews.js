const Reviews = (function () {
    "use strict";

    let activeProductId = null;
    let requestVersion = 0;

    function showMessage(message, success = false) {
        $("#review-message")
            .removeClass("alert alert-success alert-danger")
            .addClass(
                success
                    ? "alert alert-success"
                    : "alert alert-danger"
            )
            .text(message);
    }

    function clearMessage() {
        $("#review-message")
            .removeClass("alert alert-success alert-danger")
            .empty();
    }

    function resetForm() {
        $("#review-id").val("");
        $("#review-rating").val("5");
        $("#review-comment").val("");

        $("#review-form-title").text("Write a Review");
        $("#review-submit").text("Submit Review");
        $("#review-cancel").addClass("d-none");
    }

    function stars(rating) {
        const value = Math.max(
            0,
            Math.min(5, Math.round(Number(rating) || 0))
        );

        return "★".repeat(value) +
               "☆".repeat(5 - value);
    }

    function isCurrent(productId, version) {
        return activeProductId === productId &&
            requestVersion === version &&
            window.location.hash === "#product" &&
            Number(sessionStorage.getItem(
                "furniera_product_id"
            )) === productId;
    }

    function renderReview(review, productId) {
        const user = Auth.getCurrentUser();

        const canManage = user && (
            user.role === "admin" ||
            Number(user.id) === Number(review.user_id)
        );

        const card = $("<div>", {
            class: "border rounded p-3 mb-3"
        });

        const header = $("<div>", {
            class: "d-flex justify-content-between flex-wrap"
        });

        const author = $("<strong>").text(
            review.full_name ||
            review.user_name ||
            (
                user &&
                Number(user.id) === Number(review.user_id)
                    ? user.full_name
                    : "Customer #" + review.user_id
            )
        );

        const rating = $("<span>", {
            class: "text-warning fs-5"
        }).text(stars(review.rating));

        header.append(author, rating);

        card.append(header);

        if (review.created_at) {
            card.append(
                $("<small>", {
                    class: "text-muted"
                }).text(review.created_at)
            );
        }

        card.append(
            $("<p>", {
                class: "mt-3 mb-2"
            }).text(review.comment || "No written comment.")
        );

        if (canManage) {
            const editButton = $("<button>", {
                type: "button",
                class: "btn btn-sm btn-outline-dark me-2"
            }).text("Edit");

            editButton.on("click", function () {
                clearMessage();

                $("#review-id").val(review.id);
                $("#review-rating").val(review.rating);
                $("#review-comment").val(review.comment || "");

                $("#review-form-title").text("Edit Review");
                $("#review-submit").text("Save Changes");
                $("#review-cancel").removeClass("d-none");

                document.getElementById("review-form")
                    ?.scrollIntoView({
                        behavior: "smooth",
                        block: "center"
                    });
            });

            const deleteButton = $("<button>", {
                type: "button",
                class: "btn btn-sm btn-danger"
            }).text("Delete");

            deleteButton.on("click", async function () {
                if (!confirm("Delete this review?")) return;

                const version = requestVersion;
                deleteButton.prop("disabled", true);

                try {
                    await Api.delete("/reviews/" + review.id);

                    if (!isCurrent(productId, version)) return;

                    await load(productId);

                    if (activeProductId === productId &&
                        window.location.hash === "#product") {
                        showMessage(
                            "Review deleted successfully.",
                            true
                        );
                    }

                } catch (error) {
                    if (isCurrent(productId, version)) {
                        showMessage(
                            error.message ||
                            "Unable to delete review."
                        );
                    }
                } finally {
                    deleteButton.prop("disabled", false);
                }
            });

            card.append(editButton, deleteButton);
        }

        return card;
    }

    function bindForm(productId) {
        $("#review-cancel")
            .off(".reviews")
            .on("click.reviews", function () {
                resetForm();
                clearMessage();
            });

        $("#review-form")
            .off(".reviews")
            .on("submit.reviews", async function (event) {
                event.preventDefault();

                if (!Auth.isLoggedIn()) {
                    Api.redirectToLogin();
                    return;
                }

                const version = requestVersion;
                const reviewId = $("#review-id").val();

                const rating = Number(
                    $("#review-rating").val()
                );

                const comment = $("#review-comment")
                    .val()
                    .trim();

                if (!Number.isInteger(rating) ||
                    rating < 1 || rating > 5) {
                    showMessage(
                        "Rating must be between 1 and 5."
                    );
                    return;
                }

                const button = $("#review-submit");

                button.prop("disabled", true);
                clearMessage();

                try {
                    if (reviewId) {
                        await Api.put(
                            "/reviews/" + reviewId,
                            { rating, comment }
                        );
                    } else {
                        await Api.post("/reviews", {
                            product_id: productId,
                            rating: rating,
                            comment: comment
                        });
                    }

                    if (!isCurrent(productId, version)) return;

                    await load(productId);

                    if (activeProductId === productId &&
                        window.location.hash === "#product") {
                        showMessage(
                            reviewId
                                ? "Review updated successfully."
                                : "Review submitted successfully.",
                            true
                        );
                    }

                } catch (error) {
                    if (isCurrent(productId, version)) {
                        showMessage(
                            error.message ||
                            "Unable to save review."
                        );
                    }
                } finally {
                    button.prop("disabled", false);
                }
            });
    }

    async function load(productId) {
        productId = Number(productId);

        if (!Number.isInteger(productId) ||
            productId <= 0) return;

        activeProductId = productId;
        const version = ++requestVersion;

        clearMessage();
        resetForm();

        $("#review-list").empty();
        $("#review-summary").text("Loading reviews...");
        $("#review-form").addClass("d-none");
        $("#review-login-message").addClass("d-none");

        try {
            const response = await Api.get("/reviews");

            if (!isCurrent(productId, version)) return;

            const allReviews = Array.isArray(response)
                ? response
                : response.reviews;

            if (!Array.isArray(allReviews)) {
                throw new Error("Invalid review response.");
            }

            const productReviews = allReviews.filter(
                review =>
                    Number(review.product_id) === productId
            );

            const container = $("#review-list");

            if (!productReviews.length) {
                $("#review-summary").text(
                    "No reviews yet. Be the first to review this product!"
                );
            } else {
                const average = productReviews.reduce(
                    (sum, review) =>
                        sum + Number(review.rating),
                    0
                ) / productReviews.length;

                $("#review-summary")
                    .empty()
                    .append(
                        $("<span>", {
                            class: "text-warning fs-3 me-2"
                        }).text(stars(average)),

                        $("<strong>").text(
                            average.toFixed(1) + " / 5"
                        ),

                        $("<span>", {
                            class: "text-muted ms-2"
                        }).text(
                            "(" + productReviews.length +
                            " reviews)"
                        )
                    );

                productReviews.forEach(function (review) {
                    container.append(
                        renderReview(review, productId)
                    );
                });
            }

            if (Auth.isLoggedIn()) {
                $("#review-form").removeClass("d-none");
                bindForm(productId);
            } else {
                $("#review-login-message")
                    .removeClass("d-none");
            }

        } catch (error) {
            if (!isCurrent(productId, version)) return;

            $("#review-summary").text(
                "Unable to load reviews."
            );

            showMessage(
                error.message || "Please try again."
            );
        }
    }

    return { load };

})();