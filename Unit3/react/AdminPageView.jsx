import React, { useEffect, useMemo, useState } from "react";
import { formatDate, formatMoney } from "./bankingApi.js";
import { adminApi, ADMIN_LOGIN_PAGE } from "./adminApi.js";

// Sends the browser to the admin login page when the admin session is missing/expired
function handleAuthError(err, setError) {
    if (err.status === 401) {
        window.location.href = ADMIN_LOGIN_PAGE;
    } else {
        setError(err.message);
    }
}

export default function AdminPageView() {
    const [adminName, setAdminName] = useState("");
    const [users, setUsers] = useState([]);
    const [filter, setFilter] = useState("");
    const [selectedUserId, setSelectedUserId] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    const loadUsers = () =>
        adminApi.users().then((data) => setUsers(data.users)).catch((err) => handleAuthError(err, setError));

    useEffect(() => {
        adminApi.me()
            .then((data) => {
                setAdminName(data.admin.username);
                return loadUsers();
            })
            .catch((err) => handleAuthError(err, setError))
            .finally(() => setLoading(false));
    }, []);

    const logout = async () => {
        try {
            await adminApi.logout();
        } catch (err) {
            console.error("Logout failed:", err);
        }
        window.location.href = ADMIN_LOGIN_PAGE;
    };

    const visibleUsers = useMemo(() => {
        const q = filter.trim().toLowerCase();
        if (!q) return users;
        return users.filter((u) =>
            [u.username, u.first_name, u.last_name, u.email]
                .some((field) => field && field.toLowerCase().includes(q)));
    }, [users, filter]);

    if (loading) {
        return <main><p className="muted dashboard">☠️Loadin'☠️</p></main>;
    }

    return (
        <>
            <main>
                <header>
                    <div className="brand">OZARK BANKING <span>ADMINISTRATOR CONSOLE</span></div>
                    <div className="secure">☠️☠️ADMIN SESSION☠️☠️</div>
                </header>

                <div className="dashboard">
                    <div className="welcome">
                        <div>
                            <div className="eyebrow">ADMINISTRATION</div>
                            <h1>Signed in as {adminName}</h1>
                        </div>
                        <button className="secondary" onClick={logout}>Logout</button>
                    </div>

                    {error && <p className="error" role="alert">{error}</p>}

                    <section className="card table-card">
                        <div className="detail-head">
                            <h2>Users ({users.length})</h2>
                            <input className="search" type="search" placeholder="Search name, username or email"
                                value={filter} onChange={(e) => setFilter(e.target.value)} />
                        </div>
                        <div className="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th className="num">Accounts (open)</th>
                                        <th className="num">Total balance</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {visibleUsers.map((u) => (
                                        <tr key={u.id} className={u.id === selectedUserId ? "selected-row" : ""}>
                                            <td>{u.username}</td>
                                            <td>{u.first_name ? `${u.first_name} ${u.last_name}` : <span className="muted">No profile</span>}</td>
                                            <td>{u.email ?? <span className="muted">—</span>}</td>
                                            <td className="num">{u.account_count} ({u.open_accounts ?? 0})</td>
                                            <td className="num">{formatMoney(u.total_balance)}</td>
                                            <td className="num">
                                                <button className="tiny" onClick={() => setSelectedUserId(u.id)}>
                                                    {u.id === selectedUserId ? "Viewing" : "View"}
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {selectedUserId && (
                        <UserDetail key={selectedUserId} userId={selectedUserId} onChanged={loadUsers} />
                    )}
                </div>
            </main>
            <footer>Admin actions are recorded in the audit log.</footer>
        </>
    );
}

function UserDetail({ userId, onChanged }) {
    const [detail, setDetail] = useState(null);
    const [selectedAccountId, setSelectedAccountId] = useState(null);
    const [busyId, setBusyId] = useState(null);
    const [error, setError] = useState("");
    const [message, setMessage] = useState("");

    useEffect(() => {
        adminApi.user(userId)
            .then((data) => {
                setDetail(data);
                setSelectedAccountId(data.accounts[0]?.account_id ?? null);
            })
            .catch((err) => handleAuthError(err, setError));
    }, [userId]);

    async function closeAccount(account) {
        const ok = window.confirm(
            `Close ${account.account_type} account ${account.account_number}? ` +
            `The customer will no longer be able to deposit or withdraw. This cannot be undone here.`);
        if (!ok) return;

        setBusyId(account.account_id);
        setError("");
        setMessage("");
        try {
            const data = await adminApi.closeAccount(account.account_id);
            setDetail((d) => ({
                ...d,
                accounts: d.accounts.map((a) => (a.account_id === data.account.account_id ? data.account : a)),
            }));
            setMessage(`Account ${account.account_number} closed.`);
            onChanged();
        } catch (err) {
            handleAuthError(err, setError);
        } finally {
            setBusyId(null);
        }
    }

    if (!detail) {
        return error
            ? <p className="error" role="alert">{error}</p>
            : <p className="muted">Loading user…</p>;
    }

    const { user, profile, accounts } = detail;
    const selected = accounts.find((a) => a.account_id === selectedAccountId);

    return (
        <>
            <section className="card table-card">
                <div className="eyebrow">USER #{user.id}</div>
                <h2>{user.username}</h2>
                {profile ? (
                    <dl className="profile-grid">
                        <dt>Name</dt><dd>{profile.first_name} {profile.last_name}</dd>
                        <dt>Email</dt><dd>{profile.email}</dd>
                        <dt>Phone</dt><dd>{profile.phone_num ?? "—"}</dd>
                        <dt>Profile active</dt><dd>{Number(profile.is_active) ? "Yes" : "No"}</dd>
                        <dt>Created</dt><dd>{formatDate(profile.created_at)}</dd>
                        <dt>Updated</dt><dd>{formatDate(profile.updated_at)}</dd>
                    </dl>
                ) : (
                    <p className="muted">This user has not created a banking profile.</p>
                )}

                {message && <p className="success" role="status">{message}</p>}
                {error && <p className="error" role="alert">{error}</p>}

                <h2 className="history-title">Accounts</h2>
                {accounts.length === 0 ? (
                    <p className="muted">No accounts opened.</p>
                ) : (
                    <div className="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Account number</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Opened</th>
                                    <th className="num">Balance</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                {accounts.map((a) => (
                                    <tr key={a.account_id} className={a.account_id === selectedAccountId ? "selected-row" : ""}>
                                        <td>{a.account_number}</td>
                                        <td className="cap">{a.account_type}</td>
                                        <td><span className={`pill ${a.status}`}>{a.status}</span></td>
                                        <td>{formatDate(a.created_at)}</td>
                                        <td className="num">{formatMoney(a.balance)}</td>
                                        <td className="num nowrap">
                                            <button className="tiny" onClick={() => setSelectedAccountId(a.account_id)}>
                                                Transactions
                                            </button>
                                            {a.status !== "closed" && (
                                                <button className="tiny danger" disabled={busyId === a.account_id}
                                                    onClick={() => closeAccount(a)}>
                                                    {busyId === a.account_id ? "Closing…" : "Close"}
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>

            {selected && <AccountTransactions key={selected.account_id} account={selected} />}
        </>
    );
}

function AccountTransactions({ account }) {
    const [transactions, setTransactions] = useState(null);
    const [error, setError] = useState("");

    useEffect(() => {
        adminApi.transactions(account.account_id)
            .then((data) => setTransactions(data.transactions))
            .catch((err) => handleAuthError(err, setError));
    }, [account.account_id]);

    return (
        <section className="card table-card">
            <div className="eyebrow">{account.account_type.toUpperCase()} {account.account_number}</div>
            <h2>Transactions</h2>
            {error && <p className="error" role="alert">{error}</p>}
            {transactions === null ? (
                !error && <p className="muted">Loading transactions…</p>
            ) : transactions.length === 0 ? (
                <p className="muted">No transactions in this account.</p>
            ) : (
                <div className="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Description</th>
                                <th>Reference</th>
                                <th className="num">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            {transactions.map((t) => (
                                <tr key={t.transaction_id}>
                                    <td>{formatDate(t.created_at)}</td>
                                    <td className="cap">{t.transaction_type}</td>
                                    <td>{t.description ?? <span className="muted">—</span>}</td>
                                    <td className="ref">{t.reference_id}</td>
                                    <td className={`num ${t.transaction_type === "deposit" ? "credit" : "debit"}`}>
                                        {t.transaction_type === "deposit" ? "+" : "−"}{formatMoney(t.amount)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </section>
    );
}
