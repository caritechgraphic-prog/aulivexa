import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { api } from "@/services/api";

export interface Contact {
  whatsapp: string | null;
  phone: string | null;
  email: string | null;
  address: string | null;
}

export function useContact() {
  return useQuery({ queryKey: ["contact"], queryFn: async () => (await api.get<Contact>("/v1/contact")).data });
}

export function useSaveContact() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: async (contact: Record<string, FormDataEntryValue>) => (await api.put<Contact>("/v1/contact", contact)).data,
    onSuccess: (contact) => queryClient.setQueryData(["contact"], contact),
  });
}
