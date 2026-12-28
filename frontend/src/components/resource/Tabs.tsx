import { useSearchParams } from "react-router-dom";
import { TabBar, type TabItem } from "./ui";

/** Separadores com o ativo guardado no endereço (?tab=). */
export function Tabs({ tabs }: { tabs: TabItem[] }) {
  const [params, setParams] = useSearchParams();
  const current = tabs.find((tab) => tab.id === params.get("tab")) ?? tabs[0];
  if (!current) return null;
  return (
    <div className="space-y-6">
      <TabBar tabs={tabs} active={current.id} onChange={(tab) => setParams({ tab })} />
      <div key={current.id}>{current.content}</div>
    </div>
  );
}
