const Admin = (() => {

    let currentEntity = "dashboard";
    let records = [];
    let editingId = null;
    let requestVersion = 0;

    const statuses = [
        "pending",
        "processing",
        "shipped",
        "delivered",
        "completed",
        "cancelled"
    ];

    const entities = {

        products: {
            title: "Products",
            columns: [
                "id", "name", "category_id",
                "price", "stock"
            ],
            fields: [
                {
                    name: "name",
                    label: "Product Name",
                    required: true
                },
                {
                    name: "category_id",
                    label: "Category",
                    source: "/categories",
                    required: true
                },
                {
                    name: "description",
                    label: "Description",
                    type: "textarea"
                },
                {
                    name: "price",
                    label: "Price (USD)",
                    type: "number",
                    min: 0.01,
                    step: 0.01,
                    required: true
                },
                {
                    name: "stock",
                    label: "Stock",
                    type: "number",
                    min: 0,
                    required: true
                },
                {
                    name: "image_url",
                    label: "Image URL"
                }
            ]
        },

        categories: {
            title: "Categories",
            columns: [
                "id", "name", "description"
            ],
            fields: [
                {
                    name: "name",
                    label: "Category Name",
                    required: true
                },
                {
                    name: "description",
                    label: "Description",
                    type: "textarea"
                }
            ]
        },

        users: {
            title: "Users",
            columns: [
                "id", "full_name", "email",
                "role", "created_at"
            ],
            fields: [
                {
                    name: "full_name",
                    label: "Full Name",
                    required: true
                },
                {
                    name: "email",
                    label: "Email",
                    type: "email",
                    required: true
                },
                {
                    name: "password",
                    label: "Password",
                    type: "password",
                    createOnly: true,
                    required: true,
                    minlength: 8
                }
            ]
        },

        orders: {
            title: "Orders",
            columns: [
                "id", "user_id", "total_amount",
                "status", "created_at"
            ],
            fields: [
                {
                    name: "status",
                    label: "Order Status",
                    options: statuses,
                    required: true
                }
            ]
        },

        "order-items": {
            title: "Order Items",
            columns: [
                "id", "order_id", "product_id",
                "quantity", "unit_price"
            ],
            fields: [
                {
                    name: "order_id",
                    label: "Select Pending Order",
                    source: "/orders",
                    filter: order => order.status === "pending",
                    optionLabel: order =>
                        "Order #" + order.id +
                        " | Customer #" + order.user_id +
                        " | $" + Number(order.total_amount).toFixed(2),
                    required: true,
                    createOnly: true
                },
                {
                    name: "product_id",
                    label: "Product",
                    source: "/products",
                    filter: product => Number(product.stock) > 0,
                    optionLabel: product =>
                        product.name +
                        " | Stock" + product.stock +
                        " | $" + Number(product.stock).toFixed(2),
                    required: true,
                    createOnly: true
                },
                {
                    name: "quantity",
                    label: "Quantity",
                    type: "number",
                    min: 1,
                    required: true
                }
            ]
        },

        reviews: {
            title: "Reviews",
            columns: [
                "id", "product_id", "user_id",
                "rating", "comment"
            ],
            fields: [
                {
                    name: "product_id",
                    label: "Product",
                    source: "/products",
                    required: true,
                    createOnly: true
                },
                {
                    name: "rating",
                    label: "Rating",
                    type: "number",
                    min: 1,
                    max: 5,
                    required: true
                },
                {
                    name: "comment",
                    label: "Comment",
                    type: "textarea"
                }
            ]
        }
    };

    function message(text, type = "success") {

        $("#admin-message")
            .empty()
            .append(
                $("<div>")
                    .addClass("alert alert-" + type)
                    .attr("role", "alert")
                    .text(text)
            );
    }

    function clearMessage() {
        $("#admin-message").empty();
    }

    function formatLabel(value) {

        return value
            .replaceAll("_", " ")
            .replace(/\b\w/g, char => char.toUpperCase());
    }

    function formatValue(key, value) {

        if (value === null || value === undefined) {
            return "—";
        }

        if (
            ["price", "total_amount", "unit_price"]
                .includes(key)
        ) {
            return "$" + Number(value).toFixed(2);
        }

        return String(value);
    }

    function normalizeList(response) {

        if (Array.isArray(response)) {
            return response;
        }

        if (Array.isArray(response?.data)) {
            return response.data;
        }

        throw new Error("Unexpected API response.");
    }

    function closeEditor() {

        editingId = null;

        $("#admin-editor").addClass("d-none");

        $("#admin-form-fields").empty();
    }

    async function loadOverview() {

        const version = ++requestVersion;

        $("#admin-management").addClass("d-none");
        $("#admin-overview").removeClass("d-none");

        const container = $("#admin-statistics");

        container.empty().text("Loading dashboard...");

        const keys = Object.keys(entities);

        const results = await Promise.allSettled(
            keys.map(key => Api.get("/" + key))
        );

        if (version !== requestVersion) return;

        container.empty();

        keys.forEach(function (key, index) {

            const result = results[index];

            let count = "Unavailable";

            if (result.status === "fulfilled") {
                try {
                    count = normalizeList(result.value).length;
                } catch {
                    count = "Unavailable";
                }
            }

            const card = $("<div>")
                .addClass("admin-stat-card");

            card.append(
                $("<h3>").text(count),
                $("<p>").text(entities[key].title),
                $("<button>")
                    .attr("type", "button")
                    .addClass("btn btn-primary btn-sm")
                    .text("Manage")
                    .on("click", function () {
                        selectEntity(key);
                    })
            );

            container.append(
                $("<div>")
                    .addClass("col-md-6 col-xl-4")
                    .append(card)
            );
        });
    }

    async function selectEntity(entity) {

        currentEntity = entity;

        clearMessage();
        closeEditor();

        $("#admin-menu [data-entity]")
            .removeClass("active")
            .filter(function () {
                return $(this).data("entity") === entity;
            })
            .addClass("active");

        if (entity === "dashboard") {
            await loadOverview();
            return;
        }

        const config = entities[entity];

        if (!config) return;

        const version = ++requestVersion;

        $("#admin-overview").addClass("d-none");

        $("#admin-management").removeClass("d-none");

        $("#admin-title").text(config.title);

        $("#admin-search").val("");

        // Orders are created through customer checkout.
        $("#admin-add").toggleClass(
            "d-none",
            entity === "orders"
        );

        records = [];

        const header = $("<tr>");

        config.columns.forEach(function (column) {
            header.append(
                $("<th>").text(formatLabel(column))
            );
        });

        header.append($("<th>").text("Actions"));

        $("#admin-table-head").empty().append(header);

        $("#admin-table-body").empty().append(
            $("<tr>").append(
                $("<td>")
                    .attr("colspan", config.columns.length + 1)
                    .text("Loading records...")
            )
        );

        try {

            const response = await Api.get("/" + entity);

            if (version !== requestVersion) return;

            records = normalizeList(response);

            renderTable();

        } catch (error) {

            if (version !== requestVersion) return;

            $("#admin-table-body").empty();

            message(
                error.message || "Unable to load records.",
                "danger"
            );
        }
    }

    function renderTable() {

        const config = entities[currentEntity];

        if (!config) return;

        const body = $("#admin-table-body");

        const search = String(
            $("#admin-search").val() || ""
        ).toLowerCase();

        body.empty();

        const filtered = records.filter(function (record) {

            return config.columns.some(function (key) {

                return String(record[key] ?? "")
                    .toLowerCase()
                    .includes(search);
            });
        });

        if (!filtered.length) {

            body.append(
                $("<tr>").append(
                    $("<td>")
                        .attr(
                            "colspan",
                            config.columns.length + 1
                        )
                        .addClass("text-center py-4")
                        .text("No records found.")
                )
            );

            return;
        }

        filtered.forEach(function (record) {

            const row = $("<tr>");

            config.columns.forEach(function (key) {

                row.append(
                    $("<td>").text(
                        formatValue(key, record[key])
                    )
                );
            });

            const actions = $("<td>")
                .addClass("text-nowrap");

            const editButton = $("<button>")
                .attr("type", "button")
                .addClass("btn btn-primary btn-sm me-2")
                .text("Edit")
                .on("click", function () {
                    openEditor(record);
                });

            const deleteButton = $("<button>")
                .attr("type", "button")
                .addClass("btn btn-danger btn-sm")
                .text("Delete")
                .on("click", function () {
                    deleteRecord(record.id);
                });

            if (
                currentEntity === "users" &&
                Number(record.id) ===
                    Number(Auth.getCurrentUser()?.id)
            ) {
                deleteButton
                .prop("disabled", true)
                .attr("title", "You cannot delete your own account.")
                .text("Protected");
            }

            actions.append(editButton, deleteButton);

            row.append(actions);

            body.append(row);
        });
    }

    async function openEditor(record = null) {

        clearMessage();

        const entity = currentEntity;
        const config = entities[entity];
        const version = ++requestVersion;

        if (!config) return;

        editingId = record ? record.id : null;

        $("#admin-editor-title").text(
            (record ? "Edit " : "Create ") + config.title
        );

        const container = $("#admin-form-fields");

        container.empty();

        $("#admin-editor").removeClass("d-none");
        $("#admin-save").prop("disabled", true);

        try {

            for (const field of config.fields) {

                if (record && field.createOnly) {
                    continue;
                }

                const wrapper = $("<div>")
                    .addClass("mb-3");

                const fieldId = "admin-field-" + field.name;

                const label = $("<label>")
                    .attr("for", fieldId)
                    .text(field.label);

                let input;

                if (field.source || field.options) {

                    input = $("<select>")
                        .addClass("form-select");

                    if (field.source) {

                        const response = await Api.get(
                            field.source
                        );

                        if (version !== requestVersion) return;

                        let options = normalizeList(response);

                        if (typeof field.filter === "function") {
                            options = options.filter(field.filter);
                        }

                        input.append(
                            $("<option>")
                                .val("")
                                .text(
                                    options.length
                                        ? "Select an option"
                                        : "No available options"
                                )
                                .prop("disabled", true)
                                .prop("selected", true)
                        );

                        options.forEach(function (option) {

                            const label =
                                typeof field.optionLabel === "function"
                                    ? field.optionLabel(option)
                                    : option.name || "#" + option.id;

                            input.append(
                                $("<option>")
                                    .val(option.id)
                                    .text(label)
                            );
                        });

                    } else {

                        field.options.forEach(function (option) {

                            input.append(
                                $("<option>")
                                    .val(option)
                                    .text(formatLabel(option))
                            );
                        });
                    }

                } else if (field.type === "textarea") {

                    input = $("<textarea>")
                        .addClass("form-control")
                        .attr("rows", 4);

                } else {

                    input = $("<input>")
                        .addClass("form-control")
                        .attr("type", field.type || "text");
                }

                input
                    .attr("id", fieldId)
                    .attr("name", field.name)
                    .prop("required", Boolean(field.required));

                ["min", "max", "step", "minlength"]
                    .forEach(function (attribute) {

                        if (field[attribute] !== undefined) {

                            input.attr(
                                attribute,
                                field[attribute]
                            );
                        }
                    });

                if (record) {
                    input.val(record[field.name] ?? "");
                }

                wrapper.append(label, input);

                container.append(wrapper);
            }

            if (version !== requestVersion) return;

            $("#admin-save").prop("disabled", false);

            document.getElementById("admin-editor")
                ?.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });

        } catch (error) {

            message(error.message, "danger");
        }
    }

    async function saveRecord(event) {

        event.preventDefault();

        const entity = currentEntity;
        const config = entities[entity];
        const id = editingId;

        if (!config) return;

        const data = {};

        $("#admin-form-fields [name]").each(function () {

            const input = $(this);
            const name = input.attr("name");

            let value = input.val();

            if (
                input.attr("type") === "number" ||
                name.endsWith("_id")
            ) {
                value = Number(value);
            }

            data[name] = value;
        });

        const button = $("#admin-save");

        button.prop("disabled", true)
            .text("Saving...");

        try {

            if (id !== null) {

                await Api.put(
                    "/" + entity + "/" + id,
                    data
                );

            } else if (entity === "order-items") {

                const orderId = data.order_id;

                delete data.order_id;

                await Api.post(
                    "/orders/" + orderId + "/items",
                    data
                );

            } else {

                await Api.post(
                    "/" + entity,
                    data
                );
            }

            if (currentEntity !== entity) return;

            closeEditor();

            await selectEntity(entity);

            message("Record saved successfully.");

        } catch (error) {

            message(
                error.message || "Unable to save record.",
                "danger"
            );

        } finally {

            button.prop("disabled", false)
                .text("Save Changes");
        }
    }

    async function deleteRecord(id) {

        const entity = currentEntity;

        if (!window.confirm(
            "Are you sure you want to delete this record?"
        )) {
            return;
        }

        try {

            await Api.delete(
                "/" + entity + "/" + id
            );

            if (currentEntity !== entity) return;

            await selectEntity(entity);

            message("Record deleted successfully.");

        } catch (error) {

            message(
                error.message || "Unable to delete record.",
                "danger"
            );
        }
    }

    function bindEvents() {

        $("#admin-menu")
            .off(".admin")
            .on(
                "click.admin",
                "[data-entity]",
                function () {
                    selectEntity($(this).data("entity"));
                }
            );

        $("#admin-search")
            .off(".admin")
            .on("input.admin", renderTable);

        $("#admin-add")
            .off(".admin")
            .on("click.admin", function () {
                openEditor();
            });

        $("#admin-cancel")
            .off(".admin")
            .on("click.admin", function () {
                requestVersion++;
                closeEditor();
            });

        $("#admin-form")
            .off(".admin")
            .on("submit.admin", saveRecord);
    }

    async function load() {

        $("#admin-panel").addClass("d-none");

        const access = $("#admin-access-message");

        access.addClass("d-none").text("");

        if (!Auth.isLoggedIn()) {

            Api.redirectToLogin();
            return;
        }

        try {

            const response = await Api.get("/auth/me");

            const user = response.user || response;

            if (window.location.hash !== "#admin") return;

            if (user.role !== "admin") {

                access
                    .removeClass("d-none")
                    .addClass("alert-danger")
                    .text(
                        "Access denied. Administrator privileges are required."
                    );

                return;
            }

            $("#admin-panel").removeClass("d-none");

            bindEvents();

            await selectEntity("dashboard");

        } catch (error) {

            access
                .removeClass("d-none")
                .addClass("alert-danger")
                .text(error.message);
        }
    }

    return {
        load
    };

})();