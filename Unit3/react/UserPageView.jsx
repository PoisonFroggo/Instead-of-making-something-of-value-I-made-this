import React, { useEffect, useState } from "react"; //Finally work
import { api, formatMoney, LOGIN_PAGE } from "./bankingApi.js";
import ProfileSetup from "./components/ProfileSetup.jsx";
import AccountsPanel from "./components/AccountsPanel.jsx";
import AccountDetail from "./components/AccountDetail.jsx";

function Home() {
    const [username, setUsername] = useState("");
    const [profile, setProfile] = useState(null);
    const [accounts, setAccounts] = useState([]);
    const [selectedId, setSelectedId] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    useEffect(() => {
        api.overview()
            .then((data) => {
                setUsername(data.user.username);
                setProfile(data.profile);
                setAccounts(data.accounts);
                setSelectedId(data.accounts[0]?.account_id ?? null);
            })
            .catch((err) => {
                if (err.status === 401) {
                    window.location.href = LOGIN_PAGE;
                } else {
                    setError(err.message);
                }
            })
            .finally(() => setLoading(false));
    }, []);

    const handleLogout = async () => {
        try {
            await api.logout();
        } catch (err) {
            console.error("Logout failed:", err);
        }
        window.location.href = LOGIN_PAGE;
    };

    // Replace one account in the list with fresh data from the server
    const updateAccount = (updated) =>
        setAccounts((list) => list.map((a) => (a.account_id === updated.account_id ? updated : a)));

    const addAccount = (created) => {
        setAccounts((list) => [...list, created]);
        setSelectedId(created.account_id);
    };

    if (loading) {
        return <main><p className="muted dashboard">Loading…</p></main>;
    }

    const selected = accounts.find((a) => a.account_id === selectedId);
    const total = accounts.reduce((sum, a) => sum + Number(a.balance), 0);

    return (
        <>
            <main>
                <header>
                    <div className="brand">UNIT3 <span>Secure Banking</span></div>
                    <div className="secure">HTTPS SECURED</div>
                </header>

                <div className="dashboard">
                    <div className="welcome">
                        <div>
                            <div className="eyebrow">DASHBOARD</div>
                            <h1>Welcome, {profile ? profile.first_name : username}</h1>
                        </div>
                        <button className="secondary" onClick={handleLogout}>Logout</button>
                    </div>

                    {error && <p className="error" role="alert">{error}</p>}

                    {!profile ? (
                        <ProfileSetup onCreated={setProfile} />
                    ) : (
                        <>
                            <div className="stats">
                                <div className="card">
                                    <span className="muted">Total balance</span>
                                    <strong>{formatMoney(total)}</strong>
                                </div>
                                <div className="card">
                                    <span className="muted">Accounts</span>
                                    <strong>{accounts.length}</strong>
                                </div>
                                <div className="card grow">
                                    <span className="muted">Account holder</span>
                                    <div className="holder">{profile.first_name} {profile.last_name}</div>
                                    <div className="muted">{profile.email}{profile.phone_num ? ` · ${profile.phone_num}` : ""}</div>
                                </div>
                            </div>

                            <AccountsPanel
                                accounts={accounts}
                                selectedId={selectedId}
                                onSelect={setSelectedId}
                                onCreated={addAccount}
                            />

                            {selected && <AccountDetail account={selected} onUpdated={updateAccount} />}
                        </>
                    )}
                </div>
            </main>
            <footer>Ozark International Bank of Nations of Inter -- inc -- 2026</footer>
        </>
    );
}

export default Home;
