import { postJson, request } from "./bankingApi.js";

const ADMIN_API = "/Controllers/Admin/AdminController.php";

// PHP admin login page (served by Apache rather than Vite)
export const ADMIN_LOGIN_PAGE =
    "http://localhost/School/Instead-of-making-something-of-value-I-made-this/index.php?action=admin_login";

export const adminApi = {
    me: () => request(`${ADMIN_API}?action=me`),
    users: () => request(`${ADMIN_API}?action=users`),
    user: (userId) => request(`${ADMIN_API}?action=user&user_id=${encodeURIComponent(userId)}`),
    transactions: (accountId) =>
        request(`${ADMIN_API}?action=transactions&account_id=${encodeURIComponent(accountId)}`),
    closeAccount: (accountId) => postJson(`${ADMIN_API}?action=closeAccount`, { account_id: accountId }),
    logout: () => postJson(`${ADMIN_API}?action=logout`, {}),
};
