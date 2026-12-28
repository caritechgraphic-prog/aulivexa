import { useEffect, useRef, useState } from "react";

export interface MenuItem {
  label: string;
  danger?: boolean;
  onSelect: () => void;
}

/** Menu "..." de uma linha. Usa posição fixa para não ser cortado pela tabela. */
export function RowMenu({ items }: { items: MenuItem[] }) {
  const button = useRef<HTMLButtonElement>(null);
  const menu = useRef<HTMLDivElement>(null);
  const [position, setPosition] = useState<{ top: number; right: number } | null>(null);

  useEffect(() => {
    if (!position) return;
    menu.current?.querySelector("button")?.focus();
    const close = () => setPosition(null);
    const outside = (event: PointerEvent) => {
      if (!menu.current?.contains(event.target as Node) && !button.current?.contains(event.target as Node)) close();
    };
    const key = (event: KeyboardEvent) => {
      const options = [...(menu.current?.querySelectorAll("button") ?? [])];
      const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
      if (step) {
        event.preventDefault();
        const next = options.indexOf(document.activeElement as HTMLButtonElement) + step;
        options[(next + options.length) % options.length]?.focus();
      } else if (event.key === "Escape" || event.key === "Tab") {
        close();
        button.current?.focus();
      }
    };
    document.addEventListener("pointerdown", outside);
    document.addEventListener("keydown", key);
    window.addEventListener("scroll", close, true);
    window.addEventListener("resize", close);
    return () => {
      document.removeEventListener("pointerdown", outside);
      document.removeEventListener("keydown", key);
      window.removeEventListener("scroll", close, true);
      window.removeEventListener("resize", close);
    };
  }, [position]);

  const toggle = () => {
    if (position) return setPosition(null);
    const rect = button.current!.getBoundingClientRect();
    const height = items.length * 36 + 8;
    const below = rect.bottom + 4;
    setPosition({ top: below + height > window.innerHeight ? Math.max(8, rect.top - height - 4) : below, right: document.documentElement.clientWidth - rect.right });
  };

  return (
    <>
      <button ref={button} type="button" aria-label="Ações" aria-haspopup="menu" aria-expanded={!!position} onClick={toggle} className="h-8 w-8 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900">
        <i className="fas fa-ellipsis-h" />
      </button>
      {position && (
        <div ref={menu} role="menu" style={position} className="fixed z-50 min-w-[10rem] rounded-lg border border-slate-200 bg-white py-1 text-left shadow-lg">
          {items.map((item) => (
            <button
              key={item.label} type="button" role="menuitem"
              onClick={() => { setPosition(null); item.onSelect(); }}
              className={`block h-9 w-full px-4 text-left text-sm hover:bg-slate-50 focus:bg-slate-100 focus:outline-none ${item.danger ? "text-red-600" : "text-slate-700"}`}
            >
              {item.label}
            </button>
          ))}
        </div>
      )}
    </>
  );
}
