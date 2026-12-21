const API_BASE_URL = "http://localhost:8000";

const Api = {
    getToken() {
        return sessionStorage.getItem("furniera_token")
            || localStorage.getItem("furniera_token");
    },

    clearSession() {
        sessionStorage.removeItem("furniera_token");
        sessionStorage.removeItem("furniera_user");
        localStorage.removeItem("furniera_token");
        localStorage.removeItem("furniera_user");
    },

    saveSession(token, user, remember = false) {
        this.clearSession();

        const storage = remember
            ? localStorage
            : sessionStorage;

        storage.setItem("furniera_token", token);
        storage.setItem("furniera_user", JSON.stringify(user));
    },

    getUser() {
        try {
            return JSON.parse(
                sessionStorage.getItem("furniera_user")
                || localStorage.getItem("furniera_user")
                || "null"
            );
        } catch {
            return null;
        }
    },

    redirectToLogin() {
        const path = window.location.pathname;

        if (path.includes("/colorlib-regform-7/")) {
            window.location.href = "Sign In.html";
        } else {
            window.location.href =
                "../../colorlib-regform-7/Sign In.html";
        }
    },

    request(method, endpoint, data = null, options = {}) {
        const token = this.getToken();

        const settings = {
            url: API_BASE_URL + endpoint,
            method: method,
            dataType: "json",
            contentType: "application/json",
            headers: {},
            timeout: 10000
        };

        if (token) {
            settings.headers.Authorization = "Bearer " + token;
        }

        if (data !== null) {
            settings.data = JSON.stringify(data);
        }

        return new Promise((resolve, reject) => {
            $.ajax(settings)
                .done(resolve)
                .fail((xhr) => {
                    const message =
                        xhr.responseJSON?.error
                        || xhr.responseJSON?.message
                        || "Unable to complete the request.";

                    if (xhr.status === 401 &&
                        options.redirectOn401 !== false) {
                        this.clearSession();
                        this.redirectToLogin();
                    }

                    reject({
                        status: xhr.status,
                        message: xhr.status === 403
                            ? "You do not have permission to perform this action."
                            : message
                    });
                });
        });
    },

    get(endpoint, options = {}) {
        return this.request("GET", endpoint, null, options);
    },

    post(endpoint, data, options = {}) {
        return this.request("POST", endpoint, data, options);
    },

    put(endpoint, data, options = {}) {
        return this.request("PUT", endpoint, data, options);
    },

    delete(endpoint, options = {}) {
        return this.request("DELETE", endpoint, null, options);
    }
};