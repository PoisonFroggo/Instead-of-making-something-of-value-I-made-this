import React, {useEffect, useState} from 'react';
import{createRoot} from 'react-dom/client';
import './style.css';
import UserPageView from '../../react/UserPageView.jsx';
import AdminPageView from '../../react/AdminPageView.jsx';


type User = { id: number; username: string };
type Mode = 'login' | 'register';
const authUrl = (action: string) => new URL(`api/auth/${action}`, document.baseURI).toString();

function AuthApp() {
  const [mode, setMode] = useState<Mode>('login');
  const [user, setUser] = useState<User | null>(null);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  useEffect(() => {
    fetch(authUrl('me'), { credentials: 'same-origin' })
      .then(async response => response.ok ? response.json() : null)
      .then(data => { if (data?.authenticated) setUser(data.user); })
      .catch(() => setError('Could not connect to the authentication service.'))
      .finally(() => setLoading(false));
  }, []);

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setError(''); setMessage(''); setBusy(true);
    const formElement = event.currentTarget;
    const form = new FormData(formElement);
    try {
      const response = await fetch(authUrl(mode), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ username: form.get('username'), password: form.get('password') }),
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error ?? 'Request failed.');
      if (mode === 'register') {
        setMessage(data.message ?? 'Account created. Please sign in.');
        setMode('login');
        formElement.reset();
      } else {
        const me = await fetch(authUrl('me'), { credentials: 'same-origin' }).then(r => r.json());
        setUser(me.user);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Something went wrong.');
    } finally { setBusy(false); }
  }

  async function logout() {
    setBusy(true); setError('');
    try {
      const response = await fetch(authUrl('logout'), { method: 'POST', credentials: 'same-origin' });
      if (!response.ok) throw new Error('Unable to sign out.');
      setUser(null); setMode('login'); setMessage('You have been signed out.');
    } catch (err) { setError(err instanceof Error ? err.message : 'Unable to sign out.'); }
    finally { setBusy(false); }
  }

  if (loading) return <main className="auth-card"><p>Loading account…</p></main>;
  if (user) return <main className="auth-card">
    <h1>Welcome, {user.username}</h1>
    <p>You are signed in.</p>
    {error && <p className="error" role="alert">{error}</p>}
    <button disabled={busy} onClick={logout}>{busy ? 'Please wait…' : 'Logout'}</button>
  </main>;

  return <main className="auth-card">
    <h1>{mode === 'login' ? 'Login' : 'Register'}</h1>
    <nav className="auth-tabs">
      <button className={mode === 'login' ? 'selected' : ''} onClick={() => { setMode('login'); setError(''); setMessage(''); }}>Login</button>
      <button className={mode === 'register' ? 'selected' : ''} onClick={() => { setMode('register'); setError(''); setMessage(''); }}>Register</button>
    </nav>
    {message && <p className="success" role="status">{message}</p>}
    {error && <p className="error" role="alert">{error}</p>}
    <form onSubmit={submit}>
      <label htmlFor="username">Username</label>
      <input id="username" name="username" type="text" maxLength={50} autoComplete="username" required />
      <label htmlFor="password">Password</label>
      <input id="password" name="password" type="password" maxLength={72}
        autoComplete={mode === 'login' ? 'current-password' : 'new-password'} required />
      <button type="submit" disabled={busy}>{busy ? 'Please wait…' : mode === 'login' ? 'Login' : 'Create account'}</button>
    </form>
  </main>;
}

// AuthApp (above) targets an Express API that doesn't exist yet; the PHP backend handles login.
const mount = document.getElementById('root');
// /admin shows the admin console, everything else the customer page
const Page = window.location.pathname.replace(/\/+$/, '') === '/admin' ? AdminPageView : UserPageView;
if (mount) createRoot(mount).render(<React.StrictMode><Page /></React.StrictMode>);
