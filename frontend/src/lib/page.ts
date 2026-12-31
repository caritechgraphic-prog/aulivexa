import { lazy, type ComponentType } from "react";

/** Carrega uma página só quando é aberta, a partir do seu export com nome. */
export function page<K extends string>(load: () => Promise<Record<K, ComponentType>>, name: K) {
  return lazy(async () => ({ default: (await load())[name] }));
}
