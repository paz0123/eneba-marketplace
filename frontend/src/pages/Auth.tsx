import { useState, type FormEvent } from 'react';
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom';
import { ApiError } from '../api';
import { useAuth } from '../auth';

/** One component for both Sign in and Sign up: the only difference is the "name" field and the call. */
export default function Auth({ mode }: { mode: 'login' | 'register' }) {
  const { user, login, register } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const from = (location.state as { from?: string } | null)?.from ?? '/';
  const [form, setForm] = useState({ name: '', email: '', password: '' });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [message, setMessage] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  if (user) return <Navigate to={from} replace />;

  const submit = async (e: FormEvent) => {
    e.preventDefault();
    setBusy(true);
    setErrors({});
    setMessage(null);
    try {
      if (mode === 'login') await login(form.email, form.password);
      else await register(form.name, form.email, form.password);
      navigate(from, { replace: true });
    } catch (err) {
      if (err instanceof ApiError) {
        setMessage(err.message);
        if (err.status === 422 || err.status === 409) setErrors(err.details as Record<string, string>);
      } else setMessage('Unexpected error');
    } finally {
      setBusy(false);
    }
  };

  const isLogin = mode === 'login';
  return (
    <div className="container page">
      <form className="panel auth-panel" onSubmit={submit} noValidate>
        <h1>{isLogin ? 'Sign in' : 'Create your account'}</h1>
        {from !== '/' && <div className="notice info">Sign in to continue.</div>}
        {message && <div className="notice error">{message}</div>}
        {!isLogin && (
          <label className="field">
            <span>Name</span>
            <input value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} autoComplete="name" aria-invalid={!!errors.name} />
            {errors.name && <small className="field-error">{errors.name}</small>}
          </label>
        )}
        <label className="field">
          <span>Email</span>
          <input type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} autoComplete="email" aria-invalid={!!errors.email} />
          {errors.email && <small className="field-error">{errors.email}</small>}
        </label>
        <label className="field">
          <span>Password</span>
          <input type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} autoComplete={isLogin ? 'current-password' : 'new-password'} aria-invalid={!!errors.password} />
          {errors.password && <small className="field-error">{errors.password}</small>}
          {!isLogin && <small className="muted">At least 8 characters.</small>}
        </label>
        <button className="btn btn-block" disabled={busy}>
          {busy ? 'Please wait…' : isLogin ? 'Sign in' : 'Create account'}
        </button>
        <p className="muted center-text">
          {isLogin ? (
            <>
              New here? <Link to="/register" state={location.state}>Create an account</Link>
            </>
          ) : (
            <>
              Already have an account? <Link to="/login" state={location.state}>Sign in</Link>
            </>
          )}
        </p>
      </form>
    </div>
  );
}
