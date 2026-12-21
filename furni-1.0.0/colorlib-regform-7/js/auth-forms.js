$(function () {

    function showMessage(message, success = false) {
        $("#auth-message")
            .text(message)
            .css({
                color: success ? "#3b5d50" : "#c62828",
                background: success ? "#e8f5e9" : "#ffebee",
                padding: "12px",
                marginBottom: "15px",
                borderRadius: "5px",
                fontSize: "13px"
            })
            .show();
    }

    // LOGIN
    $("#login-form").on("submit", async function (event) {
        event.preventDefault();

        const email = $("#your_email").val().trim();
        const password = $("#your_pass").val();
        const remember = $("#remember-me").is(":checked");

        $("#signin")
            .prop("disabled", true)
            .val("Logging in...");

        $("#auth-message").hide();

        try {
            await Auth.login(email, password, remember);

            window.location.href =
                "../Frontend/views/index.html#home";

        } catch (error) {
            showMessage(error.message || "Login failed.");
        } finally {
            $("#signin")
                .prop("disabled", false)
                .val("Log in");
        }
    });

    // REGISTRATION
    $("#register-form").on("submit", async function (event) {
        event.preventDefault();

        const name = $("#name").val().trim();
        const email = $("#email").val().trim();
        const password = $("#pass").val();
        const repeatPassword = $("#re-pass").val();

        if (password.length < 8) {
            showMessage("Password must contain at least 8 characters.");
            return;
        }

        if (password !== repeatPassword) {
            showMessage("Passwords do not match.");
            return;
        }

        if (!$("#agree-term").is(":checked")) {
            showMessage("Please accept the terms of service.");
            return;
        }

        $("#signup")
            .prop("disabled", true)
            .val("Registering...");

        $("#auth-message").hide();

        try {
            await Auth.register(name, email, password);

            showMessage(
                "Registration successful! Please log in.",
                true
            );

            setTimeout(() => {
                window.location.href = "Sign In.html";
            }, 1200);

        } catch (error) {
            showMessage(error.message || "Registration failed.");
        } finally {
            $("#signup")
                .prop("disabled", false)
                .val("Register");
        }
    });

    console.log("FurniEra authentication forms loaded.");
});