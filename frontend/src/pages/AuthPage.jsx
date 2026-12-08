import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { secureApi } from '../lib/secureApi';
import { useStore } from '../context/StoreContext';

export default function AuthPage({ mode = 'login' }) {
  const { setUser, refreshBootstrap, notify } = useStore();
  const navigate = useNavigate();

  const [isRegister, setIsRegister] = useState(mode === 'register');
  const [name, setName] = useState('');
  const [login, setLogin] = useState('');
  const [phone, setPhone] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [busy, setBusy] = useState(false);

  const onSubmit = async (e) => {
    e.preventDefault();
    setBusy(true);
    try {
      if (isRegister) {
        const res = await secureApi.post('/auth/register', {
          name,
          phone,
          email: email || undefined,
          password,
          password_confirmation: passwordConfirmation,
        });
        setUser(res.user);
      } else {
        const res = await secureApi.post('/auth/login', { login, password, remember: true });
        setUser(res.user);
      }
      await refreshBootstrap();
      notify(isRegister ? 'Welcome to WISEMAN!' : 'Welcome back!');
      navigate('/dashboard');
    } catch (err) {
      notify(err.message || 'Authentication failed', 'error');
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="wm-container" style={{ paddingTop: 32 }}>
      <div style={{ maxWidth: 440, margin: '0 auto', background: '#fff', borderRadius: 18, padding: 26, border: '1px solid var(--wm-border)', boxShadow: 'var(--wm-shadow)' }}>
        <h1 style={{ margin: '0 0 6px', fontSize: 22, color: 'var(--wm-purple)', textAlign: 'center' }}>
          {isRegister ? 'Create Customer Account' : 'Sign In to WISEMAN'}
        </h1>
        <p style={{ textAlign: 'center', fontSize: 13.5, color: 'var(--wm-muted)', marginBottom: 20 }}>
          {isRegister ? 'Track orders, save items, and enjoy faster checkout.' : 'Use your phone number or email to continue.'}
        </p>

        <form onSubmit={onSubmit} style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
          {isRegister ? (
            <>
              <input
                type="text"
                required
                placeholder="Full Name"
                value={name}
                onChange={(e) => setName(e.target.value)}
                style={{ padding: '11px 12px', borderRadius: 10, border: '1px solid var(--wm-border)' }}
              />
              <input
                type="tel"
                required
                placeholder="Phone Number (01XXXXXXXXX)"
                value={phone}
                onChange={(e) => setPhone(e.target.value)}
                style={{ padding: '11px 12px', borderRadius: 10, border: '1px solid var(--wm-border)' }}
              />
              <input
                type="email"
                placeholder="Email (optional)"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                style={{ padding: '11px 12px', borderRadius: 10, border: '1px solid var(--wm-border)' }}
              />
            </>
          ) : (
            <input
              type="text"
              required
              placeholder="Phone number or Email"
              value={login}
              onChange={(e) => setLogin(e.target.value)}
              style={{ padding: '11px 12px', borderRadius: 10, border: '1px solid var(--wm-border)' }}
            />
          )}

          <input
            type="password"
            required
            placeholder="Password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            style={{ padding: '11px 12px', borderRadius: 10, border: '1px solid var(--wm-border)' }}
          />

          {isRegister && (
            <input
              type="password"
              required
              placeholder="Confirm Password"
              value={passwordConfirmation}
              onChange={(e) => setPasswordConfirmation(e.target.value)}
              style={{ padding: '11px 12px', borderRadius: 10, border: '1px solid var(--wm-border)' }}
            />
          )}

          <button type="submit" disabled={busy} className="wm-btn wm-btn-primary" style={{ padding: 12, fontSize: 15 }}>
            {busy ? 'Please wait...' : isRegister ? 'Register' : 'Login'}
          </button>
        </form>

        <div style={{ textAlign: 'center', marginTop: 16, fontSize: 13.5 }}>
          {isRegister ? (
            <>
              Already have an account?{' '}
              <button
                type="button"
                onClick={() => setIsRegister(false)}
                style={{ border: 0, background: 'none', color: 'var(--wm-accent)', fontWeight: 700, cursor: 'pointer' }}
              >
                Sign In
              </button>
            </>
          ) : (
            <>
              New to WISEMAN?{' '}
              <Link to="/users/registration" onClick={() => setIsRegister(true)} style={{ color: 'var(--wm-accent)', fontWeight: 700 }}>
                Create Account
              </Link>
            </>
          )}
        </div>
      </div>
    </div>
  );
}
