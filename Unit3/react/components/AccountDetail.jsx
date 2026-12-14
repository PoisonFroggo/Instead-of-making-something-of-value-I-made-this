import React, { useCallback, useEffect, useState } from "react";
import { api, formatDate, formatMoney, maskAccount } from "../bankingApi.js";

// Deposit / withdraw form and transaction history for one account
export default function AccountDetail({ account, onUpdated }) {
    const [transactions, setTransactions] = useState([]);
    const [loading, setLoading] = useState(true);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [message, setMessage] = useState("");

    const loadHistory = useCallback(async () => {
        try {
            const data = await api.transactions(account.account_id);
            setTransactions(data.transactions);
        } catch (err) {
            setError(err.message);
        } finally {
            setLoading(false);
        }
    }, [account.account_id]);

    useEffect(() => {
        setLoading(true);
        setError("");
        setMessage("");
        loadHistory();
    }, [loadHistory]);

    async function submit(event) {
        event.preventDefault();
        // Which button was clicked: deposit or withdraw
        const kind = event.nativeEvent.submitter?.value === "withdraw" ? "withdraw" : "deposit";
        const formElement = event.currentTarget;
        const form = new FormData(formElement);
        const amount = String(form.get("amount") ?? "").trim();

        setBusy(true);
        setError("");
        setMessage("");
        try {
            const data = await api[kind](account.account_id, amount, form.get("description"));
            onUpdated(data.account);
            setMessage(`${kind === "deposit" ? "Deposited" : "Withdrew"} ${formatMoney(amount)}.`);
            formElement.reset();
            await loadHistory();
        } catch (err) {
            setError(err.message);
        } finally {
            setBusy(false);
        }
    }

    const active = account.status === "active";

    return (
        <section className="card table-card">
            <div className="detail-head">
                <div>
                    <div className="eyebrow">{account.account_type.toUpperCase()} {maskAccount(account.account_number)}</div>
                    <h2>Available balance</h2>
                    <strong className="balance">{formatMoney(account.balance)}</strong>
                </div>
            </div>

            {message && <p className="success" role="status">{message}</p>}
            {error && <p className="error" role="alert">{error}</p>}

            {active ? (
                <form className="inline-form" onSubmit={submit}>
                    <label>
                        Amount (USD)
                        <input name="amount" type="number" inputMode="decimal" min="0.01" max="1000000"
                            step="0.01" placeholder="0.00" required />
                    </label>
                    <label className="grow">
                        Description (optional)
                        <input name="description" maxLength={255} placeholder="e.g. Paycheck" />
                    </label>
                    <button type="submit" value="deposit" disabled={busy}>Deposit</button>
                    <button type="submit" value="withdraw" className="secondary" disabled={busy}>Withdraw</button>
                </form>
            ) : (
                <p className="muted">This account is {account.status}; transactions are disabled.</p>
            )}

            <h2 className="history-title">Transaction history</h2>
            {loading ? (
                <p className="muted">Loading transactions…</p>
            ) : transactions.length === 0 ? (
                <p className="muted">No transactions yet.</p>
            ) : (
                <div className="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Description</th>
                                <th className="num">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            {transactions.map((t) => (
                                <tr key={t.transaction_id}>
                                    <td>{formatDate(t.created_at)}</td>
                                    <td className="cap">{t.transaction_type}</td>
                                    <td>{t.description ?? <span className="muted">—</span>}</td>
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
