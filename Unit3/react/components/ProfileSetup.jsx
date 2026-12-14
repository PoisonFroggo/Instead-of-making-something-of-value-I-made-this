import React, { useState } from "react";
import { api } from "../bankingApi.js";

// Shown when the logged-in user has no row in user_data yet
export default function ProfileSetup({ onCreated }) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");

    async function submit(event) {
        event.preventDefault();
        setBusy(true);
        setError("");
        const form = new FormData(event.currentTarget);
        try {
            const data = await api.createProfile({
                first_name: form.get("first_name"),
                last_name: form.get("last_name"),
                email: form.get("email"),
                phone_num: form.get("phone_num"),
            });
            onCreated(data.profile);
        } catch (err) {
            setError(err.message);
        } finally {
            setBusy(false);
        }
    }

    return (
        <section className="card setup">
            <div className="eyebrow">GET STARTED</div>
            <h2>Create your banking profile</h2>
            <p className="muted">We need a few details before you can open an account.</p>
            {error && <p className="error" role="alert">{error}</p>}
            <form className="form-grid" onSubmit={submit}>
                <label>
                    First name
                    <input name="first_name" maxLength={100} autoComplete="given-name" required />
                </label>
                <label>
                    Last name
                    <input name="last_name" maxLength={100} autoComplete="family-name" required />
                </label>
                <label>
                    Email
                    <input name="email" type="email" maxLength={255} autoComplete="email" required />
                </label>
                <label>
                    Phone (optional)
                    <input name="phone_num" type="tel" maxLength={20} autoComplete="tel" />
                </label>
                <button type="submit" disabled={busy}>
                    {busy ? "Saving…" : "Create profile"}
                </button>
            </form>
        </section>
    );
}
