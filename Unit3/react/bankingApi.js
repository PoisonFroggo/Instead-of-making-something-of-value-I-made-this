// Thin wrapper around the PHP JSON APIs (proxied to Apache by vite.config.mjs)
const USER_API = "/Controllers/User/UserController.php";
const BANKING_API = "/Controllers/Banking/BankingController.php";

// PHP login page (served by Apache, not Vite)
export const LOGIN_PAGE =
    "http://localhost/School/Instead-of-making-something-of-value-I-made-this/index.php?action=account_login";

export class ApiError extends Error {
    constructor(message, status) {
        super(message);
        this.status = status;
    }
}

export async function request(url, options = {}) {
    const response = await fetch(url, { credentials: "include", ...options });
    let data = null;
    try {
        data = await response.json();
    } catch {
        // Non-JSON response (e.g. PHP fatal error page)
    }
    if (!response.ok || !data?.success) {
        throw new ApiError(data?.message ?? "Request failed.", response.status);
    }
    return data;
}

// JSON POST with the X-Requested-With header the PHP APIs require
export function postJson(url, body) {
    return request(url, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            // Required by the API: a custom header can't be sent cross-site without CORS (CSRF defence)
            "X-Requested-With": "XMLHttpRequest",
        },
        body: JSON.stringify(body),
    });
}

const post = (action, body) => postJson(`${BANKING_API}?action=${action}`, body);

export const api = {
    overview: () => request(`${BANKING_API}?action=overview`),
    transactions: (accountId) =>
        request(`${BANKING_API}?action=transactions&account_id=${encodeURIComponent(accountId)}`),
    createProfile: (profile) => post("createProfile", profile),
    createAccount: (accountType) => post("createAccount", { account_type: accountType }),
    deposit: (accountId, amount, description) => post("deposit", { account_id: accountId, amount, description }),
    withdraw: (accountId, amount, description) => post("withdraw", { account_id: accountId, amount, description }),
    logout: () => request(`${USER_API}?action=logout`, { method: "POST" }),
};

const currency = new Intl.NumberFormat("en-US", { style: "currency", currency: "USD" });
export const formatMoney = (value) => currency.format(Number(value));

export const formatDate = (value) =>
    value ? new Date(value.replace(" ", "T")).toLocaleString() : "";

// Show only the last 4 digits of an account number
export const maskAccount = (number) => `••••${String(number).slice(-4)}`;
