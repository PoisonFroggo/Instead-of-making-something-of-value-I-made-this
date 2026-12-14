import React, { useState } from "react";
import { api, formatMoney, maskAccount } from "../bankingApi.js";

// Lists the user's accounts and lets them open a new one
export default function AccountsPanel({ accounts, selectedId, onSelect, onCreated }) {
    const [type, setType] = useState("checking");
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");

    async function openAccount(event) {
        event.preventDefault();
        setBusy(true);
        setError("");
        try {
            const data = await api.createAccount(type);
            onCreated(data.account);
        } catch (err) {
            setError(err.message);
        } finally {
            setBusy(false);
        }
    }

    return (
        <section className="card table-card">
            <h2>Your accounts</h2>
            {error && <p className="error" role="alert">{error}</p>}

            {accounts.length === 0 ? (
                <p className="muted">You don't have any accounts yet. Open one below.</p>
            ) : (
                <div className="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Account</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th className="num">Balance</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            {accounts.map((a) => (
                                <tr key={a.account_id} className={a.account_id === selectedId ? "selected-row" : ""}>
                                    <td>{maskAccount(a.account_number)}</td>
                                    <td className="cap">{a.account_type}</td>
                                    <td><span className={`pill ${a.status}`}>{a.status}</span></td>
                                    <td className="num">{formatMoney(a.balance)}</td>
                                    <td className="num">
                                        <button className="tiny" onClick={() => onSelect(a.account_id)}>
                                            {a.account_id === selectedId ? "Viewing" : "View"}
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            <form className="inline-form" onSubmit={openAccount}>
                <label>
                    New account type
                    <select value={type} onChange={(e) => setType(e.target.value)}>
                        <option value="checking">Checking</option>
                        <option value="savings">Savings</option>
                    </select>
                </label>
                <button type="submit" disabled={busy}>{busy ? "Opening…" : "Open account"}</button>
            </form>
        </section>
    );
}
