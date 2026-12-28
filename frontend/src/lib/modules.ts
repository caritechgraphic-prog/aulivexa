export interface ModuleOption {
  name: string;
  enabled: boolean;
  dependencies: string[];
}

/** Um módulo só funciona se ele e todos os módulos de que depende estiverem ligados. */
export function isModuleOn(name: string, modules: ModuleOption[]): boolean {
  const module = modules.find((item) => item.name === name);
  return !module || (module.enabled && module.dependencies.every((dependency) => isModuleOn(dependency, modules)));
}
