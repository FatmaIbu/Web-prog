window.updateAccountNavigation = function () {

    const user = Auth.getCurrentUser();

    const loggedIn = Auth.isLoggedIn() && Boolean(user);

    const isAdmin = loggedIn &&
        user.role === "admin" &&
        Boolean(document.querySelector("#spapp > #admin"));

    $("#guest-nav").toggleClass("d-none", loggedIn);

    $("#user-nav").toggleClass("d-none", !loggedIn);

    $("#nav-user-name").text(
        loggedIn ? (user.full_name || user.email) : ""
    );

    $(".account-admin-link").toggleClass(
        "d-none",
        !isAdmin
    );

    $(".account-logout").toggleClass(
        "d-none",
        !loggedIn
    );
};

$(document).ready(async function () {

    // Logout from dynamically loaded SPA pages
    $(document)
        .off("click.accountLogout", ".account-logout")
        .on("click.accountLogout", ".account-logout", function (event) {

            event.preventDefault();

            Auth.logout();
        });

    // Update navigation when changing pages
    $(window)
        .off("hashchange.accountNavigation")
        .on("hashchange.accountNavigation", function () {

            window.updateAccountNavigation();
        });

    window.updateAccountNavigation();

    if (!Auth.isLoggedIn()) {
        return;
    }

    const token = Api.getToken();

    try {

        const response = await Api.get("/auth/me", {
            redirectOn401: false
        });

        const user = response.user || response;

        if (!user.id || !user.role) {
            throw new Error("Invalid user profile.");
        }

        // Avoid restoring a session after logout
        if (Api.getToken() !== token) {
            return;
        }

        const remember = Boolean(
            localStorage.getItem("furniera_token")
        );

        Api.saveSession(token, user, remember);

        window.updateAccountNavigation();

    } catch (error) {

        if (Api.getToken() !== token) {
            return;
        }

        if (error.status === 401) {
            Api.clearSession();
        }

        window.updateAccountNavigation();

        console.error(
            "Unable to verify session:",
            error.message
        );
    }
});