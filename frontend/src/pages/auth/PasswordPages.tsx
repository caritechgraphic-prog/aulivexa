import { useState, type FormEvent, type ReactNode } from "react";
import { Link, useSearchParams } from "react-router-dom";
import { ErrorBox, inputClass, primaryButton } from "@/components/resource/ui";
import { apiError } from "@/lib/resource";
import { api } from "@/services/api";

function AuthCard({ title, children }: { title: string; children: ReactNode }) {
  return (
    <div className="min-h-screen flex items-center justify-center bg-gray-50 p-4">
      <div className="max-w-md w-full bg-white rounded-xl shadow-sm p-8 space-y-4">
        <h1 className="text-2xl font-bold text-gray-900">{title}</h1>
        {children}
        <Link to="/login" className="block text-sm font-medium text-primary-600 hover:text-primary-500">Voltar ao login</Link>
      </div>
    </div>
  );
}

function useSubmit(url: string) {
  const [error, setError] = useState<string | null>(null);
  const [message, setMessage] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const submit = async (event: FormEvent<HTMLFormElement>, extra: Record<string, string> = {}) => {
    event.preventDefault();
    const form = event.currentTarget;
    setError(null);
    setMessage(null);
    setSaving(true);
    try {
      const { data } = await api.post<{ message: string }>(url, { ...Object.fromEntries(new FormData(form)), ...extra });
      setMessage(data.message);
      form.reset();
    } catch (err) {
      setError(apiError(err));
    } finally {
      setSaving(false);
    }
  };
  return { error, message, saving, submit };
}

const Success = ({ message }: { message: string | null }) =>
  message ? <div role="status" className="bg-green-50 text-green-700 p-3 rounded-lg text-sm">{message}</div> : null;

const NewPassword = () => (
  <>
    <input name="password" type="password" minLength={8} required autoComplete="new-password" placeholder="Nova senha (mínimo 8 caracteres)" aria-label="Nova senha" className={inputClass} />
    <input name="password_confirmation" type="password" minLength={8} required autoComplete="new-password" placeholder="Confirmar nova senha" aria-label="Confirmar nova senha" className={inputClass} />
  </>
);

export function ForgotPasswordPage() {
  const { error, message, saving, submit } = useSubmit("/v1/auth/forgot-password");
  return (
    <AuthCard title="Recuperar senha">
      <form onSubmit={submit} className="space-y-4">
        <ErrorBox message={error} />
        <Success message={message} />
        <input name="email" type="email" required autoComplete="email" placeholder="Email" aria-label="Email" className={inputClass} />
        <button type="submit" disabled={saving} className={`${primaryButton} w-full`}>Enviar link</button>
      </form>
    </AuthCard>
  );
}

export function ResetPasswordPage() {
  const [params] = useSearchParams();
  const { error, message, saving, submit } = useSubmit("/v1/auth/reset-password");
  return (
    <AuthCard title="Definir nova senha">
      <form onSubmit={(e) => submit(e, { token: params.get("token") ?? "", email: params.get("email") ?? "" })} className="space-y-4">
        <ErrorBox message={error} />
        <Success message={message} />
        <NewPassword />
        <button type="submit" disabled={saving} className={`${primaryButton} w-full`}>Alterar senha</button>
      </form>
    </AuthCard>
  );
}

export function AccountPage() {
  const { error, message, saving, submit } = useSubmit("/v1/auth/change-password");
  return (
    <div className="max-w-md space-y-6">
      <h1 className="text-2xl font-bold text-gray-900">Alterar senha</h1>
      <form onSubmit={submit} className="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        <ErrorBox message={error} />
        <Success message={message} />
        <input name="current_password" type="password" required autoComplete="current-password" placeholder="Senha atual" aria-label="Senha atual" className={inputClass} />
        <NewPassword />
        <button type="submit" disabled={saving} className={primaryButton}>Alterar senha</button>
      </form>
    </div>
  );
}
