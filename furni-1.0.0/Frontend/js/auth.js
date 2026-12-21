const Auth = {
    async login(email, password, remember = false) {
        Api.clearSession();

        const response = await Api.post(
            "/auth/login",
            { email, password },
            { redirectOn401: false }
        );

        if (!response.token) {
            throw new Error("Authentication token was not received.");
        }

        try {
            Api.saveSession(response.token, null, remember);

            const profile = await Api.get(
                "/auth/me",
                { redirectOn401: false }
            );

            const user = profile.user || profile;

            if (!user.id || !user.role) {
                throw new Error("Invalid user profile.");
            }

            Api.saveSession(response.token, user, remember);

            return user;
        } catch (error) {
            Api.clearSession();
            throw error;
        }
    },

    async register(fullName, email, password) {
        return Api.post(
            "/auth/register",
            {
                full_name: fullName,
                email: email,
                password: password
            },
            { redirectOn401: false }
        );
    },

    logout() {
        Api.clearSession();
        Api.redirectToLogin();
    },

    isLoggedIn() {
        return Boolean(Api.getToken());
    },

    isAdmin() {
        return Api.getUser()?.role === "admin";
    },

    getCurrentUser() {
        return Api.getUser();
    }
};