import { createContext, useContext, useState, useEffect, type ReactNode } from "react";
import { api } from "@/services/api";

interface User {
  id: string;
  name: string;
  email: string;
  roles: string[];
  permissions: string[];
  tenant_id?: string;
  branch_id?: string;
  tenant_ids?: string[];
  tenant?: {
    id: string;
    name: string;
    slug: string;
  };
}

interface AuthContextType {
  user: User | null;
  token: string | null;
  isLoading: boolean;
  login: (email: string, password: string, remember?: boolean, tenantId?: string) => Promise<void>;
  logout: () => void;
  hasRole: (role: string) => boolean;
  hasPermission: (permission: string) => boolean;
  hasAnyRole: (roles: string[]) => boolean;
  hasAnyPermission: (permissions: string[]) => boolean;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [token, setToken] = useState<string | null>(localStorage.getItem("token"));
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    const initAuth = async () => {
      const storedToken = localStorage.getItem("token");
      if (storedToken) {
        try {
          api.defaults.headers.common["Authorization"] = `Bearer ${storedToken}`;
          const response = await api.get("/v1/auth/me");
          setUser(response.data.user);
        } catch (error) {
          localStorage.removeItem("token");
          setToken(null);
        }
      }
      setIsLoading(false);
    };

    initAuth();
  }, []);

  const login = async (email: string, password: string, remember = false, tenantId?: string) => {
    const response = await api.post("/v1/auth/login", {
      email,
      password,
      remember,
      tenant_id: tenantId,
    });

    const { user: userData, token: newToken } = response.data;
    
    setToken(newToken);
    setUser(userData);
    localStorage.setItem("token", newToken);
    api.defaults.headers.common["Authorization"] = `Bearer ${newToken}`;

    if (userData.tenant) {
      localStorage.setItem("currentTenantId", userData.tenant.id);
      api.defaults.headers.common["X-Tenant-ID"] = userData.tenant.id;
    }
  };

  const logout = () => {
    setUser(null);
    setToken(null);
    localStorage.removeItem("token");
    localStorage.removeItem("currentTenantId");
    delete api.defaults.headers.common["Authorization"];
    delete api.defaults.headers.common["X-Tenant-ID"];
  };

  const hasRole = (role: string): boolean => {
    return user?.roles?.includes(role) ?? false;
  };

  const hasPermission = (permission: string): boolean => {
    return user?.permissions?.includes(permission) ?? false;
  };

  const hasAnyRole = (roles: string[]): boolean => {
    return roles.some(role => hasRole(role));
  };

  const hasAnyPermission = (permissions: string[]): boolean => {
    return permissions.some(permission => hasPermission(permission));
  };

  return (
    <AuthContext.Provider value={{
      user,
      token,
      isLoading,
      login,
      logout,
      hasRole,
      hasPermission,
      hasAnyRole,
      hasAnyPermission,
    }}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error("useAuth must be used within an AuthProvider");
  }
  return context;
}

