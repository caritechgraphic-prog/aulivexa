import { useEffect, useState } from "react";
import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { fetchList } from "@/lib/resource";
import type { Option } from "@/lib/labels";
import type { FormValues, OptionSource } from "./fields";

export function useDebounced<T>(value: T, delay = 300): T {
  const [debounced, setDebounced] = useState(value);
  useEffect(() => {
    const timer = setTimeout(() => setDebounced(value), delay);
    return () => clearTimeout(timer);
  }, [value, delay]);
  return debounced;
}

export function useOptions(source: OptionSource | undefined, values: FormValues, search = "") {
  const params = { per_page: 200, ...source?.params?.(values), search };
  const { data, isLoading, isError } = useQuery({
    queryKey: ["options", source?.url, params],
    queryFn: () => fetchList<Record<string, never>>(source!.url, params),
    enabled: !!source,
    placeholderData: keepPreviousData,
  });
  const options: Option[] = source && data ? data.data.map((row) => ({ value: String(row[source.value ?? "id"]), label: source.label(row) })) : [];
  return { options, isLoading, isError };
}
