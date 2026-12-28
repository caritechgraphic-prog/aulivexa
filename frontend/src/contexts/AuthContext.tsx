import { createContext, useCallback, useContext, useEffect, useState, type ReactNode } from "react";
import { useQueryClient } from "@tanstack/react-query";
import { api, SESSION_EXPIRED } from "@/services/api";

interface User {
  id: string;
  name: string;
  email: string;
  roles: string[];
  permissions: string[];
  /** Módulos desligados na instituição. */
  disabled_modules?: string[];
  tenant_id?: string;
  branch_id?: string;
  tenant_ids?: string[];
  tenant?: {
    id: string;
    name: string;
    slug: string;
    status: string;
  };
}

interface AuthContextType {
  user: User | null;
  isLoading: boolean;
  /** Instituição ativa: a do utilizador ou a escolhida pelo super administrador. */
  tenantId: string | null;
  selectTenant: (tenantId: string | null) => void;
  login: (email: string, password: string, remember?: boolean) => Promise<void>;
  logout: () => Promise<void>;
  hasRole: (role: string) => boolean;
  hasModule: (module: string) => boolean;
  /** Verifica também se o módulo da permissão está ligado. */
  hasPermission: (permission: string) => boolean;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient();
  const [user, setUser] = useState<User | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [tenantId, setTenantId] = useState<string | null>(localStorage.getItem("currentTenantId"));

  const selectTenant = useCallback(
    (id: string | null) => {
      if (id) localStorage.setItem("currentTenantId", id);
      else localStorage.removeItem("currentTenantId");
      setTenantId(id);
      // Nada em cache pode passar de uma instituição (ou conta) para outra.
      queryClient.clear();
    },
    [queryClient]
  );

  const clearSession = useCallback(() => {
    localStorage.removeItem("token");
    selectTenant(null);
    setUser(null);
  }, [selectTenant]);

  useEffect(() => {
    window.addEventListener(SESSION_EXPIRED, clearSession);
    return () => window.removeEventListener(SESSION_EXPIRED, clearSession);
  }, [clearSession]);

  useEffect(() => {
    if (!localStorage.getItem("token")) {
      setIsLoading(false);
      return;
    }
    api
      .get<{ user: User }>("/v1/auth/me")
      .then(({ data }) => setUser(data.user))
      .catch(() => undefined) // um 401 já limpa a sessão no interceptor
      .finally(() => setIsLoading(false));
  }, []);

  const login = async (email: string, password: string, remember = false) => {
    const { data } = await api.post<{ user: User; token: string }>("/v1/auth/login", { email, password, remember });
    localStorage.setItem("token", data.token);
    selectTenant(data.user.tenant?.id ?? null);
    setUser(data.user);
  };

  const logout = async () => {
    try {
      await api.post("/v1/auth/logout");
    } catch {
      // Mesmo sem rede, a sessão local deve terminar.
    }
    clearSession();
  };

  const hasRole = (role: string) => user?.roles.includes(role) ?? false;
  const hasModule = (module: string) => !user?.disabled_modules?.includes(module);
  const hasPermission = (permission: string) =>
    (user?.permissions.includes(permission) ?? false) && hasModule(permission.split(".")[0]);

  return (
    <AuthContext.Provider value={{ user, isLoading, tenantId, selectTenant, login, logout, hasRole, hasModule, hasPermission }}>
      {children}
    </AuthContext.Provider>
  );
}

// eslint-disable-next-line react-refresh/only-export-components
export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error("useAuth must be used within an AuthProvider");
  }
  return context;
}
