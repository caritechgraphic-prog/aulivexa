import type { ReactNode } from "react";
import { useContact } from "@/hooks/useContact";

/** Abre o WhatsApp comercial com a mensagem escrita ou, sem WhatsApp, o email. */
export function DemoLink({ plan, className, children }: { plan?: string; className: string; children: ReactNode }) {
  const { data } = useContact();
  const text = encodeURIComponent(`Olá! Gostava de conhecer o AULIVEXA${plan ? ` (plano ${plan})` : ""} para a minha escola.`);
  const href = data?.whatsapp
    ? `https://wa.me/${data.whatsapp.replace(/\D/g, "")}?text=${text}`
    : data?.email
      ? `mailto:${data.email}?subject=AULIVEXA&body=${text}`
      : "#contactos";
  const external = href.startsWith("https:");
  return <a href={href} className={className} {...(external && { target: "_blank", rel: "noreferrer" })}>{children}</a>;
}
