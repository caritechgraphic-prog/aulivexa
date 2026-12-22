import { Navigate, Outlet } from "react-router-dom";
import { useAuth } from "@/contexts/AuthContext";

export function SuperAdminRoute() {
  const { hasRole } = useAuth();

  if (!hasRole("super-admin")) {
    return <Navigate to="/dashboard" replace />;
  }

  return <Outlet />;
}

